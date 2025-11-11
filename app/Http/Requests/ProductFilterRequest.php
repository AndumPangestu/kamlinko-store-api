<?php

namespace App\Http\Requests;

use App\Traits\ResponseTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class ProductFilterRequest extends FormRequest
{
    use ResponseTrait;
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'min_price' => ['numeric', 'min:0'],
            'max_price' => ['numeric', 'min:0'],
            'sort' => ['in:price_asc,price_desc'],
            'limit' => 'integer|min:1',
            'category_id' => 'integer|exists:product_categories,id',
            'brand_id' => 'string|exists:brands,id',
            'tag_id' => 'integer|exists:product_tags,id',
            'promo_id' => 'integer|exists:promos,id',
            'search' => 'string|min:1',
            'best_seller' => 'boolean',
            'highlighted' => 'boolean',
            'paginate' => 'boolean',
            'per_page' => 'integer|min:1',
            'page' => 'integer|min:1',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        return $this->SendError(400, $validator->getMessageBag(), "Validation error");
    }
}
