<?php

namespace App\Services\WebPush;

use App\Models\Deal;
use App\Models\Lead;
use App\Support\CountryFlag;

/**
 * Builds compact, PII-light copy for the Deal Converted Web Push + in-app card.
 * Omits empty / zero / null optional fields. Never includes phone or email.
 */
class DealConvertedPayloadBuilder
{
    /**
     * @return array{
     *   type: string,
     *   title: string,
     *   headline: string,
     *   body: string,
     *   message: string,
     *   lead_id: int,
     *   deal_id: int|null,
     *   url: string,
     *   client_name: string|null,
     *   flag: string,
     *   nationality: string|null,
     *   location: string|null,
     *   bedrooms: string|null,
     *   amount: string|null,
     *   campaign: string|null,
     *   agent_name: string|null,
     *   branch: string|null,
     *   action_type: string
     * }
     */
    public function build(Lead $lead, ?Deal $deal = null): array
    {
        $lead->loadMissing([
            'area:id,name,type,parent_id',
            'area.parent:id,name,type,parent_id',
            'responsiblePerson:id,name,parent_id',
        ]);

        $clientName = $this->clientName($lead);
        $flag = CountryFlag::emojiFromNationality($lead->nationality);
        $location = $this->location($lead);
        $bedrooms = $this->bedrooms($lead);
        $amount = $this->amount($lead, $deal);
        $campaign = $this->campaign($lead, $deal);
        $agentName = $this->nonEmptyString($lead->responsiblePerson?->name);
        $branch = $this->branch($lead);
        $leadId = (int) $lead->id;
        $dealId = $deal?->id ? (int) $deal->id : ($lead->converted_to_deal_id ? (int) $lead->converted_to_deal_id : null);

        // OS banners (especially iOS) truncate aggressively — put the highest-value
        // lines first. Campaign stays on the in-app card; it was eating the agent line.
        $osBodyLines = array_values(array_filter([
            $this->clientLine($clientName, $flag),
            $this->joinParts([$location, $bedrooms, $amount], ' · '),
            $this->agentBranchLine($agentName, $branch),
        ]));
        $osBody = implode("\n", $osBodyLines);
        if ($osBody === '') {
            $osBody = 'New Lead Converted!';
        }

        $card = [
            'lead_id' => $leadId,
            'deal_id' => $dealId,
            'url' => '/?lead='.$leadId.'&deal_converted=1',
            'headline' => 'New Lead Converted!',
            'client_name' => $clientName,
            'flag' => $flag,
            'nationality' => $this->nonEmptyString($lead->nationality),
            'location' => $location,
            'bedrooms' => $bedrooms,
            'amount' => $amount,
            'campaign' => $campaign,
            'agent_name' => $agentName,
            'branch' => $branch,
            'action_type' => 'deal_converted',
        ];

        return [
            'type' => 'deal_converted',
            // Avoid "ALT CRM · …" here — iOS already prefixes the PWA name.
            'title' => 'New Lead Converted!',
            'headline' => 'New Lead Converted!',
            'body' => $osBody,
            'message' => $osBody,
            'lead_id' => $leadId,
            'deal_id' => $dealId,
            'url' => '/?lead='.$leadId.'&deal_converted=1',
            'client_name' => $clientName,
            'flag' => $flag,
            'nationality' => $this->nonEmptyString($lead->nationality),
            'location' => $location,
            'bedrooms' => $bedrooms,
            'amount' => $amount,
            'campaign' => $campaign,
            'agent_name' => $agentName,
            'branch' => $branch,
            'action_type' => 'deal_converted',
            'card' => $card,
        ];
    }

    private function clientName(Lead $lead): ?string
    {
        $full = trim(implode(' ', array_filter([
            $this->nonEmptyString($lead->first_name),
            $this->nonEmptyString($lead->last_name),
        ])));

        return $this->nonEmptyString($lead->lead_name)
            ?? ($full !== '' ? $full : null);
    }

