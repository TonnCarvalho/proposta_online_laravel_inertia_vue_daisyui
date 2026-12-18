# Importação de estoque (RAR + CSV) com Laravel, Inertia e Vue

> Baseado no arquivo real `estoque_exemplo.csv`: separador `;`, codificação **Windows-1252**, datas `dd/mm/aaaa`, valores como `256,08` ou `100`, 48 colunas. A tabela `estoque` já existe (model `App\Models\Estoque`, chave `id_estoque`). Versão **simples**: sem fila, sem Job, sem Cache, sem tabela de controle.

## 1. A ideia geral

Tudo acontece **no próprio request do upload**. Enquanto ele roda, a tela faz uma segunda requisição pequena, a cada 2 segundos, só para perguntar "em quanto está?".

```
Navegador ──POST arquivo──▶ store()  ── extrai ─▶ lê linha a linha ─▶ insere em estoque_novo ─▶ troca as tabelas
    │                                     └─ grava o percentual num arquivo JSON a cada 1000 linhas
    │
    └──GET a cada 2s──────▶ progresso() ── lê esse arquivo e devolve em JSON
```

| Peça | Arquivo | Responsabilidade |
|---|---|---|
| Form Request | `Http/Requests/Estoque/ImportarEstoqueRequest.php` | validar o upload |
| Controller | `Http/Controllers/Web/Estoque/EnviarController.php` | receber e responder, sem regra |
| Service | `Services/Estoque/ImportarEstoqueService.php` | orquestrar os passos |
| Actions | `Action/Estoque/*` | cada uma faz **uma** coisa |
| Query | `Queries/EstoqueQuery.php` | todo o SQL da tabela `estoque` |

**Sobre o "não impactar o servidor":** sem fila, um processo do PHP fica ocupado com a importação até ela terminar, mas os outros continuam atendendo normalmente. O que deixa isso leve é a forma de ler: **uma linha por vez**. Testei com 300 mil linhas: cerca de **11 s e 2 MB de memória** para ler e normalizar, mais o tempo dos inserts. Mesmo assim, importe fora do horário de pico, porque o banco recebe os inserts.

## 2. De onde vem cada coluna

Fica em `NormalizarLinhaEstoqueAction`:

| Tabela `estoque` | Coluna do CSV | Normalização |
|---|---|---|
| `nome` | `NOME_SACADO` | Windows-1252 → UTF-8 |
| `cpf` | `DOC_SACADO` | nenhuma (fica `508.000.000-87`) |
| `num_proposta` | `SEU_NUMERO` | nenhuma |
| `data_aquisicao` | `DATA_AQUISICAO` | `21/09/2026` → `2026-09-21` |
| `situacao` | `SITUACAO_RECEBIVEL` | nenhuma |
| `valor_nominal` | `VALOR_NOMINAL` | `256,08` → `256.08` |
| `valor_presente` | `VALOR_PRESENTE` | `256,08` → `256.08` |
| `valor_aquisicao` | `VALOR_AQUISICAO` | `234,5` → `234.5` |
| `data_vencimento` | `DATA_VENCIMENTO_AJUSTADA` | data |
| `data_upload` | `DATA_REFERENCIA` | data |

**Confira três escolhas:** `data_vencimento` usa a data **ajustada** (há também a `ORIGINAL`); `data_upload` usa a `DATA_REFERENCIA` do arquivo (é o "Estoque de: ..." da tela); e o CPF é salvo com pontos e traço, como vem.

`SEU_NUMERO` (`3001559002`) = proposta `30015590` + parcela `02`. Por isso encaixa na sua `buscarPorSeuNumero`, que usa `like $seuNumero . '__'`.

## 3. Preparação (fora da pasta `app`)

**Extrator de RAR.** O PHP não abre RAR sozinho; chamamos o programa `unrar`.

- Windows/Laragon: instale o WinRAR (ele traz o `UnRAR.exe`).
- Linux: `sudo apt install unrar`.

`.env`

```env
UNRAR_PATH='C:\Program Files\WinRAR\UnRAR.exe'
```

