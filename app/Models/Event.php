<?php

namespace App\Models;

use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventMode;
use App\Enums\EventStatus;
use App\Enums\KorwilMinistry;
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
        'ministry',
        'is_all_komisariats',
        'is_division_only',
        'is_ministry_only',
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
            'ministry' => KorwilMinistry::class,
            'status' => EventStatus::class,
            'is_all_komisariats' => 'boolean',
            'is_division_only' => 'boolean',
            'is_ministry_only' => 'boolean',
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
                $this->level === EventLevel::Kementerian && $this->is_ministry_only,
                fn (Builder $q) => $q->where('ministry', $this->ministry?->value ?? $this->ministry)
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
     * Filter kegiatan yang relevan untuk user (Korwil + Kementerian + Komisariat + Divisi).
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

            $q->orWhere(function (Builder $minQ) use ($user) {
                $minQ->where('level', EventLevel::Kementerian);

                if ($user->isAdminKementerian()) {
                    if ($user->ministry) {
                        $minQ->where('ministry', $user->ministry->value);
                    } else {
                        $minQ->whereRaw('1 = 0');
                    }

                    return;
                }

                $minQ->where(function (Builder $scopeQ) use ($user) {
                    $scopeQ->where('is_ministry_only', false);
                    if ($user->ministry) {
                        $scopeQ->orWhere('ministry', $user->ministry->value);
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

        if ($user->isAdminKementerian() && $user->ministry) {
            return $query->where('level', EventLevel::Kementerian)
                ->where('ministry', $user->ministry->value);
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

        if ($this->level === EventLevel::Kementerian) {
            if ($this->is_ministry_only) {
                return $user->ministry !== null && $this->ministry === $user->ministry;
            }

            return true;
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

    public function scopeBadgeLabel(bool $fullKomisariatName = false): string
    {
        return match ($this->level) {
            EventLevel::Korwil => 'Korwil Tegal',
            EventLevel::Kementerian => $this->ministry?->label() ?? 'Kementerian Korwil',
            EventLevel::Divisi => ($fullKomisariatName ? ($this->komisariat->name ?? 'Komisariat') : ($this->komisariat->code ?? 'Komsat'))
                . ' • Divisi ' . ($this->division?->label() ?? '-'),
            default => $fullKomisariatName ? ($this->komisariat->name ?? 'Komisariat') : ($this->komisariat->code ?? 'Komisariat'),
        };
    }

    public function scopeBadgeClass(): string
    {
        return match ($this->level) {
            EventLevel::Korwil => 'bg-slate-900 text-white',
            EventLevel::Kementerian => 'bg-[#004B87]/12 text-[#003B73] border border-[#004B87]/25',
            EventLevel::Divisi => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
            default => 'bg-amber-50 text-amber-800 border border-amber-200',
        };
    }

    public function scopeRestrictionLabel(): ?string
    {
        if ($this->level === EventLevel::Divisi) {
            return $this->is_division_only ? 'Khusus Divisi' : 'Satu Komsat';
        }

        if ($this->level === EventLevel::Kementerian) {
            return $this->is_ministry_only ? 'Khusus Kementerian' : 'Seluruh Korwil';
        }

        return null;
    }
}