    private function clientLine(?string $clientName, string $flag): ?string
    {
        if ($clientName === null) {
            return $flag !== '' ? $flag : null;
        }

        return $flag !== '' ? $clientName.' '.$flag : $clientName;
    }

    private function location(Lead $lead): ?string
    {
        $area = $lead->area;
        if ($area) {
            $parts = array_values(array_filter([
                $this->nonEmptyString($area->name),
                $this->nonEmptyString($area->parent?->name),
            ]));
            if ($parts !== []) {
                return implode(', ', array_unique($parts));
            }
        }

        $address = $this->nonEmptyString($lead->address);
        if ($address !== null) {
            // Keep the first segment only — avoid dumping full street addresses into push copy.
            $first = trim((string) preg_split('/[,\n]/', $address)[0] ?? '');

            return $this->nonEmptyString($first);
        }

        return null;
    }

    private function bedrooms(Lead $lead): ?string
    {
        if ($lead->bedrooms === null || $lead->bedrooms === '') {
            return null;
        }

        $n = (int) $lead->bedrooms;
        if ($n < 0) {
            return null;
        }

        return $n === 0 ? 'Studio' : $n.' BR';
    }

    private function amount(Lead $lead, ?Deal $deal): ?string
    {
        $currency = $this->nonEmptyString($deal?->currency)
            ?? $this->nonEmptyString($lead->currency)
            ?? 'AED';

        $dealAmount = $deal?->deal_total_amount;
        if ($dealAmount !== null && (float) $dealAmount > 0) {
            return $this->formatMoney((float) $dealAmount, $currency);
        }

        $budget = $lead->budget;
        if ($budget !== null && (float) $budget > 0) {
            return $this->formatMoney((float) $budget, $currency);
        }

        $from = $lead->budget_from !== null ? (float) $lead->budget_from : null;
        $to = $lead->budget_to !== null ? (float) $lead->budget_to : null;
        if ($from !== null && $from > 0 && $to !== null && $to > 0) {
            return $this->formatMoney($from, $currency).'–'.$this->formatMoney($to, $currency);
        }
        if ($from !== null && $from > 0) {
            return 'From '.$this->formatMoney($from, $currency);
        }
        if ($to !== null && $to > 0) {
            return 'Up to '.$this->formatMoney($to, $currency);
        }

        return null;
    }

    private function campaign(Lead $lead, ?Deal $deal): ?string
    {
        return $this->nonEmptyString($deal?->source)
            ?? $this->nonEmptyString($lead->lead_source)
            ?? $this->nonEmptyString($lead->source_information);
    }

    private function branch(Lead $lead): ?string
    {
        return $this->nonEmptyString($lead->lead_branch_source)
            ?? $this->nonEmptyString($lead->branch)
            ?? $this->nonEmptyString($lead->responsiblePerson?->admin_parent?->name);
    }

    private function agentBranchLine(?string $agentName, ?string $branch): ?string
    {
        $parts = [];
        if ($agentName !== null) {
            $parts[] = 'Agent: '.$agentName;
        }
        if ($branch !== null) {
            $parts[] = $branch;
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * @param  list<string|null>  $parts
     */
    private function joinParts(array $parts, string $glue): ?string
    {
        $clean = array_values(array_filter($parts, static fn ($p) => is_string($p) && $p !== ''));

        return $clean === [] ? null : implode($glue, $clean);
    }

    private function formatMoney(float $amount, string $currency): string
    {
        if ($amount >= 1000000) {
            $m = rtrim(rtrim(number_format($amount / 1000000, 2, '.', ''), '0'), '.');

            return $currency.' '.$m.'M';
        }

        if ($amount >= 1000) {
            return $currency.' '.number_format($amount, 0, '.', ',');
        }

        return $currency.' '.number_format($amount, 2, '.', ',');
    }

    private function nonEmptyString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $s = trim((string) $value);

        return $s === '' ? null : $s;
    }
}
