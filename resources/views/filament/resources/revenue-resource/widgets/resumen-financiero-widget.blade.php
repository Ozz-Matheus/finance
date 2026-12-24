<x-filament-widgets::widget class="grid gap-6">
    <x-filament::section :heading="$month">
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($balances as $balance)
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        {{ $balance['remaining'] >= 0 ? 'Te quedan' : 'Te pasaste' }} {{ $balance['label'] }}
                    </p>
                    <p @class([
                        'text-3xl font-semibold tracking-tight',
                        'text-gray-950 dark:text-white' => $balance['remaining'] >= 0,
                        'text-danger-600 dark:text-danger-400' => $balance['remaining'] < 0,
                    ])>${{ number_format(abs($balance['remaining']), 2) }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Gastado ${{ number_format($balance['spent'], 2) }} de ${{ number_format($balance['income'], 2) }}
                    </p>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    @if ($categories->isNotEmpty())
        <x-filament::section heading="Gastos del mes por categoría">
            <x-category-spending :categories="$categories" />
        </x-filament::section>
    @endif

    @if ($extras->isNotEmpty())
        <x-filament::section heading="Gastos extra por categoría" description="No cuentan para el presupuesto mensual.">
            <x-category-spending :categories="$extras" />
        </x-filament::section>
    @endif
</x-filament-widgets::widget>
