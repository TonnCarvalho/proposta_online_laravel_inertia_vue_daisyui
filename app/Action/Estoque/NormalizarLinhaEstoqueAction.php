<?php

namespace App\Action\Estoque;

use Carbon\Carbon;
use DateTimeImmutable;
use DomainException;

class NormalizarLinhaEstoqueAction
{
    /**
     * Esquerda: coluna da tabela estoque. Direita: coluna do CSV.
     * As outras ~39 colunas do CSV são ignoradas.
     */
    public function execute(array $linha): array
    {
        return [
            'nome' => $this->obrigatorio($linha, 'NOME_SACADO'),
            'cpf' => $this->obrigatorio($linha, 'DOC_SACADO'),
            'num_proposta' => $this->obrigatorio($linha, 'SEU_NUMERO'),
            'data_aquisicao' => $this->data($this->obrigatorio($linha, 'DATA_AQUISICAO')),
            'situacao' => $this->obrigatorio($linha, 'SITUACAO_RECEBIVEL'),
            'valor_nominal' => $this->dinheiro($this->obrigatorio($linha, 'VALOR_NOMINAL')),
            'valor_presente' => $this->dinheiro($this->obrigatorio($linha, 'VALOR_PRESENTE')),
            'valor_aquisicao' => $this->dinheiro($this->obrigatorio($linha, 'VALOR_AQUISICAO')),
            'data_vencimento' => $this->data($this->obrigatorio($linha, 'DATA_VENCIMENTO_AJUSTADA')),
            'data_upload' =>  Carbon::today(),
        ];
    }

    private function obrigatorio(array $linha, string $coluna): string
    {
        if (($linha[$coluna] ?? '') === '') {
            throw new DomainException("coluna {$coluna} ausente ou vazia.");
        }

        return $linha[$coluna];
    }

    /**
     * "256,08" -> "256.08" | "1.234,5" -> "1234.5" | "100" -> "100"
     * Devolve texto para o DECIMAL do MySQL não perder precisão.
     */
    private function dinheiro(string $valor): string
    {
        if (! preg_match('/^-?(\d{1,3}(\.\d{3})+|\d+)(,\d+)?$/', $valor)) {
            throw new DomainException("valor inválido: {$valor}");
        }

        return str_replace(['.', ','], ['', '.'], $valor);
    }

    /**
     * "30/11/2026" -> "2026-11-30". A comparação no final barra datas como 31/02.
     */
    private function data(string $valor): string
    {
        $data = DateTimeImmutable::createFromFormat('!d/m/Y', $valor);

        if (! $data || $data->format('d/m/Y') !== $valor) {
            throw new DomainException("data inválida: {$valor}");
        }

        return $data->format('Y-m-d');
    }
}
