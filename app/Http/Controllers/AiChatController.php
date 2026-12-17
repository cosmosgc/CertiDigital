<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request as McpRequest;
use Laravel\Mcp\Response as McpResponse;
use Laravel\Mcp\ResponseFactory as McpResponseFactory;

class AiChatController extends Controller
{
    /**
     * MCP tool classes visible to everyone (public read-only).
     *
     * @var array<int, class-string>
     */
    private const PUBLIC_TOOLS = [
        \App\Mcp\Tools\ListCoursesTool::class,
        \App\Mcp\Tools\ListCourseClassesTool::class,
        \App\Mcp\Tools\VerifyCertificateTool::class,
    ];

    /**
     * Extra MCP tools for admins only.
     *
     * @var array<int, class-string>
     */
    private const ADMIN_TOOLS = [
        \App\Mcp\Tools\ListAttendancesTool::class,
        \App\Mcp\Tools\CreateAttendanceTool::class,
        \App\Mcp\Tools\DeleteAttendanceTool::class,
        \App\Mcp\Tools\InstructorEarningsTool::class,
    ];

    public function index(Request $request)
    {
        $isAdmin = $request->user()?->hasRole('admin') ?? false;

        return view('ai.chat', [
            'isAdmin' => $isAdmin,
            'model' => config('ai.model'),
            'tools' => array_map(fn ($c) => app($c)->toArray(), $this->toolClasses($request)),
            'hasKey' => (bool) config('ai.api_key'),
        ]);
    }

    public function tools(Request $request)
    {
        return response()->json([
            'tools' => array_map(fn ($c) => app($c)->toArray(), $this->toolClasses($request)),
            'is_admin' => (bool) ($request->user()?->hasRole('admin') ?? false),
        ]);
    }

    public function chat(Request $request)
    {
        // Long agentic loops (LLM reasoning + several MCP rounds) easily exceed
        // the default 30s php-fpm max_execution_time. Allow up to ~5 minutes
        // for this endpoint only (per-LLM-call cap still enforced via AI_TIMEOUT).
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        $validated = $request->validate([
            'messages' => 'required|array|min:1|max:50',
            'messages.*.role' => 'required|string|in:user,assistant,system',
            'messages.*.content' => 'required|string|max:8000',
        ]);

        $baseUrl = rtrim((string) config('ai.base_url'), '/');
        $apiKey = (string) config('ai.api_key');
        $model = (string) config('ai.model', 'gpt-4o-mini');

        if ($baseUrl === '' || $apiKey === '') {
            return response()->json([
                'message' => 'AI key not configured. Set AI_BASE_URL / AI_API_KEY / AI_MODEL in .env (OpenAI-compatible).',
            ], 422);
        }

        $toolClasses = $this->toolClasses($request);
        $openAiTools = $this->toOpenAiTools($toolClasses);
        // name => class map for execution
        $nameToClass = [];
        foreach ($toolClasses as $class) {
            $nameToClass[app($class)->toArray()['name']] = $class;
        }

        $isAdmin = (bool) ($request->user()?->hasRole('admin') ?? false);
        $today = now()->format('Y-m-d');
        $currentYear = now()->format('Y');
        $messages = array_merge([
            [
                'role' => 'system',
                'content' => 'You are the CertiDigital assistant. Answer in the user language (default Portuguese). '
                    .("Today is {$today}. ")
                    .("When the user mentions a month without a year (e.g. 'julho'), ALWAYS assume the current year {$currentYear} unless the conversation context clearly indicates another year. Never default to 2024 or any past year. ")
                    .'Always state which month/year you queried (e.g. "julho de 2026"). '
                    .'Use the available tools to query real data (courses, classes, attendances, certificates, instructor earnings). '
                    .'For pay questions: "earned" is what was worked, "paid_amount" is what was actually paid, "pending" = earned - paid. '
                    .'Always report all three and the payment_status; never say someone was fully paid while pending > 0. '
                    .($isAdmin ? 'The user is admin: you may also create/delete attendances and report earnings.'
                        : 'The user is NOT admin: only read-only tools are available. Never invent hours or payments.'),
            ],
        ], $validated['messages']);

        $usedTools = [];
        $maxRounds = max(1, (int) config('ai.max_tool_rounds', 5));
        $startedAt = microtime(true);
        $usageTotal = ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0, 'reasoning_tokens' => 0];
        $lastRaw = null;
        $lastModel = $model;
        $llmMs = 0;
        $mcpMs = 0;
        $roundRows = [];
        $toolRows = [];
        $providerTimings = null;

