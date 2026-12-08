<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Inspection;
use App\Models\InspectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Alur inspeksi berbasis lokasi: permintaan -> penugasan per kota -> kode akses -> inspeksi.
 */
class InspectionRequestTest extends TestCase
{
    use RefreshDatabase;

    private function inspectorIn(?string $city): User
    {
        return User::factory()->inspector()->create(['city' => $city]);
    }

    private function newRequest(array $overrides = []): InspectionRequest
    {
        $requester = $overrides['requester'] ?? User::factory()->buyer()->create(['city' => 'Bandung']);
        unset($overrides['requester']);

        return InspectionRequest::create(array_merge([
            'car_id' => Car::factory()->create()->id,
            'requester_id' => $requester->id,
            'city' => 'Bandung',
            'address' => 'Jl. Braga No. 1',
            'scheduled_date' => now()->addDay()->toDateString(),
            'status' => InspectionRequest::STATUS_PENDING,
            'access_code' => '654321',
        ], $overrides));
    }

    private function acceptedBy(User $inspector, array $overrides = []): InspectionRequest
    {
        return $this->newRequest(array_merge([
            'inspector_id' => $inspector->id,
            'status' => InspectionRequest::STATUS_ACCEPTED,
            'accepted_at' => now(),
        ], $overrides));
    }

    private function verifiedFor(User $inspector, array $overrides = []): InspectionRequest
    {
        return $this->acceptedBy($inspector, array_merge([
            'status' => InspectionRequest::STATUS_IN_PROGRESS,
            'verified_at' => now(),
        ], $overrides));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function itemsPayload(): array
    {
        return [
            ['category' => 'Mesin', 'item_name' => 'Oli Mesin', 'condition' => 'Warning', 'estimated_cost' => 500000, 'defect_description' => 'Oli kotor'],
            ['category' => 'Transmisi', 'item_name' => 'Perpindahan Gigi', 'condition' => 'Good', 'estimated_cost' => 0],
            ['category' => 'Kaki-Kaki', 'item_name' => 'Ban', 'condition' => 'Good', 'estimated_cost' => 0],
            ['category' => 'Struktur Bodi', 'item_name' => 'Tulang Sasis', 'condition' => 'Good', 'estimated_cost' => 0],
            ['category' => 'Interior', 'item_name' => 'Sistem AC', 'condition' => 'Good', 'estimated_cost' => 0],
            ['category' => 'Pengereman', 'item_name' => 'Kampas Rem', 'condition' => 'Good', 'estimated_cost' => 0],
        ];
    }

    /* ---------------------------------------------------------------- *
     |  Pengajuan permintaan oleh customer / showroom
     * ---------------------------------------------------------------- */

    public function test_buyer_can_submit_request_and_gets_six_digit_access_code(): void
    {
        $buyer = User::factory()->buyer()->create();
        $car = Car::factory()->create();

        $response = $this->actingAs($buyer)->post(route('inspection-requests.store'), [
            'car_id' => $car->id,
            'city' => '  Bandung ',
            'address' => 'Jl. Braga No. 12',
            'scheduled_date' => now()->addDays(2)->toDateString(),
        ]);

        $request = InspectionRequest::firstOrFail();
        $response->assertRedirect(route('inspection-requests.show', $request));

        $this->assertSame('Bandung', $request->city);
        $this->assertSame(InspectionRequest::STATUS_PENDING, $request->status);
        $this->assertSame($buyer->id, $request->requester_id);
        $this->assertNull($request->inspector_id);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $request->access_code);
    }

    public function test_showroom_can_open_the_request_form(): void
    {
        $showroom = User::factory()->create(['role' => 'Showroom / Dealer']);

        $this->actingAs($showroom)->get(route('inspection-requests.create'))->assertOk()->assertSee('Ajukan Permintaan Inspeksi');
    }

    public function test_inspector_cannot_submit_or_open_request_form(): void
    {
        $inspector = $this->inspectorIn('Bandung');

        $this->actingAs($inspector)->get(route('inspection-requests.create'))->assertForbidden();
        $this->actingAs($inspector)->post(route('inspection-requests.store'), [
            'car_id' => Car::factory()->create()->id,
            'city' => 'Bandung',
            'address' => 'Jl. A',
            'scheduled_date' => now()->addDay()->toDateString(),
        ])->assertForbidden();

        $this->assertSame(0, InspectionRequest::count());
    }

