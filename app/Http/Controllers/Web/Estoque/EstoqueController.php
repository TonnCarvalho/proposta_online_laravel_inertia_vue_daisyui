<?php

namespace App\Http\Controllers\Web\Estoque;

use App\Http\Controllers\Controller;
use App\Queries\EstoqueQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EstoqueController extends Controller
{

    public function index()
    {
        return Inertia::render('estoque/Index');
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
