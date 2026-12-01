<?php

namespace App\Http\Requests;

use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventMode;
use App\Enums\EventStatus;
use App\Enums\KorwilMinistry;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Event::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if (! $user) {
            return;
        }

        if ($user->isAdminKomisariat()) {
            $level = $this->input('level') === EventLevel::Divisi->value
                ? EventLevel::Divisi->value
                : EventLevel::Komisariat->value;

            $this->merge([
                'level' => $level,
                'komisariat_id' => $user->komisariat_id,
                'is_all_komisariats' => false,
                'target_komisariat_ids' => [],
            ]);
        } elseif ($user->isAdminKementerian()) {
            $this->merge([
                'level' => EventLevel::Kementerian->value,
                'ministry' => $user->ministry?->value,
                'komisariat_id' => null,
                'division' => null,
                'is_all_komisariats' => false,
                'target_komisariat_ids' => [],
            ]);
        } elseif ($user->isAdminDivisi()) {
            $this->merge([
                'level' => EventLevel::Divisi->value,
                'komisariat_id' => $user->komisariat_id,
                'division' => $user->division?->value,
                'is_all_komisariats' => false,
                'target_komisariat_ids' => [],
            ]);
        }
    }

    public function rules(): array
    {
        $level = $this->input('level');
        $isKorwil = $level === EventLevel::Korwil->value;
        $isKementerian = $level === EventLevel::Kementerian->value;
        $isDivisi = $level === EventLevel::Divisi->value;

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'level' => ['required', Rule::enum(EventLevel::class)],
            'mode' => ['nullable', Rule::enum(EventMode::class)],
            'komisariat_id' => [
                Rule::requiredIf(! $isKorwil && ! $isKementerian),
                'nullable',
                'exists:komisariats,id',
            ],
            'division' => [
                Rule::requiredIf($isDivisi),
                'nullable',
                Rule::enum(Division::class),
            ],
            'ministry' => [
                Rule::requiredIf($isKementerian),
                'nullable',
                Rule::enum(KorwilMinistry::class),
            ],
            'is_all_komisariats' => ['boolean'],
            'is_division_only' => ['boolean'],
            'is_ministry_only' => ['boolean'],
            'require_proof' => ['boolean'],
            'target_komisariat_ids' => ['nullable', 'array'],
            'target_komisariat_ids.*' => ['integer', 'exists:komisariats,id'],
            'location' => ['nullable', 'string', 'max:150'],
            'meeting_url' => ['nullable', 'url', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'token_code' => ['nullable', 'alpha_num', 'min:4', 'max:12', 'unique:events,token_code'],
            'status' => ['required', Rule::enum(EventStatus::class)],
        ];
    }
}
