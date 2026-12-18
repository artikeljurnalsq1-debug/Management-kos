<?php

namespace App\Http\Middleware;

use App\Support\KosContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sebarkan "kos aktif" + daftar kos ke semua view (sidebar switcher & nama kos aktif).
 * Juga tangkap PATCH banner switcher dari sidebar.
 */
class ShareKosContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            if ($request->isMethod('post') && $request->has('_switch_kos')) {
                KosContext::setActive((int) $request->input('switch_kos_id'));
                return redirect($request->header('referer') ?: route('dashboard'));
            }

            KosContext::share();
        }

        return $next($request);
    }
}
