<?php

namespace App\Http\Requests\DailyOrder;

use App\Enums\DailyOrderStatus;
use App\Models\DailyOrder;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertDailyOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $kitchenId = $user->kitchen_id;
        $routeOrder = $this->route('dailyOrder');
        $ignoreId = $routeOrder instanceof DailyOrder ? $routeOrder->id : null;

        $uniqueOrderNumber = Rule::unique('daily_orders', 'order_number')
            ->where('kitchen_id', $kitchenId);

        if ($ignoreId !== null) {
            $uniqueOrderNumber->ignore($ignoreId);
        }

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('kitchen_id', $kitchenId)->whereNull('deleted_at'),
            ],
            'time_slot_id' => [
                'required',
                'integer',
                Rule::exists('time_slots', 'id')->where('kitchen_id', $kitchenId),
            ],
            'order_date' => ['required', 'date'],
            'order_number' => ['nullable', 'string', 'max:30', $uniqueOrderNumber],
            'menu_name' => ['nullable', 'string', 'max:120'],
            'portions' => ['required', 'integer', 'min:1', 'max:200'],
            'dietary_notes' => ['nullable', 'string', 'max:255'],
            'dietary_tag_ids' => ['sometimes', 'array'],
            'dietary_tag_ids.*' => [
                'integer',
                Rule::exists('dietary_tags', 'id')->where('kitchen_id', $kitchenId),
            ],
            'address_override' => ['nullable', 'string', 'max:1000'],
            'short_address_override' => ['nullable', 'string', 'max:150'],
            'landmark_override' => ['nullable', 'string', 'max:255'],
            'latitude_override' => ['nullable', 'required_with:longitude_override', 'numeric', 'between:-90,90'],
            'longitude_override' => ['nullable', 'required_with:latitude_override', 'numeric', 'between:-180,180'],
            'total_price' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', 'string', Rule::enum(DailyOrderStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
