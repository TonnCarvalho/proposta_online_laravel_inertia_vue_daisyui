<?php

namespace App\Http\Requests\Estoque;

use Illuminate\Foundation\Http\FormRequest;

class ExportarHistoricoRequest extends FormRequest
{
    /**
     * Qualquer usuário logado pode exportar.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Regras do número da proposta e dos ids marcados.
     */
    public function rules(): array
    {
        return [
            // Vira nome de pasta: só letras, números e hífen (barra "../").
            'seu_numero' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9-]+$/D'],
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * Mensagens exibidas na tela.
     */
    public function messages(): array
    {
        return [
            'seu_numero.required' => 'Pesquise uma proposta antes de baixar.',
            'seu_numero.regex' => 'Número da proposta inválido.',
            'ids.required' => 'Selecione ao menos uma parcela.',
        ];
    }
}
