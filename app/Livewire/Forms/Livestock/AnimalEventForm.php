<?php

namespace App\Livewire\Forms\Livestock;

use App\Enums\AnimalEventType;
use App\Enums\Sex;
use App\Models\AnimalEvent;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * Saisie terrain d'un événement, un formulaire court par geste :
 * weighing (pesée), care (vaccination / traitement), note, exit (mort / abattage),
 * transfer, birth (fiche du petit), edit (correction : date, poids, détails).
 */
class AnimalEventForm extends Form
{
    public const KINDS = ['weighing', 'care', 'note', 'exit', 'transfer', 'birth', 'edit'];

    public string $date = '';

    public string $type = '';

    public int|float|string|null $value = null;

    public string $details = '';

    public int|string|null $to_herd_id = null;

    public string $tag_number = '';

    public string $name = '';

    public string $sex = 'female';

    public string $breed = '';

    public int|string|null $father_id = null;

    /** Geste en cours. Non public : fixé par le composant avant validation. */
    protected string $kind = 'weighing';

    /** Pour une correction : la pesée exige un poids. */
    protected bool $editingWeighing = false;

    public function forKind(string $kind, bool $editingWeighing = false): static
    {
        $this->kind = $kind;
        $this->editingWeighing = $editingWeighing;

        return $this;
    }

    public function fillFrom(AnimalEvent $event): void
    {
        $this->date = $event->date->toDateString();
        $this->type = $event->type->value;
        $this->value = $event->value;
        $this->details = $event->details ?? '';
    }

    /**
     * Type implicite du geste (ceux qui n'offrent pas de choix).
     */
    public function defaultType(string $kind): string
    {
        return match ($kind) {
            'care' => AnimalEventType::Vaccination->value,
            'exit' => AnimalEventType::Death->value,
            'weighing', 'note', 'transfer', 'birth' => $kind,
            default => '',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $date = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
        $weight = ['required', 'numeric', 'min:0.1', 'max:5000'];
        $text = ['nullable', 'string', 'max:1000'];
        $requiredText = ['required', 'string', 'max:1000'];

        return match ($this->kind) {
            'weighing' => ['date' => $date, 'value' => $weight, 'details' => $text],
            'care' => ['date' => $date, 'type' => ['required', Rule::in([AnimalEventType::Vaccination->value, AnimalEventType::Treatment->value])], 'details' => $requiredText],
            'note' => ['date' => $date, 'details' => $requiredText],
            'exit' => ['date' => $date, 'type' => ['required', Rule::in([AnimalEventType::Death->value, AnimalEventType::Slaughter->value])], 'details' => $text],
            'transfer' => ['date' => $date, 'to_herd_id' => ['required', 'integer'], 'details' => $text],
            'birth' => [
                'date' => $date,
                'tag_number' => ['required', 'string', 'max:30', 'regex:/^[\pL\pN][\pL\pN \-\/.]*$/u'],
                'name' => ['nullable', 'string', 'max:100'],
                'sex' => ['required', Rule::enum(Sex::class)],
                'breed' => ['nullable', 'string', 'max:100'],
                'father_id' => ['nullable', 'integer'],
                'details' => $text,
            ],
            default => ['date' => $date, 'value' => $this->editingWeighing ? $weight : ['nullable'], 'details' => $text],
        };
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'date' => 'date',
            'type' => 'type',
            'value' => 'poids',
            'details' => 'détail',
            'to_herd_id' => 'cheptel d\'arrivée',
            'tag_number' => 'n° de boucle',
            'name' => 'nom',
            'sex' => 'sexe',
            'breed' => 'race',
            'father_id' => 'père',
        ];
    }

    public function parsedDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->date) ?: CarbonImmutable::today();
    }

    public function weight(): ?float
    {
        return $this->value === null || $this->value === '' ? null : (float) $this->value;
    }

    /**
     * @return array{type: AnimalEventType, date: CarbonImmutable, value: ?float, details: ?string}
     */
    public function toEventData(): array
    {
        return [
            'type' => AnimalEventType::from($this->type),
            'date' => $this->parsedDate(),
            'value' => $this->weight(),
            'details' => $this->details,
        ];
    }

    /**
     * @return array{date: CarbonImmutable, tag_number: string, name: ?string, sex: Sex, breed: ?string, father_id: ?int, details: ?string}
     */
    public function toBirthData(): array
    {
        return [
            'date' => $this->parsedDate(),
            'tag_number' => $this->tag_number,
            'name' => $this->name,
            'sex' => Sex::from($this->sex),
            'breed' => $this->breed,
            'father_id' => $this->father_id === null || $this->father_id === '' ? null : (int) $this->father_id,
            'details' => $this->details,
        ];
    }

    /**
     * @return array{date: CarbonImmutable, value: ?float, details: ?string}
     */
    public function toCorrectionData(): array
    {
        return ['date' => $this->parsedDate(), 'value' => $this->weight(), 'details' => $this->details];
    }
}
