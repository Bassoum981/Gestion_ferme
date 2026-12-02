<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use App\Models\Concerns\LogsBusinessActivity;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fournisseur.
 *
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $notes
 */
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasCreator, HasFactory, LogsBusinessActivity, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'phone',
        'notes',
    ];
}
