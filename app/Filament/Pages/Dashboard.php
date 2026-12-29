<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard';

    public function getSubheading(): string|Htmlable|null
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isAdmin()
            ? 'Ringkasan inventaris ATK, permintaan barang, dan mutasi stok terkini.'
            : 'Ringkasan status pengajuan ATK dan ketersediaan barang.';
    }

    /**
     * Gunakan grid 12 kolom di desktop agar grafik (6:6) dan daftar bawah (8:4) presisi.
     *
     * @return int | array<string, ?int>
     */
    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'lg' => 12,
        ];
    }
}
