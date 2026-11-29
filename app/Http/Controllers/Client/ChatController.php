<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\Chat\ChatContextBuilder;
use App\Services\Chat\ChatConversationStore;
use App\Services\Chat\ChatGuardrailService;
use App\Services\Chat\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function __construct(
        private readonly ChatGuardrailService $guardrail,
        private readonly ChatContextBuilder $contextBuilder,
        private readonly ChatConversationStore $conversations,
        private readonly GeminiChatService $gemini,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $startedAt = hrtime(true);
        $requestId = $this->requestId($request);

        if (! config('services.gemini.enabled') || trim((string) config('services.gemini.key')) === '') {
            return $this->respond($request, $this->unavailable(), $requestId, $startedAt, 'disabled');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:'.ChatGuardrailService::MAX_INPUT_LENGTH],
            'request_id' => ['sometimes', 'uuid'],
        ]);
        $message = trim($validated['message']);
        $requestId = $validated['request_id'] ?? $requestId;

        if ($cached = $this->conversations->responseForRequest($request, $requestId)) {
            return $this->respond($request, response()->json($cached), $requestId, $startedAt, 'cached');
        }

        if ($refusal = $this->guardrail->inspect($message)) {
            $this->conversations->append($request, 'user', $message);
            $this->conversations->append($request, 'assistant', $refusal);
            $response = ['message' => $refusal, 'links' => []];
            $this->conversations->rememberResponse($request, $requestId, $response);

            return $this->respond($request, response()->json($response), $requestId, $startedAt, 'guardrail_refusal');
        }

        $built = $this->contextBuilder->build($message, $request->user());
        if ($built['direct_response'] !== null) {
            $answer = $this->guardrail->redactOutput($built['direct_response']);
            $this->conversations->append($request, 'user', $message);
            $this->conversations->append($request, 'assistant', $answer);
            $response = ['message' => $answer, 'links' => $built['links']];
            $this->conversations->rememberResponse($request, $requestId, $response);

            return $this->respond($request, response()->json($response), $requestId, $startedAt, 'direct_response');
        }

        $result = $this->gemini->reply(
            $message,
            $built['context'],
            $this->conversations->history($request),
            $requestId,
        );

        if ($result['ok']) {
            $this->conversations->append($request, 'user', $message);
            $this->conversations->append($request, 'assistant', $result['message']);
            $this->conversations->rememberResponse($request, $requestId, [
                'message' => $result['message'],
                'links' => $built['links'],
            ]);
        }

        $response = response()->json([
            'message' => $result['message'],
            'links' => $result['ok'] ? $built['links'] : [],
        ], $result['status']);

        return $this->respond($request, $response, $requestId, $startedAt, $result['ok'] ? 'success' : 'fallback');
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->conversations->clear($request);

        return response()->json(['message' => 'Đã xóa lịch sử trò chuyện.']);
    }

    private function unavailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Trợ lý PetStation đang tạm nghỉ. Bạn vui lòng thử lại sau nhé.',
            'links' => [
                ['label' => 'Xem sản phẩm', 'url' => route('shop.index', [], false)],
                ['label' => 'Dịch vụ Spa', 'url' => route('spa.index', [], false)],
            ],
        ], 503);
    }

    private function requestId(Request $request): string
    {
        $candidate = $request->input('request_id');

        return is_string($candidate) && Str::isUuid($candidate) ? $candidate : (string) Str::uuid();
    }

    private function respond(
        Request $request,
        JsonResponse $response,
        string $requestId,
        int $startedAt,
        string $outcome,
    ): JsonResponse {
        $hashKey = (string) config('app.key', 'petstation');
        $userId = $request->user()?->getAuthIdentifier();

        Log::info('Chat request completed', [
            'request_id' => $requestId,
            'conversation_id' => substr(hash_hmac('sha256', $request->session()->getId(), $hashKey), 0, 20),
            'user_id_hash' => $userId === null ? null : substr(hash_hmac('sha256', (string) $userId, $hashKey), 0, 20),
            'latency_ms' => (int) ((hrtime(true) - $startedAt) / 1_000_000),
            'status_class' => intdiv($response->getStatusCode(), 100).'xx',
            'outcome' => $outcome,
        ]);

        return $response;
    }
}
