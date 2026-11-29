<?php

namespace App\Services\Chat;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\Pet;
use App\Models\Product;
use App\Models\SpaService;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatContextBuilder
{
    private const PRODUCT_LIMIT = 5;

    /**
     * @return array{context: array<string, mixed>, links: list<array{label: string, url: string}>, direct_response: ?string}
     */
    public function build(string $message, ?User $user): array
    {
        $links = $this->baseLinks();
        $context = [
            'products' => $this->products($message, $links),
            'spa_services' => $this->spaServices(),
            'vouchers' => $this->vouchers(),
            'website_help' => $this->websiteHelp(),
        ];

        $directResponse = null;
        $asksPersonalLookup = $this->asksPersonalLookup($message);

        if (! $user) {
            if ($asksPersonalLookup) {
                $directResponse = 'Bạn vui lòng đăng nhập để tra cứu đơn hàng hoặc lịch hẹn Spa của chính mình.';
            }
        } else {
            $context['active_pets'] = $this->activePets($user->id);
            [$personal, $directResponse] = $this->ownedRecords($message, $user->id);
            $context['owned_lookup'] = $personal;
        }

        return [
            'context' => $context,
            'links' => array_values(array_unique($links, SORT_REGULAR)),
            'direct_response' => $directResponse,
        ];
    }

    /** @param list<array{label: string, url: string}> $links */
    private function products(string $message, array &$links): array
    {
        $keywords = $this->keywords($message);
        $query = Product::query()
            ->select(['id', 'name', 'slug', 'description', 'target_species', 'target_age', 'care_tag'])
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with(['variants' => fn ($query) => $query
                ->select(['id', 'product_id', 'sku', 'variant_name', 'price', 'sale_price', 'stock_quantity'])
                ->where('is_active', true)
                ->orderBy('price')]);

        if ($keywords !== []) {
            $query->where(function ($query) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $like = '%'.addcslashes($keyword, '%_\\').'%';
                    $query->orWhere('name', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('target_species', 'like', $like)
                        ->orWhere('care_tag', 'like', $like);
                }
            });
        }

        return $query->limit(self::PRODUCT_LIMIT)->get()->map(function (Product $product) use (&$links): array {
            $links[] = ['label' => $product->name, 'url' => route('shop.show', $product->slug, false)];

            return [
                'name' => $product->name,
                'description' => Str::limit(strip_tags((string) $product->description), 180),
                'target_species' => $product->target_species,
                'target_age' => $product->target_age,
                'care_tag' => $product->care_tag,
                'variants' => $product->variants->map(fn ($variant): array => [
                    'sku' => $variant->sku,
                    'name' => $variant->variant_name,
                    'sale_price' => (int) ($variant->sale_price ?: $variant->price),
                    'stock_status' => $variant->stock_quantity <= 0
                        ? 'hết hàng'
                        : ($variant->stock_quantity <= 5 ? 'sắp hết' : 'còn hàng'),
                ])->values()->all(),
            ];
        })->values()->all();
    }

    private function spaServices(): array
    {
        return Cache::remember('chat:public:spa-services', now()->addMinutes(5), fn () => SpaService::query()
            ->select(['id', 'name', 'description', 'duration_minutes'])
            ->where('is_active', true)
            ->with(['prices' => fn ($query) => $query
                ->select(['spa_service_id', 'min_weight_kg', 'max_weight_kg', 'price'])
                ->orderBy('min_weight_kg')])
            ->get()
            ->map(fn (SpaService $service): array => [
                'name' => $service->name,
                'description' => Str::limit(strip_tags((string) $service->description), 180),
                'duration_minutes' => $service->duration_minutes,
                'weight_prices' => $service->prices->map(fn ($price): array => [
                    'from_kg' => (float) $price->min_weight_kg,
                    'to_kg' => (float) $price->max_weight_kg,
                    'price' => (int) $price->price,
                ])->values()->all(),
            ])->values()->all());
    }

    private function vouchers(): array
    {
        // The approved schema intentionally has no is_active column. Fail closed
        // until an existing deployment provides an authoritative activation flag.
        if (! Schema::hasColumn('vouchers', 'is_active')) {
            return [];
        }

        return Voucher::query()
            ->select(['code', 'discount_type', 'discount_value', 'min_order_amount', 'max_discount', 'usage_limit', 'used_count', 'expires_at'])
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->whereColumn('used_count', '<', 'usage_limit')
            ->limit(10)
            ->get()
            ->map(fn (Voucher $voucher): array => [
                'code' => $voucher->code,
                'discount_type' => $voucher->discount_type,
                'discount_value' => (int) $voucher->discount_value,
                'minimum_order' => (int) $voucher->min_order_amount,
                'maximum_discount' => $voucher->max_discount === null ? null : (int) $voucher->max_discount,
                'expires_at' => $voucher->expires_at?->toDateString(),
            ])->values()->all();
    }

    private function activePets(int $userId): array
    {
        return Pet::query()
            ->select(['name', 'species', 'breed', 'age_months', 'weight_kg'])
            ->where('user_id', $userId)
            ->where('is_active_pet', true)
            ->limit(5)
            ->get()
            ->map(fn (Pet $pet): array => [
                'name' => $pet->name,
                'species' => $pet->species,
                'breed' => $pet->breed,
                'age' => $pet->age_months === null ? null : $pet->age_months.' tháng',
                'weight_kg' => (float) $pet->weight_kg,
            ])->values()->all();
    }

    /** @return array{0: array<string, mixed>, 1: ?string} */
    private function ownedRecords(string $message, int $userId): array
    {
        $personal = [];
        $response = null;

        if (preg_match('/\b(PS-[A-Z0-9-]{2,})\b/i', $message, $match) === 1) {
            $code = Str::upper($match[1]);
            $order = Order::query()
                ->select(['id', 'order_code', 'order_status', 'payment_status', 'created_at'])
                ->where('user_id', $userId)
                ->where('order_code', $code)
                ->with(['items:id,order_id,product_variant_id,quantity', 'items.variant:id,product_id,variant_name', 'items.variant.product:id,name'])
                ->first();

            if ($order) {
                $itemNames = $order->items
                    ->map(fn ($item): string => trim(($item->variant?->product?->name ?? 'Sản phẩm').' '.($item->variant?->variant_name ?? '')))
                    ->filter()
                    ->implode(', ');
                $personal['order'] = [
                    'code' => $order->order_code,
                    'status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'created_at' => $order->created_at?->toDateString(),
                    'items' => $order->items->map(fn ($item): array => [
                        'product' => $item->variant?->product?->name,
                        'variant' => $item->variant?->variant_name,
                        'quantity' => $item->quantity,
                    ])->values()->all(),
                ];
                $response = "Đơn hàng {$order->order_code} hiện ở trạng thái {$order->order_status}; thanh toán: {$order->payment_status}."
                    .($itemNames !== '' ? " Sản phẩm: {$itemNames}." : '');
            } else {
                $response = 'Không tìm thấy đơn hàng này trong tài khoản của bạn. Vui lòng kiểm tra mã hoặc đăng nhập đúng tài khoản.';
            }
        }

        if (preg_match('/\b(SPA-[A-Z0-9-]{2,})\b/i', $message, $match) === 1) {
            $code = Str::upper($match[1]);
            $appointment = Appointment::query()
                ->select(['id', 'booking_code', 'pet_id', 'spa_service_id', 'appointment_date', 'time_slot', 'status', 'payment_status'])
                ->where('user_id', $userId)
                ->where('booking_code', $code)
                ->with(['pet:id,name', 'spaService:id,name'])
                ->first();

            if ($appointment) {
                $personal['appointment'] = [
                    'code' => $appointment->booking_code,
                    'status' => $appointment->status,
                    'payment_status' => $appointment->payment_status,
                    'date' => $appointment->appointment_date?->toDateString(),
                    'time' => $appointment->time_slot,
                    'service' => $appointment->spaService?->name,
                    'pet' => $appointment->pet?->name,
                ];
                $response = "Lịch Spa {$appointment->booking_code} hiện ở trạng thái {$appointment->status}, vào {$appointment->time_slot} ngày {$appointment->appointment_date?->format('d/m/Y')}."
                    .($appointment->spaService?->name ? " Dịch vụ: {$appointment->spaService->name}." : '');
            } else {
                $response = 'Không tìm thấy lịch hẹn này trong tài khoản của bạn. Vui lòng kiểm tra mã hoặc đăng nhập đúng tài khoản.';
            }
        }

        return [$personal, $response];
    }

    private function asksPersonalLookup(string $message): bool
    {
        return preg_match('/(đơn\s*hàng|mã\s*đơn|lịch\s*hẹn|booking|PS-[A-Z0-9-]+|SPA-[A-Z0-9-]+)/iu', $message) === 1;
    }

    /** @return list<string> */
    private function keywords(string $message): array
    {
        $stopWords = ['cho', 'mèo', 'của', 'và', 'với', 'tôi', 'mình', 'bạn', 'sản', 'phẩm', 'petstation', 'cần', 'muốn', 'hỏi'];
        preg_match_all('/[\pL\pN]{2,}/u', Str::lower($message), $matches);

        return array_slice(array_values(array_diff(array_unique($matches[0] ?? []), $stopWords)), 0, 5);
    }

    /** @return list<array{label: string, url: string}> */
    private function baseLinks(): array
    {
        return [
            ['label' => 'Xem sản phẩm', 'url' => route('shop.index', [], false)],
            ['label' => 'Dịch vụ Spa', 'url' => route('spa.index', [], false)],
        ];
    }

    private function websiteHelp(): array
    {
        return [
            'Đặt hàng: chọn biến thể còn hàng, thêm vào giỏ, đăng nhập và thanh toán.',
            'Thanh toán đơn hàng hỗ trợ COD, VietQR và VNPay; trạng thái chỉ được xác nhận sau khi hệ thống hoặc nhân viên đối soát.',
            'Đặt Spa: đăng nhập, tạo hồ sơ thú cưng, chọn dịch vụ, ngày giờ còn trống và phương thức thanh toán.',
            'Hồ sơ thú cưng: mục Thú cưng của tôi cho phép thêm, sửa và chọn thú cưng đang hoạt động.',
        ];
    }
}
