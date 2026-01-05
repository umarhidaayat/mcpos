<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::check()) {
            return redirect('login');
        }

        if (Auth::user()->role !== $role) {
            if ($role === 'admin') {
                return redirect()->route('cashier.dashboard');
            }
            if ($role === 'cashier') {
                return redirect()->route('admin.dashboard');
            }
        }

        return $next($request);
    }
}