<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Items\ItemResource;
use App\Filament\Widgets\Concerns\BuildsDashboardSeries;
use App\Models\Item;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class LowStockMonitorWidget extends Widget
{
    use BuildsDashboardSeries;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 4,
    ];

    protected string $view = 'filament.widgets.low-stock-monitor';

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $items = Item::query()
            ->with('master_item')
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(function (Item $item): array {
                $name = trim((string) ($item->master_item?->name ?? "Item #{$item->id}"));
                $type = trim((string) ($item->master_item?->type ?? ''));
                $unit = trim((string) ($item->master_item?->unit ?? 'unit'));
                $stock = (int) $item->stock;

                [$statusLabel, $statusTone] = match (true) {
                    $stock === 0 => ['Habis', 'danger'],
                    $stock <= 5 => ['Menipis', 'warning'],
                    default => ['Tersedia', 'success'],
                };

                return [
                    'initials' => $this->makeInitials($name),
                    'name' => $name,
                    'subtitle' => trim(($type !== '' ? "{$type} · " : '')."Stok: {$stock} {$unit}"),
                    'status_label' => $statusLabel,
                    'status_tone' => $statusTone,
                    'url' => ItemResource::getUrl('index', ['search' => $name]),
                ];
            })
            ->all();

        return [
            'heading' => 'Pantauan Stok Kritis',
            'actionLabel' => 'Kelola',
            'actionUrl' => ItemResource::getUrl('index', [
                'filters' => [
                    'stock_status' => ['value' => 'low'],
                ],
            ]),
            'emptyMessage' => 'Belum ada data barang terdaftar.',
            'items' => $items,
        ];
    }
}
