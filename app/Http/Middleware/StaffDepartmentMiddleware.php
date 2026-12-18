<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StaffDepartmentMiddleware
{
    public function handle(Request $request, Closure $next, string ...$departments): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->isAdmin()) {
            return $next($request);
        }

        if (! $user->isStaff() || ! in_array($user->staff_department, $departments, true)) {
            abort(403, 'Bạn không có quyền truy cập chức năng của bộ phận này.');
        }

        return $next($request);
    }
}
