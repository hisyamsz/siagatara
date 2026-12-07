<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $targetUser = $this->route('user');

        if (! $actor || ! $actor->isAdmin()) {
            return false;
        }

        if ($targetUser instanceof User && $targetUser->is($actor)) {
            return false;
        }

        return true;
    }

    protected function failedAuthorization(): void
    {
        $actor = $this->user();
        $targetUser = $this->route('user');

        if ($actor && $targetUser instanceof User && $targetUser->is($actor)) {
            throw new AuthorizationException('Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        throw new AuthorizationException('Akses ditolak. Halaman atau aksi ini hanya untuk Administrator.');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.Illuminate\Validation\Rules\Enum' => 'Peran pengguna yang dipilih tidak valid.',
        ];
    }
}
