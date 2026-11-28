<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Enums\Station;
use App\Models\OrderItem;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class KitchenDisplay extends Page
{
    protected string $view = 'filament.pages.kitchen-display';

    protected static ?string $title = 'Layar Dapur';

    protected static ?string $navigationLabel = 'Layar Dapur';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'dapur';

    public int $knownNewCount = 0;

    protected function station(): Station
    {
        return Station::Kitchen;
    }

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            'echo-private:staff,StaffBoardUpdated' => 'onBoardUpdated',
        ]);
    }

    public function advanceItems(array $ids): void
    {
        $items = OrderItem::with('order')
            ->whereIn('id', array_map('intval', $ids))
            ->get();

        /** @var OrderItem $item */
        foreach ($items as $item) {
            $item->advance();
        }

        $items->pluck('order')->unique('id')->each->syncStatusFromItems();
    }

    protected function stationItems(): Collection
    {
        return OrderItem::query()
            ->with(['order.diningTable', 'menuItem.category'])
            ->whereIn('status', [
                OrderStatus::Received->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', [
                OrderStatus::Cancelled->value,
                OrderStatus::Completed->value,
            ]))
            ->orderBy('id')
            ->get()
            ->filter(fn (OrderItem $item) => ($item->menuItem?->category?->station ?? Station::Kitchen) === $this->station());
    }

    protected function getViewData(): array
    {
        $cards = $this->stationItems()
            ->groupBy(fn (OrderItem $i) => $i->order_id . '|' . ($i->menuItem?->category_id ?? 0) . '|' . $i->status->value)
            ->map(fn (Collection $group, string $key) => [
                'key' => $key,
                'status' => $group->first()->status,
                'order' => $group->first()->order,
                'group' => $group->first()->menuItem?->category?->name ?? 'Lainnya',
                'items' => $group,
                'ids' => $group->pluck('id')->all(),
            ])
            ->sortBy(fn (array $card) => $card['order']->created_at->timestamp)
            ->values();

        $column = fn (OrderStatus $status, string $label, string $action, string $short, string $color) => [
            'label' => $label,
            'action' => $action,
            'short' => $short,
            'color' => $color,
            'cards' => $cards->filter(fn ($card) => $card['status'] === $status),
        ];

        return [
            'serverNow' => now()->timestamp,
            'columns' => [
                $column(OrderStatus::Received, 'Baru', 'Mulai masak', 'Masak', 'info'),
                $column(OrderStatus::Preparing, 'Dimasak', 'Tandai siap', 'Siap', 'warning'),
                $column(OrderStatus::Ready, 'Siap diantar', 'Antar', 'Antar', 'success'),
            ],
        ];
    }

    public static function canAccess(): bool
    {
        return User::currentHasRole('owner', 'cashier', 'kitchen');
    }

    public function mount(): void
    {
        $this->knownNewCount = $this->newCount();
    }

    protected function newCount(): int
    {
        return $this->stationItems()
            ->filter(fn (OrderItem $i) => $i->status === OrderStatus::Received)
            ->count();
    }

    public function onBoardUpdated(): void
    {
        $count = $this->newCount();

        if ($count > $this->knownNewCount) {
            $this->dispatch('new-order');
        }

        $this->knownNewCount = $count;
    }
}
