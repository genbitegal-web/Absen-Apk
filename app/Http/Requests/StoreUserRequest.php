<?php

namespace App\Http\Requests;

use App\Enums\Division;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $actor = $this->user();

        if (! $actor) {
            return;
        }

        if ($actor->isAdminKomisariat()) {
            $this->merge([
                'komisariat_id' => $actor->komisariat_id,
            ]);
        } elseif ($actor->isAdminDivisi()) {
            $this->merge([
                'role' => UserRole::Member->value,
                'komisariat_id' => $actor->komisariat_id,
                'division' => $actor->division?->value,
            ]);
        }
    }

    public function rules(): array
    {
        $actor = $this->user();

        if ($actor && $actor->isAdminKorwil()) {
            $allowedRoles = [
                UserRole::Member->value,
                UserRole::AdminDivisi->value,
                UserRole::AdminKomisariat->value,
                UserRole::AdminKorwil->value,
            ];
        } elseif ($actor && $actor->isAdminKomisariat()) {
            $allowedRoles = [
                UserRole::Member->value,
                UserRole::AdminDivisi->value,
                UserRole::AdminKomisariat->value,
            ];
        } else {
            $allowedRoles = [UserRole::Member->value];
        }

        $role = $this->input('role');
        $isKorwilRole = $role === UserRole::AdminKorwil->value;
        $isDivisionRequired = $role === UserRole::AdminDivisi->value;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in($allowedRoles)],
            'komisariat_id' => [
                Rule::requiredIf(! $isKorwilRole),
                'nullable',
                'exists:komisariats,id',
            ],
            'division' => [
                Rule::requiredIf($isDivisionRequired),
                'nullable',
                Rule::enum(Division::class),
            ],
            'member_code' => ['nullable', 'string', 'max:30', 'unique:users,member_code'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}
