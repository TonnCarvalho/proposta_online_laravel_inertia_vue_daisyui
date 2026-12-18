<?php

namespace App\Services\Estoque;

use App\Exports\HistoricoEstoqueExport;
use App\Queries\EstoqueQuery;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class HistoricoEstoqueService
{
    // Disco privado (storage/app/private): o arquivo tem CPF, não pode ter URL pública.
    private const DISCO = 'local';

    public function __construct(
        private EstoqueQuery $estoqueQuery
    ) {}

    /**
     * Gera o .xlsx com as parcelas marcadas, salva e devolve os dados do arquivo.
     */
    public function exportar(string $seuNumero, array $ids): array
    {
        $parcelas = $this->parcelasSelecionadas($seuNumero, $ids);

        $nome = "historico_{$seuNumero}_" . now()->format('Y-m-d_His_v') . '.xlsx';
        $caminho = $this->caminho($seuNumero, $nome);

        if (! Excel::store(new HistoricoEstoqueExport($parcelas), $caminho, self::DISCO)) {
            throw new RuntimeException("Não foi possível salvar o arquivo {$caminho}.");
        }

        return $this->dadosArquivo($seuNumero, $caminho);
    }

    /**
     * Arquivos já gerados para a proposta, do mais novo para o mais antigo.
     */
    public function listar(string $seuNumero): array
    {
        return collect(Storage::disk(self::DISCO)->files($this->pasta($seuNumero)))
            ->sortDesc() // a data está no nome, então ordenar pelo nome já basta
            ->map(fn (string $caminho) => $this->dadosArquivo($seuNumero, $caminho))
            ->values()
            ->all();
    }

    /**
     * Exclui um arquivo salvo. Se ele já não existir, não é erro: o resultado é o mesmo.
     */
    public function excluir(string $seuNumero, string $arquivo): void
    {
        $caminho = $this->caminho($seuNumero, $arquivo);

        if (! Storage::disk(self::DISCO)->delete($caminho)) {
            throw new RuntimeException("Não foi possível excluir o arquivo {$caminho}.");
        }
    }

    /**
     * Caminho do arquivo dentro do disco privado.
     */
    public function caminho(string $seuNumero, string $arquivo): string
    {
        return $this->pasta($seuNumero) . "/{$arquivo}";
    }

    /**
     * Cada proposta tem a sua pasta.
     */
    private function pasta(string $seuNumero): string
    {
        return "estoque/historico/{$seuNumero}";
    }

    /**
     * Busca as parcelas da proposta, numera (ex.: 3/12) e devolve só as marcadas.
     */
    private function parcelasSelecionadas(string $seuNumero, array $ids): Collection
    {
        $todas = $this->estoqueQuery->buscarPorSeuNumero($seuNumero);
        $total = $todas->count();

        // Numera ANTES de filtrar: a parcela 3/12 continua 3/12, igual na tela.
        $selecionadas = $todas
            ->each(fn ($registro, $indice) => $registro->parcela = ($indice + 1) . "/{$total}")
            ->whereIn('id_estoque', $ids);

        // A importação recria a tabela e os ids mudam: não exporta dados trocados.
        if ($selecionadas->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => 'O estoque foi atualizado. Pesquise a proposta novamente.',
            ]);
        }

        return $selecionadas;
    }

    /**
     * Monta o que a tela precisa para listar, baixar e excluir um arquivo.
     */
    private function dadosArquivo(string $seuNumero, string $caminho): array
    {
        $nome = basename($caminho);
        $criadoEm = Storage::disk(self::DISCO)->lastModified($caminho);
        $parametros = ['seuNumero' => $seuNumero, 'arquivo' => $nome];

        return [
            'nome' => $nome,
            'criado_em' => Carbon::createFromTimestamp($criadoEm, config('app.timezone'))->format('d/m/Y H:i'),
            'url' => route('estoque.historico.download', $parametros),
            'url_excluir' => route('estoque.historico.destroy', $parametros),
        ];
    }
}
