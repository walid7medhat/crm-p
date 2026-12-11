<?php

namespace App\Support\AiIntelligence;

use InvalidArgumentException;

/**
 * Allow-list of lead sections and fields the module may read.
 * Keys match real lead-detail data, not invented columns.
 */
class SectionCatalog
{
    public const TYPES = [
        'custom' => [
            'label' => 'Custom instruction',
            'instruction' => '',
        ],
        'rent_intent' => [
            'label' => 'Rent interest',
            'instruction' => 'Find leads interested in renting properties. Match rent, rental, lease, للإيجار, إيجار, عايز إيجار, بدور على شقة إيجار, and any Arabic, English, or Arabizi wording with the same meaning. Do not match leads that only want to buy.',
        ],
        'sale_intent' => [
            'label' => 'Sale interest',
            'instruction' => 'Find leads interested in buying properties. Match sale, buy, purchase, شراء, عايز أشتري, and any Arabic, English, or Arabizi wording with the same meaning. Do not match leads that only want to rent.',
        ],
        'broker' => [
            'label' => 'Broker detection',
            'instruction' => 'Find leads that appear to be real estate brokers or agents rather than direct customers. Use comments, notes, and activities. Indicators include broker, agent, بروكر, وسيط, عندي عميل, I have clients, looking for units for my clients, and commission. A direct buyer or tenant is not a match.',
        ],
        'investment' => [
            'label' => 'Investment use',
            'instruction' => 'Find leads whose notes suggest they want a property for investment rather than personal use. Match investment, ROI, rental yield, استثمار, عائد, and similar meaning in Arabic, English, or Arabizi.',
        ],
        'property_requirement' => [
            'label' => 'Property requirement',
            'instruction' => 'Find leads whose stored requirements match the search instruction. Use property type, location, budget, bedrooms, and purpose. Treat numbers and place names as facts only when they appear in the lead data.',
        ],
    ];

    /**
     * @return array<string, array{label: string, fields: array<string, array{label: string, default: bool}>}>
     */
    public static function sections(): array
    {
        return [
            'lead_information' => [
                'label' => 'Lead Information',
                'fields' => [
                    'name' => ['label' => 'Lead name', 'default' => true],
                    'lead_source' => ['label' => 'Lead source', 'default' => true],
                    'status' => ['label' => 'Lead status', 'default' => true],
                    'created_at' => ['label' => 'Created date', 'default' => true],
                    'assigned_agent' => ['label' => 'Assigned agent', 'default' => true],
                    'stage' => ['label' => 'Stage', 'default' => true],
                    'branch' => ['label' => 'Branch', 'default' => true],
                    'phones' => ['label' => 'Phone numbers', 'default' => false],
                    'emails' => ['label' => 'Email addresses', 'default' => false],
                ],
            ],
            'client_requirement' => [
                'label' => 'Client Requirement',
                'fields' => [
                    'lead_type' => ['label' => 'Sale or rent', 'default' => true],
                    'property_status' => ['label' => 'Property status', 'default' => true],
                    'property_type' => ['label' => 'Property type', 'default' => true],
                    'location' => ['label' => 'Preferred location', 'default' => true],
                    'project' => ['label' => 'Project', 'default' => true],
                    'budget' => ['label' => 'Budget', 'default' => true],
                    'bedrooms' => ['label' => 'Bedrooms', 'default' => true],
                    'purpose' => ['label' => 'Purpose of purchase', 'default' => true],
                    'interested_in' => ['label' => 'Interested in', 'default' => true],
                    'extra_requirements' => ['label' => 'Additional requirements', 'default' => true],
                ],
            ],
            'more_information' => [
                'label' => 'More Information',
                'fields' => [
                    'source_information' => ['label' => 'Details', 'default' => true],
                    'more_information' => ['label' => 'More information note', 'default' => true],
                    'legacy_comment' => ['label' => 'Legacy lead comment', 'default' => true],
                    'company' => ['label' => 'Company and position', 'default' => false],
                    'nationality' => ['label' => 'Nationality', 'default' => false],
                    'address' => ['label' => 'Address', 'default' => false],
                    'questions' => ['label' => 'Form questions and answers', 'default' => true],
                    'whatsapp_qualification' => ['label' => 'WhatsApp qualification', 'default' => false],
                ],
            ],
            'comments' => [
                'label' => 'Comments',
                'fields' => [
                    'comment' => ['label' => 'Lead comments', 'default' => true],
                ],
            ],
            'activities' => [
                'label' => 'Activities & History',
                'fields' => [
                    'activity' => ['label' => 'Follow-up activities', 'default' => true],
                    'history' => ['label' => 'Stage and history events', 'default' => true],
                ],
            ],
        ];
    }

    /**
     * @param  mixed  $input
     * @return array<string, list<string>>
     */
    public static function normalize($input): array
    {
        if (! is_array($input) || $input === []) {
            throw new InvalidArgumentException('Select at least one lead section.');
        }

        $catalog = self::sections();
        $normalized = [];

        foreach ($input as $section => $fields) {
            if (! is_string($section) || ! isset($catalog[$section])) {
                throw new InvalidArgumentException('Unknown lead section.');
            }
            if (! is_array($fields) || $fields === []) {
                throw new InvalidArgumentException('Each selected section needs at least one field.');
            }

            $allowed = array_keys($catalog[$section]['fields']);
            $picked = [];
            foreach ($fields as $field) {
                if (! is_string($field) || ! in_array($field, $allowed, true)) {
                    throw new InvalidArgumentException('Unknown field for the selected section.');
                }
                $picked[$field] = $field;
            }
            $normalized[$section] = array_values($picked);
        }

        return $normalized;
    }

    public static function has(array $sections, string $section, ?string $field = null): bool
    {
        if (! isset($sections[$section])) {
            return false;
        }

        return $field === null || in_array($field, $sections[$section], true);
    }

    public static function instructionFor(string $type, ?string $custom): string
    {
        if (! isset(self::TYPES[$type])) {
            throw new InvalidArgumentException('Unknown analysis type.');
        }

        $custom = trim((string) $custom);
        if ($type === 'custom') {
            if (mb_strlen($custom) < 8) {
                throw new InvalidArgumentException('Enter a search instruction.');
            }

            return mb_substr($custom, 0, 2000);
        }

        if ($custom !== '') {
            return mb_substr($custom, 0, 2000);
        }

        return self::TYPES[$type]['instruction'];
    }

    /**
     * @return list<array{key: string, label: string, instruction: string}>
     */
    public static function typeOptions(): array
    {
        $rows = [];
        foreach (self::TYPES as $key => $type) {
            $rows[] = [
                'key' => $key,
                'label' => $type['label'],
                'instruction' => $type['instruction'],
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{key: string, label: string, fields: list<array{key: string, label: string, default: bool}>}>
     */
    public static function sectionOptions(): array
    {
        $rows = [];
        foreach (self::sections() as $key => $section) {
            $fields = [];
            foreach ($section['fields'] as $fieldKey => $field) {
                $fields[] = [
                    'key' => $fieldKey,
                    'label' => $field['label'],
                    'default' => $field['default'],
                ];
            }
            $rows[] = [
                'key' => $key,
                'label' => $section['label'],
                'fields' => $fields,
            ];
        }

        return $rows;
    }
};