    public function test_guest_is_redirected_to_login_for_request_pages(): void
    {
        $this->get(route('inspection-requests.index'))->assertRedirect(route('login'));
        $this->get(route('inspection-requests.create'))->assertRedirect(route('login'));
    }

    public function test_request_validation_rejects_missing_city_and_past_date(): void
    {
        $buyer = User::factory()->buyer()->create();

        $this->actingAs($buyer)->from(route('inspection-requests.create'))
            ->post(route('inspection-requests.store'), [
                'car_id' => Car::factory()->create()->id,
                'city' => '',
                'address' => '',
                'scheduled_date' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect(route('inspection-requests.create'))
            ->assertSessionHasErrors(['city', 'address', 'scheduled_date']);

        $this->assertSame(0, InspectionRequest::count());
    }

    public function test_cannot_open_two_active_requests_for_the_same_car(): void
    {
        $buyer = User::factory()->buyer()->create();
        $car = Car::factory()->create();
        $payload = [
            'car_id' => $car->id,
            'city' => 'Bandung',
            'address' => 'Jl. A',
            'scheduled_date' => now()->addDay()->toDateString(),
        ];

        $this->actingAs($buyer)->post(route('inspection-requests.store'), $payload);
        $this->actingAs($buyer)->post(route('inspection-requests.store'), $payload)->assertSessionHasErrors('car_id');

        $this->assertSame(1, InspectionRequest::count());
    }

    /* ---------------------------------------------------------------- *
     |  Pencocokan kota & penerimaan tugas
     * ---------------------------------------------------------------- */

    public function test_inspector_only_sees_open_requests_in_their_own_city(): void
    {
        $bandung = $this->newRequest(['city' => 'Bandung', 'address' => 'Alamat Bandung Unik']);
        $this->newRequest(['city' => 'Surabaya', 'address' => 'Alamat Surabaya Unik']);

        // Huruf besar/kecil & spasi berlebih tidak boleh menggagalkan pencocokan.
        $inspector = $this->inspectorIn(' bandung ');

        $this->actingAs($inspector)->get(route('inspection-requests.index'))
            ->assertOk()
            ->assertSee('Alamat Bandung Unik')
            ->assertDontSee('Alamat Surabaya Unik')
            ->assertSee(route('inspection-requests.accept', $bandung), false);
    }

    public function test_inspector_without_city_sees_no_tasks_and_a_warning(): void
    {
        $this->newRequest(['address' => 'Alamat Rahasia Bandung']);
        $inspector = $this->inspectorIn(null);

        $this->actingAs($inspector)->get(route('inspection-requests.index'))
            ->assertOk()
            ->assertDontSee('Alamat Rahasia Bandung')
            ->assertSee('Wilayah kerja Anda belum diatur');
    }

    public function test_inspector_in_same_city_can_accept_and_is_assigned(): void
    {
        $request = $this->newRequest();
        $inspector = $this->inspectorIn('Bandung');

        $this->actingAs($inspector)->post(route('inspection-requests.accept', $request))
            ->assertRedirect(route('inspection-requests.show', $request));

        $request->refresh();
        $this->assertSame(InspectionRequest::STATUS_ACCEPTED, $request->status);
        $this->assertSame($inspector->id, $request->inspector_id);
        $this->assertNotNull($request->accepted_at);
    }

    public function test_inspector_in_another_city_cannot_accept(): void
    {
        $request = $this->newRequest(['city' => 'Bandung']);
        $outsider = $this->inspectorIn('Surabaya');

        $this->actingAs($outsider)->post(route('inspection-requests.accept', $request))->assertForbidden();

        $this->assertNull($request->fresh()->inspector_id);
        $this->assertSame(InspectionRequest::STATUS_PENDING, $request->fresh()->status);
    }

    public function test_task_cannot_be_taken_by_two_inspectors(): void
    {
        $request = $this->newRequest();
        $first = $this->inspectorIn('Bandung');
        $second = $this->inspectorIn('Bandung');

        $this->actingAs($first)->post(route('inspection-requests.accept', $request));
        $this->actingAs($second)->post(route('inspection-requests.accept', $request))
            ->assertRedirect(route('inspection-requests.index'))
            ->assertSessionHas('error');

        $this->assertSame($first->id, $request->fresh()->inspector_id);
    }

    public function test_buyer_cannot_accept_tasks(): void
    {
        $request = $this->newRequest();
        $buyer = User::factory()->buyer()->create(['city' => 'Bandung']);

        $this->actingAs($buyer)->post(route('inspection-requests.accept', $request))->assertRedirect(route('dashboard'));

        $this->assertNull($request->fresh()->inspector_id);
    }

    /* ---------------------------------------------------------------- *
     |  Kerahasiaan & akses detail
     * ---------------------------------------------------------------- */

    public function test_access_code_is_visible_to_requester_but_never_to_inspector(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $requester = User::factory()->buyer()->create();
        $request = $this->acceptedBy($inspector, ['requester' => $requester, 'access_code' => '987654']);

        $this->actingAs($requester)->get(route('inspection-requests.show', $request))
            ->assertOk()->assertSee('987654');

        $this->actingAs($inspector)->get(route('inspection-requests.show', $request))
            ->assertOk()->assertDontSee('987654')->assertSee('Verifikasi Kode');
    }

    public function test_unrelated_user_cannot_view_request(): void
    {
        $request = $this->newRequest();
        $stranger = User::factory()->buyer()->create();

        $this->actingAs($stranger)->get(route('inspection-requests.show', $request))->assertForbidden();
    }

    public function test_inspector_in_other_city_cannot_view_open_request(): void
    {
        $request = $this->newRequest(['city' => 'Bandung']);

        $this->actingAs($this->inspectorIn('Surabaya'))->get(route('inspection-requests.show', $request))->assertForbidden();
    }

    /* ---------------------------------------------------------------- *
     |  Verifikasi kode akses
     * ---------------------------------------------------------------- */

    public function test_correct_code_opens_the_inspection_session(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $request = $this->acceptedBy($inspector, ['access_code' => '246810']);

        $this->actingAs($inspector)->post(route('inspection-requests.verify', $request), ['access_code' => '246810'])
            ->assertRedirect(route('inspections.create', ['inspection_request' => $request->id]));

        $request->refresh();
        $this->assertSame(InspectionRequest::STATUS_IN_PROGRESS, $request->status);
        $this->assertNotNull($request->verified_at);
    }

    public function test_wrong_code_is_rejected_counted_and_finally_locked(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $request = $this->acceptedBy($inspector, ['access_code' => '246810']);

        for ($i = 1; $i <= InspectionRequest::MAX_FAILED_ATTEMPTS; $i++) {
            $this->actingAs($inspector)->post(route('inspection-requests.verify', $request), ['access_code' => '000000'])
                ->assertSessionHasErrors('access_code');
        }

        $request->refresh();
        $this->assertSame(InspectionRequest::MAX_FAILED_ATTEMPTS, $request->failed_attempts);
        $this->assertTrue($request->isCodeLocked());

        // Setelah terkunci, kode yang benar pun ditolak sampai customer membuat kode baru.
        $this->actingAs($inspector)->post(route('inspection-requests.verify', $request), ['access_code' => '246810'])
            ->assertSessionHas('error');
        $this->assertSame(InspectionRequest::STATUS_ACCEPTED, $request->fresh()->status);
    }

    public function test_code_must_be_six_digits(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $request = $this->acceptedBy($inspector);

        $this->actingAs($inspector)->post(route('inspection-requests.verify', $request), ['access_code' => '12ab'])
            ->assertSessionHasErrors('access_code');
        $this->assertSame(0, $request->fresh()->failed_attempts);
    }

    public function test_only_the_assigned_inspector_can_verify_code(): void
    {
        $assigned = $this->inspectorIn('Bandung');
        $other = $this->inspectorIn('Bandung');
        $request = $this->acceptedBy($assigned, ['access_code' => '246810']);

        $this->actingAs($other)->post(route('inspection-requests.verify', $request), ['access_code' => '246810'])->assertForbidden();

        $this->assertSame(InspectionRequest::STATUS_ACCEPTED, $request->fresh()->status);
    }

    public function test_requester_can_regenerate_code_and_unlock(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $requester = User::factory()->buyer()->create();
        $request = $this->acceptedBy($inspector, [
            'requester' => $requester,
            'access_code' => '111111',
            'failed_attempts' => InspectionRequest::MAX_FAILED_ATTEMPTS,
        ]);

        $this->actingAs($requester)->post(route('inspection-requests.regenerate-code', $request))->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(0, $request->failed_attempts);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $request->access_code);
    }

    public function test_inspector_cannot_regenerate_or_cancel_request(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $request = $this->acceptedBy($inspector);

        $this->actingAs($inspector)->post(route('inspection-requests.regenerate-code', $request))->assertForbidden();
        $this->actingAs($inspector)->post(route('inspection-requests.cancel', $request))->assertForbidden();
    }

    public function test_requester_can_cancel_before_inspection_starts_but_not_after(): void
    {
        $requester = User::factory()->buyer()->create();
        $pending = $this->newRequest(['requester' => $requester]);

        $this->actingAs($requester)->post(route('inspection-requests.cancel', $pending))
            ->assertRedirect(route('inspection-requests.index'));
        $this->assertSame(InspectionRequest::STATUS_CANCELLED, $pending->fresh()->status);

        $running = $this->verifiedFor($this->inspectorIn('Bandung'), ['requester' => $requester]);
        $this->actingAs($requester)->post(route('inspection-requests.cancel', $running))->assertSessionHas('error');
        $this->assertSame(InspectionRequest::STATUS_IN_PROGRESS, $running->fresh()->status);
    }

    /* ---------------------------------------------------------------- *
     |  Inspektur hanya boleh menginspeksi mobil yang ditugaskan
     * ---------------------------------------------------------------- */

    public function test_inspection_form_requires_a_verified_assignment(): void
    {
        $inspector = $this->inspectorIn('Bandung');

        $this->actingAs($inspector)->get(route('inspections.create'))
            ->assertRedirect(route('inspection-requests.index'));

        // Tugas sudah diterima tetapi kode belum diverifikasi -> tetap ditolak.
        $accepted = $this->acceptedBy($inspector);
        $this->actingAs($inspector)->get(route('inspections.create', ['inspection_request' => $accepted->id]))
            ->assertRedirect(route('inspection-requests.index'));
    }

    public function test_inspection_form_is_locked_to_the_assigned_car(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $assignment = $this->verifiedFor($inspector);
        $otherCar = Car::factory()->create(['brand' => 'MerekLain', 'model' => 'ModelLain']);

        $this->actingAs($inspector)->get(route('inspections.create', ['inspection_request' => $assignment->id]))
            ->assertOk()
            ->assertSee($assignment->car->brand)
            ->assertDontSee($otherCar->brand);
    }

    public function test_inspection_cannot_be_stored_without_assignment(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $car = Car::factory()->create();

        $this->actingAs($inspector)->post(route('inspections.store'), [
            'car_id' => $car->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ])->assertSessionHasErrors('inspection_request_id');

        $this->assertSame(0, Inspection::count());
    }

    public function test_inspector_cannot_use_another_inspectors_assignment(): void
    {
        $owner = $this->inspectorIn('Bandung');
        $intruder = $this->inspectorIn('Bandung');
        $assignment = $this->verifiedFor($owner);

        $this->actingAs($intruder)->post(route('inspections.store'), [
            'inspection_request_id' => $assignment->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ])->assertForbidden();

        $this->assertSame(0, Inspection::count());
    }

    public function test_unverified_assignment_cannot_be_used_to_store_inspection(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $accepted = $this->acceptedBy($inspector);

        $this->actingAs($inspector)->post(route('inspections.store'), [
            'inspection_request_id' => $accepted->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ])->assertForbidden();

        $this->assertSame(0, Inspection::count());
    }

    public function test_storing_inspection_uses_assigned_car_completes_request_and_blocks_reuse(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $assignment = $this->verifiedFor($inspector);
        $otherCar = Car::factory()->create();

        // Meski form dimanipulasi dengan car_id mobil lain, mobil tetap mengikuti penugasan.
        $response = $this->actingAs($inspector)->post(route('inspections.store'), [
            'inspection_request_id' => $assignment->id,
            'car_id' => $otherCar->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ]);

        $inspection = Inspection::firstOrFail();
        $response->assertRedirect(route('inspections.show', $inspection));

        $this->assertSame($assignment->car_id, $inspection->car_id);
        $this->assertSame($inspector->id, $inspection->inspector_id);

        $assignment->refresh();
        $this->assertSame(InspectionRequest::STATUS_COMPLETED, $assignment->status);
        $this->assertSame($inspection->id, $assignment->inspection_id);

        // Satu penugasan hanya untuk satu inspeksi.
        $this->actingAs($inspector)->post(route('inspections.store'), [
            'inspection_request_id' => $assignment->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ])->assertForbidden();
        $this->assertSame(1, Inspection::count());
    }

    public function test_revising_an_inspection_cannot_swap_the_car(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $assignment = $this->verifiedFor($inspector);

        $this->actingAs($inspector)->post(route('inspections.store'), [
            'inspection_request_id' => $assignment->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ]);
        $inspection = Inspection::firstOrFail();
        $originalCarId = $inspection->car_id;
        $otherCar = Car::factory()->create();

        $this->actingAs($inspector)->put(route('inspections.update', $inspection), [
            'car_id' => $otherCar->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ])->assertRedirect(route('inspections.show', $inspection));

        $this->assertSame($originalCarId, $inspection->fresh()->car_id);
    }

    public function test_requester_sees_report_link_after_inspection_is_done(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        $requester = User::factory()->buyer()->create();
        $assignment = $this->verifiedFor($inspector, ['requester' => $requester]);

        $this->actingAs($inspector)->post(route('inspections.store'), [
            'inspection_request_id' => $assignment->id,
            'inspection_date' => now()->toDateString(),
            'items' => $this->itemsPayload(),
        ]);
        $inspection = Inspection::firstOrFail();

        $this->actingAs($requester)->get(route('inspection-requests.index'))
            ->assertOk()
            ->assertSee(route('inspections.show', $inspection), false);
    }

    /* ---------------------------------------------------------------- *
     |  Kota pada akun & perintah admin
     * ---------------------------------------------------------------- */

    public function test_registration_stores_city(): void
    {
        $this->post(route('register.submit'), [
            'name' => 'Pembeli Kota',
            'email' => 'kota@carcheck.id',
            'city' => ' Malang ',
            'role' => 'Calon Pembeli',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'kota@carcheck.id', 'city' => 'Malang']);
    }

    public function test_make_inspector_command_can_set_city(): void
    {
        User::factory()->buyer()->create(['email' => 'calon@carcheck.id']);

        $this->artisan('carcheck:make-inspector', ['email' => 'calon@carcheck.id', '--city' => 'Medan'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'calon@carcheck.id',
            'role' => 'Inspektur Independen',
            'city' => 'Medan',
        ]);
    }

    public function test_seeded_demo_flow_works_end_to_end(): void
    {
        $this->seed();

        $deni = User::where('email', 'mechanic@carcheck.id')->firstOrFail();   // Bandung
        $budi = User::where('email', 'inspector@carcheck.id')->firstOrFail();  // Jakarta
        $bandungRequest = InspectionRequest::where('city', 'Bandung')->firstOrFail();

        $this->actingAs($budi)->get(route('inspection-requests.index'))->assertDontSee('Jl. Braga No. 12');
        $this->actingAs($deni)->get(route('inspection-requests.index'))->assertSee('Jl. Braga No. 12');

        $this->actingAs($deni)->post(route('inspection-requests.accept', $bandungRequest));
        $this->actingAs($deni)->post(route('inspection-requests.verify', $bandungRequest), ['access_code' => '482916'])
            ->assertRedirect(route('inspections.create', ['inspection_request' => $bandungRequest->id]));
    }

    public function test_index_redirects_gracefully_when_inspection_requests_table_is_missing(): void
    {
        $inspector = $this->inspectorIn('Bandung');
        Schema::dropIfExists('inspection_requests');

        $this->actingAs($inspector)
            ->get(route('inspection-requests.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }
}
