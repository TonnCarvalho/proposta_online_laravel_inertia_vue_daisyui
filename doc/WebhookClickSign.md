config/webhooks.php                                   ← secrets e headers por provedor
app/Http/Middleware/ValidarWebhookHmac.php            ← valida HMAC (reutilizável)
app/Enum/ClickSignEvento.php                          ← eventos do ClickSign
app/Http/Requests/Webhook/ClickSignWebhookRequest.php ← valida o payload
app/Action/Proposta/FinalizarAssinaturaProposta.php   ← regra de negócio
app/Services/ClickSign/Webhook/ClickSignWebhookService.php ← decide o que fazer por evento
app/Http/Controllers/Webhook/ClickSignWebhookController.php ← só orquestra