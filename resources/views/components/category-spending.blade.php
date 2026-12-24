@props(['categories'])

{{-- Tarjetas de gasto por categoría. Los colores usan las variables del panel, sin compilar CSS. --}}
<div {{ $attributes->class(['grid grid-cols-1 gap-4 md:grid-cols-3']) }}>
    @foreach ($categories as $category)
        @php
            $hasBudget = $category['budget'] > 0;
            $difference = $category['budget'] - $category['spent'];
            $isOver = $hasBudget && $difference < 0;
            $width = $hasBudget ? min(100, $category['spent'] / $category['budget'] * 100) : 0;
        @endphp
        <div class="rounded-xl p-4 ring-1 ring-gray-950/5 dark:ring-white/10">
            <div class="flex justify-between gap-4 text-sm">
                <span class="font-medium text-gray-950 dark:text-white">{{ $category['name'] }}</span>
                <span class="font-medium text-gray-950 dark:text-white">${{ number_format($category['spent'], 2) }}</span>
            </div>

            @if ($hasBudget)
                <div class="mt-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-white/10" style="height: 0.5rem" aria-hidden="true">
                    <div class="rounded-full" style="height: 100%; width: {{ round($width, 1) }}%; background-color: rgb(var({{ $isOver ? '--danger-600' : '--primary-600' }}))"></div>
                </div>
                <div class="mt-2 flex flex-wrap justify-between gap-x-4 text-sm text-gray-500 dark:text-gray-400">
                    <span class="whitespace-nowrap">de ${{ number_format($category['budget'], 2) }}</span>
                    @if ($isOver)
                        <span class="whitespace-nowrap text-danger-600 dark:text-danger-400">${{ number_format(-$difference, 2) }} de más</span>
                    @else
                        <span class="whitespace-nowrap">Quedan ${{ number_format($difference, 2) }}</span>
                    @endif
                </div>
            @endif
        </div>
    @endforeach
</div>
