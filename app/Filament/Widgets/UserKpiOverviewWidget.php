<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\RequestItems\RequestItemResource;
use App\Filament\Widgets\Concerns\BuildsDashboardSeries;
use App\Models\Item;
use App\Models\RequestItem;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class UserKpiOverviewWidget extends Widget
{
    use BuildsDashboardSeries;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.kpi-overview';

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isUser() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = Auth::id();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $buckets = $this->buildDateBuckets('7d');

        // Hitung seluruh metrik pengajuan milik pegawai yang sedang login.
        $pendingCount = RequestItem::query()
            ->where('user_id', $userId)
            ->where('status', RequestStatus::Pending)
            ->count();

        $monthlyStatusCounts = RequestItem::query()
            ->where('user_id', $userId)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->whereIn('status', [RequestStatus::Approved->value, RequestStatus::Rejected->value])
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $approvedCount = (int) ($monthlyStatusCounts[RequestStatus::Approved->value] ?? 0);
        $rejectedCount = (int) ($monthlyStatusCounts[RequestStatus::Rejected->value] ?? 0);

        $itemStats = Item::query()
            ->selectRaw('COUNT(*) AS total_items')
            ->selectRaw('SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) AS available_items')
            ->first();

        $totalItems = (int) ($itemStats?->total_items ?? 0);
        $availableItems = (int) ($itemStats?->available_items ?? 0);

        $dailyRows = RequestItem::query()
            ->where('user_id', $userId)
            ->whereBetween('created_at', [$buckets['start'], $buckets['end']])
            ->selectRaw('DATE_FORMAT(created_at, ?) AS bucket, status, COUNT(*) AS total', [$buckets['sql_format']])
            ->groupBy('bucket', 'status')
            ->get();

        $pendingMap = [];
        $approvedMap = [];
        $rejectedMap = [];
        $totalMap = [];

        foreach ($dailyRows as $row) {
            $statusValue = $row->status instanceof RequestStatus ? $row->status->value : (string) $row->status;
            $bucketKey = (string) $row->getAttribute('bucket');
            $total = (int) $row->getAttribute('total');

            $totalMap[$bucketKey] = ($totalMap[$bucketKey] ?? 0) + $total;

            match ($statusValue) {
                RequestStatus::Pending->value => $pendingMap[$bucketKey] = $total,
                RequestStatus::Approved->value => $approvedMap[$bucketKey] = $total,
                RequestStatus::Rejected->value => $rejectedMap[$bucketKey] = $total,
                default => null,
            };
        }

        $pendingSeries = array_map(static fn (string $key): int => $pendingMap[$key] ?? 0, $buckets['keys']);
        $approvedSeries = array_map(static fn (string $key): int => $approvedMap[$key] ?? 0, $buckets['keys']);
        $rejectedSeries = array_map(static fn (string $key): int => $rejectedMap[$key] ?? 0, $buckets['keys']);
        $activitySeries = array_map(static fn (string $key): int => $totalMap[$key] ?? 0, $buckets['keys']);

        return [
            'cards' => [
                [
                    'label' => 'Menunggu Persetujuan',
                    'value' => number_format($pendingCount, 0, ',', '.'),
                    'subtitle' => 'Pengajuan aktif Anda',
                    'icon' => 'heroicon-o-clock',
                    'tile' => 'bg-amber-500 text-white',
                    'stroke' => '#d97706',
                    'sparkline' => $this->buildSparklineData($pendingSeries),
                    'url' => RequestItemResource::getUrl('index', [
                        'filters' => [
                            'status' => ['value' => RequestStatus::Pending->value],
                        ],
                    ]),
                ],
                [
                    'label' => 'Disetujui (Bulan Ini)',
                    'value' => number_format($approvedCount, 0, ',', '.'),
                    'subtitle' => 'Permintaan disetujui admin',
                    'icon' => 'heroicon-o-check-circle',
                    'tile' => 'bg-teal-500 text-white',
                    'stroke' => '#0d9488',
                    'sparkline' => $this->buildSparklineData($approvedSeries),
                    'url' => RequestItemResource::getUrl('index', [
                        'filters' => [
                            'status' => ['value' => RequestStatus::Approved->value],
                        ],
                    ]),
                ],
                [
                    'label' => 'Ditolak (Bulan Ini)',
                    'value' => number_format($rejectedCount, 0, ',', '.'),
                    'subtitle' => 'Perlu ditinjau ulang',
                    'icon' => 'heroicon-o-x-circle',
                    'tile' => 'bg-rose-500 text-white',
                    'stroke' => '#e11d48',
                    'sparkline' => $this->buildSparklineData($rejectedSeries),
                    'url' => RequestItemResource::getUrl('index', [
                        'filters' => [
                            'status' => ['value' => RequestStatus::Rejected->value],
                        ],
                    ]),
                ],
                [
                    'label' => 'ATK Tersedia',
                    'value' => number_format($availableItems, 0, ',', '.'),
                    'subtitle' => "dari {$totalItems} jenis ATK",
                    'icon' => 'heroicon-o-cube',
                    'tile' => 'bg-cyan-600 text-white',
                    'stroke' => '#0891b2',
                    'sparkline' => $this->buildSparklineData($activitySeries),
                    'url' => ItemResource::getUrl('index', [
                        'filters' => [
                            'stock_status' => ['value' => 'available'],
                        ],
                    ]),
                ],
            ],
        ];
    }
}
