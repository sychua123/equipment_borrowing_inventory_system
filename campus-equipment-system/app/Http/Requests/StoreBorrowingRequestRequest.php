<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowingRequestRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules for the borrowing request.
     */
    public function rules(): array
    {
        return [
            'equipment_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'equipment_ids.*' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],

            'requested_borrow_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],

            'expected_return_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:requested_borrow_date',
            ],

            'remarks' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'equipment_ids.required' =>
                'Please select at least one equipment item.',

            'equipment_ids.min' =>
                'Please select at least one equipment item.',

            'equipment_ids.*.distinct' =>
                'You cannot select the same equipment more than once.',

            'requested_borrow_date.required' =>
                'Please select your requested borrowing date.',

            'requested_borrow_date.after_or_equal' =>
                'The requested borrowing date cannot be in the past.',

            'expected_return_date.required' =>
                'Please select your expected return date.',

            'expected_return_date.after_or_equal' =>
                'The expected return date must not be earlier than the borrowing date.',

            'remarks.max' =>
                'Remarks cannot exceed 1000 characters.',
        ];
    }
}
