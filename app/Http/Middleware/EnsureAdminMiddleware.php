<?php

namespace App\Http\Middleware;

use App\Support\UserRoleResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            UserRoleResolver::isAdmin($request->user()),
            403,
            'Halaman dan pengaturan ini hanya dapat diakses oleh Admin.'
        );

        return $next($request);
    }
}
