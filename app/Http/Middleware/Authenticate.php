<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     * Returning null tells Laravel to send a 401 JSON response instead of
     * redirecting to a named 'login' route (which doesn't exist in API-only apps).
     */
    protected function redirectTo(Request $request): ?string
    {
        // If request expects JSON (all API calls), return null → triggers 401
        if ($request->expectsJson()) {
            return null;
        }

        // Fallback for any web routes (safe to keep)
        return null;
    }
}