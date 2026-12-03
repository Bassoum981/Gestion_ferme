<?php

namespace App\Livewire\Livestock;

use App\Enums\AnimalEventType;
use App\Enums\Sex;
use App\Exceptions\Domain\BusinessRuleException;
use App\Livewire\Forms\Livestock\AnimalEventForm;
use App\Livewire\Forms\Livestock\AnimalForm;
use App\Models\Animal;
use App\Models\AnimalEvent;
use App\Models\Herd;
use App\Repositories\Contracts\AnimalRepositoryInterface;
use App\Repositories\Contracts\HerdRepositoryInterface;
use App\Services\AnimalService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Fiche d'un animal : généalogie, pesées et GMQ, événements (saisie terrain, correction,
 * annulation), modification et archivage de la fiche (admin).
 *
 * Sécurité : identifiant, geste et événement en cours sont #[Locked] ; chaque action relit
 * les données et appelle $this->authorize() ; un événement d'un autre animal renvoie 404.
 * Le prix d'achat n'est affiché et modifiable qu'avec finance.view.
 *
 * @property-read Animal $animal
 * @property-read Collection<int, AnimalEvent> $events
 * @property-read Collection<int, Animal> $offspring
 * @property-read Collection<int, Herd> $transferHerds
 * @property-read Collection<int, Animal> $mothers
 * @property-read Collection<int, Animal> $fathers
 */
#[Layout('layouts.app')]
class AnimalShow extends Component
{
    #[Locked]
    public int $animalId;

    public AnimalEventForm $event;

    public AnimalForm $form;

    /** Geste en cours (AnimalEventForm::KINDS). */
    #[Locked]
    public string $eventKind = 'weighing';

    #[Locked]
    public ?int $editingEventId = null;

    public bool $showEventForm = false;

    public bool $showAnimalForm = false;

    public function mount(int $animal, AnimalRepositoryInterface $animals): void
    {
        $model = $animals->findOrFail($animal);
        $this->authorize('view', $model);

        $this->animalId = $model->id;
    }

    #[Computed]
    public function animal(): Animal
    {
        return app(AnimalRepositoryInterface::class)->findOrFail($this->animalId);
    }

    /**
     * @return Collection<int, AnimalEvent>
     */
    #[Computed]
    public function events(): Collection
    {
        return app(AnimalRepositoryInterface::class)->events($this->animal);
    }

    /**
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function offspring(): Collection
    {
        return app(AnimalRepositoryInterface::class)->offspring($this->animal);
    }

    /**
     * @return Collection<int, Herd>
     */
    #[Computed]
    public function transferHerds(): Collection
    {
        return app(HerdRepositoryInterface::class)->forSpecies($this->animal->species_id)
            ->reject(fn (Herd $herd): bool => $herd->id === $this->animal->herd_id)
            ->values();
    }

    /**
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function mothers(): Collection
    {
        return app(AnimalRepositoryInterface::class)->breeders($this->animal->species_id, Sex::Female, $this->animalId);
    }

    /**
     * @return Collection<int, Animal>
     */
    #[Computed]
    public function fathers(): Collection
    {
        return app(AnimalRepositoryInterface::class)->breeders($this->animal->species_id, Sex::Male, $this->animalId);
    }

    // --- Événements --------------------------------------------------------------------

    public function newEvent(string $kind): void
    {
        abort_unless(in_array($kind, AnimalEventForm::KINDS, true) && $kind !== 'edit', 404);
        $this->authorize('record', $this->animal);

        $this->event->reset();
        $this->resetValidation();
        $this->event->date = today()->toDateString();
        $this->event->type = $this->event->defaultType($kind);
        $this->event->breed = $this->animal->breed ?? '';
        $this->event->to_herd_id = $this->transferHerds->first()?->id;
        $this->eventKind = $kind;
        $this->editingEventId = null;
        $this->showEventForm = true;
    }

    public function editEvent(int $id): void
    {
        $event = $this->findEvent($id);
        $this->authorize('update', $event);

        $this->event->reset();
        $this->resetValidation();
        $this->event->fillFrom($event);
        $this->eventKind = 'edit';
        $this->editingEventId = $event->id;
        $this->showEventForm = true;
    }

