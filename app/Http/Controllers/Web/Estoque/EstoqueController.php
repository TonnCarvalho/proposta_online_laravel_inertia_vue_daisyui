<?php

namespace App\Http\Controllers\Web\Estoque;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EstoqueController extends Controller
{
    public function index()
    {
        return Inertia::render('estoque/Index');
    }
}
