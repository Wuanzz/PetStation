<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\Voucher;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoyaltyPointService
{
    public const AMOUNT_PER_POINT = 10000;

    /**
     * Danh sách gói đổi điểm lấy Voucher giảm giá.
     *
     * @var array<string, array{
     *     key: string,
     *     name: string,
     *     points_cost: int,
     *     discount_value: int,
     *     min_order_amount: int,
     *     valid_days: int
     * }>
     */
    public const REWARD_PACKAGES = [
        'voucher_20k' => [
            'key' => 'voucher_20k',
            'name' => 'Voucher giảm 20.000₫',
            'points_cost' => 20,
            'discount_value' => 20000,
            'min_order_amount' => 100000,
            'valid_days' => 30,
        ],
        'voucher_50k' => [
            'key' => 'voucher_50k',
            'name' => 'Voucher giảm 50.000₫',
            'points_cost' => 50,
            'discount_value' => 50000,
            'min_order_amount' => 200000,
            'valid_days' => 30,
        ],
        'voucher_100k' => [
            'key' => 'voucher_100k',
            'name' => 'Voucher giảm 100.000₫',
            'points_cost' => 100,
            'discount_value' => 100000,
            'min_order_amount' => 400000,
            'valid_days' => 30,
        ],
    ];

    /**
     * @return array<string, array{
     *     key: string,
     *     name: string,
     *     points_cost: int,
     *     discount_value: int,
     *     min_order_amount: int,
     *     valid_days: int
     * }>
     */
    public function rewardPackages(): array
    {
        return self::REWARD_PACKAGES;
    }

    public function findRewardPackage(string $rewardKey): ?array
    {
        return self::REWARD_PACKAGES[$rewardKey] ?? null;
    }

    /**
     * Quy đổi số tiền thực thanh toán sang điểm: 1 điểm / 10.000đ.
     */
    public function calculatePoints(float|int|string $amount): int
    {
        $numericAmount = (float) $amount;

        if ($numericAmount <= 0) {
            return 0;
        }

        return (int) floor($numericAmount / self::AMOUNT_PER_POINT);
    }

    /**
     * Cộng điểm cho đơn hàng đã hoàn thành.
     */
    public function awardForOrder(Order $order): ?PointTransaction
    {
        if ($order->order_status !== 'completed' || ! $order->user_id) {
            return null;
        }

        $points = $this->calculatePoints($order->total_amount);
        if ($points <= 0) {
            return null;
        }

        return $this->earn(
            userId: (int) $order->user_id,
            points: $points,
            description: "Tích điểm đơn hàng {$order->order_code}",
            referenceType: PointTransaction::REF_ORDER,
            referenceId: (int) $order->id,
        );
    }

    /**
     * Cộng điểm cho lịch hẹn Spa đã hoàn tất.
     */
    public function awardForAppointment(Appointment $appointment): ?PointTransaction
    {
        if ($appointment->status !== 'completed' || ! $appointment->user_id) {
            return null;
        }

        $points = $this->calculatePoints($appointment->total_price);
        if ($points <= 0) {
            return null;
        }

        return $this->earn(
            userId: (int) $appointment->user_id,
            points: $points,
            description: "Tích điểm lịch hẹn Spa {$appointment->booking_code}",
            referenceType: PointTransaction::REF_APPOINTMENT,
            referenceId: (int) $appointment->id,
        );
    }

    /**
     * Cộng điểm an toàn trong transaction, khóa dòng User và chống trùng theo reference.
     */
    public function earn(
        int $userId,
        int $points,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): ?PointTransaction {
        if ($points <= 0) {
            return null;
        }

        $normalizedRefType = $referenceType !== null ? class_basename($referenceType) : null;

        return DB::transaction(function () use (
            $userId,
            $points,
            $description,
            $normalizedRefType,
            $referenceId,
        ): ?PointTransaction {
            $user = User::query()
                ->whereKey($userId)
                ->lockForUpdate()
                ->first();

            if (! $user) {
                return null;
            }

            if ($normalizedRefType !== null && $referenceId !== null) {
                $alreadyEarned = PointTransaction::query()
                    ->where('reference_type', $normalizedRefType)
                    ->where('reference_id', $referenceId)
                    ->where('type', PointTransaction::TYPE_EARN)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyEarned) {
                    return null;
                }
            }

            $newBalance = (int) $user->loyalty_points + $points;

            $user->forceFill(['loyalty_points' => $newBalance])->save();

            return PointTransaction::create([
                'user_id' => $user->id,
                'type' => PointTransaction::TYPE_EARN,
                'points' => $points,
                'balance_after' => $newBalance,
                'description' => $description,
                'reference_type' => $normalizedRefType,
                'reference_id' => $referenceId,
                'created_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Đổi điểm thành viên lấy Voucher giảm giá dùng riêng cho khách hàng.
     *
     * @throws ValidationException
     */
    public function redeemForVoucher(User $user, string $rewardKey): Voucher
    {
        $package = $this->findRewardPackage($rewardKey);
        if (! $package) {
            throw ValidationException::withMessages([
                'reward_key' => 'Gói đổi điểm không hợp lệ hoặc không tồn tại.',
            ]);
        }

        $cost = (int) $package['points_cost'];

        [$voucher, $lockedUser, $newBalance] = DB::transaction(function () use ($user, $package, $cost): array {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $currentPoints = (int) $lockedUser->loyalty_points;
            if ($currentPoints < $cost) {
                throw ValidationException::withMessages([
                    'reward_key' => "Số điểm hiện có ({$currentPoints} điểm) không đủ để đổi gói này (cần {$cost} điểm).",
                ]);
            }

            $newBalance = $currentPoints - $cost;
            $lockedUser->forceFill(['loyalty_points' => $newBalance])->save();

            $now = now();
            $voucher = Voucher::create([
                'user_id' => $lockedUser->id,
                'code' => $this->generateUniqueVoucherCode(),
                'discount_type' => 'fixed',
                'discount_value' => (int) $package['discount_value'],
                'min_order_amount' => (int) $package['min_order_amount'],
                'max_discount' => null,
                'usage_limit' => 1,
                'used_count' => 0,
                'starts_at' => $now,
                'expires_at' => $now->copy()->addDays((int) $package['valid_days']),
            ]);

            $formattedDiscount = number_format((float) $package['discount_value'], 0, ',', '.');

            PointTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => PointTransaction::TYPE_REDEEM,
                'points' => -$cost,
                'balance_after' => $newBalance,
                'description' => "Đổi {$cost} điểm lấy voucher {$voucher->code} (giảm {$formattedDiscount}₫)",
                'reference_type' => PointTransaction::REF_VOUCHER,
                'reference_id' => $voucher->id,
                'created_at' => $now,
            ]);

            return [$voucher, $lockedUser, $newBalance];
        }, 3);

        $user->refresh();

        ActivityLogger::log(
            action: 'loyalty.points_redeemed',
            description: "Đổi {$cost} điểm thành viên lấy voucher {$voucher->code}",
            subject: $voucher,
            properties: [
                'reward_key' => $rewardKey,
                'voucher_code' => $voucher->code,
                'discount_value' => (int) $voucher->discount_value,
                'min_order_amount' => (int) $voucher->min_order_amount,
                'points_spent' => $cost,
                'balance_after' => $newBalance,
                'user_id' => $lockedUser->id,
            ],
            actor: $lockedUser,
        );

        return $voucher;
    }

    private function generateUniqueVoucherCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = 'LP-'.$suffix;
        } while (Voucher::query()->where('code', $code)->exists());

        return $code;
    }
}
