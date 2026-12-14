<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RequireWhatsApp
{
    public function handle(Request $request, Closure $next): Response
    {
        if (filled($request->user()->whatsapp)) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            throw ValidationException::withMessages(['whatsapp' => 'Lengkapi nomor WhatsApp di profil Anda.']);
        }

        if ($request->isMethod('GET') && ! $request->session()->has('url.intended')) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        return redirect()->route('profile.edit');
    }
}
