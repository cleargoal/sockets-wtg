<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Form request for storing a new message.
 */
class StoreMessageRequest extends FormRequest
{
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_id' => ['required', 'integer', 'exists:users,id', 'different:'.$this->user()->id],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient_id.different' => 'You cannot send a message to yourself.',
            'recipient_id.exists' => 'The selected recipient does not exist.',
        ];
    }

    /**
     * Prepare the data for validation with sanitization.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'message' => strip_tags($this->message),
        ]);
    }
}
