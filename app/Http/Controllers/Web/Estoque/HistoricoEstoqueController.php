<?php

namespace App\Http\Controllers\Web\Estoque;

use App\Http\Controllers\Controller;
use App\Http\Requests\Estoque\ExportarHistoricoRequest;
use App\Services\Estoque\HistoricoEstoqueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HistoricoEstoqueController extends Controller
{
    public function __construct(
        private HistoricoEstoqueService $historicoEstoqueService
    ) {}

    /**
     * Lista os arquivos salvos da proposta.
     */
    public function index(string $seuNumero): JsonResponse
    {
        return response()->json([
            'arquivos' => $this->historicoEstoqueService->listar($seuNumero),
        ]);
    }

    /**
     * Gera e salva o .xlsx com as parcelas marcadas.
     */
    public function store(ExportarHistoricoRequest $request): JsonResponse
    {
        $arquivo = $this->historicoEstoqueService->exportar(
            $request->validated('seu_numero'),
            $request->validated('ids')
        );

        return response()->json(['arquivo' => $arquivo], 201);
    }

    /**
     * Baixa um arquivo salvo.
     */
    public function download(string $seuNumero, string $arquivo): StreamedResponse
    {
        $caminho = $this->historicoEstoqueService->caminho($seuNumero, $arquivo);

        if (! Storage::disk('local')->exists($caminho)) {
            abort(404);
        }

        return Storage::disk('local')->download($caminho);
    }

    /**
     * Exclui um arquivo salvo. 204 = deu certo e não há conteúdo para devolver.
     */
    public function destroy(string $seuNumero, string $arquivo): Response
    {
        $this->historicoEstoqueService->excluir($seuNumero, $arquivo);

        return response()->noContent();
    }
}
