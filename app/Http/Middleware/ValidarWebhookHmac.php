<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidarWebhookHmac
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $provedor): Response
    {
        $config = config("webhooks.{$provedor}");

        abort_if(
            empty($config['secret']),
            500,
            "Secret do webhook '{$provedor}' não configurada."
        );

        $hashRecebido = $this->extrairHash(
            $request->header($config['header']),
            $config['prefixo'] ?? ''
        );

        $hashCalculado = hash_hmac(
            $config['algoritmo'] ?? 'sha256',
            $request->getContent(),
            $config['secret']
        );

        if (! $hashRecebido || ! hash_equals($hashCalculado, $hashRecebido)) {
            return response()->json([
                'success' => false,
                'message' => 'Assinatura HMAC inválida.',
            ], Response::HTTP_UNAUTHORIZED);
        }
        return $next($request);
    }

    private function extrairHash(?string $header, string $prefixo): ?string
    {
        if (! $header) {
            return null;
        }

        $header = trim($header);

        return $prefixo && str_starts_with($header, $prefixo)
            ? substr($header, strlen($prefixo))
            : $header;
    }
}
