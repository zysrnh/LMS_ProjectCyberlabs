<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\AdminData;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak.');
        }

        if ($user->isPengawas()) {
            abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 403);
        }

        if ($user->isGuru()) {
            $user->load('paketAjar');
            $data = app(AdminData::class);
            if ($request->filled('paket_id')) {
                abort_unless($user->paketAjar->contains($request->integer('paket_id')), 403);
            }
            if ($request->filled('kelas_id')) {
                abort_unless($data->classes()->whereKey($request->integer('kelas_id'))->exists(), 403);
            }
            if ($exam = $request->route('ujian')) {
                abort_unless($user->paketAjar->contains($exam->paket_id), 403);
            }
            if ($attempt = $request->route('attempt')) {
                abort_unless($data->attempts()->whereKey($attempt->id)->exists(), 403);
            }
        }

        return $next($request);
    }
}
