<?php

namespace App\Queries;

use App\Models\Estoque;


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
}
