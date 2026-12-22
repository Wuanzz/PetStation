<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoyaltyPointController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tierProgress = $user->loyaltyTierProgress();

        $transactions = PointTransaction::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('client.points.index', compact('user', 'tierProgress', 'transactions'));
    }
}
