<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Accountant ledger → Excel: oldest first, debit / credit / running balance, totals row.
 * Entries come from AccountingLedger::all(). Also used as the "Statement" sheet of an agent export.
 */
class AccountingLedgerExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithColumnFormatting, WithStyles, WithStrictNullComparison
{
    public function __construct(
        private array $entries,
        private string $title = 'Ledger',
        private bool $withAgent = true,
    ) {
    }

    public function title(): string
    {
        return $this->title;
    }

    public function headings(): array
    {
        return array_values(array_filter([
            'Date', 'Category', 'Deal / Unit', $this->withAgent ? 'Agent' : null, 'Reference', 'Note', 'Debit', 'Credit', 'Balance', 'Recorded by',
        ]));
    }

    public function array(): array
    {
        $out = [];
        $debits = 0.0;
        $credits = 0.0;

        foreach ($this->entries as $e) {
            $isCredit = $e['type'] === 'credit';
            $isCredit ? $credits += $e['amount'] : $debits += $e['amount'];

            $row = [
                $e['entry_date'] ? ExcelDate::PHPToExcel($e['entry_date']) : null,
                $e['category_label'],
                $e['deal']['label'] ?? null,
            ];
            if ($this->withAgent) {
                $row[] = $e['agent']['name'] ?? null;
            }
            $out[] = array_merge($row, [
                $e['reference'],
                $e['note'],
                $isCredit ? null : $e['amount'],
                $isCredit ? $e['amount'] : null,
                $e['running_balance'],
                $e['created_by'],
            ]);
        }

        $blank = $this->withAgent ? [null, null, null, null, null] : [null, null, null, null];
        $out[] = array_merge(['Total ('.count($this->entries).')'], $blank, [round($debits, 2), round($credits, 2), round($credits - $debits, 2), null]);

        return $out;
    }

    public function columnFormats(): array
    {
        $money = '#,##0.00';
        // Debit / Credit / Balance sit one column further right when the Agent column is shown.
        [$d, $c, $b] = $this->withAgent ? ['G', 'H', 'I'] : ['F', 'G', 'H'];

        return ['A' => 'dd-mmm-yyyy', $d => $money, $c => $money, $b => $money];
    }

    public function styles(Worksheet $sheet)
    {
        $last = count($this->entries) + 2;

        return [
            1 => ['font' => ['bold' => true]],
            $last => ['font' => ['bold' => true]],
        ];
    }
}
