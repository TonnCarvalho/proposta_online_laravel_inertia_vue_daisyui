<?php

namespace App\Http\Requests\Webhook;

use App\Enum\ClickSignEventoEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
class ClickSignWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event.name'                         => ['required', 'string'],
            'document.status'                    => ['nullable', 'string'],
            'document.template.data.id_proposta' => ['required_if:event.name,auto_close', 'interge']
        ];
    }

    public function evento(): ?ClickSignEventoEnum
    {
        return ClickSignEventoEnum::tryFrom($this->input('event.name'));
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Payload inválido.',
            'errors' => $validator->errors()
        ], 422));
    }
}
