<?php

namespace App\Services\Estoque;

use App\Action\Estoque\ExtrairCsvDoRarAction;
use App\Action\Estoque\LerCsvAction;
use App\Action\Estoque\NormalizarLinhaEstoqueAction;
use App\Queries\EstoqueQuery;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportarEstoqueService
{
    private const TAMANHO_LOTE = 1000;

    // Arquivos em storage/app usados durante a importação.
    private const ARQUIVO_PROGRESSO = 'app/importacao-estoque-progresso.json';
    private const ARQUIVO_TRAVA = 'app/importacao-estoque.lock';

    public function __construct(
        private ExtrairCsvDoRarAction $extrairCsvDoRarAction,
        private LerCsvAction $lerCsvAction,
        private NormalizarLinhaEstoqueAction $normalizarLinhaEstoqueAction,
        private EstoqueQuery $estoqueQuery,
    ) {}

    /**
     * Importa o RAR e devolve quantos registros foram inseridos.
     */
    public function importar(UploadedFile $arquivo): int
    {
        // Trava de arquivo: só um request importa por vez.
        // LOCK_NB = não espera; se já estiver travado, falha na hora.
        // O sistema solta a trava sozinho quando o request termina, mesmo com erro.
        $trava = fopen(storage_path(self::ARQUIVO_TRAVA), 'c');

        if (! flock($trava, LOCK_EX | LOCK_NB)) {
            fclose($trava);

            throw ValidationException::withMessages([
                'arquivo' => 'Já existe uma importação em andamento.',
            ]);
        }

        // 300 mil linhas passam dos 30s padrão do PHP.
        set_time_limit(0);
        // Se o usuário fechar a aba, o PHP termina o trabalho (e a limpeza).
        ignore_user_abort(true);

        $pasta = storage_path('app/tmp/importacao-estoque');
        File::deleteDirectory($pasta);
        File::ensureDirectoryExists($pasta);

        try {
            $this->salvarProgresso(0, 0);

            // Copia o upload para a nossa pasta, com extensão .rar (o unrar exige).
            // Copiar (e não mover) mantém o temporário do PHP intacto até o fim do request.
            $rar = $pasta . DIRECTORY_SEPARATOR . 'estoque.rar';
            File::copy($arquivo->getRealPath(), $rar);

            $csv = $this->extrairCsvDoRarAction->execute($rar, $pasta);

            $this->estoqueQuery->criarTabelaNova();

            $total = $this->inserirEmLotes($csv);

            if ($total === 0) {
                throw new DomainException('O CSV não tem registros. O estoque atual foi mantido.');
            }

            $this->estoqueQuery->trocarTabelas();

            // O resultado fica no arquivo: é dele que a tela lê a mensagem de sucesso.
            $this->salvarProgresso(100, $total, concluido: true);

            return $total;
        } catch (DomainException $e) {
            $this->salvarProgresso(0, 0, erro: $e->getMessage());

            // Erros "nossos" viram erro do campo, e aparecem embaixo do input.
            throw ValidationException::withMessages(['arquivo' => $e->getMessage()]);
        } catch (Throwable $e) {
            $this->salvarProgresso(0, 0, erro: 'Erro inesperado. Consulte o log.');

            throw $e;
        } finally {
            // Executa com sucesso ou com erro: não deixa lixo para trás.
            // O arquivo de progresso NÃO é apagado: ele guarda o resultado.
            $this->estoqueQuery->removerTabela('estoque_novo');
            File::deleteDirectory($pasta);
            flock($trava, LOCK_UN);
            fclose($trava);
        }
    }

    /**
     * Lido pela tela durante e logo depois da importação.
     */
    public function progresso(): array
    {
        $caminho = storage_path(self::ARQUIVO_PROGRESSO);

        if (! File::exists($caminho)) {
            return $this->dadosProgresso(0, 0);
        }

        // Se pegar o arquivo no meio de uma gravação, o JSON vem inválido.
        // Devolvemos vazio e a tela ignora essa leitura (não pisca "0%").
        return json_decode(File::get($caminho), true) ?? [];
    }

    private function salvarProgresso(
        int $progresso,
        int $totalInseridos,
        bool $concluido = false,
        ?string $erro = null
    ): void {
        File::put(
            storage_path(self::ARQUIVO_PROGRESSO),
            json_encode($this->dadosProgresso($progresso, $totalInseridos, $concluido, $erro))
        );
    }

    private function dadosProgresso(
        int $progresso,
        int $totalInseridos,
        bool $concluido = false,
        ?string $erro = null
    ): array {
        return [
            'progresso' => $progresso,
            'total_inseridos' => $totalInseridos,
            'concluido' => $concluido,
            'erro' => $erro,
        ];
    }

    private function inserirEmLotes(string $csv): int
    {
        $lote = [];
        $total = 0;

        foreach ($this->lerCsvAction->execute($csv) as $numeroLinha => [$linha, $percentual]) {
            try {
                $lote[] = $this->normalizarLinhaEstoqueAction->execute($linha);
            } catch (DomainException $e) {
                throw new DomainException("Linha {$numeroLinha}: {$e->getMessage()}");
            }

            if (count($lote) === self::TAMANHO_LOTE) {
                $this->estoqueQuery->inserirNaTabelaNova($lote);
                $total += count($lote);
                $lote = [];

                // Para em 99: os 100% só depois da troca das tabelas.
                $this->salvarProgresso(min($percentual, 99), $total);
            }
        }

        if ($lote !== []) {
            $this->estoqueQuery->inserirNaTabelaNova($lote);
            $total += count($lote);
        }

        return $total;
    }
}
