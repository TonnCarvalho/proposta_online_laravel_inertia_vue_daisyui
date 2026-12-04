<?php

namespace App\Services\Proposta;

use App\Models\Usuario;
use App\Queries\PropostaQuery;

class PropostaService
{
    public function listaPropostas(Usuario $usuario, array $filtros)
    {
        $query = app(PropostaQuery::class);

        if (!$usuario->isAdmin()) {
            $query->propostaDoCorretor($usuario->cod_corretor);
        }

        return $query->listaProposta($filtros);
    }
}
