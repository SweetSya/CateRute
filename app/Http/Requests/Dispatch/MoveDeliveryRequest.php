<?php

namespace App\Http\Requests\Dispatch;

use App\Models\Delivery;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveDeliveryRequest extends FormRequest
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
        $delivery = $this->route('delivery');
        $batchId = $delivery instanceof Delivery ? $delivery->dispatch_batch_id : 0;

        return [
            'target_zone_id' => [
                'required',
                'integer',
                Rule::exists('dispatch_zones', 'id')
                    ->where('kitchen_id', $user->kitchen_id)
                    ->where('dispatch_batch_id', $batchId),
            ],
        ];
    }
}
