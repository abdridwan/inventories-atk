<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Resources\RequestItems\RequestItemResource;
use App\Models\RequestItem;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class UserRecentRequestsWidget extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 8,
    ];

    protected string $view = 'filament.widgets.user-recent-requests';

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
        $rows = RequestItem::query()
            ->with(['details.item.master_item'])
            ->where('user_id', Auth::id())
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(function (RequestItem $request): array {
                $firstDetail = $request->details->first();
                $master = $firstDetail?->item?->master_item;

                if ($firstDetail === null) {
                    $itemsSummary = '-';
                } elseif ($master !== null) {
                    $itemsSummary = "{$master->name} {$master->type} · {$firstDetail->qty} {$master->unit}";
                } else {
                    $itemsSummary = "Item #{$firstDetail->item_id} · {$firstDetail->qty}";
                }

                $status = $request->status instanceof RequestStatus
                    ? $request->status
                    : RequestStatus::Pending;

                return [
                    'code' => $request->code_request,
                    'created_at' => $request->created_at?->translatedFormat('d M Y H:i') ?? '-',
                    'items_summary' => $itemsSummary,
                    'extra_items_count' => max(0, $request->details->count() - 1),
                    'requested_date' => $request->requested_date?->translatedFormat('d M Y') ?? '-',
                    'status_value' => $status->value,
                    'status_label' => $status->getLabel(),
                    'detail_url' => RequestItemResource::getUrl('index', ['search' => $request->code_request]),
                ];
            })
            ->all();

        return [
            'rows' => $rows,
            'viewAllUrl' => RequestItemResource::getUrl('index'),
            'createUrl' => RequestItemResource::getUrl('create'),
        ];
    }
}
