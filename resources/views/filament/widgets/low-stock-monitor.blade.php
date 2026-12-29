@php
    $toneStyles = [
        'danger' => [
            'dot' => 'bg-rose-500',
            'text' => 'text-rose-600 dark:text-rose-400',
            'avatar' => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-400/25',
        ],
        'warning' => [
            'dot' => 'bg-amber-500',
            'text' => 'text-amber-600 dark:text-amber-400',
            'avatar' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-400/25',
        ],
        'success' => [
            'dot' => 'bg-emerald-500',
            'text' => 'text-emerald-600 dark:text-emerald-400',
            'avatar' => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20 dark:bg-cyan-500/15 dark:text-cyan-300 dark:ring-cyan-400/25',
        ],
    ];
@endphp

<x-filament-widgets::widget class="h-full">
    <div class="flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex items-center justify-between gap-3 px-6 py-4">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                {{ $heading }}
            </h2>

            <a
                href="{{ $actionUrl }}"
                class="inline-flex items-center gap-1 text-xs font-semibold text-cyan-600 transition-colors hover:text-cyan-700 dark:text-cyan-400 dark:hover:text-cyan-300"
            >
                <span>{{ $actionLabel }}</span>
                <x-filament::icon icon="heroicon-m-arrow-right" class="size-3.5" />
            </a>
        </div>

        <div class="flex items-center justify-between border-y border-gray-100 bg-gray-50/90 px-6 py-2.5 text-xs font-semibold text-gray-500 dark:border-white/5 dark:bg-white/3 dark:text-gray-400">
            <span>Nama Barang</span>
            <span>Status</span>
        </div>

        @if (empty($items))
            <div class="flex flex-1 items-center justify-center px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                {{ $emptyMessage }}
            </div>
        @else
            <ul class="flex-1 divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($items as $item)
                    @php
                        $style = $toneStyles[$item['status_tone']] ?? $toneStyles['success'];
                    @endphp
                    <li>
                        <a
                            href="{{ $item['url'] ?? $actionUrl }}"
                            class="group flex items-center justify-between gap-3 px-6 py-3.5 transition-colors hover:bg-gray-50/80 dark:hover:bg-white/3"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex size-9 shrink-0 items-center justify-center rounded-full text-[11px] font-bold ring-1 ring-inset {{ $style['avatar'] }}">
                                    {{ $item['initials'] }}
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900 transition-colors group-hover:text-cyan-700 dark:text-white dark:group-hover:text-cyan-300">
                                        {{ $item['name'] }}
                                    </p>
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ $item['subtitle'] }}
                                    </p>
                                </div>
                            </div>

                            <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold {{ $style['text'] }}">
                                <span aria-hidden="true" class="size-1.5 rounded-full {{ $style['dot'] }}"></span>
                                {{ $item['status_label'] }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
