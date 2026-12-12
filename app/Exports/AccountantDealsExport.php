<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Accountant page → Excel, same columns as the finance team's commission sheet.
 */
class AccountantDealsExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithColumnFormatting, WithStrictNullComparison
{
    public function __construct(private array $rows)
    {
    }

    public function title(): string
    {
        return 'Won deals';
    }

    public function headings(): array
    {
        return [
            'Date', 'Deal type', 'Branch', 'Team Leader', 'Agent Name', 'Seller Name', 'Buyer Name', 'Buyer Mobile', 'Unit No.',
            'Unit Price', 'Commission %', 'Commission amount', 'Referral', 'Commission After Referral', 'Broker Share', 'Broker %',
            'AMT Received', 'BS Share as per AMT Received', 'Amt Paid to broker', 'Balance', 'BS Payable as per AMT Not Received',
            'Outstanding from client / developer', 'Status',
        ];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $r) {
            $out[] = [
                $r['date'], $r['deal_type_label'], $r['branch'], $r['team_leader'], $r['agent']['name'] ?? null,
                $r['seller'], $r['buyer'], $r['buyer_phone'] !== null ? (string) $r['buyer_phone'] : null, $r['unit_no'],
                $r['price'], $r['rate'] / 100, $r['commission'], $r['referral'], $r['net_commission'], $r['broker_share'], $r['broker_pct'],
                $r['received'], $r['bs_received'], $r['paid_to_broker'], $r['balance'], $r['bs_not_received'],
                $r['outstanding'], ucfirst($r['status']),
            ];
        }

        return $out;
    }

    public function columnFormats(): array
    {
        $money = '#,##0.00';

        return [
            'H' => '@',
            'I' => '@',
            'J' => $money, 'K' => '0.00%', 'L' => $money, 'M' => $money, 'N' => $money, 'O' => $money, 'P' => '0%',
            'Q' => $money, 'R' => $money, 'S' => $money, 'T' => $money, 'U' => $money, 'V' => $money,
        ];
    }
}
