<?php

namespace App\Filament\Widgets\Concerns;

use Illuminate\Support\Carbon;

trait BuildsDashboardSeries
{
    /**
     * Ubah deret angka menjadi path SVG kurva halus, area tint bawah, dan titik ujung sparkline.
     *
     * @param  array<int, int|float>  $values
     * @return array{line: string, area: string, end_x: float, end_y: float}
     */
    protected function buildSparklineData(array $values, int $width = 96, int $height = 36): array
    {
        $numericValues = array_map(static fn (int|float $value): float => max(0.0, (float) $value), array_values($values));
        $count = count($numericValues);
        $padX = 4.0;
        $padY = 5.0;
        $baselineY = $height - $padY;

        if ($count < 2) {
            $line = sprintf('M %.1f %.1f L %.1f %.1f', $padX, $baselineY, $width - $padX, $baselineY);

            return [
                'line' => $line,
                'area' => sprintf('%s L %.1f %.1f L %.1f %.1f Z', $line, $width - $padX, $height, $padX, $height),
                'end_x' => round($width - $padX, 1),
                'end_y' => round($baselineY, 1),
            ];
        }

        $max = max($numericValues);

        if ($max <= 0.0) {
            $line = sprintf('M %.1f %.1f L %.1f %.1f', $padX, $baselineY, $width - $padX, $baselineY);

            return [
                'line' => $line,
                'area' => sprintf('%s L %.1f %.1f L %.1f %.1f Z', $line, $width - $padX, $height, $padX, $height),
                'end_x' => round($width - $padX, 1),
                'end_y' => round($baselineY, 1),
            ];
        }

        $usableWidth = $width - ($padX * 2);
        $usableHeight = $height - ($padY * 2);
        $stepX = $usableWidth / ($count - 1);

        $points = [];
        foreach ($numericValues as $index => $value) {
            $points[] = [
                'x' => $padX + ($index * $stepX),
                'y' => $baselineY - (($value / $max) * $usableHeight),
            ];
        }

        $path = sprintf('M %.1f %.1f', $points[0]['x'], $points[0]['y']);

        for ($i = 0; $i < $count - 1; $i++) {
            $current = $points[$i];
            $next = $points[$i + 1];
            $midX = ($current['x'] + $next['x']) / 2;
            $midY = ($current['y'] + $next['y']) / 2;

            if ($i === 0) {
                $path .= sprintf(' Q %.1f %.1f %.1f %.1f', $current['x'], $current['y'], $midX, $midY);
            } else {
                $path .= sprintf(' T %.1f %.1f', $midX, $midY);
            }
        }

        $last = $points[$count - 1];
        $path .= sprintf(' T %.1f %.1f', $last['x'], $last['y']);

        return [
            'line' => $path,
            'area' => sprintf('%s L %.1f %.1f L %.1f %.1f Z', $path, $last['x'], $height, $points[0]['x'], $height),
            'end_x' => round($last['x'], 1),
            'end_y' => round($last['y'], 1),
        ];
    }

    /**
     * Ubah deret angka menjadi path SVG kurva halus untuk mini sparkline pada kartu KPI.
     *
     * @param  array<int, int|float>  $values
     */
    protected function buildSparklinePath(array $values, int $width = 96, int $height = 36): string
    {
        return $this->buildSparklineData($values, $width, $height)['line'];
    }

    /**
     * Siapkan bucket tanggal (harian atau bulanan) untuk filter grafik dashboard.
     *
     * @return array{start: Carbon, end: Carbon, sql_format: string, keys: array<int, string>, labels: array<int, string>}
     */
    protected function buildDateBuckets(string $period): array
    {
        $keys = [];
        $labels = [];

        if ($period === '6m') {
            $start = now()->startOfMonth()->subMonths(5);
            $end = now()->endOfMonth();

            for ($i = 0; $i < 6; $i++) {
                $date = $start->copy()->addMonths($i);
                $keys[] = $date->format('Y-m');
                $labels[] = $date->translatedFormat('M Y');
            }

            return [
                'start' => $start,
                'end' => $end,
                'sql_format' => '%Y-%m',
                'keys' => $keys,
                'labels' => $labels,
            ];
        }

        $days = $period === '30d' ? 30 : 7;
        $start = today()->subDays($days - 1)->startOfDay();
        $end = today()->endOfDay();

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $keys[] = $date->format('Y-m-d');
            $labels[] = $date->translatedFormat('d M');
        }

        return [
            'start' => $start,
            'end' => $end,
            'sql_format' => '%Y-%m-%d',
            'keys' => $keys,
            'labels' => $labels,
        ];
    }

    /**
     * Ambil inisial 2 huruf kapital dari nama orang atau nama barang.
     */
    protected function makeInitials(string $name): string
    {
        $trimmed = trim($name);
        $parts = preg_split('/\s+/', $trimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($trimmed !== '' ? $trimmed : '?', 0, 2));
    }
}
