<?php

namespace App\Action\Proposta;

use App\Action\Proposta\AtualizarStatusAssinatura;
use App\Action\Proposta\AtualizarStatusProposta;
use App\Enum\StatusAssinatura;
use App\Enum\StatusProposta;
use App\Models\Proposta;
use Illuminate\Support\Facades\DB;

class FinalizaAssinaturaPropostaAction
{

    public function __construct(
        private AtualizarStatusProposta $atualizarStatusPropostaAction,
        private AtualizarStatusAssinatura $atualizarStatusAssinaturaAction
    ) {}

    public function execute(Proposta $proposta)
    {
        return DB::transaction(function () use ($proposta) {
            $this->atualizarStatusPropostaAction->execute(
                $proposta,
                StatusProposta::ASSINADO
            );

            return $this->atualizarStatusAssinaturaAction->execute(
                $proposta,
                StatusAssinatura::ASSINADO
            );
        });


    }
}
