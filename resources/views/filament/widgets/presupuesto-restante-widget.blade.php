<x-filament-widgets::widget>
    <x-filament::section heading="Gastos del mes por categoría">
        @if ($categories->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no hay gastos este mes.</p>
        @else
            <x-category-spending :categories="$categories" />
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