        $finish = function (array $extra, int $status = 200) use ($startedAt, &$usageTotal, &$llmMs, &$mcpMs, &$roundRows, &$toolRows, &$providerTimings) {
            $totalMs = (int) round((microtime(true) - $startedAt) * 1000);
            $overheadMs = max(0, $totalMs - $llmMs - $mcpMs);
            $tps = $llmMs > 0 ? round($usageTotal['completion_tokens'] / ($llmMs / 1000), 2) : 0;
            return response()->json(array_merge([
                'eval_ms' => $totalMs,
                'usage' => $usageTotal,
                'tokens_per_sec' => $tps,
                'timings' => [
                    'total_ms' => $totalMs,
                    'llm_ms' => $llmMs,
                    'mcp_ms' => $mcpMs,
                    'overhead_ms' => $overheadMs,
                    'rounds' => $roundRows,
                    'tools' => $toolRows,
                    'provider' => $providerTimings,
                ],
            ], $extra), $status);
        };

        for ($round = 0; $round < $maxRounds; $round++) {
            $llmStart = microtime(true);
            $response = Http::timeout((int) config('ai.timeout', 60))
                ->withToken($apiKey)
                ->post($baseUrl.'/chat/completions', [
                    'model' => $model,
                    'temperature' => (float) config('ai.temperature', 0.2),
                    'messages' => $messages,
                    'tools' => $openAiTools,
                    'tool_choice' => 'auto',
                ]);
            $callMs = (int) round((microtime(true) - $llmStart) * 1000);
            $llmMs += $callMs;

            if (! $response->successful()) {
                return $finish([
                    'message' => 'LLM request failed.',
                    'status' => $response->status(),
                    'detail' => substr((string) $response->body(), 0, 2000),
                    'rounds' => $round + 1,
                ], 502);
            }

            $json = $response->json();
            $lastRaw = $json;
            $lastModel = $response->json('model', $model);
            $usage = $response->json('usage', []);
            $promptT = (int) ($usage['prompt_tokens'] ?? 0);
            $complT = (int) ($usage['completion_tokens'] ?? 0);
            $reasonT = (int) ($usage['completion_tokens_details']['reasoning_tokens'] ?? 0);
            $usageTotal['prompt_tokens'] += $promptT;
            $usageTotal['completion_tokens'] += $complT;
            $usageTotal['reasoning_tokens'] += $reasonT;
            $usageTotal['total_tokens'] += (int) ($usage['total_tokens'] ?? ($promptT + $complT));

            // Provider-side timings when the server reports them (Ollama-style
            // prompt_eval_duration/eval_duration ns, or LM Studio timings ms).
            $prov = $this->extractProviderTimings($json);
            if ($prov) {
                $providerTimings = $prov;
            }

            $choice = $response->json('choices.0.message', []);
            $toolCalls = $choice['tool_calls'] ?? [];
            $roundRows[] = [
                'round' => $round + 1,
                'llm_ms' => $callMs,
                'prompt_tokens' => $promptT,
                'completion_tokens' => $complT,
                'reasoning_tokens' => $reasonT,
                'tool_calls' => count($toolCalls),
                'finish_reason' => $response->json('choices.0.finish_reason'),
            ];

            if (empty($toolCalls)) {
                return $finish([
                    'reply' => $choice['content'] ?? '',
                    'used_tools' => $usedTools,
                    'model' => $lastModel,
                    'rounds' => $round + 1,
                    'raw' => $lastRaw,
                ]);
            }

            // Append assistant tool-call message, then execute each tool.
            $messages[] = [
                'role' => 'assistant',
                'content' => $choice['content'] ?? null,
                'tool_calls' => $toolCalls,
            ];

            foreach ($toolCalls as $call) {
                $toolName = $call['function']['name'] ?? '';
                $rawArgs = $call['function']['arguments'] ?? '{}';
                $args = json_decode(is_string($rawArgs) ? $rawArgs : json_encode($rawArgs), true) ?? [];
                $callId = $call['id'] ?? uniqid('call_');

                $toolStart = microtime(true);
                $result = $this->executeTool($nameToClass, $toolName, $args);
                $toolMs = (int) round((microtime(true) - $toolStart) * 1000);
                $mcpMs += $toolMs;
                $usedTools[] = ['tool' => $toolName, 'args' => $args, 'ms' => $toolMs];
                $toolRows[] = ['tool' => $toolName, 'ms' => $toolMs, 'round' => $round + 1];

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $callId,
                    'content' => $result,
                ];
            }
        }

        return $finish([
            'reply' => 'Tool round limit reached. Please refine the question.',
            'used_tools' => $usedTools,
            'model' => $lastModel,
            'rounds' => $maxRounds,
            'raw' => $lastRaw,
        ], 200);
    }

    /**
     * Pull provider-reported inference timings out of a chat-completion payload
     * when the server provides them. Supports:
     * - Ollama-style: prompt_eval_duration / eval_duration (nanoseconds)
     * - LM Studio-style: timings { prompt_ms, predicted_ms } (milliseconds)
     * Returns null when the server reports nothing (plain OpenAI / LM Studio
     * default with empty stats), in which case wall-clock llm_ms is the truth.
     */
    private function extractProviderTimings(array $json): ?array
    {
        if (isset($json['prompt_eval_duration']) || isset($json['eval_duration'])) {
            return [
                'prompt_eval_ms' => isset($json['prompt_eval_duration']) ? round($json['prompt_eval_duration'] / 1e6, 1) : null,
                'eval_ms' => isset($json['eval_duration']) ? round($json['eval_duration'] / 1e6, 1) : null,
                'source' => 'ollama',
            ];
        }

        $timings = $json['timings'] ?? null;
        if (is_array($timings) && ($timings !== [])) {
            return array_merge(['source' => 'timings'], $timings);
        }

        return null;
    }

    /**
     * @return array<int, class-string>
     */
    private function toolClasses(Request $request): array
    {
        $isAdmin = (bool) ($request->user()?->hasRole('admin') ?? false);

        return $isAdmin
            ? array_merge(self::PUBLIC_TOOLS, self::ADMIN_TOOLS)
            : self::PUBLIC_TOOLS;
    }

    /**
     * @param  array<int, class-string>  $classes
     */
    private function toOpenAiTools(array $classes): array
    {
        return array_map(function ($class) {
            $meta = app($class)->toArray();

            return [
                'type' => 'function',
                'function' => [
                    'name' => $meta['name'],
                    'description' => substr((string) ($meta['description'] ?? $meta['name']), 0, 1000),
                    'parameters' => $meta['inputSchema'] ?? ['type' => 'object', 'properties' => new \stdClass],
                ],
            ];
        }, $classes);
    }

    /**
     * @param  array<string, class-string>  $nameToClass
     */
    private function executeTool(array $nameToClass, string $toolName, array $args): string
    {
        if (! isset($nameToClass[$toolName])) {
            return "Tool [{$toolName}] is not available.";
        }

        try {
            $tool = app($nameToClass[$toolName]);
            $result = $tool->handle(new McpRequest($args));

            if ($result instanceof McpResponseFactory) {
                $structured = $result->getStructuredContent();
                if (is_array($structured)) {
                    return substr(json_encode($structured, JSON_UNESCAPED_UNICODE), 0, 4000);
                }
                $texts = [];
                foreach ($result->responses() as $r) {
                    $texts[] = $this->responseText($r);
                }

                return substr(implode("\n", $texts), 0, 4000);
            }

            return substr($this->responseText($result), 0, 4000);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return 'Validation: '.implode(' ', array_map(
                fn ($m) => is_array($m) ? implode(' ', $m) : (string) $m,
                $e->errors()
            ));
        } catch (\Throwable $e) {
            report($e);

            return 'Tool error: '.substr($e->getMessage(), 0, 500);
        }
    }

    private function responseText(McpResponse $response): string
    {
        $arr = $response->content()->toArray();

        return (string) ($arr['text'] ?? json_encode($arr, JSON_UNESCAPED_UNICODE));
    }
}
