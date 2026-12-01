<?php

namespace App\Policies;

use App\Enums\EventLevel;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Event $event): bool
    {
        if ($user->isAdminKorwil()) {
            return true;
        }

        if ($event->level === EventLevel::Korwil) {
            return $event->is_all_komisariats
                || ($user->komisariat_id !== null
                    && $event->targetKomisariats()->where('komisariats.id', $user->komisariat_id)->exists());
        }

        if ($user->komisariat_id === null || $event->komisariat_id !== $user->komisariat_id) {
            return false;
        }

        if ($event->level === EventLevel::Komisariat) {
            return true;
        }

        // EventLevel::Divisi
        if ($user->isAdminKomisariat() || ! $event->is_division_only) {
            return true;
        }

        return $user->division !== null && $event->division === $user->division;
    }

    public function create(User $user): bool
    {
        if ($user->isAdminKorwil()) {
            return true;
        }

        if ($user->isAdminKomisariat()) {
            return $user->komisariat_id !== null;
        }

        return $user->isAdminDivisi()
            && $user->komisariat_id !== null
            && $user->division !== null;
    }

    public function update(User $user, Event $event): bool
    {
        if ($user->isAdminKorwil()) {
            return true;
        }

        if ($user->isAdminKomisariat()) {
            return in_array($event->level, [EventLevel::Komisariat, EventLevel::Divisi], true)
                && $event->komisariat_id === $user->komisariat_id;
        }

        return $user->isAdminDivisi()
            && $event->level === EventLevel::Divisi
            && $event->komisariat_id === $user->komisariat_id
            && $user->division !== null
            && $event->division === $user->division;
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    public function recordManualAttendance(User $user, Event $event, ?User $targetMember = null): bool
    {
        if ($user->isAdminKorwil()) {
            return true;
        }

        if (! $this->update($user, $event)) {
            return false;
        }

        if ($targetMember !== null) {
            if ($targetMember->komisariat_id !== $user->komisariat_id) {
                return false;
            }

            if ($event->level === EventLevel::Divisi && $event->is_division_only) {
                return $targetMember->division !== null && $targetMember->division === $event->division;
            }
        }

        return true;
    }

    public function viewRecap(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }
}
