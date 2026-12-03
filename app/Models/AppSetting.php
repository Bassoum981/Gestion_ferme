<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Réglage de l'application (clé → valeur). Journalisé : un seuil d'alerte modifié se retrouve.
 *
 * @property int $id
 * @property string $key
 * @property string $value
 */
class AppSetting extends Model
{
    use HasCreator, LogsBusinessActivity;

    /** @var list<string> */
    protected $fillable = [
        'key',
        'value',
    ];
}
