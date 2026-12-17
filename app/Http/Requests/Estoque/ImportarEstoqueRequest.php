<?php

namespace App\Http\Requests\Estoque;

use Illuminate\Foundation\Http\FormRequest;

class ImportarEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A importação substitui o estoque inteiro: troque por uma Policy (ex.: só admin).
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'arquivo' => [
                'required',
                'file',
                'extensions:rar',
                'max:204800', // 200 MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'arquivo.required' => 'Selecione o arquivo RAR.',
            'arquivo.extensions' => 'O arquivo precisa ser .rar.',
            'arquivo.max' => 'O arquivo pode ter no máximo 200 MB.',
        ];
    }
}
