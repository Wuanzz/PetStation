<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\Chat\ChatContextBuilder;
use App\Services\Chat\ChatConversationStore;
use App\Services\Chat\ChatGuardrailService;
use App\Services\Chat\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        if (! config('services.gemini.enabled') || trim((string) config('services.gemini.key')) === '') {
            return $this->unavailable();
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:'.ChatGuardrailService::MAX_INPUT_LENGTH],
        ]);
        $message = trim($validated['message']);

        if ($refusal = $this->guardrail->inspect($message)) {
            $this->conversations->append($request, 'user', $message);
            $this->conversations->append($request, 'assistant', $refusal);

            return response()->json(['message' => $refusal, 'links' => []]);
        }

        $built = $this->contextBuilder->build($message, $request->user());
        if ($built['direct_response'] !== null) {
            $answer = $this->guardrail->redactOutput($built['direct_response']);
            $this->conversations->append($request, 'user', $message);
            $this->conversations->append($request, 'assistant', $answer);

            return response()->json(['message' => $answer, 'links' => $built['links']]);
        }

        $result = $this->gemini->reply(
            $message,
            $built['context'],
            $this->conversations->history($request),
        );

        if ($result['ok']) {
            $this->conversations->append($request, 'user', $message);
            $this->conversations->append($request, 'assistant', $result['message']);
        }

        return response()->json([
            'message' => $result['message'],
            'links' => $result['ok'] ? $built['links'] : [],
        ], $result['status']);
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
}
