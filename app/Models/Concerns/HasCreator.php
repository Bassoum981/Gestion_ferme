<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Renseigne automatiquement `created_by` avec l'utilisateur connecté à la création.
 *
 * Pourquoi un trait plutôt qu'un champ de formulaire : `created_by` ne doit jamais
 * venir du client (CLAUDE.md, section 8). Il reste nul pour les seeders et commandes
 * lancés sans utilisateur.
 *
 * @property int|null $created_by
 * @property-read User|null $creator
 */
trait HasCreator
{
    protected static function bootHasCreator(): void
    {
        static::creating(function (self $model): void {
            if ($model->created_by === null && Auth::check()) {
                $model->created_by = Auth::id();
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
