<?php

namespace App\Queries;

use App\Models\Estoque;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EstoqueQuery
{
    public function buscarPorSeuNumero(string $seuNumero)
    {
        return Estoque::query()
            ->select(['id_estoque', 'nome', 'cpf', 'valor_presente', 'data_vencimento', 'situacao', 'data_upload'])
            ->where('num_proposta', 'like', $seuNumero . '__')
            ->orderBy('data_vencimento', 'ASC')
            ->get();
    }

    public function dataDoUploadDoEstoque()
    {
        return Estoque::query()
            ->select('data_upload')
            ->first()
            ->toArray();
    }

    /* ---------- Importação ---------- */

    public function criarTabelaNova(): void
    {
        $this->removerTabela('estoque_novo');
        $this->removerTabela('estoque_antigo');

        // Mesmas colunas e índices de "estoque", vazia.
        DB::statement('CREATE TABLE estoque_novo LIKE estoque');
    }

    public function inserirNaTabelaNova(array $registros): void
    {
        // Um único INSERT para o lote inteiro (1000 linhas).
        DB::table('estoque_novo')->insert($registros);
    }

    public function trocarTabelas(): void
    {
        // As duas renomeações acontecem juntas: "estoque" nunca deixa de existir.
        DB::statement('RENAME TABLE estoque TO estoque_antigo, estoque_novo TO estoque');
        Schema::drop('estoque_antigo');
    }

    public function removerTabela(string $nomeTabela): void
    {
        Schema::dropIfExists($nomeTabela);
    }
}
