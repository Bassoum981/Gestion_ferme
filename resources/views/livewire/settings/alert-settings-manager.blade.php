<x-settings.layout title="Alertes" description="Réglages des alertes du tableau de bord.">
    <form wire:submit="save" class="max-w-xl space-y-5 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
        <div>
            <x-input-label for="laying_drop_threshold" value="Chute de ponte signalée au-delà de (%)" />
            <x-text-input wire:model="layingDropThreshold" id="laying_drop_threshold" type="number" inputmode="numeric" min="1" max="90" step="1" class="mt-1 block w-32" required />
            <x-input-error :messages="$errors->get('layingDropThreshold')" class="mt-2" />
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                Un lot est signalé quand son taux de ponte du dernier jour collecté est inférieur de plus de ce pourcentage
                à sa moyenne des 7 jours précédents. Par défaut : 15 %.
            </p>
        </div>
        <div class="flex justify-end">
            <x-primary-button>Enregistrer</x-primary-button>
        </div>
    </form>
</x-settings.layout>
