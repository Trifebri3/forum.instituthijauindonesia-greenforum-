<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ForumJwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class OptionalForumJwt
{
    public function __construct(private readonly ForumJwtService $jwtService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            $authHeader = (string) $request->header('Authorization', '');
            if (str_starts_with($authHeader, 'Bearer ')) {
                try {
                    $payload = $this->jwtService->verifyToken(substr($authHeader, 7));
                    $user = User::find((int) $payload['sub']);
                    if ($user && !$user->is_blocked) {
                        Auth::setUser($user);
                    }
                } catch (\Throwable) {
                    // Ignore invalid/expired token on optional public routes
                }
            }
        }

        return $next($request);
    }
}
