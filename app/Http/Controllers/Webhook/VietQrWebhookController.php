<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\VietQrWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VietQrWebhookController extends Controller
{
    public function __construct(private readonly VietQrWebhookService $webhookService)
    {
    }

    public function handle(Request $request): JsonResponse
    {
        if (! $this->webhookService->isAuthorized($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $payload = $request->json()->all();
        if ($payload === []) {
            $payload = $request->all();
        }

        $result = $this->webhookService->handle($payload);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'processed' => $result['processed'],
        ]);
    }
}
