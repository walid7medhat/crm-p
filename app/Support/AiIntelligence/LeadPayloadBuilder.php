<?php

namespace App\Support\AiIntelligence;

/**
 * Builds the smallest lead payload the selected sections allow.
 * Customer text is data. Phone numbers and emails are removed unless those fields are selected.
 */
class LeadPayloadBuilder
{
    /**
     * @param  array<string, list<string>>  $sections
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function build(array $sections, array $context): array
    {
        $payload = ['lead_id' => (int) ($context['lead_id'] ?? 0)];

        if (SectionCatalog::has($sections, 'lead_information')) {
            $info = [];
            $this->put($info, $sections, 'lead_information', 'name', $context['name'] ?? null);
            $this->put($info, $sections, 'lead_information', 'lead_source', $context['lead_source'] ?? null);
            $this->put($info, $sections, 'lead_information', 'status', $context['status'] ?? null);
            $this->put($info, $sections, 'lead_information', 'created_at', $context['created_at'] ?? null);
            $this->put($info, $sections, 'lead_information', 'assigned_agent', $context['agent'] ?? null);
            $this->put($info, $sections, 'lead_information', 'stage', $context['stage'] ?? null);
            $this->put($info, $sections, 'lead_information', 'branch', $context['branch'] ?? null);
            if (SectionCatalog::has($sections, 'lead_information', 'phones')) {
                $info['phones'] = array_values(array_filter((array) ($context['phones'] ?? [])));
            }
            if (SectionCatalog::has($sections, 'lead_information', 'emails')) {
                $info['emails'] = array_values(array_filter((array) ($context['emails'] ?? [])));
            }
            if ($info !== []) {
                $payload['lead_information'] = $info;
            }
        }

        if (SectionCatalog::has($sections, 'client_requirement')) {
            $req = [];
            foreach ([
                'lead_type', 'property_status', 'property_type', 'location', 'project',
                'budget', 'bedrooms', 'purpose', 'interested_in',
            ] as $field) {
                $this->put($req, $sections, 'client_requirement', $field, $context[$field] ?? null);
            }
            if (SectionCatalog::has($sections, 'client_requirement', 'extra_requirements')) {
                $extra = $context['extra_requirements'] ?? [];
                if (is_array($extra) && $extra !== []) {
                    $req['extra_requirements'] = $extra;
                }
            }
            if ($req !== []) {
                $payload['client_requirement'] = $req;
            }
        }

        if (SectionCatalog::has($sections, 'more_information')) {
            $more = [];
            foreach ([
                'source_information', 'more_information', 'legacy_comment', 'company',
                'nationality', 'address', 'questions', 'whatsapp_qualification',
            ] as $field) {
                $value = $context[$field] ?? null;
                if (is_string($value)) {
                    $value = $this->prepareText($value, $sections);
                }
                $this->put($more, $sections, 'more_information', $field, $value);
            }
            if ($more !== []) {
                $payload['more_information'] = $more;
            }
        }

        if (SectionCatalog::has($sections, 'comments', 'comment')) {
            $comments = [];
            foreach ((array) ($context['comments'] ?? []) as $comment) {
                $text = $this->prepareText((string) $comment, $sections);
                if ($text !== '') {
                    $comments[] = $text;
                }
            }
            if ($comments !== []) {
                $payload['comments'] = $comments;
            }
        }

        if (SectionCatalog::has($sections, 'activities')) {
            $activity = [];
            if (SectionCatalog::has($sections, 'activities', 'activity')) {
                $rows = [];
                foreach ((array) ($context['activities'] ?? []) as $row) {
                    $text = $this->prepareText((string) $row, $sections);
                    if ($text !== '') {
                        $rows[] = $text;
                    }
                }
                if ($rows !== []) {
                    $activity['activities'] = $rows;
                }
            }
            if (SectionCatalog::has($sections, 'activities', 'history')) {
                $rows = [];
                foreach ((array) ($context['histories'] ?? []) as $row) {
                    $text = $this->prepareText((string) $row, $sections);
                    if ($text !== '') {
                        $rows[] = $text;
                    }
                }
                if ($rows !== []) {
                    $activity['history'] = $rows;
                }
            }
            if ($activity !== []) {
                $payload['activities'] = $activity;
            }
        }

        return $payload;
    }

    /**
     * @param  array<string, list<string>>  $sections
     */
    public function fingerprint(array $sections, array $payload, string $instruction, string $type, string $model, string $promptVersion): string
    {
        $encoded = json_encode([
            'sections' => $sections,
            'payload' => $payload,
            'instruction' => $this->normalizeInstruction($instruction),
            'type' => $type,
            'model' => $model,
            'prompt' => $promptVersion,
        ], JSON_UNESCAPED_UNICODE);

        return hash('sha256', $encoded === false ? '' : $encoded);
    }

    public function normalizeInstruction(string $instruction): string
    {
        $instruction = trim(preg_replace('/\s+/u', ' ', $instruction) ?? $instruction);

        return mb_substr($instruction, 0, 2000);
    }

    public function prepareText(string $text, array $sections): string
    {
        $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        $keepPhones = SectionCatalog::has($sections, 'lead_information', 'phones');
        $keepEmails = SectionCatalog::has($sections, 'lead_information', 'emails');
        if (! $keepEmails) {
            $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu', '[email]', $text) ?? $text;
        }
        if (! $keepPhones) {
            $text = preg_replace('/(?<!\d)(?:\+?\d[\d\s\-()]{6,}\d)/u', '[phone]', $text) ?? $text;
        }

        $limit = max(80, (int) config('ai_intelligence.text_limit', 500));

        return mb_substr(trim($text), 0, $limit);
    }

    /**
     * Keep a quote only when the full text is an exact substring of a string that was sent.
     * Paraphrases are dropped so they cannot be shown as customer words.
     *
     * @param  list<array<string, mixed>>  $evidence
     * @return list<array{source: string, quote: string, kind: string}>
     */
    public function groundEvidence(array $evidence, array $payload): array
    {
        $sources = [];
        $this->collectStrings($payload, $sources);
        $grounded = [];

        foreach ($evidence as $row) {
            if (! is_array($row)) {
                continue;
            }
            $quote = trim((string) ($row['quote'] ?? ''));
            if ($quote === '') {
                continue;
            }
            $quote = mb_substr($quote, 0, 300);
            if (! $this->quoteIsExact($quote, $sources)) {
                continue;
            }
            $grounded[] = [
                'source' => mb_substr(trim((string) ($row['source'] ?? 'lead')), 0, 80),
                'quote' => $quote,
                'kind' => 'confirmed',
            ];
            if (count($grounded) >= 5) {
                break;
            }
        }

        return $grounded;
    }

    /**
     * @param  list<string>  $sources
     */
    private function quoteIsExact(string $quote, array $sources): bool
    {
        foreach ($sources as $source) {
            if (str_contains($source, $quote)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $sources
     */
    private function collectStrings(mixed $value, array &$sources): void
    {
        if (is_string($value)) {
            if ($value !== '') {
                $sources[] = $value;
            }

            return;
        }
        if (! is_array($value)) {
            return;
        }
        foreach ($value as $item) {
            $this->collectStrings($item, $sources);
        }
    }

    /**
     * @param  array<string, mixed>  $target
     * @param  array<string, list<string>>  $sections
     */
    private function put(array &$target, array $sections, string $section, string $field, mixed $value): void
    {
        if (! SectionCatalog::has($sections, $section, $field)) {
            return;
        }
        if ($value === null || $value === '' || $value === []) {
            return;
        }
        $target[$field] = $value;
    }
}
