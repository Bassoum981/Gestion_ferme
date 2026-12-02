{{-- Liste déroulante, même style que x-text-input. --}}
@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-gold-500 dark:focus:border-gold-400 focus:ring-gold-500 dark:focus:ring-gold-400 rounded-md shadow-sm']) }}>
    {{ $slot }}
</select>
