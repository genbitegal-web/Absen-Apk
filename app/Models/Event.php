<?php

namespace App\Models;

use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventMode;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Policies\EventPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[UsePolicy(EventPolicy::class)]
class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'level',
        'mode',
        'komisariat_id',
        'division',
        'is_all_komisariats',
        'is_division_only',
        'require_proof',
        'created_by',
        'location',
        'meeting_url',
        'starts_at',
        'ends_at',
        'token_code',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'level' => EventLevel::class,
            'mode' => EventMode::class,
            'division' => Division::class,
            'status' => EventStatus::class,
            'is_all_komisariats' => 'boolean',
            'is_division_only' => 'boolean',
            'require_proof' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function isOnline(): bool
    {
        return $this->mode === EventMode::Online;
    }

    public function isOffline(): bool
    {
        return ($this->mode ?? EventMode::Offline) === EventMode::Offline;
    }

    public function komisariat(): BelongsTo
    {
        return $this->belongsTo(Komisariat::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetKomisariats(): BelongsToMany
    {
        return $this->belongsToMany(Komisariat::class, 'event_komisariat');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    /**
     * Query anggota biasa yang berhak mengikuti kegiatan ini.
     */
    public function eligibleUsersQuery(): Builder
    {
        return User::query()
            ->where('role', UserRole::Member)
            ->when(
                in_array($this->level, [EventLevel::Komisariat, EventLevel::Divisi], true),
                fn (Builder $q) => $q->where('komisariat_id', $this->komisariat_id)
            )
            ->when(
                $this->level === EventLevel::Divisi && $this->is_division_only,
                fn (Builder $q) => $q->where('division', $this->division?->value ?? $this->division)
            )
            ->when(
                $this->level === EventLevel::Korwil && ! $this->is_all_komisariats,
                function (Builder $q) {
                    $targetIds = $this->targetKomisariats()->pluck('komisariats.id');
                    $q->whereIn('komisariat_id', $targetIds);
                }
            );
    }

    /**
     * Generate tiket QR unik untuk semua anggota yang berhak saat kegiatan dibuat.
     */
    public function issueTicketsForEligibleMembers(): int
    {
        if ($this->isOnline()) {
            return 0;
        }

        $userIds = $this->eligibleUsersQuery()->pluck('id');
        $created = 0;

        foreach ($userIds as $userId) {
            $ticket = EventTicket::firstOrCreate(
                ['event_id' => $this->id, 'user_id' => $userId],
                ['qr_token' => $this->generateUniqueQrToken()]
            );

            if ($ticket->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Ambil atau buat tiket QR pribadi untuk satu anggota.
     */
    public function issueTicketFor(User $user): EventTicket
    {
        return EventTicket::firstOrCreate(
            ['event_id' => $this->id, 'user_id' => $user->id],
            ['qr_token' => $this->generateUniqueQrToken()]
        );
    }

    private function generateUniqueQrToken(): string
    {
        return 'GBQR-' . $this->id . '-' . Str::upper(Str::random(16));
    }

    /**
     * Filter kegiatan yang relevan untuk user (Korwil + Komisariat + Divisi).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdminKorwil()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where(function (Builder $korwilQ) use ($user) {
                $korwilQ->where('level', EventLevel::Korwil)
                    ->where(function (Builder $targetQ) use ($user) {
                        $targetQ->where('is_all_komisariats', true);
                        if ($user->komisariat_id) {
                            $targetQ->orWhereHas(
                                'targetKomisariats',
                                fn (Builder $k) => $k->where('komisariats.id', $user->komisariat_id)
                            );
                        }
                    });
            });

            if ($user->komisariat_id) {
                $q->orWhere(function (Builder $komQ) use ($user) {
                    $komQ->where('level', EventLevel::Komisariat)
                        ->where('komisariat_id', $user->komisariat_id);
                });

                $q->orWhere(function (Builder $divQ) use ($user) {
                    $divQ->where('level', EventLevel::Divisi)
                        ->where('komisariat_id', $user->komisariat_id);

                    if (! $user->isAdminKomisariat()) {
                        $divQ->where(function (Builder $scopeQ) use ($user) {
                            $scopeQ->where('is_division_only', false);
                            if ($user->division) {
                                $scopeQ->orWhere('division', $user->division->value);
                            }
                        });
                    }
                });
            }
        });
    }

    /**
     * Filter kegiatan yang boleh dikelola oleh user admin.
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        if ($user->isAdminKorwil()) {
            return $query;
        }

        if ($user->isAdminKomisariat() && $user->komisariat_id) {
            return $query->whereIn('level', [EventLevel::Komisariat, EventLevel::Divisi])
                ->where('komisariat_id', $user->komisariat_id);
        }

        if ($user->isAdminDivisi() && $user->komisariat_id && $user->division) {
            return $query->where('level', EventLevel::Divisi)
                ->where('komisariat_id', $user->komisariat_id)
                ->where('division', $user->division->value);
        }

        return $query->whereRaw('1 = 0');
    }

    public function isAccessibleForAttendanceBy(User $user): bool
    {
        if ($user->isAdmin() || $this->status !== EventStatus::Open) {
            return false;
        }

        if ($this->level === EventLevel::Komisariat) {
            return $user->komisariat_id !== null
                && $this->komisariat_id === $user->komisariat_id;
        }

        if ($this->level === EventLevel::Divisi) {
            if ($user->komisariat_id === null || $this->komisariat_id !== $user->komisariat_id) {
                return false;
            }

            if ($this->is_division_only) {
                return $user->division !== null && $this->division === $user->division;
            }

            return true;
        }

        if ($this->is_all_komisariats) {
            return true;
        }

        return $user->komisariat_id !== null
            && $this->targetKomisariats()->where('komisariats.id', $user->komisariat_id)->exists();
    }
}
