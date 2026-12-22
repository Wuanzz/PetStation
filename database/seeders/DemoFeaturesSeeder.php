<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Pet;
use App\Models\PointTransaction;
use App\Models\SpaService;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Voucher;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoFeaturesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::where('email', 'admin@petstation.vn')->first();
            $spaStaff = User::where('email', 'staff1@petstation.vn')->first()
                ?? User::spaStaff()->where('is_active', true)->orderBy('id')->first();
            $warehouseStaff = User::where('email', 'staff2@petstation.vn')->first()
                ?? User::warehouseStaff()->where('is_active', true)->orderBy('id')->first();
            $customer = User::where('email', 'customer@petstation.vn')->first();

            if (! $customer) {
                return;
            }

            $redeemedVouchers = $this->seedLoyaltyPointsAndVouchers($customer);
            $reminderAppointments = $this->seedSpaReminderDemoData($customer, $spaStaff);
            $this->seedActivityLogs(
                admin: $admin,
                spaStaff: $spaStaff,
                warehouseStaff: $warehouseStaff,
                customer: $customer,
                redeemedVouchers: $redeemedVouchers,
                reminderAppointments: $reminderAppointments,
            );
        });
    }

    /**
     * Tạo lịch sử tích điểm (earn) khớp với đơn hàng/lịch hẹn completed
     * và giao dịch đổi điểm (redeem) kèm Voucher riêng (LP-XXXXXX).
     *
     * @return array<int, Voucher>
     */
    private function seedLoyaltyPointsAndVouchers(User $primaryCustomer): array
    {
        $loyaltyService = app(LoyaltyPointService::class);

        $customers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->orderBy('id')
            ->get();

        foreach ($customers as $user) {
            $completedOrders = Order::query()
                ->where('user_id', $user->id)
                ->where('order_status', 'completed')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $completedAppointments = Appointment::query()
                ->where('user_id', $user->id)
                ->where('status', 'completed')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $earnEvents = collect();

            foreach ($completedOrders as $order) {
                $points = $loyaltyService->calculatePoints($order->total_amount);
                if ($points > 0) {
                    $earnEvents->push([
                        'points' => $points,
                        'description' => "Tích điểm đơn hàng {$order->order_code}",
                        'reference_type' => PointTransaction::REF_ORDER,
                        'reference_id' => $order->id,
                        'created_at' => $order->created_at ?? now()->subDays(2),
                    ]);
                }
            }

            foreach ($completedAppointments as $appointment) {
                $points = $loyaltyService->calculatePoints($appointment->total_price);
                if ($points > 0) {
                    $earnEvents->push([
                        'points' => $points,
                        'description' => "Tích điểm lịch hẹn Spa {$appointment->booking_code}",
                        'reference_type' => PointTransaction::REF_APPOINTMENT,
                        'reference_id' => $appointment->id,
                        'created_at' => $appointment->created_at ?? now()->subDays(2),
                    ]);
                }
            }

            $earnEvents = $earnEvents
                ->sortBy(fn (array $event) => sprintf('%s-%010d', Carbon::parse($event['created_at'])->format('YmdHis'), $event['reference_id']))
                ->values();

            $runningBalance = (int) PointTransaction::query()
                ->where('user_id', $user->id)
                ->sum('points');

            foreach ($earnEvents as $event) {
                $exists = PointTransaction::query()
                    ->where('reference_type', $event['reference_type'])
                    ->where('reference_id', $event['reference_id'])
                    ->where('type', PointTransaction::TYPE_EARN)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $runningBalance += $event['points'];

                PointTransaction::create([
                    'user_id' => $user->id,
                    'type' => PointTransaction::TYPE_EARN,
                    'points' => $event['points'],
                    'balance_after' => $runningBalance,
                    'description' => $event['description'],
                    'reference_type' => $event['reference_type'],
                    'reference_id' => $event['reference_id'],
                    'created_at' => $event['created_at'],
                ]);
            }

            $this->reconcileUserPointBalance($user);
        }

        // Seed 2 giao dịch đổi điểm + Voucher riêng cho tài khoản khách hàng chính
        $packages = [
            [
                'code' => 'LP-GOLD50',
                'cost' => 50,
                'discount_value' => 50000,
                'min_order_amount' => 200000,
                'redeemed_at' => now()->copy()->subHours(3),
            ],
            [
                'code' => 'LP-SAVE20',
                'cost' => 20,
                'discount_value' => 20000,
                'min_order_amount' => 100000,
                'redeemed_at' => now()->copy()->subHour(),
            ],
        ];

        $vouchers = [];
        $primaryCustomer->refresh();

        foreach ($packages as $pkg) {
            $redeemedAt = $pkg['redeemed_at'];
            $existingVoucher = Voucher::query()->where('code', $pkg['code'])->first();

            if (! $existingVoucher) {
                if ((int) $primaryCustomer->loyalty_points < $pkg['cost']) {
                    continue;
                }

                $existingVoucher = Voucher::create([
                    'user_id' => $primaryCustomer->id,
                    'code' => $pkg['code'],
                    'discount_type' => 'fixed',
                    'discount_value' => $pkg['discount_value'],
                    'min_order_amount' => $pkg['min_order_amount'],
                    'max_discount' => null,
                    'usage_limit' => 1,
                    'used_count' => 0,
                    'starts_at' => $redeemedAt,
                    'expires_at' => $redeemedAt->copy()->addDays(30),
                ]);

                $formattedDiscount = number_format((float) $pkg['discount_value'], 0, ',', '.');
                $newBalance = (int) $primaryCustomer->loyalty_points - $pkg['cost'];

                PointTransaction::create([
                    'user_id' => $primaryCustomer->id,
                    'type' => PointTransaction::TYPE_REDEEM,
                    'points' => -$pkg['cost'],
                    'balance_after' => $newBalance,
                    'description' => "Đổi {$pkg['cost']} điểm lấy voucher {$existingVoucher->code} (giảm {$formattedDiscount}₫)",
                    'reference_type' => PointTransaction::REF_VOUCHER,
                    'reference_id' => $existingVoucher->id,
                    'created_at' => $redeemedAt,
                ]);

                $primaryCustomer->forceFill(['loyalty_points' => $newBalance])->save();
            }

            $vouchers[] = $existingVoucher;
        }

        $this->reconcileUserPointBalance($primaryCustomer);

        return $vouchers;
    }

    /**
     * Đồng bộ lại balance_after theo thứ tự thời gian và cập nhật users.loyalty_points chính xác tuyệt đối.
     */
    private function reconcileUserPointBalance(User $user): void
    {
        $transactions = PointTransaction::query()
            ->where('user_id', $user->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $balance = 0;
        foreach ($transactions as $transaction) {
            $balance += (int) $transaction->points;
            if ((int) $transaction->balance_after !== $balance) {
                $transaction->forceFill(['balance_after' => $balance])->save();
            }
        }

        $finalPoints = max(0, $balance);
        if ((int) $user->loyalty_points !== $finalPoints) {
            $user->forceFill(['loyalty_points' => $finalPoints])->save();
        }
    }

    /**
     * Seed 3 lịch hẹn Spa confirmed để demo trực tiếp tính năng nhắc lịch 2 mốc (24h & 2h)
     * và chuông thông báo trên header khách hàng.
     *
     * @return array<string, Appointment>
     */
    private function seedSpaReminderDemoData(User $customer, ?User $spaStaff): array
    {
        $pet = Pet::query()->where('user_id', $customer->id)->orderByDesc('is_active_pet')->orderBy('id')->first();
        $activeServices = SpaService::query()->where('is_active', true)->orderBy('id')->get();

        if (! $pet || $activeServices->isEmpty()) {
            return [];
        }

        $serviceA = $activeServices[0];
        $serviceB = $activeServices[1] ?? $activeServices[0];
        $serviceC = $activeServices[2] ?? $activeServices[0];

        $priceFor = static function (SpaService $service, Pet $pet): float {
            $matched = $service->prices()
                ->where('min_weight_kg', '<=', $pet->weight_kg)
                ->where('max_weight_kg', '>=', $pet->weight_kg)
                ->value('price');

            return (float) ($matched ?? $service->prices()->value('price') ?? 250000);
        };

        $now = now();

        // 1. Lịch hẹn đã nhắc mốc 24h sẵn + có thông báo chưa đọc trên header (còn 5 giờ)
        $atDone = $now->copy()->addHours(5)->startOfMinute();
        $priceDone = $priceFor($serviceA, $pet);
        $doneAppointment = Appointment::updateOrCreate(
            ['booking_code' => 'SPA-REM-DONE-01'],
            [
                'user_id' => $customer->id,
                'pet_id' => $pet->id,
                'spa_service_id' => $serviceA->id,
                'staff_id' => $spaStaff?->id,
                'appointment_date' => $atDone->toDateString(),
                'time_slot' => $atDone->format('H:i'),
                'total_price' => $priceDone,
                'deposit_amount' => 0,
                'payment_method' => 'counter',
                'payment_status' => 'unpaid',
                'status' => 'confirmed',
                'reminder_sent_at' => $now->copy()->subMinutes(45),
                'reminder_2h_sent_at' => null,
            ]
        );

        UserNotification::firstOrCreate(
            [
                'user_id' => $customer->id,
                'appointment_id' => $doneAppointment->id,
                'type' => UserNotification::TYPE_SPA_REMINDER,
            ],
            [
                'title' => "Nhắc lịch Spa sắp tới ({$doneAppointment->booking_code})",
                'message' => "Bé {$pet->name} có lịch {$serviceA->name} lúc {$atDone->format('H:i')} ngày {$atDone->format('d/m/Y')}. Quý khách vui lòng đưa bé đến trước 10–15 phút để PetStation tiếp nhận chu đáo nhé.",
                'read_at' => null,
                'created_at' => $now->copy()->subMinutes(45),
            ]
        );

        // 2. Lịch hẹn còn ~11 giờ (chưa nhắc 24h, chưa nhắc 2h) -> bấm Gửi nhắc lịch Spa sẽ bắn đúng mốc 24h
        $at24h = $now->copy()->addHours(11)->startOfMinute();
        $price24h = $priceFor($serviceB, $pet);
        $appointment24h = Appointment::updateOrCreate(
            ['booking_code' => 'SPA-REM-24H-01'],
            [
                'user_id' => $customer->id,
                'pet_id' => $pet->id,
                'spa_service_id' => $serviceB->id,
                'staff_id' => $spaStaff?->id,
                'appointment_date' => $at24h->toDateString(),
                'time_slot' => $at24h->format('H:i'),
                'total_price' => $price24h,
                'deposit_amount' => round($price24h * 0.3),
                'payment_method' => 'vietqr',
                'payment_status' => 'deposited',
                'status' => 'confirmed',
                'reminder_sent_at' => null,
                'reminder_2h_sent_at' => null,
            ]
        );

        // 3. Lịch hẹn còn ~1.25 giờ (75 phút, đã qua mốc 24h, chưa nhắc 2h) -> bấm Gửi nhắc lịch Spa sẽ bắn đúng mốc 2h
        $at2h = $now->copy()->addMinutes(75)->startOfMinute();
        $price2h = $priceFor($serviceC, $pet);
        $appointment2h = Appointment::updateOrCreate(
            ['booking_code' => 'SPA-REM-2H-01'],
            [
                'user_id' => $customer->id,
                'pet_id' => $pet->id,
                'spa_service_id' => $serviceC->id,
                'staff_id' => $spaStaff?->id,
                'appointment_date' => $at2h->toDateString(),
                'time_slot' => $at2h->format('H:i'),
                'total_price' => $price2h,
                'deposit_amount' => round($price2h * 0.3),
                'payment_method' => 'vietqr',
                'payment_status' => 'deposited',
                'status' => 'confirmed',
                'reminder_sent_at' => $now->copy()->subHours(18),
                'reminder_2h_sent_at' => null,
            ]
        );

        return [
            'done' => $doneAppointment,
            '24h' => $appointment24h,
            '2h' => $appointment2h,
        ];
    }

    /**
     * Seed một số bản ghi nhật ký kiểm toán (activity_logs) minh họa cho /admin/logs.
     *
     * @param array<int, Voucher> $redeemedVouchers
     * @param array<string, Appointment> $reminderAppointments
     */
    private function seedActivityLogs(
        ?User $admin,
        ?User $spaStaff,
        ?User $warehouseStaff,
        User $customer,
        array $redeemedVouchers,
        array $reminderAppointments,
    ): void {
        if (ActivityLog::query()->exists()) {
            return;
        }

        $completedOrder = Order::query()
            ->where('user_id', $customer->id)
            ->where('order_status', 'completed')
            ->latest('id')
            ->first();

        $vietqrOrder = Order::query()
            ->where('payment_method', 'vietqr')
            ->where('payment_status', 'paid')
            ->latest('id')
            ->first() ?? $completedOrder;

        $firstVoucher = $redeemedVouchers[0] ?? null;
        $doneAppointment = $reminderAppointments['done'] ?? Appointment::query()->latest('id')->first();

        $entries = [];

        if ($admin && $spaStaff) {
            $entries[] = [
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'actor_role' => 'admin',
                'action' => 'user.role_updated',
                'subject_type' => User::class,
                'subject_id' => $spaStaff->id,
                'description' => "Phân công tài khoản {$spaStaff->name} vào bộ phận Nhân viên Spa",
                'properties' => [
                    'old' => ['role' => 'staff', 'staff_department' => null],
                    'new' => ['role' => 'staff', 'staff_department' => 'spa'],
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->copy()->subDays(3)->setTime(9, 15),
            ];
        }

        if ($admin && $warehouseStaff) {
            $entries[] = [
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'actor_role' => 'admin',
                'action' => 'user.role_updated',
                'subject_type' => User::class,
                'subject_id' => $warehouseStaff->id,
                'description' => "Phân công tài khoản {$warehouseStaff->name} vào bộ phận Nhân viên Kho",
                'properties' => [
                    'old' => ['role' => 'staff', 'staff_department' => null],
                    'new' => ['role' => 'staff', 'staff_department' => 'warehouse'],
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->copy()->subDays(3)->setTime(9, 20),
            ];
        }

        if ($vietqrOrder && $warehouseStaff) {
            $entries[] = [
                'user_id' => $warehouseStaff->id,
                'actor_name' => $warehouseStaff->name,
                'actor_role' => 'staff_warehouse',
                'action' => 'payment.vietqr_reconciled',
                'subject_type' => Order::class,
                'subject_id' => $vietqrOrder->id,
                'description' => "Đối soát thủ công thanh toán VietQR cho đơn hàng {$vietqrOrder->order_code}",
                'properties' => [
                    'order_code' => $vietqrOrder->order_code,
                    'amount' => (int) $vietqrOrder->total_amount,
                    'old' => ['payment_status' => 'unpaid'],
                    'new' => ['payment_status' => 'paid'],
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->copy()->subDays(2)->setTime(14, 10),
            ];
        }

        if ($completedOrder) {
            $entries[] = [
                'user_id' => null,
                'actor_name' => 'Hệ thống (SePay Webhook)',
                'actor_role' => 'system',
                'action' => 'payment.vietqr_webhook_reconciled',
                'subject_type' => Order::class,
                'subject_id' => $completedOrder->id,
                'description' => "Tự động đối soát giao dịch VietQR qua SePay cho đơn hàng {$completedOrder->order_code}",
                'properties' => [
                    'order_code' => $completedOrder->order_code,
                    'reference_code' => 'SEPAY-DEMO-88412',
                    'amount' => (int) $completedOrder->total_amount,
                    'old' => ['payment_status' => 'unpaid'],
                    'new' => ['payment_status' => 'paid'],
                ],
                'ip_address' => '103.179.188.10',
                'created_at' => now()->copy()->subDay()->setTime(10, 5),
            ];

            if ($warehouseStaff) {
                $entries[] = [
                    'user_id' => $warehouseStaff->id,
                    'actor_name' => $warehouseStaff->name,
                    'actor_role' => 'staff_warehouse',
                    'action' => 'order.status_updated',
                    'subject_type' => Order::class,
                    'subject_id' => $completedOrder->id,
                    'description' => "Cập nhật trạng thái đơn hàng {$completedOrder->order_code}: Đang giao hàng -> Hoàn thành",
                    'properties' => [
                        'order_code' => $completedOrder->order_code,
                        'old' => ['order_status' => 'shipping', 'payment_status' => 'paid'],
                        'new' => ['order_status' => 'completed', 'payment_status' => 'paid'],
                    ],
                    'ip_address' => '127.0.0.1',
                    'created_at' => now()->copy()->subDay()->setTime(16, 30),
                ];

                $earnedPoints = app(LoyaltyPointService::class)->calculatePoints($completedOrder->total_amount);
                $earnedTx = PointTransaction::query()
                    ->where('reference_type', PointTransaction::REF_ORDER)
                    ->where('reference_id', $completedOrder->id)
                    ->where('type', PointTransaction::TYPE_EARN)
                    ->first();

                if ($earnedPoints > 0 && $earnedTx) {
                    $entries[] = [
                        'user_id' => $warehouseStaff->id,
                        'actor_name' => $warehouseStaff->name,
                        'actor_role' => 'staff_warehouse',
                        'action' => 'loyalty.points_earned',
                        'subject_type' => Order::class,
                        'subject_id' => $completedOrder->id,
                        'description' => "Cộng {$earnedTx->points} điểm thành viên từ đơn hàng {$completedOrder->order_code}",
                        'properties' => [
                            'order_code' => $completedOrder->order_code,
                            'user_id' => $customer->id,
                            'points' => $earnedTx->points,
                            'balance_after' => $earnedTx->balance_after,
                        ],
                        'ip_address' => '127.0.0.1',
                        'created_at' => now()->copy()->subDay()->setTime(16, 31),
                    ];
                }
            }
        }

        if ($admin && $spaStaff && $doneAppointment) {
            $entries[] = [
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'actor_role' => 'admin',
                'action' => 'appointment.staff_assigned',
                'subject_type' => Appointment::class,
                'subject_id' => $doneAppointment->id,
                'description' => "Phân công nhân viên {$spaStaff->name} phụ trách lịch hẹn {$doneAppointment->booking_code}",
                'properties' => [
                    'booking_code' => $doneAppointment->booking_code,
                    'old' => ['staff_id' => null, 'staff_name' => null],
                    'new' => ['staff_id' => $spaStaff->id, 'staff_name' => $spaStaff->name],
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->copy()->subHours(6),
            ];
        }

        if ($firstVoucher) {
            $entries[] = [
                'user_id' => $customer->id,
                'actor_name' => $customer->name,
                'actor_role' => 'customer',
                'action' => 'loyalty.points_redeemed',
                'subject_type' => Voucher::class,
                'subject_id' => $firstVoucher->id,
                'description' => "Đổi 50 điểm thành viên lấy voucher {$firstVoucher->code}",
                'properties' => [
                    'reward_key' => 'voucher_50k',
                    'voucher_code' => $firstVoucher->code,
                    'discount_value' => (int) $firstVoucher->discount_value,
                    'min_order_amount' => (int) $firstVoucher->min_order_amount,
                    'points_spent' => 50,
                    'user_id' => $customer->id,
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->copy()->subHours(3),
            ];
        }

        if ($admin && $doneAppointment) {
            $entries[] = [
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'actor_role' => 'admin',
                'action' => 'appointment.reminders_sent',
                'subject_type' => Appointment::class,
                'subject_id' => $doneAppointment->id,
                'description' => "Kích hoạt gửi nhắc lịch Spa thủ công cho 1 lịch hẹn (Mốc 24h: 1, Mốc 2h: 0 — {$doneAppointment->booking_code})",
                'properties' => [
                    'sent_count' => 1,
                    'sent_24h_count' => 1,
                    'sent_2h_count' => 0,
                    'notified_count' => 1,
                    'emailed_count' => 1,
                    'mail_failed_count' => 0,
                    'booking_codes' => [$doneAppointment->booking_code],
                    'booking_codes_24h' => [$doneAppointment->booking_code],
                    'booking_codes_2h' => [],
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->copy()->subMinutes(45),
            ];
        }

        foreach ($entries as $entry) {
            ActivityLog::create($entry);
        }
    }
}