Use **aspas simples** (ou barras `/`). Dentro de aspas duplas, o `.env` trata `\` como escape e dá "unexpected escape sequence".

`config/services.php` (adicione no array)

```php
'unrar' => [
    'path' => env('UNRAR_PATH', 'unrar'),
],
```

**Upload grande.** No `php.ini`: `upload_max_filesize = 200M` e `post_max_size = 210M`.

**Tempo do servidor web.** O PHP fica sem limite de tempo (o Service chama `set_time_limit(0)`), mas o Apache/Nginx também tem o seu: no Apache, `Timeout 600`; no Nginx, `fastcgi_read_timeout 600;`.


**Duas requisições ao mesmo tempo.** O upload e o "em quanto está?" rodam juntos. O Apache/Nginx do Laragon faz isso. O `php artisan serve` atende uma por vez, então nele a barra só anda no final.

**Rotas** `routes/web.php`

```php
use App\Http\Controllers\Web\Estoque\EnviarController;

Route::middleware('auth')->group(function () {
    Route::get('/estoque/enviar', [EnviarController::class, 'index'])->name('estoque.enviar');
    Route::post('/estoque/enviar', [EnviarController::class, 'store'])->name('estoque.enviar.store');
    Route::get('/estoque/enviar/progresso', [EnviarController::class, 'progresso'])->name('estoque.enviar.progresso');
});
```

(Se você já tem a rota GET de `index`, mantenha o nome que já usa e só adicione as outras duas.)

## 4. O código, peça por peça

Os arquivos já estão na sua pasta `app`. Aqui vai o **porquê** de cada um.

### Controller: só recebe e responde

- `store` chama o Service e volta com `back()`. **Não** usamos `->with(...)` (flash na sessão): o polling também passa pela sessão e "consumiria" o flash antes da tela recarregar, e a mensagem de sucesso sumiria.
- `index` só renderiza a página.
- `progresso` devolve o JSON `{ progresso, total_inseridos, concluido, erro }`. Ele serve para a barra **e** para o resultado final.

### Service: o roteiro

`importar()` faz tudo, nesta ordem:

1. **Trava de arquivo** (`flock` em `storage/app/importacao-estoque.lock`): se outro request já está importando, devolve erro no campo. Não usa tabela nenhuma, e o sistema operacional solta a trava sozinho quando o request termina, mesmo se o PHP morrer no meio.
2. `set_time_limit(0)`: tira o limite de 30 s do PHP. `ignore_user_abort(true)`: se o usuário fechar a aba, o PHP termina o trabalho e a limpeza.
3. **Copia** o upload para `storage/app/tmp/importacao-estoque/estoque.rar` e extrai. Copiar, e não mover: se algo der erro, a página de erro do Laravel ainda tenta ler o arquivo temporário do upload, e quebra com "file does not exist" escondendo o erro real.
4. Cria `estoque_novo`, insere **em lotes de 1000** (300 `INSERT` em vez de 300 mil) e, a cada lote, grava o percentual em `storage/app/importacao-estoque-progresso.json` (ex.: `{"progresso":42,"total_inseridos":126000}`).
5. Troca as tabelas e devolve o total.

Se uma Action lançar `DomainException` (data inválida, RAR corrompido...), o Service transforma em `ValidationException`. O Inertia entende isso e a mensagem aparece em `form.errors.arquivo`, embaixo do input.

No sucesso, grava `{"progresso":100,"total_inseridos":300000,"concluido":true}`. No erro, grava a mensagem em `erro`. **O arquivo não é apagado no final**: ele guarda o resultado, e a próxima importação sobrescreve.

`progresso()` lê esse arquivo. Se pegar o arquivo no meio de uma gravação, o JSON vem inválido e ele devolve `[]`; a tela ignora essa leitura (em vez de piscar "0%").

O `finally` roda com sucesso **ou** com erro: apaga `estoque_novo` e a pasta temporária, e solta a trava (`flock($trava, LOCK_UN)`). Se der erro, `estoque` continua intacto.

### Actions: uma tarefa cada

- `ExtrairCsvDoRarAction` chama o `unrar` com `Process`. O comando vai em **array**, assim o Laravel escapa cada parte e ninguém injeta comando pelo nome do arquivo.
- `LerCsvAction` usa **`yield`** (um *Generator*): entrega uma linha por vez, sem carregar o arquivo inteiro na memória. Com `file()` seriam centenas de MB. Ela também converte de Windows-1252 para UTF-8 (era isso o `ASSOCIA��O`).
- `NormalizarLinhaEstoqueAction` escolhe as 9 colunas e converte datas e valores. Valor sai como **texto** (`"256.08"`) para o `DECIMAL` não perder centavos com `float`. A data é conferida de volta, para recusar `31/02/2026`.

### Query: todo o SQL do estoque

```sql
CREATE TABLE estoque_novo LIKE estoque;           -- cópia vazia, mesmas colunas e índices
RENAME TABLE estoque TO estoque_antigo,
             estoque_novo TO estoque;            -- as duas trocas juntas, num instante
