<?php

namespace App\Services\Domain;

use App\Enums\DeliverySourceType;
use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\TimeSlot;
use Carbon\CarbonInterface;

class KitchenSheetService
{
    public function __construct(
        private readonly DispatchService $dispatchService,
    ) {}

    /**
     * Build the Kitchen Sheet production breakdown for a specific date and time slot.
     *
     * @return array<string, mixed>
     */
    public function generate(CarbonInterface $date, TimeSlot $timeSlot): array
    {
        $batch = $this->dispatchService->syncBatchDeliveries($date, $timeSlot);

        $deliveries = Delivery::query()
            ->where('dispatch_batch_id', $batch->id)
            ->where('status', '!=', DeliveryStatus::Cancelled->value)
            ->orderBy('is_standard_menu')
            ->orderBy('customer_name_snapshot')
            ->get();

        $totalPortions = 0;
        $standardPortions = 0;
        $modifiedPortions = 0;
        $subscriptionPortions = 0;
        $dailyOrderPortions = 0;

        /** @var array<string, array{menu_name: string, total_portions: int, standard_portions: int, modified_portions: int, modifications: array<string, int>}> $menuMap */
        $menuMap = [];

        /** @var array<string, array{label: string, portions: int, customers_count: int}> $tagMap */
        $tagMap = [];

        $specialItems = [];
        $allItems = [];

        foreach ($deliveries as $delivery) {
            $portions = $delivery->portions;
            $totalPortions += $portions;

            if ($delivery->source_type === DeliverySourceType::Subscription) {
                $subscriptionPortions += $portions;
            } else {
                $dailyOrderPortions += $portions;
            }

            $menuName = $delivery->menu_name_snapshot !== null && trim($delivery->menu_name_snapshot) !== ''
                ? trim($delivery->menu_name_snapshot)
                : 'Menu Harian Standar';

            if (! isset($menuMap[$menuName])) {
                $menuMap[$menuName] = [
                    'menu_name' => $menuName,
                    'total_portions' => 0,
                    'standard_portions' => 0,
                    'modified_portions' => 0,
                    'modifications' => [],
                ];
            }

            $menuMap[$menuName]['total_portions'] += $portions;

            $tags = $delivery->dietary_tags_snapshot ?? [];
            $notes = $delivery->dietary_notes_snapshot !== null && trim($delivery->dietary_notes_snapshot) !== ''
                ? trim($delivery->dietary_notes_snapshot)
                : null;

            if ($delivery->is_standard_menu) {
                $standardPortions += $portions;
                $menuMap[$menuName]['standard_portions'] += $portions;
            } else {
                $modifiedPortions += $portions;
                $menuMap[$menuName]['modified_portions'] += $portions;

                $modParts = $tags;

                if ($notes !== null) {
                    $modParts[] = $notes;
                }

                $modComboLabel = implode(' + ', $modParts) ?: 'Modifikasi Khusus';
                $menuMap[$menuName]['modifications'][$modComboLabel] = ($menuMap[$menuName]['modifications'][$modComboLabel] ?? 0) + $portions;

                foreach ($tags as $tagName) {
                    if (! isset($tagMap[$tagName])) {
                        $tagMap[$tagName] = [
                            'label' => $tagName,
                            'portions' => 0,
                            'customers_count' => 0,
                        ];
                    }

                    $tagMap[$tagName]['portions'] += $portions;
                    $tagMap[$tagName]['customers_count']++;
                }

                if ($tags === [] && $notes !== null) {
                    $noteKey = "Catatan: {$notes}";

                    if (! isset($tagMap[$noteKey])) {
                        $tagMap[$noteKey] = [
                            'label' => $noteKey,
                            'portions' => 0,
                            'customers_count' => 0,
                        ];
                    }

                    $tagMap[$noteKey]['portions'] += $portions;
                    $tagMap[$noteKey]['customers_count']++;
                }
            }

            $itemPayload = [
                'id' => $delivery->id,
                'customer_name' => $delivery->customer_name_snapshot,
                'source_type' => $delivery->source_type->value,
                'menu_name' => $delivery->menu_name_snapshot,
                'portions' => $portions,
                'is_standard_menu' => $delivery->is_standard_menu,
                'dietary_tags' => $tags,
                'dietary_notes' => $notes,
                'status' => $delivery->status->value,
            ];

            $allItems[] = $itemPayload;

            if (! $delivery->is_standard_menu) {
                $specialItems[] = $itemPayload;
            }
        }

        $byMenu = [];

        foreach ($menuMap as $entry) {
            $mods = [];

            foreach ($entry['modifications'] as $label => $qty) {
                $mods[] = [
                    'label' => $label,
                    'portions' => $qty,
                ];
            }

            usort($mods, static fn (array $a, array $b): int => $b['portions'] <=> $a['portions']);

            $byMenu[] = [
                'menu_name' => $entry['menu_name'],
                'total_portions' => $entry['total_portions'],
                'standard_portions' => $entry['standard_portions'],
                'modified_portions' => $entry['modified_portions'],
                'modifications' => $mods,
            ];
        }

        $byDietaryTag = array_values($tagMap);
        usort($byDietaryTag, static fn (array $a, array $b): int => $b['portions'] <=> $a['portions']);

        return [
            'batch' => [
                'id' => $batch->id,
                'dispatch_date' => $batch->dispatch_date->toDateString(),
                'status' => $batch->status->value,
                'time_slot_id' => $timeSlot->id,
                'time_slot_code' => $timeSlot->code,
                'time_slot_name' => $timeSlot->name,
                'time_range' => substr($timeSlot->start_time, 0, 5).'–'.substr($timeSlot->end_time, 0, 5),
                'total_stops' => $batch->total_stops,
                'total_boxes' => $batch->total_boxes,
            ],
            'summary' => [
                'total_portions' => $totalPortions,
                'standard_portions' => $standardPortions,
                'modified_portions' => $modifiedPortions,
                'subscription_portions' => $subscriptionPortions,
                'daily_order_portions' => $dailyOrderPortions,
                'total_stops' => $deliveries->count(),
            ],
            'by_menu' => $byMenu,
            'by_dietary_tag' => $byDietaryTag,
            'special_items' => $specialItems,
            'all_items' => $allItems,
        ];
    }
}
