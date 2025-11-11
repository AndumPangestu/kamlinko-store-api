<?php

namespace App\Http\Requests;

use App\Traits\ResponseTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class UserUpdateRequest extends FormRequest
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
            'name' => ['required', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,' . $this->user()->id],
            'email' => ['required', 'email', 'unique:users,email,' . $this->user()->id],
            'phone' => ['required', 'max:20'],
            'address' => ['nullable', 'max:255'],
            'province' => ['nullable', 'max:255'],
            'city' => ['nullable', 'max:255'],
            'subdistrict' => ['nullable', 'max:255'],
            'zip' => ['nullable', 'max:255'],
            'latitude' => ['nullable', 'max:255'],
            'longitude' => ['nullable', 'max:255'],
        ];
    }
    protected function failedValidation(Validator $validator)
    {

        return $this->SendError(400, $validator->getMessageBag(), "Validation error");
    }
}
