<?php

namespace App\Livewire\Forms\Incubation;

use App\Enums\BatchPurpose;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Étape d'une incubation, un seul formulaire court pour le terrain :
 * - candling : date du mirage + œufs fertiles (saisie ou correction) ;
 * - hatch : date + éclos + bâtiment et destination du lot créé ;
 * - hatch_fix : correction du nombre d'éclos seul ;
 * - fail : motif de l'échec.
 */
class IncubationStepForm extends Form
{
    public string $date = '';

    public int|string|null $count = null;

    public int|string|null $building_id = null;

    public string $purpose = 'laying';

    public string $reason = '';

    /** Étape en cours. Non public : fixée par le composant avant validation. */
    protected string $step = 'candling';

    public function forStep(string $step): static
    {
        $this->step = $step;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $date = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
        $count = ['required', 'integer', 'min:0', 'max:1000000'];

        return match ($this->step) {
            'candling' => ['date' => $date, 'count' => $count],
            'hatch' => [
                'date' => $date,
                'count' => $count,
                'building_id' => ['required', 'integer', Rule::exists('buildings', 'id')->whereNull('deleted_at')],
                'purpose' => ['required', Rule::enum(BatchPurpose::class)],
            ],
            'hatch_fix' => ['count' => ['required', 'integer', 'min:1', 'max:1000000']],
            default => ['reason' => ['required', 'string', 'max:255']],
        };
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'date' => 'date',
            'count' => 'nombre',
            'building_id' => 'bâtiment',
            'purpose' => 'destination',
            'reason' => 'motif',
        ];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }

    /**
     * @return array{hatch_date: CarbonImmutable, hatched_count: int, building_id: int, purpose: BatchPurpose}
     */
    public function toHatchData(): array
    {
        return [
            'hatch_date' => $this->parsedDate(),
            'hatched_count' => (int) $this->count,
            'building_id' => (int) $this->building_id,
            'purpose' => BatchPurpose::from($this->purpose),
        ];
    }
}
