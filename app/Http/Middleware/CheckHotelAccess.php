<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckHotelAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $paramName = 'hotelId'): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Admin has access to everything
        if ($user->isAdmin()) {
            return $next($request);
        }

        // Hotel manager can only access their own hotel
        if ($user->isHotelManager()) {
            $hotelId = $request->route($paramName);

            if (!$hotelId) {
                return response()->json(['message' => 'Hotel ID not found in request'], 400);
            }

            if ($user->hotel_id != $hotelId) {
                return response()->json([
                    'message' => 'Access denied. You can only manage your own hotel.',
                    'your_hotel_id' => $user->hotel_id,
                    'requested_hotel_id' => $hotelId
                ], 403);
            }
        }

        return $next($request);
    }
}
