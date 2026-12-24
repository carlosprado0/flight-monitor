<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FlightSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100'], 'origins' => ['required', 'array', 'min:1', 'max:5'], 'origins.*' => ['required', 'regex:/^[A-Za-z]{3}$/'], 'destination_iata' => ['required', 'regex:/^[A-Za-z]{3}$/'], 'trip_type' => ['required', Rule::in(['one_way', 'round_trip'])], 'date_mode' => ['required', Rule::in(['exact_dates', 'month'])], 'departure_date' => ['nullable', 'date', 'after:today', 'required_if:date_mode,exact_dates'], 'departure_month' => ['nullable', 'date_format:Y-m', 'required_if:date_mode,month'], 'return_date' => ['nullable', 'date', 'after:departure_date', 'required_if:trip_type,round_trip'], 'min_stay_days' => ['nullable', 'integer', 'min:1', 'max:60'], 'max_stay_days' => ['nullable', 'integer', 'min:1', 'max:60', 'gte:min_stay_days'], 'passengers' => ['required', 'integer', 'min:1', 'max:9'], 'max_stops' => ['nullable', 'integer', 'min:0', 'max:4'], 'target_price_brl' => ['nullable', 'numeric', 'gt:0'], 'drop_threshold_pct' => ['nullable', 'numeric', 'gt:0', 'max:100'], 'preferred_booking_provider' => ['nullable', 'string', 'max:100'], 'preferred_airline' => ['nullable', 'string', 'max:10'], 'preferred_departure_from' => ['nullable', 'date_format:H:i'], 'preferred_departure_to' => ['nullable', 'date_format:H:i', 'after:preferred_departure_from'], 'preferred_fare_type' => ['nullable', 'string', 'max:60'], 'daily_request_limit' => ['nullable', 'integer', 'min:1', 'max:50'], 'collection_strategy' => ['required', Rule::in(['economic', 'standard', 'priority'])], 'priority_rank' => ['nullable', 'integer', 'min:1', 'max:5'], 'collection_hours' => ['nullable', 'array', 'max:4'], 'collection_hours.*' => ['integer', Rule::in(config('flights.monitor_hours', [0, 6, 12, 18]))], 'notification_preference' => ['required', Rule::in(['all', 'target', 'drop', 'digest', 'silent'])], 'muted_until' => ['nullable', 'date', 'after:now']];
    }

    public function after(): array
    {
        return [function ($validator) {
            if (strtoupper($this->input('destination_iata')) === strtoupper((string) ($this->input('origins')[0] ?? ''))) {
                $validator->errors()->add('destination_iata', 'Origem e destino devem ser diferentes.');
            }
        }];
    }
}
