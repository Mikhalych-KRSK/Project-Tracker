<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\Role\InsufficientRoleException;
use App\Exceptions\User\UserBlockedException;
use App\Exceptions\User\UserInactiveException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isInactive()) {
            throw new UserInactiveException;
        }

        if ($user->isBlocked()) {
            throw new UserBlockedException;
        }

        if (! $user->hasRoles($roles)) {
            throw new InsufficientRoleException;
        }

        return $next($request);
    }
}
