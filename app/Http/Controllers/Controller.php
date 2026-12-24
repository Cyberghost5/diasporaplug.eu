<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Save a validated same-origin relative redirect path into Laravel's intended URL.
     */
    protected function storeSafeIntendedRedirect(Request $request): void
    {
        $redirect = $request->query('redirect');
        if (
            is_string($redirect)
            && str_starts_with($redirect, '/')
            && ! str_starts_with($redirect, '//')
            && ! str_starts_with($redirect, '/\\')
            && ! str_contains($redirect, '://')
        ) {
            redirect()->setIntendedUrl($redirect);
        }
    }
}
