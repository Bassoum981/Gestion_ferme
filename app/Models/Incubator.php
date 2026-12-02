<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\IncubatorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Couveuse.
 *
 * @property int $id
 * @property string $name
 * @property int $capacity_eggs
 */
class Incubator extends Model
{
    /** @use HasFactory<IncubatorFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'capacity_eggs',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity_eggs' => 'integer',
        ];
    }
}
