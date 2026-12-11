<?php

namespace App\Services\ClickSign\Webhook;

use App\Action\Proposta\FinalizaAssinaturaPropostaAction;
use App\Enum\ClickSignEventoEnum;
use App\Models\Proposta;

class ClickSignWebhookService
{
    public function __construct(
        private FinalizaAssinaturaPropostaAction $finalizarAssinaturaPropostaAction,
    ) {}

    public function processar(?ClickSignEventoEnum $evento, array $payload): string
    {
        return match ($evento) {
            ClickSignEventoEnum::AUTO_CLOSE => $this->documentoFechado($payload),
            default                         => 'Evento ignorado.',
        };
    }

    //Documento fechado atualiza o status da proposta e assunatura.
    private function documentoFechado(array $payload): string
    {
        if (data_get($payload, 'document.status') !== 'closed') {
            return 'Documento ainda não está fechado.';
        }

        $proposta = Proposta::findOrFail(
            data_get($payload, 'document.template.data.id_proposta')
        );

        $this->finalizarAssinaturaPropostaAction->execute($proposta);

        return 'Status da proposta atualizado com sucesso.';
    }
}
