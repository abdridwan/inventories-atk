<?php

namespace App\Filament\Widgets;

use App\Enums\LogCategory;
use App\Filament\Widgets\Concerns\BuildsDashboardSeries;
use App\Models\LogRequest;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class StockMutationTrendChart extends ChartWidget
{
    use BuildsDashboardSeries;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 6,
    ];

    protected ?string $heading = 'Tren Mutasi Stok';

    protected ?string $description = 'Perbandingan jumlah barang masuk dan keluar';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '7d';

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->isAdmin() ?? false;
    }

    protected function getType(): string
    {
        return 'line';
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

        $rows = LogRequest::query()
            ->whereBetween('created_at', [$buckets['start'], $buckets['end']])
            ->whereIn('category', [LogCategory::Masuk->value, LogCategory::Keluar->value])
            ->selectRaw('DATE_FORMAT(created_at, ?) AS bucket, category, SUM(qty) AS total_qty', [$buckets['sql_format']])
            ->groupBy('bucket', 'category')
            ->get();

        $masukMap = [];
        $keluarMap = [];

        foreach ($rows as $row) {
            $categoryValue = $row->category instanceof LogCategory ? $row->category->value : (string) $row->category;
            $bucketKey = (string) $row->getAttribute('bucket');

            if ($categoryValue === LogCategory::Masuk->value) {
                $masukMap[$bucketKey] = (int) $row->getAttribute('total_qty');
            } elseif ($categoryValue === LogCategory::Keluar->value) {
                $keluarMap[$bucketKey] = (int) $row->getAttribute('total_qty');
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Stok Masuk',
                    'data' => array_map(static fn (string $key): int => $masukMap[$key] ?? 0, $buckets['keys']),
                    'borderColor' => '#0891b2',
                    'backgroundColor' => '#0891b2',
                    'borderWidth' => 2.25,
                    'tension' => 0.4,
                    'cubicInterpolationMode' => 'monotone',
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'fill' => false,
                ],
                [
                    'label' => 'Stok Keluar',
                    'data' => array_map(static fn (string $key): int => $keluarMap[$key] ?? 0, $buckets['keys']),
                    'borderColor' => '#e11d48',
                    'backgroundColor' => '#e11d48',
                    'borderWidth' => 2.25,
                    'tension' => 0.4,
                    'cubicInterpolationMode' => 'monotone',
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'fill' => false,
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
