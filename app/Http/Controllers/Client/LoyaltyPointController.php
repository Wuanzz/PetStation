<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use App\Models\Voucher;
use App\Services\LoyaltyPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoyaltyPointController extends Controller
{
    public function __construct(private readonly LoyaltyPointService $loyaltyPoints)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $tierProgress = $user->loyaltyTierProgress();
        $rewardPackages = $this->loyaltyPoints->rewardPackages();

        $redeemedVouchers = Voucher::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(6, ['*'], 'vouchers_page')
            ->withQueryString();

        $transactions = PointTransaction::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('client.points.index', compact(
            'user',
            'tierProgress',
            'rewardPackages',
            'redeemedVouchers',
            'transactions',
        ));
    }

    public function redeem(Request $request): RedirectResponse
    {
        $packageKeys = array_keys($this->loyaltyPoints->rewardPackages());

        $data = $request->validate([
            'reward_key' => ['required', 'string', Rule::in($packageKeys)],
        ], [
            'reward_key.required' => 'Vui lòng chọn gói đổi điểm.',
            'reward_key.in' => 'Gói đổi điểm không hợp lệ.',
        ]);

        $voucher = $this->loyaltyPoints->redeemForVoucher($request->user(), $data['reward_key']);
        $formattedDiscount = number_format((float) $voucher->discount_value, 0, ',', '.');

        return redirect()
            ->route('my-points.index')
            ->with('success', "Đổi điểm thành công! Mã voucher của bạn là {$voucher->code} (giảm {$formattedDiscount}₫).");
    }
}
