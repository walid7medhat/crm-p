<?php

namespace App\Exports;

use App\Models\Lead;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Lead Pool "Export Excel" button (super_admin / admin / branch_admin): the leads that
 * match the open Lead Pool search + tab, with the basic contact and requirement fields.
 * The ids come from the Lead Pool list query (LeadController::index), so the file holds
 * exactly what the user may see there.
 */
class LeadPoolExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public const MAX_ROWS = 20000;

    /** @param int[] $ids */
    public function __construct(private array $ids)
    {
    }

    public function query()
    {
        return Lead::query()
            ->select([
                'id', 'lead_number', 'lead_name', 'first_name', 'second_name', 'last_name',
                'work_phone', 'work_phone_2', 'email', 'lead_source', 'lead_branch_source',
                'lead_type', 'status_lead', 'budget', 'budget_from', 'budget_to',
                'property_type_id', 'area_id', 'bedrooms', 'responsible_person_id', 'created_at',
            ])
            ->whereIn('id', $this->ids ?: [0])
            ->with([
                'responsiblePerson:id,name,display_name',
                'propertyType:id,name',
                'area:id,name',
            ])
            ->orderByDesc('id');
    }

    public function headings(): array
    {
        return [
            'Lead #', 'Lead Name', 'Client Name', 'Primary Phone', 'Secondary Phone', 'Email',
            'Source', 'Branch Source', 'Lead Type', 'Status', 'Budget', 'Property Type', 'Area',
            'Bedrooms', 'Last Responsible', 'Created',
        ];
    }

    public function map($lead): array
    {
        $name = trim(preg_replace('/\s+/', ' ', implode(' ', [
            (string) $lead->first_name, (string) $lead->second_name, (string) $lead->last_name,
        ])));
        $responsible = $lead->responsiblePerson;

        return [
            (string) ($lead->lead_number ?: $lead->id),
            (string) $lead->lead_name,
            $name,
            (string) $lead->work_phone,
            (string) $lead->work_phone_2,
            (string) $lead->email,
            (string) $lead->lead_source,
            (string) $lead->lead_branch_source,
            ucfirst((string) $lead->lead_type),
            (string) $lead->status_lead,
            self::budget($lead),
            (string) ($lead->propertyType->name ?? ''),
            (string) ($lead->area->name ?? ''),
            (string) $lead->bedrooms,
            (string) ($responsible ? ($responsible->display_name ?: $responsible->name) : ''),
            $lead->created_at ? $lead->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
        ];
    }

    private static function budget($lead): string
    {
        $fmt = fn ($v) => number_format((float) $v, 0);
        if ($lead->budget_from && $lead->budget_to) {
            return $fmt($lead->budget_from) . ' - ' . $fmt($lead->budget_to);
        }
        if ($lead->budget_from || $lead->budget_to || $lead->budget) {
            return $fmt($lead->budget_from ?: ($lead->budget_to ?: $lead->budget));
        }

        return '';
    }
}
