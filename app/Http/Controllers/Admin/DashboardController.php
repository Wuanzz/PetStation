<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pet;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->adminDashboard($request);
        }

        if ($user->isSpaStaff()) {
            return $this->spaStaffDashboard();
        }

        if ($user->isWarehouseStaff()) {
            return $this->warehouseStaffDashboard();
        }

        abort(403, 'Tài khoản nhân viên chưa được phân công bộ phận nghiệp vụ.');
    }

    private function adminDashboard(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:7days,month,custom'],
            'from_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ], [
            'period.in' => 'Khoảng thời gian đã chọn không hợp lệ.',
            'from_date.required_if' => 'Vui lòng chọn ngày bắt đầu.',
            'from_date.date_format' => 'Ngày bắt đầu không đúng định dạng.',
            'to_date.required_if' => 'Vui lòng chọn ngày kết thúc.',
            'to_date.date_format' => 'Ngày kết thúc không đúng định dạng.',
            'to_date.after_or_equal' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
        ]);

        $period = $filters['period'] ?? '7days';
        [$from, $to] = match ($period) {
            'month' => [today()->startOfMonth(), today()->endOfDay()],
            'custom' => [Carbon::createFromFormat('Y-m-d', $filters['from_date'])->startOfDay(), Carbon::createFromFormat('Y-m-d', $filters['to_date'])->endOfDay()],
            default => [today()->subDays(6)->startOfDay(), today()->endOfDay()],
        };

        if ($from->diffInDays($to) > 365) {
            throw ValidationException::withMessages([
                'to_date' => 'Khoảng thống kê tùy chọn không được vượt quá 366 ngày.',
            ]);
        }

        $successfulOrders = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->where(fn ($query) => $query->where('order_status', 'completed')->orWhere('payment_status', 'paid'))
            ->get(['id', 'total_amount', 'created_at']);

        $completedAppointments = Appointment::query()
            ->with('spaService:id,name')
            ->whereBetween('appointment_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', 'completed')
            ->get(['id', 'spa_service_id', 'appointment_date', 'total_price']);

        $appointmentsInPeriod = Appointment::query()
            ->with('spaService:id,name')
            ->whereBetween('appointment_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->get(['id', 'spa_service_id']);

        $retailRevenue = (float) $successfulOrders->sum('total_amount');
        $spaRevenue = (float) $completedAppointments->sum('total_price');
        $kpis = [
            'total_revenue' => $retailRevenue + $spaRevenue,
            'pending_orders' => Order::where('order_status', 'pending')->count(),
            'today_appointments' => Appointment::whereDate('appointment_date', today())->where('status', '!=', 'cancelled')->count(),
            'customers' => User::where('role', 'customer')->count(),
            'pets' => Pet::count(),
        ];

        $retailByDate = $successfulOrders->groupBy(fn (Order $order) => $order->created_at->toDateString())
            ->map->sum('total_amount');
        $spaByDate = $completedAppointments->groupBy(fn (Appointment $appointment) => $appointment->appointment_date->toDateString())
            ->map->sum('total_price');
        $chartLabels = [];
        $retailSeries = [];
        $spaSeries = [];
        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $date) {
            $key = $date->toDateString();
            $chartLabels[] = $date->format('d/m');
            $retailSeries[] = (float) ($retailByDate[$key] ?? 0);
            $spaSeries[] = (float) ($spaByDate[$key] ?? 0);
        }

        $serviceStructure = $appointmentsInPeriod
            ->groupBy('spa_service_id')
            ->map(fn ($appointments) => [
                'label' => $appointments->first()->spaService?->name ?? 'Gói đã ngừng cung cấp',
                'value' => $appointments->count(),
            ])->sortByDesc('value')->values();

        $topProducts = OrderItem::query()
            ->selectRaw('products.name as product_name, SUM(order_items.quantity) as total_quantity')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where(fn ($query) => $query->where('orders.order_status', 'completed')->orWhere('orders.payment_status', 'paid'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        $lowStockVariants = ProductVariant::with('product:id,name,slug')
            ->where('stock_quantity', '<=', 5)
            ->orderBy('stock_quantity')
            ->orderBy('sku')
            ->get();

        return view('admin.dashboard', compact(
            'period', 'from', 'to', 'kpis', 'retailRevenue', 'spaRevenue', 'chartLabels',
            'retailSeries', 'spaSeries', 'serviceStructure', 'topProducts', 'lowStockVariants'
        ));
    }

    private function spaStaffDashboard(): View
    {
        $staffAppointments = Appointment::with(['user:id,name,phone', 'pet:id,name,breed,health_note', 'spaService:id,name,duration_minutes'])
            ->where('staff_id', Auth::id())
            ->whereDate('appointment_date', today())
            ->orderBy('time_slot')
            ->get();

        $todayUnassignedAppointmentsCount = Appointment::whereDate('appointment_date', today())
            ->whereNull('staff_id')
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        return view('admin.dashboard', [
            'assignedAppointmentsCount' => $staffAppointments->count(),
            'todayUnassignedAppointmentsCount' => $todayUnassignedAppointmentsCount,
            'staffAppointments' => $staffAppointments,
        ]);
    }

    private function warehouseStaffDashboard(): View
    {
        $warehouseOrders = Order::with(['user:id,name,phone', 'items'])
            ->whereIn('order_status', ['pending', 'confirmed', 'shipping'])
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'pendingOrdersCount' => Order::where('order_status', 'pending')->count(),
            'processingOrdersCount' => Order::whereIn('order_status', ['confirmed', 'shipping'])->count(),
            'warehouseOrders' => $warehouseOrders,
        ]);
    }
}
