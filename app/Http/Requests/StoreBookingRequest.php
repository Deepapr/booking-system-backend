<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_id' => 'required|exists:services,id',
            'staff_id' => 'required|exists:users,id',
            'booking_date' => 'required|date|after:now',
            'status' => 'sometimes|in:Pending,Approved,Completed,Cancelled',
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Service is required',
            'staff_id.required' => 'Staff is required',
            'booking_date.required' => 'Booking date is required',
            'booking_date.after' => 'Booking date must be in the future',
        ];
    }
}
