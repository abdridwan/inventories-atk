<x-filament-widgets::widget>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            @php
                $sparkline = is_array($card['sparkline'])
                    ? $card['sparkline']
                    : ['line' => (string) $card['sparkline'], 'area' => '', 'end_x' => 92, 'end_y' => 31];
                $gradientId = 'kpi-spark-'.$loop->index;
            @endphp
            <a
                href="{{ $card['url'] }}"
                class="group block rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-950/5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm hover:ring-cyan-500/35 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-cyan-400/35"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl shadow-xs {{ $card['tile'] }}">
                        <x-filament::icon :icon="$card['icon']" class="size-5" />
                    </div>

                    <x-filament::icon
                        icon="heroicon-m-arrow-up-right"
                        class="size-4 shrink-0 text-gray-300 transition-all duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-cyan-600 dark:text-gray-600 dark:group-hover:text-cyan-400"
                    />
                </div>

                <p class="mt-3.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ $card['label'] }}
                </p>

                <div class="mt-1.5 flex items-end justify-between gap-3">
                    <p class="text-2xl font-bold leading-none tracking-tight text-gray-950 tabular-nums dark:text-white">
                        {{ $card['value'] }}
                    </p>

                    <svg
                        viewBox="0 0 96 36"
                        width="88"
                        height="34"
                        class="h-8.5 w-22 shrink-0 overflow-visible opacity-90 transition-opacity duration-200 group-hover:opacity-100"
                        aria-hidden="true"
                    >
                        <defs>
                            <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="{{ $card['stroke'] }}" stop-opacity="0.16" />
                                <stop offset="100%" stop-color="{{ $card['stroke'] }}" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        @if ($sparkline['area'] !== '')
                            <path d="{{ $sparkline['area'] }}" fill="url(#{{ $gradientId }})" />
                        @endif
                        <path
                            d="{{ $sparkline['line'] }}"
                            fill="none"
                            stroke="{{ $card['stroke'] }}"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <circle
                            cx="{{ $sparkline['end_x'] }}"
                            cy="{{ $sparkline['end_y'] }}"
                            r="2.5"
                            fill="{{ $card['stroke'] }}"
                        />
                    </svg>
                </div>

                @if (filled($card['subtitle'] ?? null))
                    <p class="mt-2.5 truncate text-[11px] font-medium text-gray-400 dark:text-gray-500">
                        {{ $card['subtitle'] }}
                    </p>
                @endif
            </a>
        @endforeach
    </div>
</x-filament-widgets::widget>