    public function saveEvent(AnimalService $service): void
    {
        $existing = $this->editingEventId !== null ? $this->findEvent($this->editingEventId) : null;
        $existing ? $this->authorize('update', $existing) : $this->authorize('record', $this->animal);

        // Le type des gestes sans choix est fixé côté serveur, jamais repris du client.
        if (in_array($this->eventKind, ['weighing', 'note'], true)) {
            $this->event->type = $this->eventKind;
        }

        $this->event->forKind($this->eventKind, $existing?->type === AnimalEventType::Weighing)->validate();

        try {
            $message = match (true) {
                $existing !== null => $this->correct($service, $existing),
                $this->eventKind === 'birth' => 'Naissance enregistrée : '.$service->recordBirth($this->animal, $this->event->toBirthData())->tag_number.' créé.',
                $this->eventKind === 'transfer' => $this->transferTo($service),
                default => 'Événement « '.$service->recordEvent($this->animal, $this->event->toEventData())->type->label().' » enregistré.',
            };
        } catch (BusinessRuleException $exception) {
            $this->addError('event.base', $exception->getMessage());

            return;
        }

        $this->showEventForm = false;
        $this->refreshData();
        $this->dispatch('notify', message: $message);
    }

    public function deleteEvent(int $id, AnimalService $service): void
    {
        $event = $this->findEvent($id);
        $this->authorize('delete', $event);

        try {
            $service->deleteEvent($event);
            $this->refreshData();
            $this->dispatch('notify', message: 'Événement annulé.');
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');
        }
    }

    // --- Fiche (admin) -----------------------------------------------------------------

    public function editAnimal(): void
    {
        $this->authorize('update', $this->animal);

        $this->resetValidation();
        $this->form->reset();
        $this->form->fillFrom($this->animal);
        if (! auth()->user()?->can('viewPurchasePrice', $this->animal)) {
            $this->form->purchase_price = null;
        }
        $this->showAnimalForm = true;
    }

    public function saveAnimal(AnimalService $service): void
    {
        $animal = $this->animal;
        $this->authorize('update', $animal);

        $this->form->creating(false)->validate();
        $data = $this->form->toData();

        // Sans finance.view, le prix d'achat n'est ni affiché ni modifiable : on garde l'existant.
        if (! auth()->user()?->can('viewPurchasePrice', $animal)) {
            $data['purchase_price'] = $animal->purchase_price;
        }

        try {
            $service->update($animal, $data);
        } catch (BusinessRuleException $exception) {
            $this->addError('form.tag_number', $exception->getMessage());

            return;
        }

        $this->showAnimalForm = false;
        $this->refreshData();
        $this->dispatch('notify', message: 'Fiche modifiée.');
    }

    public function archiveAnimal(AnimalService $service): void
    {
        $animal = $this->animal;
        $this->authorize('delete', $animal);

        try {
            $service->archive($animal);
        } catch (BusinessRuleException $exception) {
            $this->dispatch('notify', message: $exception->getMessage(), type: 'error');

            return;
        }

        session()->flash('notify', "Fiche {$animal->tag_number} archivée.");
        $this->redirectRoute('livestock.animals.index', navigate: true);
    }

    public function render(): View
    {
        // Courbe de poids : pesées dans l'ordre chronologique (les événements sont du plus récent au plus ancien).
        $weighings = $this->events
            ->filter(fn (AnimalEvent $event): bool => $event->type === AnimalEventType::Weighing && $event->value !== null)
            ->reverse()
            ->values();

        return view('livewire.livestock.animal-show', [
            'dailyGain' => app(AnimalService::class)->averageDailyGain($this->events),
            'lastWeighing' => $this->events->firstWhere('type', AnimalEventType::Weighing),
            'weightChart' => $weighings->count() < 2 ? null : [
                'type' => 'line',
                'format' => 'kg',
                'colors' => ['forest'],
                'categories' => $weighings->map(fn (AnimalEvent $event): string => $event->date->format('d/m/Y'))->all(),
                'series' => [['name' => 'Poids', 'data' => $weighings->map(fn (AnimalEvent $event): float => (float) $event->value)->all()]],
            ],
        ])->title('Animal '.$this->animal->tag_number);
    }

    private function correct(AnimalService $service, AnimalEvent $event): string
    {
        $service->updateEvent($event, $this->event->toCorrectionData());

        return 'Événement corrigé.';
    }

    private function transferTo(AnimalService $service): string
    {
        $event = $service->transfer($this->animal, (int) $this->event->to_herd_id, $this->event->parsedDate(), $this->event->details);

        return 'Transfert vers '.$event->toHerd?->name.' enregistré.';
    }

    /**
     * Événement de l'animal courant uniquement : un identifiant d'un autre animal renvoie 404.
     */
    private function findEvent(int $id): AnimalEvent
    {
        $event = app(AnimalRepositoryInterface::class)->findEventOrFail($id);
        abort_unless($event->animal_id === $this->animalId, 404);

        return $event;
    }

    private function refreshData(): void
    {
        unset($this->animal, $this->events, $this->offspring, $this->transferHerds);
    }
}
