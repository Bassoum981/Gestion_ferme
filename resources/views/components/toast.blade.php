{{--
    Notifications éphémères. Depuis un composant Livewire :
    $this->dispatch('notify', message: 'Espèce enregistrée.');            // succès
    $this->dispatch('notify', message: '…', type: 'error');               // erreur (rouge = alerte)
    Après une redirection : session()->flash('notify', 'Lot créé.');
--}}
<div
    x-data="{ toasts: [] }"
    @if (session('notify'))
        x-init="$nextTick(() => $dispatch('notify', { message: @js(session('notify')) }))"
    @endif
    x-on:notify.window="
        const toast = { id: Date.now() + Math.random(), message: $event.detail.message, type: $event.detail.type ?? 'success' };
        toasts.push(toast);
        setTimeout(() => toasts = toasts.filter(t => t.id !== toast.id), 4000);
    "
    class="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition.opacity
            :class="toast.type === 'error'
                ? 'border-accent-300 bg-accent-50 text-accent-800 dark:border-accent-800 dark:bg-accent-950 dark:text-accent-200'
                : 'border-forest-200 bg-white text-gray-900 dark:border-forest-800 dark:bg-gray-900 dark:text-gray-100'"
            class="pointer-events-auto w-full max-w-sm rounded-lg border px-4 py-3 text-sm shadow-lg"
            x-text="toast.message"
        ></div>
    </template>
</div>
