<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $roles = $this->roles($request->user());
        $staff = User::whereIn('role', $roles)->with('paketAjar')->orderBy('name')->get();

        return view('admin.staff', [
            'staff' => $staff,
            'roles' => $roles,
            'packages' => Paket::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10), 'confirmed'],
            ...$this->accessRules($request->user()),
        ]);

        DB::transaction(function () use ($values): void {
            $user = User::create(collect($values)->only(['name', 'email', 'password', 'role'])->all());
            if ($user->isGuru()) {
                $user->paketAjar()->sync($values['packages'] ?? []);
            }
        });

        return to_route('admin.staff.index')->with('status', 'Akun staf dibuat.');
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $values = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'password' => ['nullable', 'string', Password::min(10), 'confirmed'],
            ...$this->accessRules($request->user()),
        ]);
        DB::transaction(function () use ($request, $staff, $values): void {
            $target = User::lockForUpdate()->findOrFail($staff->id);
            abort_unless(in_array($target->role, $this->roles($request->user()), true), 403);
            $payload = ['role' => $values['role']];
            if (array_key_exists('name', $values)) {
                $payload['name'] = $values['name'];
            }
            if (array_key_exists('email', $values)) {
                $payload['email'] = $values['email'];
            }
            if (filled($values['password'] ?? null)) {
                $payload['password'] = $values['password'];
            }
            $target->update($payload);
            $target->paketAjar()->sync($target->isGuru() ? ($values['packages'] ?? []) : []);
        });

        return back()->with('status', 'Data & hak akses staf diperbarui.');
    }

    /** @return list<string> */
    private function roles(User $actor): array
    {
        return $actor->isSuperadmin() ? ['guru', 'admin', 'pengawas'] : ['guru'];
    }

    /** @return array<string, array<int, mixed>> */
    private function accessRules(User $actor): array
    {
        return [
            'role' => ['required', Rule::in($this->roles($actor))],
            'packages' => ['sometimes', 'array', 'prohibited_unless:role,guru'],
            'packages.*' => ['integer', 'distinct', 'exists:paket,id'],
        ];
    }
}
