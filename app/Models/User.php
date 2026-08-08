<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * (bool) explícito -- is_admin puede llegar NULL en el objeto en memoria
     * aunque la columna sea NOT NULL DEFAULT 0 en la BD (verificado: 0 filas
     * NULL reales, tanto en la BD del proyecto como en :memory: de los
     * tests). Pasa cuando un User se crea con User::create()/factory()->create()
     * SIN pasar is_admin explícito: Eloquent no vuelve a leer de la BD el
     * valor que SQLite le aplicó por default, así que el atributo queda sin
     * setear en esa instancia puntual -- accederlo devuelve null (magia de
     * Eloquent para atributos ausentes), no el 0 real que sí tiene la fila.
     * `: bool` de la firma no tolera ese null (TypeError). (bool) normaliza
     * cualquier "sin setear" a false -- niega acceso en vez de tronar, nunca
     * lo concede de más.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->latest();
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->where('es_favorita', true)->first()
            ?? $this->addresses()->first();
    }

    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_completed_at !== null;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar',
        'phone',
        'phone_country_code',
        'birth_date',
        'onboarding_completed_at',
        'wants_promotions',
        'doc_type',
        'doc_number',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'birth_date' => 'date',
            'onboarding_completed_at' => 'datetime',
            'is_admin' => 'boolean',
            'wants_promotions' => 'boolean',
        ];
    }
}
