<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class HandleFormSaveAction
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin/finance', 'admin/finance/*') && ! $request->isMethod('GET')
            && $request->input('_save_action') === 'add' && $request->expectsJson()) {
            $request->session()->forget(['success', 'error', 'errors']);
        }

        $response = $next($request);

        if (! $request->is('admin/finance', 'admin/finance/*') || $request->isMethod('GET')
            || $request->input('_save_action') !== 'add'
            || ! $request->expectsJson() || ! $response instanceof RedirectResponse) {
            return $response;
        }

        // Only acknowledge an actual successful save, never a validation/error redirect.
        if ($request->session()->has('errors') || $request->session()->has('error')) {
            return response()->json([
                'message' => $request->session()->get('error', 'Data belum dapat disimpan. Periksa kembali isian form.'),
                'errors' => $request->session()->get('errors')?->getBag('default')->messages() ?? [],
            ], 422);
        }

        if (! $request->session()->has('success')) {
            return $response;
        }

        $message = $request->session()->pull('success');

        return response()->json(['message' => $message]);
    }
}
