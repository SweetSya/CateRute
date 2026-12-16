<?php

namespace App\Http\Requests\Settings;

use App\Enums\KitchenOrderMode;
use App\Enums\LabelFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKitchenSettingsRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:150'],
            'order_mode' => ['required', 'string', Rule::enum(KitchenOrderMode::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'timezone' => ['required', 'string', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])],
            'cutoff_time' => ['required', 'date_format:H:i'],
            'default_max_boxes_per_zone' => ['required', 'integer', 'min:1', 'max:200'],
            'default_max_stops_per_zone' => ['required', 'integer', 'min:1', 'max:200'],
            'default_max_cluster_radius_km' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'default_label_format' => ['required', 'string', Rule::enum(LabelFormat::class)],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
