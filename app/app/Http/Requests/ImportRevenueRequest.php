<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportRevenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            '*'                    => ['array'],
            '*.location_id'        => ['required', 'string', 'max:50'],
            '*.location_name'      => ['required', 'string', 'max:255'],
            '*.machine_id'         => ['required', 'string', 'max:50'],
            '*.report_date'        => ['required', 'date_format:Y-m-d'],
            '*.cash_in'            => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            '*.voucher_in'         => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            '*.voucher_out'        => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            '*.net_revenue'        => ['required', 'numeric', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required'              => 'The :attribute field is required in each record.',
            '*.location_id.max'       => 'Each location_id may not exceed 50 characters.',
            '*.location_name.max'     => 'Each location_name may not exceed 255 characters.',
            '*.machine_id.max'        => 'Each machine_id may not exceed 50 characters.',
            '*.report_date.date_format' => 'Each report_date must be in Y-m-d format (e.g. 2026-03-01).',
            '*.cash_in.min'           => 'Each cash_in must be at least 0.',
            '*.cash_in.decimal'       => 'Each cash_in must have no more than 2 decimal places.',
            '*.voucher_in.min'        => 'Each voucher_in must be at least 0.',
            '*.voucher_in.decimal'    => 'Each voucher_in must have no more than 2 decimal places.',
            '*.voucher_out.min'       => 'Each voucher_out must be at least 0.',
            '*.voucher_out.decimal'   => 'Each voucher_out must have no more than 2 decimal places.',
            '*.net_revenue.decimal'   => 'Each net_revenue must have no more than 2 decimal places.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! is_array($this->all()) || ! array_is_list($this->all())) {
            // Let the controller's failedValidation handle a non-array body
        }
    }
}
