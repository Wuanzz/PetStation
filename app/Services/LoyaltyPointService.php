<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoyaltyPointService
{
    public const AMOUNT_PER_POINT = 10000;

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
}
