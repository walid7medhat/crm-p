<?php

namespace Tests\Unit\AiIntelligence;

use App\Support\AiIntelligence\LeadPayloadBuilder;
use App\Support\AiIntelligence\OpenAiResponsesClient;
use Tests\TestCase;

class LeadPayloadAndResponseTest extends TestCase
{
    public function test_unselected_contact_fields_are_redacted_from_free_text(): void
    {
        $builder = new LeadPayloadBuilder();
        $text = $builder->prepareText(
            'بدور على شقة إيجار call 0501234567 or client@example.com',
            ['comments' => ['comment']]
        );

        $this->assertStringContainsString('إيجار', $text);
        $this->assertStringNotContainsString('0501234567', $text);
        $this->assertStringNotContainsString('client@example.com', $text);
        $this->assertStringContainsString('[phone]', $text);
        $this->assertStringContainsString('[email]', $text);
    }

    public function test_payload_omits_sections_that_were_not_selected(): void
    {
        $builder = new LeadPayloadBuilder();
        $payload = $builder->build(
            ['comments' => ['comment']],
            [
                'lead_id' => 9,
                'name' => 'Hidden Name',
                'phones' => ['0500000000'],
                'comments' => ['عايز إيجار'],
                'lead_type' => 'rent',
            ]
        );

        $this->assertSame(['lead_id' => 9, 'comments' => ['عايز إيجار']], $payload);
    }

    public function test_quote_is_inferred_when_it_is_not_in_the_payload(): void
    {
        $builder = new LeadPayloadBuilder();
        $payload = ['lead_id' => 1, 'comments' => ['بدور على شقة إيجار']];
        $grounded = $builder->groundEvidence([
            ['source' => 'comments', 'quote' => 'بدور على شقة إيجار', 'kind' => 'confirmed'],
            ['source' => 'comments', 'quote' => 'budget above 3 million', 'kind' => 'confirmed'],
        ], $payload);

        $this->assertCount(1, $grounded);
        $this->assertSame('confirmed', $grounded[0]['kind']);
        $this->assertSame('بدور على شقة إيجار', $grounded[0]['quote']);
    }

    public function test_case_difference_is_not_an_exact_quote(): void
    {
        $builder = new LeadPayloadBuilder();
        $grounded = $builder->groundEvidence([
            ['source' => 'comments', 'quote' => 'Rent', 'kind' => 'confirmed'],
        ], ['comments' => ['rent']]);

        $this->assertSame([], $grounded);
    }

    public function test_usage_is_read_only_from_returned_metadata(): void
    {
        $usage = \App\Support\AiIntelligence\OpenAiResponsesClient::usage([
            'usage' => ['input_tokens' => 120, 'output_tokens' => 30],
        ]);
        $this->assertSame(['input_tokens' => 120, 'output_tokens' => 30], $usage);
        $this->assertSame(
            ['input_tokens' => null, 'output_tokens' => null],
            \App\Support\AiIntelligence\OpenAiResponsesClient::usage([])
        );
    }

    public function test_configured_rates_are_labeled_as_an_estimate(): void
    {
        config([
            'ai_intelligence.input_usd_per_million' => '2',
            'ai_intelligence.output_usd_per_million' => '4',
        ]);
        $run = new \App\Models\AiAnalysisRun();
        $run->forceFill([
            'input_tokens' => 1000000,
            'output_tokens' => 500000,
            'usage_complete' => true,
            'request_count' => 2,
        ]);

        $usage = $run->usageSummary();
        $this->assertSame(4.0, $usage['estimated_cost_usd']);
        $this->assertTrue($usage['cost_is_estimate']);

        config([
            'ai_intelligence.input_usd_per_million' => null,
            'ai_intelligence.output_usd_per_million' => null,
        ]);
        $this->assertNull($run->usageSummary()['estimated_cost_usd']);
        $this->assertFalse($run->usageSummary()['cost_is_estimate']);
    }

    public function test_job_is_placed_on_the_ai_intelligence_queue(): void
    {
        $job = new \App\Jobs\AiIntelligence\ProcessAiAnalysisBatchJob(1);
        $this->assertSame('ai-intelligence', $job->queue);
    }

    public function test_malformed_openai_payload_is_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        OpenAiResponsesClient::parseResults([
            'output' => [[
                'content' => [[
                    'type' => 'output_text',
                    'text' => 'not-json',
                ]],
            ]],
        ]);
    }

    public function test_structured_output_text_is_parsed(): void
    {
        $results = OpenAiResponsesClient::parseResults([
            'output' => [[
                'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode(['results' => [[
                        'lead_id' => 4,
                        'classification' => 'match',
                    ]]]),
                ]],
            ]],
        ]);

        $this->assertSame(4, $results[0]['lead_id']);
        $this->assertSame('match', $results[0]['classification']);
    }
}
