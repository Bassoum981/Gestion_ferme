<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Theme;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Utilisateur de l'application (admin, ouvrier ou vendeur).
 *
 * Rôles et permissions : spatie/laravel-permission, matrice dans App\Enums\Role.
 *
 * @property Theme $theme Préférence d'affichage clair / sombre
 */
#[Fillable(['name', 'email', 'password', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsBusinessActivity, Notifiable;

    /**
     * Valeurs par défaut côté PHP, alignées sur la migration, pour qu'un
     * utilisateur fraîchement instancié ait un thème avant même d'être relu en base.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'theme' => 'system',
    ];

    /**
     * Le thème est une préférence d'affichage sans valeur d'audit : un changement
     * de thème seul ne crée pas d'entrée dans le journal.
     *
     * @return list<string>
     */
    protected function activityLogExcept(): array
    {
        return ['theme'];
    }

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
            'theme' => Theme::class,
        ];
    }
}
