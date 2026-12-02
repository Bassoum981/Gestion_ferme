<?php

namespace App\Livewire\Incubation;

use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Incubation\IncubationStepForm;
use App\Models\Building;
use App\Models\Incubation;
use App\Repositories\Contracts\BuildingRepositoryInterface;
use App\Repositories\Contracts\IncubationRepositoryInterface;
use App\Services\IncubationService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Fiche d'une incubation : mirage, éclosion (création du lot), échec, corrections.
 *
 * Sécurité : l'identifiant et l'étape en cours sont #[Locked] ; chaque action relit
 * l'incubation et appelle $this->authorize() avec l'autorisation propre à l'étape.
 *
 * @property-read Incubation $incubation
 * @property-read Collection<int, Building> $buildings
 */
#[Layout('layouts.app')]
class IncubationShow extends Component
{
    private const STEPS = ['candling', 'hatch', 'hatch_fix', 'fail'];

    #[Locked]
    public int $incubationId;

    public IncubationStepForm $step;

    /** Étape en cours : candling, hatch, hatch_fix ou fail. */
    #[Locked]
    public string $stepKind = 'candling';

    /** Correction (true) ou première saisie du mirage. */
    #[Locked]
    public bool $correcting = false;

    public bool $showForm = false;

    public function mount(int $incubation, IncubationRepositoryInterface $incubations): void
    {
        $model = $incubations->findOrFail($incubation);
        $this->authorize('view', $model);

        $this->incubationId = $model->id;
    }

    #[Computed]
    public function incubation(): Incubation
    {
        return app(IncubationRepositoryInterface::class)->findOrFail($this->incubationId);
    }

    /**
     * @return Collection<int, Building>
     */
    #[Computed]
    public function buildings(): Collection
    {
        return app(BuildingRepositoryInterface::class)->all();
    }

    /**
     * Ouvre une étape. $correct : correction du mirage déjà saisi.
     */
    public function open(string $kind, bool $correct = false): void
    {
        abort_unless(in_array($kind, self::STEPS, true), 404);
        $correct = $correct && $kind === 'candling';
        $this->authorizeStep($kind, $correct);

        $incubation = $this->incubation;
        $this->step->reset();
        $this->resetValidation();
        $this->step->date = CarbonImmutable::today()->toDateString();

        if ($correct) {
            $this->step->date = $incubation->candling_date?->toDateString() ?? $this->step->date;
            $this->step->count = $incubation->fertile_count;
        } elseif ($kind === 'hatch_fix') {
            $this->step->count = $incubation->hatched_count;
        } elseif ($kind === 'hatch') {
            $this->step->count = $incubation->hatchableCount();
            $this->step->building_id = $this->buildings->first()?->id;
        }

        $this->stepKind = $kind;
        $this->correcting = $correct;
        $this->showForm = true;
    }

    public function save(IncubationService $service): void
    {
        $this->authorizeStep($this->stepKind, $this->correcting);

        $this->step->forStep($this->stepKind)->validate();
        $incubation = $this->incubation;
        $batch = null;

        try {
            match (true) {
                $this->stepKind === 'candling' && $this->correcting => $service->updateCandling($incubation, $this->step->parsedDate(), (int) $this->step->count),
                $this->stepKind === 'candling' => $service->recordCandling($incubation, $this->step->parsedDate(), (int) $this->step->count),
                $this->stepKind === 'hatch' => $batch = $service->recordHatch($incubation, $this->step->toHatchData()),
                $this->stepKind === 'hatch_fix' => $service->updateHatch($incubation, (int) $this->step->count),
                default => $service->fail($incubation, $this->step->reason),
            };
        } catch (BusinessRuleException $exception) {
            $this->addError($this->stepKind === 'fail' ? 'step.reason' : 'step.count', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        unset($this->incubation);
        $this->dispatch('notify', message: match (true) {
            $this->stepKind === 'candling' => $this->correcting ? 'Mirage corrigé.' : 'Mirage enregistré.',
            $this->stepKind === 'hatch' && $batch !== null => "Éclosion enregistrée : lot {$batch->code} créé.",
            $this->stepKind === 'hatch' => 'Aucun poussin éclos : incubation en échec.',
            $this->stepKind === 'hatch_fix' => 'Nombre d\'éclos corrigé (effectif initial du lot aligné).',
            default => 'Échec enregistré.',
        });
    }

    public function render(): View
    {
        return view('livewire.incubation.incubation-show')
            ->title('Incubation du '.$this->incubation->set_date->format('d/m/Y'));
    }

    /**
     * Chaque étape a son autorisation : saisie (record), corrections (auteur du jour ou admin).
     */
    private function authorizeStep(string $kind, bool $correcting): void
    {
        $incubation = $this->incubation;

        match (true) {
            $kind === 'candling' && $correcting => $this->authorize('updateCandling', $incubation),
            $kind === 'hatch_fix' => $this->authorize('updateHatch', $incubation),
            default => $this->authorize('record', $incubation),
        };
    }
}
