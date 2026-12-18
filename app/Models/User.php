<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte de connexion : administrateur de la plateforme ou couple.
 * Le rôle n'est volontairement pas « fillable » : il est toujours
 * attribué explicitement par le code (seeder, espace admin).
 */
#[Fillable(['name', 'email', 'password', 'phone'])]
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
            'role' => UserRole::class,
        ];
    }

    /**
     * Le mariage géré par ce compte (uniquement pour le rôle couple) : le
     * premier créé, quand le couple en a plusieurs.
     */
    public function wedding(): HasOne
    {
        return $this->hasOne(Wedding::class)->oldestOfMany();
    }

    /**
     * Tous les événements de ce couple sur OuiDay : le mariage, et une
     * réception envoyée à part par exemple.
     */
    public function weddings(): HasMany
    {
        return $this->hasMany(Wedding::class)->orderBy('id');
    }

    /**
     * Les mariages gérés par ce compte organisateur.
     */
    public function organizedWeddings(): HasMany
    {
        return $this->hasMany(Wedding::class, 'organizer_id');
    }

    public function isOrganizer(): bool
    {
        return $this->role === UserRole::Organisateur;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCouple(): bool
    {
        return $this->role === UserRole::Couple;
    }

    /**
     * Normalise le téléphone au format +228... à l'enregistrement.
     */
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => PhoneNumber::normalize($value),
        );
    }
}
