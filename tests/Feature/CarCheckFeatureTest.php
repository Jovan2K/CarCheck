<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Inspection;
use App\Models\InspectionItem;
use App\Models\InspectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CarCheckFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat tugas inspeksi yang sudah dibuka dengan kode akses (siap diisi inspektur).
     */
    private function verifiedAssignment(User $inspector, Car $car): InspectionRequest
    {
        return InspectionRequest::create([
            'car_id' => $car->id,
            'requester_id' => User::factory()->buyer()->create()->id,
            'inspector_id' => $inspector->id,
            'city' => 'Bandung',
            'address' => 'Jl. Contoh No. 1',
            'scheduled_date' => now()->toDateString(),
            'status' => InspectionRequest::STATUS_IN_PROGRESS,
            'access_code' => '123456',
            'accepted_at' => now(),
            'verified_at' => now(),
        ]);
    }

    /**
     * Skenario 1: Dashboard utama menampilkan metrik ringkasan dan daftar inspeksi.
     */
    public function test_dashboard_page_displays_summary_metrics_and_inspections(): void
    {
        $this->seed();

        $response = $this->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Total Sesi Inspeksi')
            ->assertSee('Rata-Rata Skor Kelayakan')
            ->assertSee('X-Trail 2.5 T32 VL')
            ->assertSee('170259096031');
    }

    /**
     * Skenario 2: Registrasi, Login, dan Logout pengguna berbasis session auth.
     */
    public function test_user_can_register_login_and_logout(): void
    {
        $registerResponse = $this->post(route('register.submit'), [
            'name' => 'Pembeli Uji',
            'email' => 'uji@carcheck.id',
            'phone' => '081299998888',
            'role' => 'Calon Pembeli',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $registerResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'uji@carcheck.id']);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $loginResponse = $this->post(route('login.submit'), [
            'email' => 'uji@carcheck.id',
            'password' => 'rahasia123',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * Skenario 3: CRUD Data Kendaraan (Create, Read, Update, Delete).
     */
    public function test_user_can_create_update_and_delete_car_profile(): void
    {
        $user = User::factory()->dealer()->create();
        $this->actingAs($user);

        $storeResponse = $this->post(route('cars.store'), [
            'brand' => 'Toyota',
            'model' => 'Fortuner 2.8 VRZ GR Sport',
            'year' => 2023,
            'license_plate' => 'B 7788 GR',
            'transmission' => 'Automatic',
            'mileage' => 22000,
            'listing_price' => 520000000,
            'color' => 'Hitam Metalik',
            'fuel_type' => 'Diesel',
        ]);

        $car = Car::where('license_plate', 'B 7788 GR')->firstOrFail();
        $storeResponse->assertRedirect(route('cars.show', $car));

        $updateResponse = $this->put(route('cars.update', $car), [
            'brand' => 'Toyota',
            'model' => 'Fortuner 2.8 VRZ GR Sport 4x2',
            'year' => 2023,
            'license_plate' => 'B 7788 GR',
            'transmission' => 'Automatic',
            'mileage' => 24500,
            'listing_price' => 510000000,
        ]);

        $updateResponse->assertRedirect(route('cars.show', $car));
        $this->assertDatabaseHas('cars', [
            'id' => $car->id,
            'mileage' => 24500,
            'listing_price' => 510000000,
        ]);

        $deleteResponse = $this->delete(route('cars.destroy', $car));
        $deleteResponse->assertRedirect(route('cars.index'));
        $this->assertDatabaseMissing('cars', ['id' => $car->id]);
    }

    /**
     * Skenario 4 (Input Tidak Valid): Validasi server-side menolak data kendaraan yang tidak valid.
     */
    public function test_car_store_rejects_invalid_input_data(): void
    {
        $user = User::factory()->dealer()->create();
        $this->actingAs($user);

        $response = $this->from(route('cars.create'))->post(route('cars.store'), [
            'brand' => '',
            'model' => '',
            'year' => 1950,
            'license_plate' => '',
            'transmission' => 'InvalidGearbox',
            'mileage' => -500,
            'listing_price' => 500,
        ]);

        $response->assertRedirect(route('cars.create'));
        $response->assertSessionHasErrors([
            'brand',
            'model',
            'year',
            'license_plate',
            'transmission',
            'mileage',
            'listing_price',
        ]);
    }

    /**
     * Skenario 5: Kalkulasi Otomatis Risk Index menetapkan 'Low' jika biaya perbaikan < 5% harga jual dan bebas cacat kritis.
     */
    public function test_risk_engine_assigns_low_risk_when_repair_cost_under_five_percent_and_no_critical_defects(): void
    {
        $user = User::factory()->create();
        $car = Car::factory()->create([
            'user_id' => $user->id,
            'listing_price' => 200000000, // Rp 200 Juta
        ]);

        // Total biaya Rp 4.000.000 (2% dari Rp 200 Juta -> < 5%)
        $response = $this->actingAs($user)->post(route('inspections.store'), [
            'inspection_request_id' => $this->verifiedAssignment($user, $car)->id,
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'general_notes' => 'Unit sehat, hanya perlu servis rutin.',
            'items' => [
                ['category' => 'Mesin', 'item_name' => 'Oli Mesin', 'condition' => 'Warning', 'estimated_cost' => 1000000, 'defect_description' => 'Oli kotor'],
                ['category' => 'Transmisi', 'item_name' => 'Perpindahan Gigi', 'condition' => 'Good', 'estimated_cost' => 0],
                ['category' => 'Kaki-Kaki', 'item_name' => 'Ban', 'condition' => 'Warning', 'estimated_cost' => 3000000, 'defect_description' => 'Ban depan aus'],
                ['category' => 'Struktur Bodi', 'item_name' => 'Tulang Sasis', 'condition' => 'Good', 'estimated_cost' => 0],
                ['category' => 'Interior', 'item_name' => 'Sistem AC', 'condition' => 'Good', 'estimated_cost' => 0],
                ['category' => 'Pengereman', 'item_name' => 'Kampas Rem', 'condition' => 'Good', 'estimated_cost' => 0],
            ],
        ]);

        $inspection = Inspection::latest('id')->firstOrFail();
        $response->assertRedirect(route('inspections.show', $inspection));

        $this->assertSame('Low', $inspection->overall_risk_level);
        $this->assertEquals(4000000.0, (float) $inspection->total_repair_cost);
        $this->assertTrue($inspection->accident_free);
        $this->assertTrue($inspection->flood_free);
    }

    /**
     * Skenario 6: Kalkulasi Otomatis Risk Index menetapkan 'Moderate' jika biaya perbaikan 5% - 15% harga jual.
     */
    public function test_risk_engine_assigns_moderate_risk_when_repair_cost_between_five_and_fifteen_percent(): void
    {
        $user = User::factory()->create();
        $car = Car::factory()->create([
            'user_id' => $user->id,
            'listing_price' => 200000000, // Rp 200 Juta
        ]);

        // Total biaya Rp 16.000.000 (8% dari Rp 200 Juta -> 5% s.d. 15%)
        $this->actingAs($user)->post(route('inspections.store'), [
            'inspection_request_id' => $this->verifiedAssignment($user, $car)->id,
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'items' => [
                ['category' => 'Mesin', 'item_name' => 'Mounting Mesin', 'condition' => 'Warning', 'estimated_cost' => 4000000],
                ['category' => 'Kaki-Kaki', 'item_name' => 'Shock Absorber & Ban', 'condition' => 'Warning', 'estimated_cost' => 8000000],
                ['category' => 'Interior', 'item_name' => 'Kompresor AC', 'condition' => 'Warning', 'estimated_cost' => 4000000],
                ['category' => 'Struktur Bodi', 'item_name' => 'Tulang Sasis', 'condition' => 'Good', 'estimated_cost' => 0],
            ],
        ]);

        $inspection = Inspection::latest('id')->firstOrFail();
        $this->assertSame('Moderate', $inspection->overall_risk_level);
        $this->assertSame('C', $inspection->overall_grade);
        $this->assertEquals(16000000.0, (float) $inspection->total_repair_cost);
    }

    /**
     * Skenario 7: Kalkulasi Otomatis Risk Index menetapkan 'High' jika biaya perbaikan > 15% harga jual.
     */
    public function test_risk_engine_assigns_high_risk_when_repair_cost_exceeds_fifteen_percent(): void
    {
        $user = User::factory()->create();
        $car = Car::factory()->create([
            'user_id' => $user->id,
            'listing_price' => 100000000, // Rp 100 Juta
        ]);

        // Total biaya Rp 20.000.000 (20% dari Rp 100 Juta -> > 15%)
        $this->actingAs($user)->post(route('inspections.store'), [
            'inspection_request_id' => $this->verifiedAssignment($user, $car)->id,
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'items' => [
                ['category' => 'Transmisi', 'item_name' => 'Overhaul Gearbox', 'condition' => 'Warning', 'estimated_cost' => 12000000],
                ['category' => 'Kaki-Kaki', 'item_name' => 'Rack Steer & Ban', 'condition' => 'Warning', 'estimated_cost' => 8000000],
            ],
        ]);

        $inspection = Inspection::latest('id')->firstOrFail();
        $this->assertSame('High', $inspection->overall_risk_level);
        $this->assertEquals(20000000.0, (float) $inspection->total_repair_cost);
    }

    /**
     * Skenario 8: Kalkulasi Otomatis Risk Index langsung menetapkan 'High' jika ada komponen Critical pada Struktur Bodi atau Mesin.
     */
    public function test_risk_engine_instantly_assigns_high_risk_when_struktur_bodi_or_mesin_is_critical(): void
    {
        $user = User::factory()->create();
        $car = Car::factory()->create([
            'user_id' => $user->id,
            'listing_price' => 500000000, // Rp 500 Juta
        ]);

        // Biaya hanya Rp 5.000.000 (1% dari harga jual), tetapi Struktur Bodi berstatus Critical
        $this->actingAs($user)->post(route('inspections.store'), [
            'inspection_request_id' => $this->verifiedAssignment($user, $car)->id,
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'items' => [
                [
                    'category' => 'Struktur Bodi',
                    'item_name' => 'Tulang Sasis Utama',
                    'condition' => 'Critical',
                    'estimated_cost' => 5000000,
                    'defect_description' => 'Sasis depan bengkok bekas tabrakan',
                ],
            ],
        ]);

        $inspection = Inspection::latest('id')->firstOrFail();
        $this->assertSame('High', $inspection->overall_risk_level);
        $this->assertFalse($inspection->accident_free);
    }

    /**
     * Skenario 9 (Input Tidak Valid): Validasi menolak sesi inspeksi dengan kondisi komponen tidak valid atau tanpa item.
     */
    public function test_inspection_store_rejects_invalid_condition_or_missing_items(): void
    {
        $user = User::factory()->create();
        $car = Car::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post(route('inspections.store'), [
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'items' => [
                [
                    'category' => 'KategoriSalah',
                    'item_name' => 'Oli Mesin',
                    'condition' => 'RusakTidakValid',
                    'estimated_cost' => -100000,
                ],
            ],
        ]);

        $response->assertSessionHasErrors([
            'items.0.category',
            'items.0.condition',
            'items.0.estimated_cost',
        ]);
    }

    /**
     * Skenario 10: Halaman Detail Laporan dapat diakses melalui URI dinamis /inspections/{id} dan /cars/{slug}/report.
     */
    public function test_dynamic_uri_inspection_report_and_car_slug_report_are_accessible(): void
    {
        $this->seed();
        $inspection = Inspection::where('reference_number', '170259096031')->firstOrFail();
        $car = $inspection->car;

        $this->get(route('inspections.show', $inspection))
            ->assertOk()
            ->assertSee('170259096031')
            ->assertSee('MNTJBAT32L0029356')
            ->assertSee('Bebas Terendam Banjir');

        $this->get(route('cars.report', $car->slug))
            ->assertOk()
            ->assertSee('170259096031')
            ->assertSee($car->license_plate);
    }

    /**
     * Skenario 11: Pengguna dapat melakukan revisi data temuan inspeksi dan memicu kalkulasi ulang.
     */
    public function test_user_can_revise_inspection_findings_and_recalculate_risk(): void
    {
        $user = User::factory()->create();
        $car = Car::factory()->create(['user_id' => $user->id, 'listing_price' => 200000000]);
        $inspection = Inspection::factory()->create([
            'car_id' => $car->id,
            'inspector_id' => $user->id,
            'overall_risk_level' => 'Low',
            'total_repair_cost' => 0,
        ]);

        $response = $this->actingAs($user)->put(route('inspections.update', $inspection), [
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'general_notes' => 'Revisi ditemukan kerusakan mesin berat.',
            'items' => [
                [
                    'category' => 'Mesin',
                    'item_name' => 'Kebocoran Kompresi / Head Gasket',
                    'condition' => 'Critical',
                    'estimated_cost' => 15000000,
                    'defect_description' => 'Overheat dan kompresi bocor',
                ],
            ],
        ]);

        $response->assertRedirect(route('inspections.show', $inspection));
        $inspection->refresh();
        $this->assertSame('High', $inspection->overall_risk_level);
        $this->assertEquals(15000000.0, (float) $inspection->total_repair_cost);
    }

    /**
     * Skenario 12: Penambahan & penghapusan item temuan individual beserta unggah foto bukti berhasil mengalkulasi ulang risiko.
     */
    public function test_granular_inspection_item_crud_and_photo_upload_recalculates_inspection(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $car = Car::factory()->create(['user_id' => $user->id, 'listing_price' => 200000000]);
        $inspection = Inspection::factory()->create([
            'car_id' => $car->id,
            'inspector_id' => $user->id,
            'overall_risk_level' => 'Low',
            'total_repair_cost' => 0,
        ]);

        $photo = UploadedFile::fake()->image('rem-cakram.jpg');

        $this->actingAs($user)->post(route('inspections.items.store', $inspection), [
            'category' => 'Pengereman',
            'item_name' => 'Disc Brake Depan Bergelombang',
            'condition' => 'Warning',
            'estimated_cost' => 15000000,
            'defect_description' => 'Piringan cakram bergelombang parah',
            'photo' => $photo,
        ])->assertRedirect(route('inspections.show', $inspection));

        $inspection->refresh();
        $item = $inspection->items()->firstOrFail();

        $this->assertSame('Moderate', $inspection->overall_risk_level);
        $this->assertEquals(15000000.0, (float) $inspection->total_repair_cost);
        $this->assertNotNull($item->photo_url);
        Storage::disk('public')->assertExists($item->photo_url);

        // Hapus item temuan dan pastikan biaya kembali ke 0 (Low Risk)
        $this->actingAs($user)
            ->delete(route('inspections.items.destroy', [$inspection, $item]))
            ->assertRedirect(route('inspections.show', $inspection));

        $inspection->refresh();
        $this->assertSame('Low', $inspection->overall_risk_level);
        $this->assertEquals(0.0, (float) $inspection->total_repair_cost);
    }

    /**
     * Skenario 13: Halaman Komparator Unit (Side-by-Side) dan Cetak PDF dapat diakses dengan benar.
     */
    public function test_side_by_side_comparator_and_printable_pdf_report_pages_load_correctly(): void
    {
        $this->seed();
        $inspections = Inspection::take(3)->pluck('id')->all();
        $firstInspection = Inspection::firstOrFail();

        $this->get(route('compare.index', ['ids' => $inspections]))
            ->assertOk()
            ->assertSee('Komparator Unit Mobil Bekas')
            ->assertSee('Rekomendasi Keputusan Pembelian Terbaik');

        $this->get(route('inspections.print', $firstInspection))
            ->assertOk()
            ->assertSee('Laporan Kondisi Kendaraan No. '.$firstInspection->reference_number);
    }

    /**
     * Skenario 14: Pengguna yang belum login (Guest) ditolak dan diarahkan ke login saat mengakses inspeksi.
     */
    public function test_unauthenticated_guest_cannot_access_or_submit_inspection(): void
    {
        $car = Car::factory()->create();

        $this->get(route('inspections.create'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->post(route('inspections.store'), [
            'car_id' => $car->id,
            'inspection_date' => '2026-11-04',
            'items' => [],
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    /**
     * Skenario 15: Pengguna dengan peran Calon Pembeli (End-Buyer) dilarang membuat atau mengedit inspeksi.
     */
    public function test_end_buyer_cannot_access_or_submit_inspection(): void
    {
        $buyer = User::factory()->buyer()->create();
        $car = Car::factory()->create();
        $inspection = Inspection::factory()->create(['car_id' => $car->id]);

        $this->actingAs($buyer)
            ->get(route('inspections.create'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($buyer)
            ->post(route('inspections.store'), [
                'car_id' => $car->id,
                'inspection_date' => '2026-11-04',
                'items' => [],
            ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($buyer)
            ->get(route('inspections.edit', $inspection))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($buyer)
            ->delete(route('inspections.destroy', $inspection))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    /**
     * Skenario 16: Inspektur Independen hanya dapat membuka form inspeksi lewat tugas yang sudah diverifikasi kode akses.
     */
    public function test_independent_inspector_can_access_inspection_create_form(): void
    {
        $inspector = User::factory()->inspector()->create();
        $car = Car::factory()->create();

        // Tanpa tugas yang dibuka kode akses, inspektur diarahkan ke daftar tugas.
        $this->actingAs($inspector)
            ->get(route('inspections.create'))
            ->assertRedirect(route('inspection-requests.index'));

        // Dengan tugas yang sudah diverifikasi, formulir terbuka.
        $assignment = $this->verifiedAssignment($inspector, $car);

        $this->actingAs($inspector)
            ->get(route('inspections.create', ['inspection_request' => $assignment->id]))
            ->assertOk()
            ->assertSee('Formulir Inspeksi Multi-Komponen (6 Area)');
    }

    /**
     * Skenario 17: Peran Inspektur Independen tidak bisa dipilih sendiri saat registrasi.
     */
    public function test_inspector_role_cannot_be_self_registered(): void
    {
        $this->from(route('register'))->post(route('register.submit'), [
            'name' => 'Inspektur Palsu',
            'email' => 'palsu@carcheck.id',
            'role' => 'Inspektur Independen',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'palsu@carcheck.id']);
    }

    /**
     * Skenario 18: Guest tidak bisa menambah, mengubah, atau menghapus data mobil.
     */
    public function test_guest_cannot_create_update_or_delete_car(): void
    {
        $car = Car::factory()->create();

        $this->get(route('cars.create'))->assertRedirect(route('login'));
        $this->post(route('cars.store'), [])->assertRedirect(route('login'));
        $this->get(route('cars.edit', $car))->assertRedirect(route('login'));
        $this->put(route('cars.update', $car), [])->assertRedirect(route('login'));
        $this->delete(route('cars.destroy', $car))->assertRedirect(route('login'));

        $this->assertDatabaseHas('cars', ['id' => $car->id]);

        // Halaman daftar & detail tetap publik
        $this->get(route('cars.index'))->assertOk();
        $this->get(route('cars.show', $car))->assertOk();
    }

    /**
     * Skenario 19: User tidak bisa mengedit atau menghapus mobil milik user lain.
     */
    public function test_user_cannot_update_or_delete_another_users_car(): void
    {
        $owner = User::factory()->dealer()->create();
        $otherUser = User::factory()->dealer()->create();
        $car = Car::factory()->create(['user_id' => $owner->id, 'mileage' => 10000]);

        $this->actingAs($otherUser)->get(route('cars.edit', $car))->assertForbidden();

        $this->actingAs($otherUser)->put(route('cars.update', $car), [
            'brand' => 'Toyota',
            'model' => 'Avanza',
            'year' => 2020,
            'license_plate' => 'B 1234 XYZ',
            'transmission' => 'Manual',
            'mileage' => 99999,
            'listing_price' => 150000000,
        ])->assertForbidden();

        $this->actingAs($otherUser)->delete(route('cars.destroy', $car))->assertForbidden();

        $this->assertDatabaseHas('cars', ['id' => $car->id, 'mileage' => 10000]);
    }

    /**
     * Skenario 20: Inspektur tidak bisa merevisi atau menghapus inspeksi milik inspektur lain.
     */
    public function test_inspector_cannot_manage_another_inspectors_inspection(): void
    {
        $author = User::factory()->inspector()->create();
        $otherInspector = User::factory()->inspector()->create();
        $inspection = Inspection::factory()->create(['inspector_id' => $author->id]);

        $this->actingAs($otherInspector)->get(route('inspections.edit', $inspection))->assertForbidden();
        $this->actingAs($otherInspector)->delete(route('inspections.destroy', $inspection))->assertForbidden();
        $this->actingAs($otherInspector)->post(route('inspections.items.store', $inspection), [
            'category' => 'Mesin',
            'item_name' => 'Temuan Palsu',
            'condition' => 'Critical',
            'estimated_cost' => 99000000,
        ])->assertForbidden();

        $this->assertDatabaseHas('inspections', ['id' => $inspection->id]);
        $this->assertDatabaseMissing('inspection_items', ['item_name' => 'Temuan Palsu']);
    }

    /**
     * Skenario 21: Route /app-migrate nonaktif tanpa token, dan menolak token yang salah.
     */
    public function test_app_migrate_route_requires_valid_token(): void
    {
        config(['app.migrate_token' => null]);
        $this->get(route('app.migrate'))->assertNotFound();

        config(['app.migrate_token' => 'token-rahasia-uji']);
        $this->get(route('app.migrate'))->assertForbidden();
        $this->get(route('app.migrate', ['token' => 'salah']))->assertForbidden();
    }

    /**
     * Skenario 22: Mobil tanpa foto menampilkan ilustrasi, mobil dengan foto menampilkan fotonya.
     */
    public function test_car_list_shows_illustration_or_uploaded_photo(): void
    {
        $carWithoutPhoto = Car::factory()->create(['body_type' => 'SUV', 'photo_url' => null]);
        $carWithPhoto = Car::factory()->create(['photo_url' => 'cars/contoh-foto.jpg']);

        $this->get(route('cars.index'))
            ->assertOk()
            ->assertSee('Ilustrasi SUV '.$carWithoutPhoto->fullName())
            ->assertSee('storage/cars/contoh-foto.jpg');

        $this->get(route('cars.show', $carWithPhoto))
            ->assertOk()
            ->assertSee('storage/cars/contoh-foto.jpg');
    }

    /**
     * Skenario 23: Halaman publik untuk Guest murni bersifat hanya-lihat (view-only) tanpa tombol aksi.
     */
    public function test_guest_pages_are_strictly_view_only_without_action_buttons(): void
    {
        $this->seed();
        $car = Car::firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Masuk ke Akun')
            ->assertSee('Daftar Akun Baru')
            ->assertDontSee('CarCheck Precision v1.0')
            ->assertDontSee('Dibangun dengan Laravel & Tailwind CSS')
            ->assertDontSee('Mulai Inspeksi')
            ->assertDontSee('Tambah Mobil Baru')
            ->assertDontSee('Ajukan Inspeksi');

        $this->get(route('cars.index'))
            ->assertOk()
            ->assertDontSee('Mulai Inspeksi')
            ->assertDontSee('Tambah Mobil Baru')
            ->assertDontSee('Ajukan Inspeksi');

        $this->get(route('inspections.index'))
            ->assertOk()
            ->assertDontSee('Mulai Inspeksi')
            ->assertDontSee('Tugas Inspeksi');

        $this->get(route('cars.show', $car))
            ->assertOk()
            ->assertDontSee('Mulai Inspeksi')
            ->assertDontSee('Ajukan Inspeksi');
    }

    /**
     * Skenario 24: Pengguna yang sudah login diarahkan ke dashboard jika membuka /login atau /register.
     */
    public function test_authenticated_user_visiting_login_or_register_is_redirected_to_dashboard(): void
    {
        foreach ([
            User::factory()->buyer()->create(),
            User::factory()->dealer()->create(),
            User::factory()->inspector()->create(),
        ] as $user) {
            $this->actingAs($user)->get(route('login'))->assertRedirect(route('dashboard'));
            $this->actingAs($user)->get(route('register'))->assertRedirect(route('dashboard'));
        }
    }

    /**
     * Skenario 25: Peran non-dealer (Calon Pembeli & Inspektur) dilarang menambah atau menyimpan mobil baru.
     */
    public function test_non_dealer_roles_cannot_create_or_store_car(): void
    {
        foreach ([
            User::factory()->buyer()->create(),
            User::factory()->inspector()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('cars.create'))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->actingAs($user)
                ->post(route('cars.store'), [
                    'brand' => 'Toyota',
                    'model' => 'Avanza',
                    'year' => 2022,
                    'license_plate' => 'B 9999 NON',
                    'transmission' => 'Manual',
                    'mileage' => 15000,
                    'listing_price' => 180000000,
                ])->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');
        }

        $this->assertDatabaseMissing('cars', ['license_plate' => 'B 9999 NON']);
    }

    /**
     * Skenario 26: Hero Dashboard menampilkan tombol aksi yang sesuai dengan masing-masing role.
     */
    public function test_dashboard_hero_displays_role_specific_actions(): void
    {
        $dealer = User::factory()->dealer()->create();
        $buyer = User::factory()->buyer()->create();
        $inspector = User::factory()->inspector()->create();

        $this->actingAs($dealer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tambah Mobil Baru')
            ->assertSee('Ajukan Permintaan Inspeksi')
            ->assertDontSee('Tugas Inspeksi Saya');

        $this->actingAs($buyer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ajukan Permintaan Inspeksi')
            ->assertDontSee('Tambah Mobil Baru')
            ->assertDontSee('Tugas Inspeksi Saya');

        $this->actingAs($inspector)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tugas Inspeksi Saya')
            ->assertDontSee('Tambah Mobil Baru');
    }

    /**
     * Skenario 27: Laporan slug mobil tanpa inspeksi mengarahkan kembali ke detail mobil, bukan form inspeksi.
     */
    public function test_car_slug_report_without_inspection_redirects_to_car_detail(): void
    {
        $car = Car::factory()->create(['slug' => 'honda-brio-tanpa-inspeksi']);

        $this->get(route('cars.report', $car->slug))
            ->assertRedirect(route('cars.show', $car))
            ->assertSessionHas('info');
    }

    /**
     * Skenario 28: Foto mobil yang diunggah tetap disajikan melalui route /storage/* meski disk ephemeral di-reset.
     */
    public function test_uploaded_car_photo_is_served_via_storage_route_even_after_ephemeral_disk_reset(): void
    {
        Storage::fake('public');

        $dealer = User::factory()->dealer()->create();
        $photo = UploadedFile::fake()->image('maung.jpg', 640, 480);

        $this->actingAs($dealer)->post(route('cars.store'), [
            'brand' => 'Pindad',
            'model' => 'Maung 4x4',
            'year' => 2025,
            'license_plate' => 'B 3029 DE',
            'transmission' => 'Manual',
            'mileage' => 45000,
            'listing_price' => 800000000,
            'photo' => $photo,
        ])->assertRedirect();

        $car = Car::where('license_plate', 'B 3029 DE')->firstOrFail();
        $this->assertNotNull($car->photo_url);

        $response = $this->get('/storage/'.$car->photo_url);
        $response->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));

        // Simulasikan reset filesystem ephemeral Wasmer dengan menghapus file dari disk
        Storage::disk('public')->delete($car->photo_url);
        Storage::disk('public')->assertMissing($car->photo_url);

        // Foto tetap dapat disajikan dari fallback database uploaded_media
        $this->get('/storage/'.$car->photo_url)->assertOk();

        // Hapus mobil turut membersihkan foto di disk & database
        $this->actingAs($dealer)->delete(route('cars.destroy', $car))->assertRedirect(route('cars.index'));
        $this->get('/storage/'.$car->photo_url)->assertNotFound();
    }

    /**
     * Skenario 29: Foto temuan item inspeksi disajikan dari fallback database dan bersih saat dihapus.
     */
    public function test_uploaded_inspection_item_photo_serves_from_database_fallback_and_cleans_up_on_delete(): void
    {
        Storage::fake('public');

        $inspector = User::factory()->inspector()->create();
        $car = Car::factory()->create(['listing_price' => 200000000]);
        $inspection = Inspection::factory()->create([
            'car_id' => $car->id,
            'inspector_id' => $inspector->id,
            'overall_risk_level' => 'Low',
            'total_repair_cost' => 0,
        ]);

        $photo = UploadedFile::fake()->image('kebocoran-oli.jpg', 400, 300);

        $this->actingAs($inspector)->post(route('inspections.items.store', $inspection), [
            'category' => 'Mesin',
            'item_name' => 'Seal Karter Oli',
            'condition' => 'Warning',
            'estimated_cost' => 1500000,
            'defect_description' => 'Terdapat rembesan oli mesin',
            'photo' => $photo,
        ])->assertRedirect(route('inspections.show', $inspection));

        $item = $inspection->items()->firstOrFail();
        $this->assertNotNull($item->photo_url);

        Storage::disk('public')->delete($item->photo_url);
        $this->get('/storage/'.$item->photo_url)->assertOk();

        $this->actingAs($inspector)
            ->delete(route('inspections.items.destroy', [$inspection, $item]))
            ->assertRedirect(route('inspections.show', $inspection));

        $this->get('/storage/'.$item->photo_url)->assertNotFound();
    }

    /**
     * Skenario 30: Route /storage/* menolak path traversal dan direktori yang tidak diizinkan.
     */
    public function test_storage_route_blocks_path_traversal_and_disallowed_paths(): void
    {
        $this->get('/storage/private/rahasia.jpg')->assertNotFound();
        $this->get('/storage/..%2F.env')->assertNotFound();
    }

    /**
     * Skenario 31: Seluruh halaman dengan gambar menyediakan trigger klik perbesar & modal lightbox global.
     */
    public function test_pages_render_clickable_image_lightbox_triggers_and_modal(): void
    {
        $car = Car::factory()->create(['photo_url' => 'cars/maung-lightbox.jpg']);
        $inspection = Inspection::factory()->create(['car_id' => $car->id]);

        InspectionItem::create([
            'inspection_id' => $inspection->id,
            'category' => 'Mesin',
            'item_name' => 'Radiator & Selang',
            'condition' => 'Warning',
            'estimated_cost' => 1200000,
            'defect_description' => 'Rembesan cairan pendingin',
            'photo_url' => 'inspection-items/radiator-bocor.jpg',
        ]);

        foreach ([
            route('home'),
            route('cars.index'),
            route('cars.show', $car),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('id="image-lightbox"', false)
                ->assertSee('data-lightbox-trigger', false)
                ->assertSee($car->fullName().' — '.$car->license_plate);
        }

        $this->get(route('inspections.show', $inspection))
            ->assertOk()
            ->assertSee('id="image-lightbox"', false)
            ->assertSee('data-lightbox-trigger', false)
            ->assertSee('Radiator &amp; Selang — Warning (Mesin)', false);
    }

    /**
     * Skenario 32: Cetak PDF laporan inspeksi menyertakan foto utama kendaraan dan lampiran foto temuan item.
     */
    public function test_printable_pdf_report_includes_uploaded_car_and_defect_photo_attachments(): void
    {
        $car = Car::factory()->create(['photo_url' => 'cars/maung-pdf.jpg']);
        $inspection = Inspection::factory()->create(['car_id' => $car->id]);

        InspectionItem::create([
            'inspection_id' => $inspection->id,
            'category' => 'Pengereman',
            'item_name' => 'Piringan Cakram Depan',
            'condition' => 'Warning',
            'estimated_cost' => 950000,
            'defect_description' => 'Permukaan cakram bergelombang perlu bubut',
            'photo_url' => 'inspection-items/cakram-pdf.jpg',
        ]);

        $this->get(route('inspections.print', $inspection))
            ->assertOk()
            ->assertSee('Laporan Kondisi Kendaraan No. '.$inspection->reference_number)
            ->assertSee('Lampiran Dokumentasi Foto Pemeriksaan (2 Foto)')
            ->assertSee('storage/cars/maung-pdf.jpg', false)
            ->assertSee('storage/inspection-items/cakram-pdf.jpg', false)
            ->assertSee('Piringan Cakram Depan')
            ->assertSee('Permukaan cakram bergelombang perlu bubut')
            ->assertSee('loading="eager"', false);
    }

    /**
     * Skenario 33: Hanya peran Admin yang dapat mengakses menu Panel Admin dan rute manajemen pengguna.
     */
    public function test_only_admin_can_access_admin_panel_and_manage_users(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        foreach (['Calon Pembeli', 'Showroom / Dealer', 'Inspektur Independen'] as $role) {
            $nonAdmin = User::factory()->create(['role' => $role]);

            $this->actingAs($nonAdmin)
                ->get(route('admin.users.index'))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->actingAs($nonAdmin)
                ->post(route('admin.users.store'), [
                    'name' => 'Ilegal Inspektur',
                    'email' => 'ilegal-'.md5($role).'@carcheck.id',
                    'city' => 'Jakarta',
                    'role' => 'Inspektur Independen',
                    'password' => 'secret123',
                ])
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');
        }

        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Kelola Pengguna &amp; Akun Inspektur', false)
            ->assertSee('Tambah Inspektur');
    }

    /**
     * Skenario 34: Admin dapat mendaftarkan akun Inspektur Independen baru, mempromosikan pengguna, dan dilindungi dari hapus diri sendiri.
     */
    public function test_admin_can_create_inspector_and_update_user_roles_safely(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@carcheck.id')->firstOrFail();
        $this->assertTrue($admin->isAdmin());

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Raka Pratama',
                'email' => 'raka.inspektur@carcheck.id',
                'phone' => '081299988877',
                'city' => 'Surabaya',
                'role' => 'Inspektur Independen',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $newInspector = User::where('email', 'raka.inspektur@carcheck.id')->firstOrFail();
        $this->assertTrue($newInspector->isInspector());
        $this->assertSame('Surabaya', $newInspector->city);

        $buyer = User::factory()->create(['role' => 'Calon Pembeli', 'city' => 'Bandung']);
        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $buyer), [
                'role' => 'Inspektur Independen',
                'city' => 'Semarang',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $buyer->refresh();
        $this->assertTrue($buyer->isInspector());
        $this->assertSame('Semarang', $buyer->city);

        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $admin), [
                'role' => 'Calon Pembeli',
                'city' => 'Jakarta',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'Admin']);
    }
}
