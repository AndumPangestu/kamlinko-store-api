<?php

namespace App\Http\Requests;

use App\Traits\ResponseTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class TransactionInitiateRequest extends FormRequest
{
    use ResponseTrait;
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() != null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'transaction_id' => ['required', 'exists:transactions,id'],
            'voucher_id' => ['nullable', 'exists:vouchers,id'],
            'payment_method' => ['nullable', 'in:Bank Transfer,Credit Card'],
            'delivery_method' => ['nullable', 'in:jne,tiki,shop courier,pick up'],
            'delivery_service' => ['nullable'],
            'branch_store' => ['nullable', 'in:sinar abadi home centre,sinar abadi sindang barang']
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        return $this->SendError(400, $validator->getMessageBag(), "Validation error");
    }
}
