<?php

namespace App\Http\Requests;

use App\Enums\Division;
use App\Enums\KorwilMinistry;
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
        } elseif ($actor->isAdminKementerian()) {
            $this->merge([
                'role' => UserRole::Member->value,
                'ministry' => $actor->ministry?->value,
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
                UserRole::AdminKementerian->value,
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
        $isKorwilWideRole = in_array($role, [UserRole::AdminKorwil->value, UserRole::AdminKementerian->value], true);
        $isDivisionRequired = $role === UserRole::AdminDivisi->value;
        $isMinistryRequired = $role === UserRole::AdminKementerian->value;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in($allowedRoles)],
            'komisariat_id' => [
                Rule::requiredIf(! $isKorwilWideRole),
                'nullable',
                'exists:komisariats,id',
            ],
            'division' => [
                Rule::requiredIf($isDivisionRequired),
                'nullable',
                Rule::enum(Division::class),
            ],
            'ministry' => [
                Rule::requiredIf($isMinistryRequired),
                'nullable',
                Rule::enum(KorwilMinistry::class),
            ],
            'member_code' => ['nullable', 'string', 'max:30', 'unique:users,member_code'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}
