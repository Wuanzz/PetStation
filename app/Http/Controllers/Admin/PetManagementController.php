<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PetManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-admin-pets');

        $keyword = trim((string) $request->input('q'));

        $pets = Pet::query()
            ->with('user:id,name,phone,email')
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($query) use ($keyword): void {
                    $query->whereLike('name', "%{$keyword}%")
                        ->orWhereLike('breed', "%{$keyword}%")
                        ->orWhereHas('user', function ($query) use ($keyword): void {
                            $query->whereLike('name', "%{$keyword}%")
                                ->orWhereLike('phone', "%{$keyword}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.pets.index', compact('pets', 'keyword'));
    }
}
