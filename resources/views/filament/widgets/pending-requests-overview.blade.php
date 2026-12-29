<x-filament-widgets::widget class="h-full">
    <div class="flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
            <div class="flex items-center gap-2.5">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                    Permintaan Menunggu Persetujuan
                </h2>
                <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 tabular-nums dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-400/25">
                    {{ number_format($totalPending, 0, ',', '.') }}
                </span>
            </div>

            <a
                href="{{ $viewAllUrl }}"
                class="inline-flex items-center gap-1 text-xs font-semibold text-cyan-600 transition-colors hover:text-cyan-700 dark:text-cyan-400 dark:hover:text-cyan-300"
            >
                <span>Lihat Semua</span>
                <x-filament::icon icon="heroicon-m-arrow-right" class="size-3.5" />
            </a>
        </div>

        @if (empty($rows))
            <div class="flex flex-1 flex-col items-center justify-center border-t border-gray-100 px-6 py-10 text-center dark:border-white/5">
                <div class="flex size-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <x-filament::icon icon="heroicon-o-check-circle" class="size-5" />
                </div>
                <p class="mt-2.5 text-sm font-medium text-gray-900 dark:text-white">
                    Semua permintaan sudah tertinjau
                </p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Tidak ada pengajuan ATK yang menunggu persetujuan saat ini.
                </p>
            </div>
        @else
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50/90 text-xs font-semibold text-gray-500 dark:border-white/5 dark:bg-white/3 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3 text-start">Pengaju</th>
                            <th class="px-4 py-3 text-start">Barang Diminta</th>
                            <th class="px-4 py-3 text-start">Tgl Kebutuhan</th>
                            <th class="px-4 py-3 text-start">Keperluan</th>
                            <th class="px-6 py-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($rows as $row)
                            <tr class="transition-colors hover:bg-gray-50/80 dark:hover:bg-white/2">
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-cyan-600/10 text-[11px] font-bold text-cyan-700 ring-1 ring-inset ring-cyan-600/20 dark:bg-cyan-500/15 dark:text-cyan-300 dark:ring-cyan-400/25">
                                            {{ $row['requester_initials'] }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $row['requester_name'] }}
                                            </p>
                                            <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                                {{ $row['code'] }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-55 truncate font-medium text-gray-700 dark:text-gray-200">
                                        {{ $row['items_summary'] }}
                                    </p>
                                    @if ($row['extra_items_count'] > 0)
                                        <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                            +{{ $row['extra_items_count'] }} barang lainnya
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <p class="text-sm text-gray-700 dark:text-gray-200">
                                        {{ $row['requested_date'] }}
                                    </p>
                                    @if ($row['is_scheduled'])
                                        <span class="mt-0.5 inline-flex items-center rounded-md bg-cyan-50 px-1.5 py-0.5 text-[10px] font-semibold text-cyan-700 dark:bg-cyan-500/15 dark:text-cyan-300">
                                            Terjadwal
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="max-w-45 truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ $row['keperluan'] }}
                                    </p>
                                </td>
                                <td class="px-6 py-3.5 text-end whitespace-nowrap">
                                    <a
                                        href="{{ $row['review_url'] }}"
                                        class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition-colors hover:bg-cyan-50 hover:text-cyan-700 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-cyan-500/15 dark:hover:text-cyan-300"
                                    >
                                        <span>Tinjau</span>
                                        <x-filament::icon icon="heroicon-m-chevron-right" class="size-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
