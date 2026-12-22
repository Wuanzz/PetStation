<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,expired,exhausted'],
            'type' => ['nullable', 'in:percent,fixed'],
        ]);
        $vouchers = Voucher::query()
            ->with('user')
            ->withCount('orders')
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->whereLike('code', "%{$keyword}%"))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('discount_type', $type))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query
                ->where(fn ($nested) => $nested->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where('expires_at', '>', now())
                ->whereColumn('used_count', '<', 'usage_limit'))
            ->when(($filters['status'] ?? null) === 'expired', fn ($query) => $query->where('expires_at', '<=', now()))
            ->when(($filters['status'] ?? null) === 'exhausted', fn ($query) => $query->whereColumn('used_count', '>=', 'usage_limit'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.vouchers.index', compact('vouchers', 'filters'));
    }

    public function create(): View
    {
        return view('admin.vouchers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Voucher::create($this->validatedData($request));

        return redirect()->route('admin.vouchers.index')->with('success', 'Đã tạo mã giảm giá mới.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('admin.vouchers.edit', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($this->validatedData($request, $voucher));

        return redirect()->route('admin.vouchers.index')->with('success', 'Đã cập nhật mã giảm giá.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->orders()->exists()) {
            return back()->with('error', 'Không thể xóa mã đã được sử dụng trong đơn hàng; hãy để mã hết hạn để bảo toàn lịch sử.');
        }

        $voucher->delete();

        return redirect()->route('admin.vouchers.index')->with('success', 'Đã xóa mã giảm giá.');
    }

    private function validatedData(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('vouchers', 'code')->ignore($voucher)],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'min:1'],
            'min_order_amount' => ['required', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['required', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date', ...($request->filled('starts_at') ? ['after:starts_at'] : [])],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.unique' => 'Mã giảm giá này đã tồn tại.',
            'discount_type.required' => 'Vui lòng chọn loại giảm giá.',
            'discount_value.required' => 'Vui lòng nhập giá trị giảm.',
            'discount_value.min' => 'Giá trị giảm phải lớn hơn 0.',
            'min_order_amount.required' => 'Vui lòng nhập giá trị đơn tối thiểu.',
            'max_discount.min' => 'Mức giảm tối đa không được âm.',
            'usage_limit.required' => 'Vui lòng nhập giới hạn lượt dùng.',
            'usage_limit.min' => 'Giới hạn lượt dùng phải từ 1 trở lên.',
            'starts_at.date' => 'Thời điểm bắt đầu không hợp lệ.',
            'expires_at.required' => 'Vui lòng chọn thời điểm hết hạn.',
            'expires_at.date' => 'Thời điểm hết hạn không hợp lệ.',
            'expires_at.after' => 'Thời điểm hết hạn phải sau thời điểm bắt đầu.',
        ]);

        if ($data['discount_type'] === 'percent' && (float) $data['discount_value'] > 100) {
            throw ValidationException::withMessages(['discount_value' => 'Mức giảm phần trăm không được vượt quá 100%.']);
        }
        if ($voucher && (int) $data['usage_limit'] < $voucher->used_count) {
            throw ValidationException::withMessages(['usage_limit' => "Giới hạn không được thấp hơn {$voucher->used_count} lượt đã sử dụng."]);
        }

        $data['max_discount'] = $data['max_discount'] ?? null;

        return $data;
    }
}
