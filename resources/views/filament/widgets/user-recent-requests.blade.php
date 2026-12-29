@php
    $statusBadgeClasses = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-400/25',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-400/25',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-400/25',
    ];
@endphp

<x-filament-widgets::widget class="h-full">
    <div class="flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                Permintaan Terakhir Saya
            </h2>

            <div class="flex items-center gap-3">
                <a
                    href="{{ $viewAllUrl }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-gray-500 transition-colors hover:text-cyan-600 dark:text-gray-400 dark:hover:text-cyan-400"
                >
                    <span>Lihat Semua</span>
                    <x-filament::icon icon="heroicon-m-arrow-right" class="size-3.5" />
                </a>

                <a
                    href="{{ $createUrl }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-cyan-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-cyan-700 dark:bg-cyan-500 dark:text-gray-950 dark:hover:bg-cyan-400"
                >
                    <x-filament::icon icon="heroicon-m-plus" class="size-3.5" />
                    <span>Ajukan Permintaan</span>
                </a>
            </div>
        </div>

        @if (empty($rows))
            <div class="flex flex-1 flex-col items-center justify-center border-t border-gray-100 px-6 py-10 text-center dark:border-white/5">
                <div class="flex size-10 items-center justify-center rounded-full bg-cyan-50 text-cyan-600 dark:bg-cyan-500/15 dark:text-cyan-400">
                    <x-filament::icon icon="heroicon-o-clipboard-document-list" class="size-5" />
                </div>
                <p class="mt-2.5 text-sm font-medium text-gray-900 dark:text-white">
                    Belum ada pengajuan ATK
                </p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Klik tombol Ajukan Permintaan untuk membuat pengajuan pertama Anda.
                </p>
            </div>
        @else
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/90 text-xs font-semibold text-gray-500 dark:border-white/5 dark:bg-white/3 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3 text-start">Kode</th>
                            <th class="px-4 py-3 text-start">Barang Diminta</th>
                            <th class="px-4 py-3 text-start">Tgl Kebutuhan</th>
                            <th class="px-6 py-3 text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($rows as $row)
                            <tr class="transition-colors hover:bg-gray-50/80 dark:hover:bg-white/2">
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <a
                                        href="{{ $row['detail_url'] ?? $viewAllUrl }}"
                                        class="font-semibold text-gray-900 transition-colors hover:text-cyan-600 dark:text-white dark:hover:text-cyan-400"
                                    >
                                        {{ $row['code'] }}
                                    </a>
                                    <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                        {{ $row['created_at'] }}
                                    </p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-65 truncate font-medium text-gray-700 dark:text-gray-200">
                                        {{ $row['items_summary'] }}
                                    </p>
                                    @if ($row['extra_items_count'] > 0)
                                        <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                            +{{ $row['extra_items_count'] }} barang lainnya
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-sm text-gray-600 whitespace-nowrap dark:text-gray-300">
                                    {{ $row['requested_date'] }}
                                </td>
                                <td class="px-6 py-3.5 text-end whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $statusBadgeClasses[$row['status_value']] ?? $statusBadgeClasses['pending'] }}">
                                        {{ $row['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
