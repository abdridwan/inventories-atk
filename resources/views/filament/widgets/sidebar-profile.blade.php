@if ($user = filament()->auth()->user())
    @php
        $name = trim((string) $user->name);
        $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // Ambil inisial dari 2 kata pertama, atau 2 huruf pertama bila nama hanya 1 kata.
        $initials = count($parts) >= 2
            ? mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1))
            : mb_strtoupper(mb_substr($name !== '' ? $name : 'U', 0, 2));

        $isAdmin = method_exists($user, 'isAdmin') && $user->isAdmin();
        $roleLabel = $user->role instanceof \App\Enums\UserRole
            ? $user->role->getLabel()
            : ($isAdmin ? 'Admin' : 'Pegawai');
        $tooltipLabel = "{$name} · {$roleLabel}";
        $logoutUrl = filament()->getLogoutUrl();

        $avatarClasses = $isAdmin
            ? 'bg-cyan-600 text-white ring-2 ring-white dark:bg-cyan-500 dark:text-gray-950 dark:ring-gray-900'
            : 'bg-gray-300 text-gray-800 ring-2 ring-white dark:bg-white/15 dark:text-white dark:ring-gray-900';
    @endphp

    <div
        x-data
        x-bind:class="$store.sidebar.isOpen ? 'px-4 pb-4 pt-1' : 'px-2 pb-4 pt-1'"
        class="mt-auto shrink-0 transition-[padding] duration-280 ease-[cubic-bezier(0.22,1,0.36,1)]"
    >
        <div aria-hidden="true" class="mx-1 mb-3 h-px bg-gray-200/75 dark:bg-white/10"></div>

        {{-- Mode Sidebar Terbuka: Kapsul Profil (Avatar + Nama/Role + Ikon Logout) --}}
        <div
            x-show="$store.sidebar.isOpen"
            x-transition:enter="fi-transition-enter"
            x-transition:enter-start="fi-transition-enter-start"
            x-transition:enter-end="fi-transition-enter-end"
            class="flex items-center gap-3 rounded-full bg-gray-100 p-1.5 pe-2.5 ring-1 ring-gray-950/5 transition-colors duration-200 dark:bg-white/8 dark:ring-white/10"
        >
            <div class="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold tracking-wide {{ $avatarClasses }}">
                {{ $initials }}
            </div>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold leading-tight text-gray-950 dark:text-white">
                    {{ $name }}
                </p>
                <p class="mt-0.5 truncate text-[11px] font-medium leading-tight text-gray-500 dark:text-gray-400">
                    {{ $roleLabel }}
                </p>
            </div>

            <form method="post" action="{{ $logoutUrl }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    aria-label="Keluar"
                    x-tooltip="{ content: 'Keluar', theme: $store.theme }"
                    class="flex size-8 cursor-pointer items-center justify-center rounded-full text-gray-600 outline-hidden transition-colors duration-150 hover:bg-rose-500/10 hover:text-rose-600 focus-visible:ring-2 focus-visible:ring-rose-500/40 dark:text-gray-300 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
                >
                    <x-filament::icon icon="heroicon-m-arrow-left-end-on-rectangle" class="size-4" />
                </button>
            </form>
        </div>

        {{-- Mode Sidebar Collapsed: Ikon Logout di Atas, Avatar di Bawah --}}
        <div
            x-cloak
            x-show="! $store.sidebar.isOpen"
            class="flex flex-col items-center gap-2.5"
        >
            <form method="post" action="{{ $logoutUrl }}">
                @csrf
                <button
                    type="submit"
                    aria-label="Keluar"
                    x-data="filamentSidebarTooltip"
                    x-tooltip="getTooltip({ content: 'Keluar', allowHTML: false })"
                    class="flex size-8 cursor-pointer items-center justify-center rounded-full text-gray-600 outline-hidden transition-colors duration-150 hover:bg-rose-500/10 hover:text-rose-600 focus-visible:ring-2 focus-visible:ring-rose-500/40 dark:text-gray-300 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
                >
                    <x-filament::icon icon="heroicon-m-arrow-left-end-on-rectangle" class="size-4" />
                </button>
            </form>

            <div
                x-data="filamentSidebarTooltip"
                x-tooltip="getTooltip({ content: @js($tooltipLabel), allowHTML: false })"
                aria-label="{{ $tooltipLabel }}"
                class="flex size-9 shrink-0 cursor-default items-center justify-center rounded-full text-xs font-bold tracking-wide {{ $avatarClasses }}"
            >
                {{ $initials }}
            </div>
        </div>
    </div>
@endif
