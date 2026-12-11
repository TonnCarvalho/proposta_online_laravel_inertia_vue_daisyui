# Webhook ClickSign — Documentação

Dec 11, 2026 · @Cleiton Carvalho

## Visão geral

O webhook do ClickSign, que antes era uma classe única com `header()`, `echo` e `exit`, passou a ser dividido em camadas do Laravel. Cada camada tem uma única responsabilidade, e a validação do HMAC virou um middleware reutilizável por qualquer provedor de webhook.

| Camada | Arquivo | Responsabilidade |
| --- | --- | --- |
| Config | `config/webhooks.php` | Secret, header, prefixo e algoritmo de cada provedor |
| Middleware | `app/Http/Middleware/ValidarWebhookHmac.php` | Autentica a requisição pela assinatura HMAC |
| Enum | `app/Enum/ClickSignEvento.php` | Lista os eventos do ClickSign tratados pelo sistema |
| Form Request | `app/Http/Requests/Webhook/ClickSignWebhookRequest.php` | Valida o formato do payload |
| Controller | `app/Http/Controllers/Webhook/ClickSignWebhookController.php` | Liga a Request ao Service e devolve o JSON |
| Service | `app/Services/ClickSign/Webhook/ClickSignWebhookService.php` | Decide o que fazer em cada evento |
| Action | `app/Action/Proposta/FinalizarAssinaturaProposta.php` | Marca a proposta e a assinatura como assinadas |

O arquivo antigo `app/Services/ClickSign/Webhook/ClickSign.php` deve ser removido depois da migração.

### Fluxo da requisição

1. O ClickSign faz `POST /api/webhooks/clicksign` com o header `Content-Hmac`.
2. O middleware `webhook.hmac:clicksign` calcula o HMAC do corpo e compara. Se não bater, responde **401**.
3. O `ClickSignWebhookRequest` valida o payload. Se estiver inválido (inclusive JSON quebrado), responde **422**.
4. O controller chama o service com o evento (enum) e os dados validados.
5. O service escolhe o tratamento pelo evento. Evento desconhecido responde **200** com "Evento ignorado."
6. No `auto_close` com documento `closed`, a action atualiza a proposta dentro de uma transação e o controller responde **200**.

## Configuração: .env e config/webhooks.php

A secret saiu do código e foi para o `.env`. O arquivo `config/webhooks.php` agrupa os dados de cada provedor, e assim o middleware não precisa conhecer nenhum provedor específico.

```env
CLICKSIGN_WEBHOOK_SECRET=sua_secret_aqui
```

```php
<?php

return [
    'clicksign' => [
        'secret'    => env('CLICKSIGN_WEBHOOK_SECRET'),
        'header'    => 'Content-Hmac',
        'prefixo'   => 'sha256=',
        'algoritmo' => 'sha256',
    ],
];
```

| Chave | Tipo | Significado |
| --- | --- | --- |
| `clicksign` | array | Nome do provedor. É o mesmo texto passado ao middleware em `webhook.hmac:clicksign` |
| `secret` | string | Chave compartilhada com o ClickSign, lida do `.env` |
| `header` | string | Header HTTP onde o ClickSign envia o hash (`Content-Hmac`) |
| `prefixo` | string | Texto antes do hash no header (`sha256=`), removido antes da comparação |
| `algoritmo` | string | Algoritmo usado no `hash_hmac` (`sha256`) |

A secret antiga estava escrita direto no código. Se esse código já foi para algum repositório, gere uma secret nova no painel do ClickSign. Em produção, rode `php artisan config:cache` depois de mudar o `.env`.

## Middleware ValidarWebhookHmac

