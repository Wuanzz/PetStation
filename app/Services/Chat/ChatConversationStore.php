<?php

namespace App\Services\Chat;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatConversationStore
{
    private const SESSION_KEY = 'petstation_chat.history';

    private const REQUESTS_KEY = 'petstation_chat.requests';

    private const MAX_MESSAGES = 18;

    private const MAX_REQUESTS = 10;

    /** @return list<array{role: string, text: string}> */
    public function history(Request $request): array
    {
        $history = $request->session()->get(self::SESSION_KEY, []);

        return is_array($history) ? array_values(array_slice($history, -self::MAX_MESSAGES)) : [];
    }

    public function append(Request $request, string $role, string $text): void
    {
        $history = $this->history($request);
        $history[] = [
            'role' => $role === 'assistant' ? 'assistant' : 'user',
            'text' => Str::limit(strip_tags(trim($text)), $role === 'assistant' ? 4000 : ChatGuardrailService::MAX_INPUT_LENGTH, '…'),
        ];

        $request->session()->put(self::SESSION_KEY, array_slice($history, -self::MAX_MESSAGES));
    }

    public function clear(Request $request): void
    {
        $request->session()->forget([self::SESSION_KEY, self::REQUESTS_KEY]);
    }

    /** @return array{message: string, links: array<int, array{label: string, url: string}>}|null */
    public function responseForRequest(Request $request, string $requestId): ?array
    {
        $responses = $request->session()->get(self::REQUESTS_KEY, []);
        $response = is_array($responses) ? ($responses[$requestId] ?? null) : null;

        return is_array($response) && isset($response['message'], $response['links']) ? $response : null;
    }

    /** @param array{message: string, links: array<int, array{label: string, url: string}>} $response */
    public function rememberResponse(Request $request, string $requestId, array $response): void
    {
        $responses = $request->session()->get(self::REQUESTS_KEY, []);
        $responses = is_array($responses) ? $responses : [];
        $responses[$requestId] = $response;

        $request->session()->put(self::REQUESTS_KEY, array_slice($responses, -self::MAX_REQUESTS, null, true));
    }
}
