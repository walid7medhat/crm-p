<?php

namespace App\Support\AiIntelligence;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiResponsesClient
{
    public function __construct(private PromptFactory $prompts)
    {
    }

    /**
     * @param  list<array<string, mixed>>  $leads
     * @return array{results: list<array<string, mixed>>, usage: array{input_tokens: ?int, output_tokens: ?int}}
     */
    public function classify(string $instruction, array $leads): array
    {
        $key = (string) (config('ai_intelligence.api_key') ?: config('services.openai.api_key'));
        if ($key === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $model = (string) (config('ai_intelligence.model') ?: config('services.openai.model') ?: 'gpt-4o-mini');
        $timeout = max(10, (int) config('ai_intelligence.timeout', 40));

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout($timeout)
                ->connectTimeout(10)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => $model,
                    'store' => false,
                    'instructions' => $this->prompts->instructions(),
                    'input' => $this->prompts->input($instruction, $leads),
                    'max_output_tokens' => 4000,
                    'text' => [
                        'format' => [
                            'type' => 'json_schema',
                            'name' => PromptFactory::SCHEMA_NAME,
                            'strict' => true,
                            'schema' => $this->prompts->schema(),
                        ],
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();
            if ($status === 429) {
                throw new RuntimeException('OpenAI rate limit.', 429);
            }
            if ($status !== null && $status >= 500) {
                throw new RuntimeException('OpenAI is unavailable.', $status);
            }

            throw new RuntimeException('OpenAI rejected the analysis request.', $status ?: 400);
        }

        $body = $response->json();

        return [
            'results' => self::parseResults($body),
            'usage' => self::usage(is_array($body) ? $body : []),
        ];
    }

    /**
     * One strict JSON response. The caller supplies the schema.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function structured(string $instructions, string $input, string $name, array $schema, int $maxTokens = 900): array
    {
        $key = (string) (config('ai_intelligence.api_key') ?: config('services.openai.api_key'));
        if ($key === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $model = (string) (config('ai_intelligence.model') ?: config('services.openai.model') ?: 'gpt-4o-mini');
        $timeout = max(10, (int) config('ai_intelligence.timeout', 40));

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout($timeout)
                ->connectTimeout(10)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => $model,
                    'store' => false,
                    'instructions' => $instructions,
                    'input' => $input,
                    'max_output_tokens' => $maxTokens,
                    'text' => [
                        'format' => [
                            'type' => 'json_schema',
                            'name' => $name,
                            'strict' => true,
                            'schema' => $schema,
                        ],
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();
            if ($status === 429) {
                throw new RuntimeException('OpenAI rate limit.', 429);
            }
            if ($status !== null && $status >= 500) {
                throw new RuntimeException('OpenAI is unavailable.', $status);
            }

            throw new RuntimeException('OpenAI rejected the request.', $status ?: 400);
        }

        $body = $response->json();
        $decoded = json_decode(self::outputText(is_array($body) ? $body : []), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('OpenAI returned an unreadable response.');
        }

        return $decoded;
    }

    /**
     * One step of a tool-using conversation. The caller keeps the input list,
     * appends the returned items plus its own function_call_output items, and
     * calls again until no calls come back.
     *
     * @param  list<array<string, mixed>>  $input
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>  $schema  format for the final answer
     * @return array{items: list<array<string, mixed>>, calls: list<array{call_id: string, name: string, arguments: array<string, mixed>}>, text: string}
     */
    public function turn(string $instructions, array $input, array $tools, string $name, array $schema, int $maxTokens = 1500, bool $allowTools = true): array
    {
        $key = (string) (config('ai_intelligence.api_key') ?: config('services.openai.api_key'));
        if ($key === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $model = (string) (config('ai_intelligence.model') ?: config('services.openai.model') ?: 'gpt-4o-mini');
        $timeout = max(10, (int) config('ai_intelligence.timeout', 40));
        $payload = [
            'model' => $model,
            'store' => false,
            'instructions' => $instructions,
            'input' => $input,
            'tools' => $tools,
            'max_output_tokens' => $maxTokens,
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => $name,
                    'strict' => true,
                    'schema' => $schema,
                ],
            ],
        ];
        if (! $allowTools) {
            $payload['tool_choice'] = 'none';
        }
        if (preg_match('/^(o\d|gpt-5)/', $model)) {
            // Reasoning items must travel back with the input when nothing is stored.
            $payload['include'] = ['reasoning.encrypted_content'];
        }

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout($timeout)
                ->connectTimeout(10)
                ->post('https://api.openai.com/v1/responses', $payload)
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();
            if ($status === 429) {
                throw new RuntimeException('OpenAI rate limit.', 429);
            }
            if ($status !== null && $status >= 500) {
                throw new RuntimeException('OpenAI is unavailable.', $status);
            }

            throw new RuntimeException('OpenAI rejected the request.', $status ?: 400);
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $items = [];
        $calls = [];
        foreach ($body['output'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $items[] = $item;
            if (($item['type'] ?? '') === 'function_call') {
                $arguments = json_decode((string) ($item['arguments'] ?? '{}'), true);
                $calls[] = [
                    'call_id' => (string) ($item['call_id'] ?? ''),
                    'name' => (string) ($item['name'] ?? ''),
                    'arguments' => is_array($arguments) ? $arguments : [],
                ];
            }
        }

        return ['items' => $items, 'calls' => $calls, 'text' => self::outputText($body)];
    }

    /**
     * Reads only token counts the API actually returned.
     *
     * @param  array<string, mixed>  $body
     * @return array{input_tokens: ?int, output_tokens: ?int}
     */
    public static function usage(array $body): array
    {
        $usage = is_array($body['usage'] ?? null) ? $body['usage'] : [];

        return [
            'input_tokens' => self::tokenCount($usage['input_tokens'] ?? $usage['prompt_tokens'] ?? null),
            'output_tokens' => self::tokenCount($usage['output_tokens'] ?? $usage['completion_tokens'] ?? null),
        ];
    }

    private static function tokenCount(mixed $value): ?int
    {
        if (is_int($value)) {
            return max(0, $value);
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return null;
    }

    /**
     * @param  mixed  $body
     * @return list<array<string, mixed>>
     */
    public static function parseResults(mixed $body): array
    {
        if (! is_array($body)) {
            throw new RuntimeException('OpenAI returned an unreadable response.');
        }

        $decoded = json_decode(self::outputText($body), true);
        if (! is_array($decoded) || ! isset($decoded['results']) || ! is_array($decoded['results'])) {
            throw new RuntimeException('OpenAI returned a malformed classification.');
        }

        return $decoded['results'];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public static function outputText(array $body): string
    {
        $text = '';
        foreach ($body['output'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            foreach ($item['content'] ?? [] as $part) {
                if (! is_array($part)) {
                    continue;
                }
                if (in_array($part['type'] ?? '', ['output_text', 'text'], true)) {
                    $text .= (string) ($part['text'] ?? '');
                }
            }
        }

        if ($text === '' && isset($body['output_text']) && is_string($body['output_text'])) {
            $text = $body['output_text'];
        }

        return $text;
    }
}