O middleware autentica o webhook antes de qualquer outra camada: se o HMAC não bater, a requisição para ali com **401**. Ele é genérico porque recebe o nome do provedor como parâmetro e busca o resto no config.

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidarWebhookHmac
{
    public function handle(Request $request, Closure $next, string $provedor): Response
    {
        $config = config("webhooks.{$provedor}");

        abort_if(empty($config['secret']), 500, "Secret do webhook '{$provedor}' não configurada.");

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
```

### Métodos

**`handle(Request $request, Closure $next, string $provedor): Response`**: é o método que o Laravel chama em toda requisição da rota. Ele valida o HMAC e, se estiver tudo certo, passa a requisição adiante com `$next($request)`.

**`extrairHash(?string $header, string $prefixo): ?string`**: limpa o valor do header. Tira os espaços e remove o prefixo `sha256=` quando ele existe. Retorna `null` se o header não veio.

### Parâmetros e variáveis

| Nome | Tipo | Significado |
| --- | --- | --- |
| `$request` | `Request` | Requisição enviada pelo ClickSign |
| `$next` | `Closure` | Próxima etapa do pipeline (outro middleware ou o controller) |
| `$provedor` | `string` | Texto depois dos dois-pontos na rota (`webhook.hmac:clicksign` dá `clicksign`) |
| `$config` | `array` | Bloco do provedor em `config/webhooks.php` |
| `$hashRecebido` | `?string` | Hash que o ClickSign mandou no header, já sem o prefixo |
| `$hashCalculado` | `string` | Hash que nós calculamos com o corpo bruto e a secret |
| `$header` | `?string` | Valor bruto do header, dentro de `extrairHash` |
| `$prefixo` | `string` | Prefixo a remover, dentro de `extrairHash` |

### Pontos importantes

- `$request->getContent()` devolve o corpo **bruto**, igual ao antigo `file_get_contents('php://input')`. O HMAC tem que ser calculado sobre o texto exato que chegou, nunca sobre o array já decodificado.
- `hash_equals()` compara em tempo constante. Isso evita ataques que medem o tempo da comparação para adivinhar o hash, coisa que um `===` permitiria.
- O `abort_if` gera **500** quando a secret não está configurada. É erro de configuração do servidor, não culpa de quem chamou.

### Registro do alias

O alias `webhook.hmac` é registrado em `bootstrap/app.php` e usado nas rotas:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'webhook.hmac' => ValidarWebhookHmac::class,
    ]);
})
```

## Enum ClickSignEvento

O enum troca a string solta `'auto_close'` por um tipo do PHP. Assim o editor sugere os valores, um erro de digitação aparece logo, e para tratar um evento novo basta acrescentar um `case`.

```php
<?php

namespace App\Enum;

enum ClickSignEvento: string
{
    case AUTO_CLOSE = 'auto_close';
    // case SIGN = 'sign';
    // case CANCEL = 'cancel';
}
```

| Item | Significado |
| --- | --- |
| `: string` | É um *backed enum*: cada caso tem um valor em texto, igual ao que vem no payload |
| `AUTO_CLOSE` | Evento disparado quando todos assinaram e o documento foi fechado |
| `'auto_close'` | Valor exato de `event.name` no JSON do ClickSign |

O método nativo `ClickSignEvento::tryFrom('auto_close')` devolve o caso correspondente. Quando o texto não existe no enum, devolve `null` sem lançar exceção, e é isso que o Form Request usa.

## Form Request ClickSignWebhookRequest

O Form Request valida o formato do payload antes do controller. Ele substitui os `if` manuais de JSON inválido e de `id_proposta` ausente: JSON quebrado chega como dados vazios e é barrado pela regra `required`.

```php
<?php

namespace App\Http\Requests\Webhook;

use App\Enum\ClickSignEvento;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClickSignWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a autenticação já foi feita pelo middleware HMAC
    }

    public function rules(): array
    {
        return [
            'event.name'                         => ['required', 'string'],
            'document.status'                    => ['nullable', 'string'],
            'document.template.data.id_proposta' => ['required_if:event.name,auto_close', 'integer'],
        ];
    }

    public function evento(): ?ClickSignEvento
    {
        return ClickSignEvento::tryFrom($this->input('event.name'));
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Payload inválido.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
```

### Métodos

**`authorize(): bool`**: diz se quem chamou pode fazer a requisição. Retorna `true` porque a autenticação já foi feita pelo middleware HMAC.

**`rules(): array`**: define as regras de validação. A notação com ponto (`event.name`) acessa campos aninhados do JSON.

**`evento(): ?ClickSignEvento`**: lê `event.name` e converte para o enum. Devolve `null` quando o evento não está no enum, e o service trata esse caso como "evento ignorado".

**`failedValidation(Validator $validator): void`**: sobrescreve o comportamento padrão do Laravel, que é redirecionar (302) quando a validação falha. Aqui ele lança uma `HttpResponseException` com JSON **422**, porque o ClickSign não envia `Accept: application/json` e não segue redirect.

### Regras de validação

| Campo | Regras | Significado |
| --- | --- | --- |
| `event.name` | `required`, `string` | Nome do evento, sempre obrigatório |
| `document.status` | `nullable`, `string` | Status do documento (`closed`, `running` etc.), pode faltar |
| `document.template.data.id_proposta` | `required_if:event.name,auto_close`, `integer` | ID da proposta. É obrigatório só quando o evento é `auto_close` |

### Variáveis

| Nome | Tipo | Significado |
| --- | --- | --- |
| `$validator` | `Validator` | Objeto com o resultado da validação. `$validator->errors()` lista os campos que falharam |
| `$this->input('event.name')` | `mixed` | Leitura de um campo do payload pela notação com ponto |

## Action FinalizarAssinaturaProposta

A action faz a regra de negócio: marca a proposta como assinada e a assinatura como concluída. Ela reaproveita as duas actions que já existiam e roda as duas dentro de uma transação, então ou atualiza as duas ou nenhuma.

```php
<?php

namespace App\Action\Proposta;

use App\Enum\StatusAssinatura;
use App\Enum\StatusProposta;
use App\Models\Proposta;
use Illuminate\Support\Facades\DB;

class FinalizarAssinaturaProposta
{
    public function __construct(
        private AtualizarStatusProposta $atualizarStatusProposta,
        private AtualizarStatusAssinatura $atualizarStatusAssinatura,
    ) {}

    public function execute(Proposta $proposta): Proposta
    {
        return DB::transaction(function () use ($proposta) {
            $this->atualizarStatusProposta->execute($proposta, StatusProposta::ASSINADO);

            return $this->atualizarStatusAssinatura->execute($proposta, StatusAssinatura::ASSINADO);
        });
    }
}
```

### Métodos

**`__construct(...)`**: recebe as duas actions por injeção de dependência. O Laravel cria as instâncias sozinho, sem `new`. O `private` no parâmetro (*constructor property promotion*) já declara e preenche a propriedade.

**`execute(Proposta $proposta): Proposta`**: atualiza os dois status e devolve a proposta já recarregada do banco.

### Propriedades e variáveis

| Nome | Tipo | Significado |
| --- | --- | --- |
| `$atualizarStatusProposta` | `AtualizarStatusProposta` | Action existente que grava `status_proposta` |
| `$atualizarStatusAssinatura` | `AtualizarStatusAssinatura` | Action existente que grava `status_assinatura` |
| `$proposta` | `Proposta` | Model da proposta que será atualizada |
| `StatusProposta::ASSINADO` | enum, valor `7` | Substitui o número mágico 7 do código antigo |
| `StatusAssinatura::ASSINADO` | enum, valor `3` | Substitui o número mágico 3 do código antigo |

`DB::transaction()` abre a transação, executa a closure e faz commit. Se qualquer linha lançar exceção, ele faz rollback e relança o erro. O `use ($proposta)` leva a variável para dentro da closure.

## Service ClickSignWebhookService

O service decide o que fazer com cada evento. O `match` funciona como um roteador, e o service recebe dados em vez da Request, então não fica preso ao HTTP e pode ser chamado de um job ou de um teste.

```php
<?php

namespace App\Services\ClickSign\Webhook;

use App\Action\Proposta\FinalizarAssinaturaProposta;
use App\Enum\ClickSignEvento;
use App\Models\Proposta;

class ClickSignWebhookService
{
    public function __construct(
        private FinalizarAssinaturaProposta $finalizarAssinatura,
    ) {}

    public function processar(?ClickSignEvento $evento, array $payload): string
    {
        return match ($evento) {
            ClickSignEvento::AUTO_CLOSE => $this->documentoFechado($payload),
            default                     => 'Evento ignorado.',
        };
    }

    private function documentoFechado(array $payload): string
    {
        if (data_get($payload, 'document.status') !== 'closed') {
            return 'Documento ainda não está fechado.';
        }

        $proposta = Proposta::findOrFail(
            data_get($payload, 'document.template.data.id_proposta')
        );

        $this->finalizarAssinatura->execute($proposta);

        return 'Status da proposta atualizado com sucesso.';
    }
}
```

### Métodos

**`__construct(FinalizarAssinaturaProposta $finalizarAssinatura)`**: recebe a action por injeção de dependência.

**`processar(?ClickSignEvento $evento, array $payload): string`**: é o ponto de entrada público. Escolhe o tratamento pelo evento e devolve a mensagem que vai na resposta. Evento `null` ou sem tratamento cai no `default`.

**`documentoFechado(array $payload): string`**: trata o `auto_close`. Confere se o documento está `closed`, busca a proposta e chama a action.

### Parâmetros e variáveis

| Nome | Tipo | Significado |
| --- | --- | --- |
| `$finalizarAssinatura` | `FinalizarAssinaturaProposta` | Action que grava os status de assinado |
| `$evento` | `?ClickSignEvento` | Evento já convertido para enum, ou `null` se for desconhecido |
| `$payload` | `array` | Dados validados pelo Form Request (`$request->validated()`) |
| `$proposta` | `Proposta` | Proposta encontrada pelo `id_proposta` do payload |

### Funções usadas

- `match` compara por identidade (`===`) e devolve um valor. É mais curto e mais seguro que um `switch`.
- `data_get($payload, 'a.b.c')` lê um campo aninhado do array pela notação com ponto e devolve `null` se algum nível não existir, sem erro de índice.
- `Proposta::findOrFail($id)` busca pela chave primária (`id_proposta`) e lança `ModelNotFoundException` quando não encontra, e o Laravel responde **404**.

## Controller ClickSignWebhookController

O controller só orquestra: recebe a Request já autenticada e validada, chama o service e devolve o JSON. Ele não tem regra de negócio, validação nem `try/catch`.

```php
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
        $mensagem = $service->processar($request->evento(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => $mensagem,
        ]);
    }
}
```

### Método

**`__invoke(ClickSignWebhookRequest $request, ClickSignWebhookService $service): JsonResponse`**: é o único método de um controller *invokable*, o mesmo padrão dos outros controllers do projeto. A rota aponta para a classe, sem nome de método. Quando o Laravel injeta o `ClickSignWebhookRequest`, a validação já roda antes de o método começar.

### Parâmetros e variáveis

| Nome | Tipo | Significado |
| --- | --- | --- |
| `$request` | `ClickSignWebhookRequest` | Request já validada |
| `$service` | `ClickSignWebhookService` | Service injetado pelo container |
| `$mensagem` | `string` | Texto devolvido pelo service, que vai no campo `message` |
| `$request->evento()` | `?ClickSignEvento` | Evento convertido para enum |
| `$request->validated()` | `array` | Só os campos que passaram nas regras do Form Request |

No código antigo havia um `try/catch` que devolvia `$e->getMessage()`, expondo detalhes internos para quem chamava. Agora o erro sobe para o handler do Laravel, que grava no log e responde **500** genérico.

## Rota, registro do middleware e CSRF

A rota liga a URL ao controller e aplica o middleware com o nome do provedor. Webhook não tem sessão nem token CSRF, por isso precisa ficar fora da verificação de CSRF.

**Opção 1 — `routes/api.php`** (recomendada). Essas rotas não passam pelo CSRF. No Laravel 11+, se o arquivo não existir, rode `php artisan install:api`. A URL fica `/api/webhooks/clicksign`.

```php
use App\Http\Controllers\Webhook\ClickSignWebhookController;

Route::post('webhooks/clicksign', ClickSignWebhookController::class)
    ->middleware('webhook.hmac:clicksign')
    ->name('webhooks.clicksign');
```

**Opção 2 — `routes/web.php`** com exceção de CSRF. É a configuração usada no projeto:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'webhook.hmac' => ValidarWebhookHmac::class,
    ]);
    $middleware->validateCsrfTokens(except: ['webhooks/*']);
})
```

| Item | Significado |
| --- | --- |
| `alias([...])` | Dá o nome curto `webhook.hmac` à classe do middleware |
| `validateCsrfTokens(except: [...])` | Lista de caminhos que pulam a verificação de CSRF |
| `'webhooks/*'` | Caminho sem a `/` inicial. O `*` cobre qualquer webhook futuro (`webhooks/asaas` etc.) |
| `webhook.hmac:clicksign` | Alias + parâmetro: o texto depois dos `:` chega no `$provedor` do middleware |
| `->name('webhooks.clicksign')` | Nome da rota, para usar com `route('webhooks.clicksign')` |

O padrão do `except` precisa bater com a URL completa da rota. Se ela estiver dentro de um `Route::prefix('algo')`, o padrão vira `'algo/webhooks/*'`. Em rotas do `api.php` o `except` não faz nada e pode sair.

Liberar o CSRF não deixa a rota aberta: quem a protege é o middleware HMAC, que recusa qualquer requisição sem a assinatura correta.

## Como estender e pontos de atenção

### Novo evento do ClickSign

1. Acrescente o `case` em `ClickSignEvento` (ex.: `case CANCEL = 'cancel';`).
2. Adicione uma linha no `match` do service: `ClickSignEvento::CANCEL => $this->documentoCancelado($payload),`.
3. Crie o método privado e, se houver regra de negócio, uma Action nova.
4. Se o evento exigir campos novos, inclua as regras no `ClickSignWebhookRequest`.

### Novo provedor de webhook

1. Adicione o bloco do provedor em `config/webhooks.php` e a secret no `.env`.
2. Use o mesmo middleware na rota: `->middleware('webhook.hmac:asaas')`.
3. Crie o Form Request, o Service e o Controller do provedor, no mesmo padrão.

O middleware só serve se o provedor assinar o corpo bruto com HMAC. Provedores que usam token fixo no header precisam de outro middleware.

### Respostas HTTP

| Situação | Quem responde | Status |
| --- | --- | --- |
| HMAC ausente ou inválido | Middleware | 401 |
| Secret não configurada | Middleware | 500 |
| Payload inválido ou JSON quebrado | Form Request | 422 |
| Proposta não encontrada | `findOrFail` | 404 |
| Evento desconhecido | Service | 200, "Evento ignorado." |
| `auto_close` com documento não fechado | Service | 200, "Documento ainda não está fechado." |
| Proposta atualizada | Controller | 200 |
| Erro inesperado | Handler do Laravel | 500 |

### Pontos de atenção

- O ClickSign reenvia o webhook quando recebe resposta diferente de 2xx. Com o `findOrFail`, uma proposta inexistente gera 404 e vários reenvios. Para parar os reenvios, troque por `find()` e retorne 200 com uma mensagem.
- Um reenvio do mesmo `auto_close` não causa problema, porque gravar o status de assinado de novo dá o mesmo resultado.
- Gere uma secret nova no painel do ClickSign se a antiga já esteve em algum repositório.
