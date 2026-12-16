<?php

namespace App\Http\Controllers\Web\Estoque;

use App\Http\Controllers\Controller;

use App\Queries\EstoqueQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EstoqueConsultaController extends Controller
{

    public function index(EstoqueQuery $estoqueQuery)
    {
        $dataUploadEstoque = $estoqueQuery->dataDoUploadDoEstoque();
        
        return Inertia::render(
            'estoque/Consulta',
            [
                'dataUploadEstoque' => array_first($dataUploadEstoque),
            ]
        );
    }

    public function buscarPorSeuNumero(Request $request, EstoqueQuery $estoqueQuery): JsonResponse
    {
        $seuNumero = $request->string('seu_numero')->toString();

        $registros = $seuNumero != ''
            ? $estoqueQuery->buscarPorSeuNumero($seuNumero)
            : [];

        return response()->json(['registros' => $registros]);
    }
}
