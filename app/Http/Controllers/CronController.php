<?php

namespace App\Http\Controllers;

use App\Services\OrderExpiryService;
use Illuminate\Http\JsonResponse;

class CronController extends Controller
{
    public function expireVnpay(OrderExpiryService $expiry): JsonResponse
    {
        return response()->json(['processed' => $expiry->expire((int) config('cron.batch_size', 100))])
            ->header('Cache-Control', 'no-store');
    }
}
