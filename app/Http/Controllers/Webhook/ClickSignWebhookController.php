<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\ClickSignWebhookRequest;
use App\Services\ClickSign\Webhook\ClickSignWebhookService;
use Illuminate\Http\JsonResponse;

class ClickSignWebhookController extends Controller
{
    public function __invoke(
        ClickSignWebhookRequest $request,
        ClickSignWebhookService $service
    ): JsonResponse {
        $mensagem  = $service->processar(
            $request->evento(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => $mensagem,
        ]);
    }
}
