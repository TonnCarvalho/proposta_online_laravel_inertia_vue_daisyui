<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Define só o formato da planilha: colunas, ordem e máscaras.
 */
class HistoricoEstoqueExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping
{
    public function __construct(
        private Collection $parcelas
    ) {}

    /**
     * Linhas da planilha.
     */
    public function collection(): Collection
    {
        return $this->parcelas;
    }

    /**
     * Títulos da primeira linha.
     */
    public function headings(): array
    {
        return ['Associado', 'CPF', 'Parcela', 'Valor presente', 'Data vencimento', 'Situação'];
    }

    /**
     * Uma linha da planilha, na mesma ordem de headings().
     */
    public function map($parcela): array
    {
        return [
            $parcela->nome,
            $parcela->cpf,
            $parcela->parcela,
            // Número e data de verdade (não texto): o Excel consegue somar e ordenar.
            (float) $parcela->valor_presente,
            Date::PHPToExcel(Carbon::parse($parcela->data_vencimento)),
            $parcela->situacao === 'A VENCER' ? 'A vencer' : 'Vencido',
        ];
    }

    /**
     * Máscara de cada coluna (D = valor, E = data).
     */
    public function columnFormats(): array
    {
        return [
            'D' => '"R$" #,##0.00',
            'E' => 'dd/mm/yyyy',
        ];
    }
}
