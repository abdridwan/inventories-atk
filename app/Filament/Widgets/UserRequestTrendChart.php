<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Widgets\Concerns\BuildsDashboardSeries;
use App\Models\RequestItem;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class UserRequestTrendChart extends ChartWidget
{
    use BuildsDashboardSeries;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Tren Permintaan Saya';

    protected ?string $description = 'Riwayat status pengajuan ATK Anda per periode';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '7d';

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isUser() ?? false;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '7d' => '7 Hari Terakhir',
            '30d' => '30 Hari Terakhir',
            '6m' => '6 Bulan Terakhir',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $buckets = $this->buildDateBuckets($this->filter ?? '7d');

        $rows = RequestItem::query()
            ->where('user_id', Auth::id())
            ->whereBetween('created_at', [$buckets['start'], $buckets['end']])
            ->selectRaw('DATE_FORMAT(created_at, ?) AS bucket, status, COUNT(*) AS total', [$buckets['sql_format']])
            ->groupBy('bucket', 'status')
            ->get();

        $approvedMap = [];
        $pendingMap = [];
        $rejectedMap = [];

        foreach ($rows as $row) {
            $statusValue = $row->status instanceof RequestStatus ? $row->status->value : (string) $row->status;
            $bucketKey = (string) $row->getAttribute('bucket');
            $total = (int) $row->getAttribute('total');

            match ($statusValue) {
                RequestStatus::Approved->value => $approvedMap[$bucketKey] = $total,
                RequestStatus::Pending->value => $pendingMap[$bucketKey] = $total,
                RequestStatus::Rejected->value => $rejectedMap[$bucketKey] = $total,
                default => null,
            };
        }

        return [
            'datasets' => [
                [
                    'label' => 'Disetujui',
                    'data' => array_map(static fn (string $key): int => $approvedMap[$key] ?? 0, $buckets['keys']),
                    'backgroundColor' => '#0891b2',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 28,
                    'stack' => 'my_requests',
                    'barPercentage' => 0.45,
                    'categoryPercentage' => 0.65,
                ],
                [
                    'label' => 'Pending',
                    'data' => array_map(static fn (string $key): int => $pendingMap[$key] ?? 0, $buckets['keys']),
                    'backgroundColor' => '#38bdf8',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 28,
                    'stack' => 'my_requests',
                    'barPercentage' => 0.45,
                    'categoryPercentage' => 0.65,
                ],
                [
                    'label' => 'Ditolak',
                    'data' => array_map(static fn (string $key): int => $rejectedMap[$key] ?? 0, $buckets['keys']),
                    'backgroundColor' => '#f43f5e',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 28,
                    'stack' => 'my_requests',
                    'barPercentage' => 0.45,
                    'categoryPercentage' => 0.65,
                ],
            ],
            'labels' => $buckets['labels'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'top',
                    'align' => 'start',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'boxWidth' => 8,
                        'boxHeight' => 8,
                        'padding' => 16,
                    ],
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'border' => [
                        'display' => false,
                    ],
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'padding' => 8,
                    ],
                ],
                'y' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'border' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'precision' => 0,
                        'padding' => 8,
                    ],
                ],
            ],
        ];
    }
}
