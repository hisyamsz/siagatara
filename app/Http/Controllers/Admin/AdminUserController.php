<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminUserIndexRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(AdminUserIndexRequest $request): View
    {
        $validated = $request->validated();
        $search = trim((string) ($validated['search'] ?? ''));
        $roleFilter = isset($validated['role']) ? UserRole::tryFrom((string) $validated['role']) : null;

        $users = User::query()
            ->withCount(['watchedLocations', 'citizenReports'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== null, function (Builder $query) use ($roleFilter): void {
                $query->where('role', $roleFilter->value);
            })
            ->orderByRaw('CASE WHEN role = ? THEN 0 ELSE 1 END', [UserRole::Admin->value])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.users.index', [
            'users' => $users,
            'search' => $search,
            'activeRole' => $roleFilter,
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $nextRole = UserRole::from((string) $request->validated('role'));

        $user->update([
            'role' => $nextRole,
        ]);

        $message = $nextRole === UserRole::Admin
            ? "Peran {$user->name} berhasil diubah menjadi Administrator."
            : "Peran {$user->name} berhasil diubah menjadi Pengguna.";

        return redirect()
            ->back()
            ->with('status', $message);
    }
}
