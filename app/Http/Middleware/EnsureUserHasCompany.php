<?php

namespace App\Http\Middleware;

use App\Support\CurrentCompany;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasCompany
{
    /**
     * Only users with a company can see the information of the system.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(
            CurrentCompany::get($request) === null,
            Response::HTTP_FORBIDDEN,
            'No tienes una empresa asignada. Pide a un administrador que te asigne una para acceder al sistema.',
        );

        return $next($request);
    }
}
