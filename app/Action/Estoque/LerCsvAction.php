<?php

namespace App\Action\Estoque;

use DomainException;
use Generator;

class LerCsvAction
{
    /**
     * Entrega uma linha por vez (yield), sem carregar as 300 mil linhas na memória.
     * Cada item: [ ['COLUNA' => 'valor', ...], percentualLido ]
     */
    public function execute(string $caminho): Generator
    {
        $arquivo = fopen($caminho, 'r');
        $tamanho = max(filesize($caminho), 1);

        try {
            $cabecalho = $this->lerLinha($arquivo);

            if ($cabecalho === false) {
                throw new DomainException('O CSV está vazio.');
            }

            // Remove o BOM (caracteres invisíveis que alguns sistemas colocam no início).
            $cabecalho[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cabecalho[0]);
            $cabecalho = array_map(fn ($nome) => strtoupper(trim($nome)), $cabecalho);

            $numeroLinha = 1;

            while (($valores = $this->lerLinha($arquivo)) !== false) {
                $numeroLinha++;

                if ($valores === [null]) {
                    continue; // linha em branco (ex.: a última do arquivo)
                }

                if (count($valores) !== count($cabecalho)) {
                    throw new DomainException("Linha {$numeroLinha}: quantidade de colunas diferente do cabeçalho.");
                }

                $percentual = (int) (ftell($arquivo) / $tamanho * 100);

                yield $numeroLinha => [
                    array_combine($cabecalho, array_map($this->paraUtf8(...), $valores)),
                    $percentual,
                ];
            }
        } finally {
            fclose($arquivo);
        }
    }

    private function lerLinha($arquivo): array|false
    {
        return fgetcsv($arquivo, null, ';', '"', '');
    }

    // O arquivo vem em Windows-1252 (por isso "ASSOCIA��O"). Convertemos para UTF-8.
    private function paraUtf8(?string $texto): string
    {
        $texto = trim((string) $texto);

        return mb_check_encoding($texto, 'UTF-8')
            ? $texto
            : mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }
}
