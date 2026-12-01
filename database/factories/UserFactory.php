<?php

namespace Database\Factories;

use App\Enums\Division;
use App\Enums\KorwilMinistry;
use App\Enums\UserRole;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Member,
            'komisariat_id' => null,
            'division' => null,
            'ministry' => null,
            'member_code' => 'GB-' . strtoupper(Str::random(6)),
            'phone' => fake()->phoneNumber(),
            'remember_token' => Str::random(10),
        ];
    }

    public function adminKorwil(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::AdminKorwil,
            'komisariat_id' => null,
            'division' => null,
        ]);
    }

    public function adminKomisariat(Komisariat|int $komisariat): static
    {
        return $this->state(fn () => [
            'role' => UserRole::AdminKomisariat,
            'komisariat_id' => $komisariat instanceof Komisariat ? $komisariat->id : $komisariat,
            'division' => null,
        ]);
    }

    public function adminDivisi(Komisariat|int $komisariat, Division $division): static
    {
        return $this->state(fn () => [
            'role' => UserRole::AdminDivisi,
            'komisariat_id' => $komisariat instanceof Komisariat ? $komisariat->id : $komisariat,
            'division' => $division,
        ]);
    }

    public function adminKementerian(KorwilMinistry $ministry, Komisariat|int|null $komisariat = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::AdminKementerian,
            'komisariat_id' => $komisariat instanceof Komisariat ? $komisariat->id : $komisariat,
            'division' => null,
            'ministry' => $ministry,
        ]);
    }

    public function memberOf(Komisariat|int $komisariat, ?Division $division = null, ?KorwilMinistry $ministry = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Member,
            'komisariat_id' => $komisariat instanceof Komisariat ? $komisariat->id : $komisariat,
            'division' => $division,
            'ministry' => $ministry,
        ]);
    }
}
