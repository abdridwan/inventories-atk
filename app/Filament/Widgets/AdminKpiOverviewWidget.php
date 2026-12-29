<?php

namespace App\Filament\Widgets;

use App\Enums\LogCategory;
use App\Enums\RequestStatus;
use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\LogRequests\LogRequestResource;
use App\Filament\Resources\RequestItems\RequestItemResource;
use App\Filament\Widgets\Concerns\BuildsDashboardSeries;
use App\Models\Item;
use App\Models\LogRequest;
use App\Models\RequestItem;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class AdminKpiOverviewWidget extends Widget
{
    use BuildsDashboardSeries;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.kpi-overview';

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
        $today = today();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $buckets = $this->buildDateBuckets('7d');

        // Agregasi status permintaan pending dalam 1 query.
        $pendingStats = RequestItem::query()
            ->where('status', RequestStatus::Pending)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) AS today_count', [$today->toDateString()])
            ->selectRaw('SUM(CASE WHEN DATE(requested_date) > ? THEN 1 ELSE 0 END) AS scheduled_count', [$today->toDateString()])
            ->first();

        $pendingTotal = (int) ($pendingStats?->total ?? 0);
        $todayCount = (int) ($pendingStats?->today_count ?? 0);
        $scheduledCount = (int) ($pendingStats?->scheduled_count ?? 0);

        // Agregasi stok kritis (habis & menipis <= 5) dalam 1 query.
        $stockStats = Item::query()
            ->selectRaw('SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) AS out_of_stock')
            ->selectRaw('SUM(CASE WHEN stock BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS low_stock')
            ->first();

        $outOfStock = (int) ($stockStats?->out_of_stock ?? 0);
        $lowStock = (int) ($stockStats?->low_stock ?? 0);
        $criticalCount = $outOfStock + $lowStock;

        // Agregasi mutasi stok bulan berjalan (total qty & jumlah transaksi).
        $monthlyMutations = LogRequest::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->whereIn('category', [LogCategory::Masuk->value, LogCategory::Keluar->value])
            ->selectRaw('category, SUM(qty) AS total_qty, COUNT(*) AS tx_count')
            ->groupBy('category')
            ->get()
            ->keyBy(fn (LogRequest $row): string => $row->category instanceof LogCategory ? $row->category->value : (string) $row->category);

        $masukQty = (int) ($monthlyMutations->get(LogCategory::Masuk->value)?->total_qty ?? 0);
        $masukTx = (int) ($monthlyMutations->get(LogCategory::Masuk->value)?->tx_count ?? 0);
        $keluarQty = (int) ($monthlyMutations->get(LogCategory::Keluar->value)?->total_qty ?? 0);
        $keluarTx = (int) ($monthlyMutations->get(LogCategory::Keluar->value)?->tx_count ?? 0);

        // Tren 7 hari terakhir untuk sparkline kartu permintaan.
        $requestDailyRows = RequestItem::query()
            ->whereBetween('created_at', [$buckets['start'], $buckets['end']])
            ->selectRaw('DATE_FORMAT(created_at, ?) AS bucket, COUNT(*) AS total', [$buckets['sql_format']])
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $requestSeries = array_map(
            static fn (string $key): int => (int) ($requestDailyRows[$key] ?? 0),
            $buckets['keys'],
        );

        // Tren 7 hari terakhir untuk sparkline kartu stok masuk & keluar.
        $logDailyRows = LogRequest::query()
            ->whereBetween('created_at', [$buckets['start'], $buckets['end']])
            ->whereIn('category', [LogCategory::Masuk->value, LogCategory::Keluar->value])
            ->selectRaw('DATE_FORMAT(created_at, ?) AS bucket, category, SUM(qty) AS total_qty', [$buckets['sql_format']])
            ->groupBy('bucket', 'category')
            ->get();

        $masukMap = [];
        $keluarMap = [];

        foreach ($logDailyRows as $row) {
            $categoryValue = $row->category instanceof LogCategory ? $row->category->value : (string) $row->category;
            $bucketKey = (string) $row->getAttribute('bucket');

            if ($categoryValue === LogCategory::Masuk->value) {
                $masukMap[$bucketKey] = (int) $row->getAttribute('total_qty');
            } elseif ($categoryValue === LogCategory::Keluar->value) {
                $keluarMap[$bucketKey] = (int) $row->getAttribute('total_qty');
            }
        }

        $masukSeries = array_map(static fn (string $key): int => $masukMap[$key] ?? 0, $buckets['keys']);
        $keluarSeries = array_map(static fn (string $key): int => $keluarMap[$key] ?? 0, $buckets['keys']);

        return [
            'cards' => [
                [
                    'label' => 'Permintaan Pending',
                    'value' => number_format($pendingTotal, 0, ',', '.'),
                    'subtitle' => "{$scheduledCount} terjadwal · {$todayCount} hari ini",
                    'icon' => 'heroicon-o-clock',
                    'tile' => 'bg-rose-500 text-white',
                    'stroke' => '#e11d48',
                    'sparkline' => $this->buildSparklineData($requestSeries),
                    'url' => RequestItemResource::getUrl('index', [
                        'filters' => [
                            'status' => ['value' => RequestStatus::Pending->value],
                        ],
                    ]),
                ],
                [
                    'label' => 'Stok Kritis',
                    'value' => number_format($criticalCount, 0, ',', '.'),
                    'subtitle' => "{$outOfStock} habis · {$lowStock} menipis",
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'tile' => 'bg-amber-500 text-white',
                    'stroke' => '#d97706',
                    'sparkline' => $this->buildSparklineData($keluarSeries),
                    'url' => ItemResource::getUrl('index', [
                        'filters' => [
                            'stock_status' => ['value' => 'low'],
                        ],
                    ]),
                ],
                [
                    'label' => 'Stok Masuk (Bulan Ini)',
                    'value' => number_format($masukQty, 0, ',', '.'),
                    'subtitle' => "{$masukTx} transaksi bulan ini",
                    'icon' => 'heroicon-o-arrow-down-tray',
                    'tile' => 'bg-teal-500 text-white',
                    'stroke' => '#0d9488',
                    'sparkline' => $this->buildSparklineData($masukSeries),
                    'url' => LogRequestResource::getUrl('index'),
                ],
                [
                    'label' => 'Stok Keluar (Bulan Ini)',
                    'value' => number_format($keluarQty, 0, ',', '.'),
                    'subtitle' => "{$keluarTx} transaksi bulan ini",
                    'icon' => 'heroicon-o-arrow-up-tray',
                    'tile' => 'bg-cyan-600 text-white',
                    'stroke' => '#0891b2',
                    'sparkline' => $this->buildSparklineData($keluarSeries),
                    'url' => LogRequestResource::getUrl('index'),
                ],
            ],
        ];
    }
}
