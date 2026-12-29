<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Resources\RequestItems\RequestItemResource;
use App\Filament\Widgets\Concerns\BuildsDashboardSeries;
use App\Models\RequestItem;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class PendingRequestsOverviewWidget extends Widget
{
    use BuildsDashboardSeries;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 8,
    ];

    protected string $view = 'filament.widgets.pending-requests-overview';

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
        $totalPending = RequestItem::query()
            ->where('status', RequestStatus::Pending)
            ->count();

        $requests = RequestItem::query()
            ->with(['user', 'details.item.master_item'])
            ->where('status', RequestStatus::Pending)
            ->orderBy('requested_date')
            ->latest('created_at')
            ->limit(5)
            ->get();

        $rows = $requests->map(function (RequestItem $request): array {
            $requesterName = trim((string) ($request->user?->name ?? 'Pegawai'));
            $firstDetail = $request->details->first();
            $master = $firstDetail?->item?->master_item;

            if ($firstDetail === null) {
                $itemsSummary = '-';
            } elseif ($master !== null) {
                $itemsSummary = "{$master->name} {$master->type} · {$firstDetail->qty} {$master->unit}";
            } else {
                $itemsSummary = "Item #{$firstDetail->item_id} · {$firstDetail->qty}";
            }

            return [
                'code' => $request->code_request,
                'requester_name' => $requesterName,
                'requester_initials' => $this->makeInitials($requesterName),
                'items_summary' => $itemsSummary,
                'extra_items_count' => max(0, $request->details->count() - 1),
                'requested_date' => $request->requested_date?->translatedFormat('d M Y') ?? '-',
                'is_scheduled' => $request->isScheduledForFuture(),
                'keperluan' => filled($request->keperluan) ? (string) $request->keperluan : '-',
                'review_url' => RequestItemResource::getUrl('index', ['search' => $request->code_request]),
            ];
        })->all();

        return [
            'totalPending' => $totalPending,
            'rows' => $rows,
            'viewAllUrl' => RequestItemResource::getUrl('index', [
                'filters' => [
                    'status' => ['value' => RequestStatus::Pending->value],
                ],
            ]),
        ];
    }
}
