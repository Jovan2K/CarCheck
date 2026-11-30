<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * One user can register many cars (1:N).
     *
     * @return HasMany<Car, $this>
     */
    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }

    /**
     * One user (inspector) can conduct many inspections (1:N).
     *
     * @return HasMany<Inspection, $this>
     */
    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class, 'inspector_id');
    }

    /**
     * Check if user is an Independent Inspector.
     */
    public function isInspector(): bool
    {
        return $this->role === 'Inspektur Independen';
    }

    /**
     * Check if user is an End Buyer.
     */
    public function isBuyer(): bool
    {
        return $this->role === 'Calon Pembeli';
    }

    /**
     * Check if user is a Showroom / Dealer.
     */
    public function isDealer(): bool
    {
        return $this->role === 'Showroom / Dealer';
    }

        /**
     * Hanya pemilik (yang mendaftarkan) mobil yang boleh mengedit / menghapus mobil tersebut.
     */
    public function canManageCar(Car $car): bool
    {
        return $this->id === $car->user_id;
    }

    /**
     * Hanya inspektur yang membuat inspeksi yang boleh merevisi / menghapus inspeksi tersebut.
     */
    public function canManageInspection(Inspection $inspection): bool
    {
        return $this->isInspector() && $this->id === $inspection->inspector_id;
    }
}
