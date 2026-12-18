<?php

namespace App\Http\Controllers\Web\Estoque;

use App\Http\Controllers\Controller;
use App\Http\Requests\Estoque\ImportarEstoqueRequest;
use App\Services\Estoque\ImportarEstoqueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ImportarController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('estoque/Importar');
    }

    public function store(
        ImportarEstoqueRequest $request,
        ImportarEstoqueService $importarEstoqueService
    ): RedirectResponse {
        $importarEstoqueService->importar($request->file('arquivo'));

        // O resultado (total inserido) a tela lê em progresso(), não na sessão.
        return back();
    }

    public function progresso(ImportarEstoqueService $importarEstoqueService): JsonResponse
    {
        return response()->json($importarEstoqueService->progresso());
    }
}
