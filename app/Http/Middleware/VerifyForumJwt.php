<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ForumJwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifyForumJwt
{
    public function __construct(private readonly ForumJwtService $jwtService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }

        $authHeader = (string) $request->header('Authorization', '');
        if (!str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['status' => 'error', 'message' => 'Token Bearer diperlukan.'], 401);
        }

        try {
            $payload = $this->jwtService->verifyToken(substr($authHeader, 7));
            $user = User::find((int) $payload['sub']);
            if (!$user || $user->is_blocked) {
                return response()->json(['status' => 'error', 'message' => 'Pengguna tidak valid atau diblokir.'], 401);
            }

            Auth::setUser($user);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 401);
        }

        return $next($request);
    }
}
