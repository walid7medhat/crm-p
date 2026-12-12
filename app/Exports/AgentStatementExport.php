<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Accountant → agent page → Excel: Summary, Statement (debit / credit / balance), Won deals.
 * $data is AgentAccountingProfile::build(); $entries is AccountingLedger::all() for the agent.
 */
class AgentStatementExport implements WithMultipleSheets
{
    public function __construct(private array $data, private array $entries)
    {
    }

    public function sheets(): array
    {
        return [
            new class($this->data) implements FromArray, WithTitle, ShouldAutoSize, WithStyles, WithStrictNullComparison {
                public function __construct(private array $d)
                {
                }

                public function title(): string
                {
                    return 'Summary';
                }

                public function array(): array
                {
                    $p = $this->d['profile'];
                    $s = $this->d['summary'];
                    $a = $this->d['analytics'];
                    $pct = fn ($v) => $v === null ? '—' : round($v * 100, 1).'%';

                    return [
                        ['Agent statement', $p['name']],
                        ['Generated', now('Asia/Dubai')->format('d M Y H:i')],
                        [''],
                        ['Branch', $p['branch'] ?? '—'],
                        ['Team leader', $p['team_leader'] ?? '—'],
                        ['Employee code', $p['employee_code'] ?? '—'],
                        ['Email', $p['email'] ?? '—'],
                        ['Phone', $p['phone'] ?? '—'],
                        ['Profile commission %', $p['commission_percentage'] !== null ? $p['commission_percentage'].'%' : '—'],
                        [''],
                        ['Won deals', $s['won_deals']],
                        ['Broker share earned (O)', $s['broker_share']],
                        ['Share on money received (R)', $s['bs_received']],
                        ['Paid out', $s['paid']],
                        ['Balance owed now (R − paid)', $s['balance']],
                        ['Waiting on collection (U)', $s['bs_not_received']],
                        [''],
                        ['Collection rate', $pct($a['collection_rate'])],
                        ['Payout rate', $pct($a['payout_rate'])],
                        ['Rank by broker share', $a['rank'] ? '#'.$a['rank'].' of '.$a['rank_of'] : '—'],
                    ];
                }

                public function styles(Worksheet $sheet)
                {
                    $sheet->getStyle('B12:B16')->getNumberFormat()->setFormatCode('#,##0.00');

                    return [1 => ['font' => ['bold' => true, 'size' => 14]], 15 => ['font' => ['bold' => true]]];
                }
            },
            new AccountingLedgerExport($this->entries, 'Statement', false),
            new AccountantDealsExport($this->data['deals']),
        ];
    }
}
