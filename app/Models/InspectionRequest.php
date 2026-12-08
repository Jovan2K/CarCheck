<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'car_id',
    'requester_id',
    'inspector_id',
    'inspection_id',
    'city',
    'address',
    'scheduled_date',
    'notes',
    'status',
    'access_code',
    'failed_attempts',
    'accepted_at',
    'verified_at',
])]
class InspectionRequest extends Model
{
    public const STATUS_PENDING = 'Pending';

    public const STATUS_ACCEPTED = 'Accepted';

    public const STATUS_IN_PROGRESS = 'In Progress';

    public const STATUS_COMPLETED = 'Completed';

    public const STATUS_CANCELLED = 'Cancelled';

    /** Batas salah input kode akses sebelum kode dikunci. */
    public const MAX_FAILED_ATTEMPTS = 5;

    /** Saran kota agar penulisan konsisten saat mencocokkan customer dengan inspektur. */
    public const CITY_SUGGESTIONS = [
        'Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi', 'Bandung', 'Semarang', 'Yogyakarta',
        'Surakarta', 'Surabaya', 'Malang', 'Denpasar', 'Medan', 'Palembang', 'Pekanbaru', 'Batam',
        'Balikpapan', 'Banjarmasin', 'Pontianak', 'Makassar', 'Manado',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'accepted_at' => 'datetime',
            'verified_at' => 'datetime',
            'failed_attempts' => 'integer',
        ];
    }

    /**
     * Buat kode akses 6 digit acak (boleh diawali angka 0).
     */
    public static function generateAccessCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Normalisasi kota untuk pencocokan (tanpa beda huruf besar/kecil & spasi berlebih).
     */
    public static function normalizeCity(?string $city): string
    {
        return mb_strtolower(trim((string) $city));
    }

    /**
     * Mobil yang akan diinspeksi.
     *
     * @return BelongsTo<Car, $this>
     */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    /**
     * Customer / showroom yang mengajukan permintaan.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * Inspektur yang menerima tugas.
     *
     * @return BelongsTo<User, $this>
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    /**
     * Laporan inspeksi hasil dari permintaan ini.
     *
     * @return BelongsTo<Inspection, $this>
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    /**
     * Permintaan yang masih menunggu inspektur di kota tertentu.
     *
     * @param  Builder<InspectionRequest>  $query
     * @return Builder<InspectionRequest>
     */
    public function scopeOpenInCity(Builder $query, ?string $city): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereNull('inspector_id')
            ->whereRaw('LOWER(TRIM(city)) = ?', [self::normalizeCity($city)]);
    }

    /**
     * Permintaan yang masih berjalan (belum selesai / dibatalkan).
     *
     * @param  Builder<InspectionRequest>  $query
     * @return Builder<InspectionRequest>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_ACCEPTED, self::STATUS_IN_PROGRESS]);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /**
     * Kode akses terkunci setelah terlalu banyak salah input.
     */
    public function isCodeLocked(): bool
    {
        return $this->failed_attempts >= self::MAX_FAILED_ATTEMPTS;
    }

    /**
     * Sesi sudah dibuka dengan kode akses dan inspeksi belum dibuat.
     */
    public function isReadyForInspection(): bool
    {
        return $this->isInProgress() && $this->verified_at !== null && $this->inspection_id === null;
    }

    /**
     * Customer masih boleh membatalkan selama inspeksi belum dimulai.
     */
    public function canBeCancelled(): bool
    {
        return $this->isPending() || $this->isAccepted();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Inspektur',
            self::STATUS_ACCEPTED => 'Inspektur Ditugaskan',
            self::STATUS_IN_PROGRESS => 'Inspeksi Berlangsung',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }
}