DROP TABLE estoque_antigo;
```

Por que não `DROP estoque` e depois `RENAME`? Entre um e outro existiria um momento **sem** a tabela, e a tela de consulta quebraria. O `RENAME` duplo é atômico.

Três cuidados:

- **Não use `CREATE TEMPORARY TABLE`.** Ela só existe na conexão que a criou. Aqui "temporária" é uma tabela normal de vida curta.
- **Se outra tabela tiver chave estrangeira para `estoque`,** a troca falha. Confira antes.
- **O que for alterado em `estoque` durante a importação se perde** na troca.

## 5. Front end e a barra de carregamento

São **duas esperas diferentes**, então são duas barras:

1. **Envio do arquivo.** O navegador sabe quantos bytes já mandou. O `useForm` do Inertia expõe isso em `form.progress.percentage`. Não precisa de nada no back end.
2. **Processamento.** Quando o envio chega a 100%, o servidor começa a importar, mas o POST só responde no final. Para saber o andamento nesse meio-tempo:
   - o Service grava o percentual num arquivo JSON a cada lote;
   - a tela chama `GET /estoque/enviar/progresso` a cada 2 s com `setInterval` + `fetch` (isso se chama **polling**);
   - quando o POST termina (`onFinish`), o polling para e a tela faz **uma última consulta** para pegar o resultado (`concluido` + `total_inseridos`, ou `erro`).

Usamos `fetch` e não `router.reload` do Inertia, porque uma nova visita do Inertia poderia cancelar o POST que ainda está rodando.

**Rotas no Vue:** o exemplo abaixo usa as funções do **Wayfinder** (`store()`, `progresso.url()`). O `route()` do Ziggy também funciona no projeto: `form.post(route('estoque.enviar.store'), {...})` e `fetch(route('estoque.enviar.progresso'))`. A versão gravada em `resources/js/pages/estoque/Enviar.vue` usa `route()` e o layout do projeto (`AppLayout`, `PageHeader`, `Card`).

**`preserveState: true` é obrigatório aqui.** Depois do POST, o `back()` faz o Inertia carregar a página de novo. Sem preservar o estado, ele cria um componente novo, e o `andamento` (onde está o `concluido` e o total) volta ao valor inicial: a mensagem de sucesso nunca aparece.

De onde sai o percentual? Dos **bytes lidos**: `ftell()` (posição no arquivo) ÷ `filesize()` (tamanho total). Assim não precisamos contar as 300 mil linhas antes de começar.

`resources/js/Pages/estoque/Enviar.vue`

`sucesso` exige `!form.hasErrors`: se o Form Request barrar o arquivo, o Service nem roda, e o arquivo de progresso ainda tem o resultado da importação **anterior**. Sem essa checagem, a tela mostraria um sucesso antigo.

## 6. Como testar

1. Numa **cópia** do banco, compacte o `estoque_exemplo.csv` (6 linhas) em RAR e importe. Deve dizer "6 registros inseridos".
2. Troque uma data para `31/02/2026`, importe de novo e confira: a mensagem aponta a linha, e o `estoque` anterior continua lá.
3. Só então teste o arquivo de 300 mil linhas, já no Apache/Nginx (não no `artisan serve`).

Se um dia ficar lento demais, o próximo passo é o `LOAD DATA LOCAL INFILE` do MySQL. É bem mais rápido, mas exige habilitar `local_infile` e muda a forma de normalizar. Comece pelos lotes e meça.