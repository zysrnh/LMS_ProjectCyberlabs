<?php

namespace App\Http\Middleware;

use App\Models\Attempt;
use App\Models\ExamAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExamsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (ExamAccess::isOpen()) {
            return $next($request);
        }

        // Preserve work already in progress. The controller still checks ownership and time.
        $attempt = $request->route('attempt');
        if ($attempt instanceof Attempt && $attempt->status === 'berlangsung'
            && ($request->routeIs('ujian.submit') || ! $attempt->ends_at || $attempt->ends_at->isFuture())) {
            return $next($request);
        }

        $message = 'Akses ujian sedang ditutup oleh admin.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return to_route($request->session()->has('siswa_id') ? 'student.dashboard' : 'student.login')
            ->with('status', $message);
    }
}
