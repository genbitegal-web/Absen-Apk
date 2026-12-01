<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use App\Services\GenbiNewsService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GenbiNewsService $newsService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user()->load('komisariat');

        if ($user->isAdmin()) {
            return $this->adminDashboard($request, $user);
        }

        return $this->memberDashboard($request, $user);
    }

    private function adminDashboard(Request $request, User $user): View
    {
        $manageableQuery = Event::query()->manageableBy($user);
        $manageableEventsCount = (clone $manageableQuery)->count();
        $openEventsCount = (clone $manageableQuery)->where('status', EventStatus::Open)->count();

        $manageableOpenEvents = Event::query()
            ->with(['komisariat:id,code,name'])
            ->withCount(['attendances', 'tickets'])
            ->manageableBy($user)
            ->where('status', EventStatus::Open)
            ->orderBy('starts_at')
            ->limit(4)
            ->get();

        $komisariats = $user->isAdminKorwil()
            ? Komisariat::where('is_active', true)->orderBy('code')->get()
            : collect();

        $publishedEvents = Event::query()
            ->with('targetKomisariats:id')
            ->where('status', '!=', EventStatus::Draft)
            ->get(['id', 'level', 'komisariat_id', 'division', 'ministry', 'is_all_komisariats', 'is_division_only', 'is_ministry_only']);

        $allScopedMembers = User::query()
            ->with('komisariat:id,code,name')
            ->where('role', UserRole::Member)
            ->when($user->isAdminKomisariat(), fn ($q) => $q->where('komisariat_id', $user->komisariat_id))
            ->when($user->isAdminDivisi(), function ($q) use ($user) {
                $q->where('komisariat_id', $user->komisariat_id)
                    ->where('division', $user->division?->value);
            })
            ->when($user->isAdminKementerian(), fn ($q) => $q->where('ministry', $user->ministry?->value))
            ->withCount([
                'attendances as hadir_count' => fn ($q) => $q->where('status', AttendanceStatus::Hadir),
                'attendances as izin_count' => fn ($q) => $q->whereIn('status', [AttendanceStatus::Izin, AttendanceStatus::Sakit]),
                'attendances as alpha_count' => fn ($q) => $q->where('status', AttendanceStatus::Alpha),
            ])
            ->orderBy('name')
            ->get();

        $managedMembersCount = $allScopedMembers->count();

        $enrichedMembers = $allScopedMembers->map(function (User $member) use ($publishedEvents) {
            $eligibleCount = $this->countEligibleEventsForMember($publishedEvents, $member);
            $rate = $eligibleCount > 0
                ? min(100, (int) round(($member->hadir_count / $eligibleCount) * 100))
                : 0;

            return [
                'user' => $member,
                'hadir_count' => (int) $member->hadir_count,
                'izin_count' => (int) $member->izin_count,
                'alpha_count' => (int) $member->alpha_count,
                'eligible_count' => $eligibleCount,
                'rate' => $rate,
            ];
        });

        $komisariatStats = $user->isAdminKorwil()
            ? $this->buildKomisariatStats($komisariats, $enrichedMembers)
            : collect();

        $filterKomisariat = $request->integer('komisariat_id');
        $memberSearch = trim($request->string('member_q')->toString());

        $filteredMembers = $enrichedMembers
            ->when($user->isAdminKorwil() && $filterKomisariat > 0, function (Collection $items) use ($filterKomisariat) {
                return $items->filter(fn (array $row) => $row['user']->komisariat_id === $filterKomisariat);
            })
            ->when($memberSearch !== '', function (Collection $items) use ($memberSearch) {
                $needle = mb_strtolower($memberSearch);

                return $items->filter(function (array $row) use ($needle) {
                    $u = $row['user'];

                    return str_contains(mb_strtolower($u->name), $needle)
                        || str_contains(mb_strtolower((string) $u->member_code), $needle)
                        || str_contains(mb_strtolower($u->email), $needle);
                });
            })
            ->sortByDesc('rate')
            ->values();

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage('members_page');
        $memberStats = new LengthAwarePaginator(
            $filteredMembers->forPage($currentPage, $perPage)->values(),
            $filteredMembers->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'pageName' => 'members_page',
                'query' => $request->query(),
            ]
        );

        return view('dashboard', compact(
            'user',
            'manageableEventsCount',
            'openEventsCount',
            'managedMembersCount',
            'manageableOpenEvents',
            'komisariats',
            'komisariatStats',
            'memberStats',
            'filterKomisariat',
            'memberSearch'
        ));
    }

    private function memberDashboard(Request $request, User $user): View
    {
        $visibleEventsCount = Event::visibleTo($user)
            ->where('status', '!=', EventStatus::Draft)
            ->count();
        $hadirCount = Attendance::where('user_id', $user->id)
            ->where('status', AttendanceStatus::Hadir)
            ->count();
        $izinCount = Attendance::where('user_id', $user->id)
            ->whereIn('status', [AttendanceStatus::Izin, AttendanceStatus::Sakit])
            ->count();

        $attendanceRate = $visibleEventsCount > 0
            ? min(100, (int) round(($hadirCount / $visibleEventsCount) * 100))
            : 0;

        $activeEvents = Event::query()
            ->with([
                'komisariat:id,code,name',
                'attendances' => fn ($q) => $q->where('user_id', $user->id),
                'tickets' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->visibleTo($user)
            ->where('status', EventStatus::Open)
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $recentAttendances = Attendance::query()
            ->with(['event.komisariat:id,code,name'])
            ->where('user_id', $user->id)
            ->orderByDesc('checked_in_at')
            ->limit(4)
            ->get();

        $forceRefresh = $request->boolean('refresh_news');
        $latestArticles = $this->newsService->latestArticles(8, $forceRefresh);
        $upcomingAgendas = $this->newsService->upcomingAgendas(8, $forceRefresh);
        $portalArticlesUrl = (string) config('services.genbi_portal.articles_url', 'https://genbitegal.com/artikel');
        $portalAgendaUrl = (string) config('services.genbi_portal.agenda_url', 'https://genbitegal.com/agenda');

        return view('dashboard', compact(
            'user',
            'visibleEventsCount',
            'hadirCount',
            'izinCount',
            'attendanceRate',
            'activeEvents',
            'recentAttendances',
            'latestArticles',
            'upcomingAgendas',
            'portalArticlesUrl',
            'portalAgendaUrl'
        ));
    }

    private function countEligibleEventsForMember(Collection $events, User $member): int
    {
        return $events->filter(function (Event $event) use ($member) {
            if ($event->level === EventLevel::Korwil) {
                return $event->is_all_komisariats
                    || ($member->komisariat_id !== null
                        && $event->targetKomisariats->contains('id', $member->komisariat_id));
            }

            if ($event->level === EventLevel::Kementerian) {
                return ! $event->is_ministry_only
                    || ($member->ministry !== null && $event->ministry === $member->ministry);
            }

            if ($member->komisariat_id === null || $event->komisariat_id !== $member->komisariat_id) {
                return false;
            }

            if ($event->level === EventLevel::Komisariat) {
                return true;
            }

            return ! $event->is_division_only
                || ($member->division !== null && $event->division === $member->division);
        })->count();
    }

    private function buildKomisariatStats(Collection $komisariats, Collection $enrichedMembers): Collection
    {
        $byKomisariat = $enrichedMembers->groupBy(fn (array $row) => $row['user']->komisariat_id);

        return $komisariats->map(function (Komisariat $komisariat) use ($byKomisariat) {
            $rows = $byKomisariat->get($komisariat->id, collect());
            $totalHadir = $rows->sum('hadir_count');
            $totalIzin = $rows->sum('izin_count');
            $totalEligible = $rows->sum('eligible_count');
            $rate = $totalEligible > 0
                ? min(100, (int) round(($totalHadir / $totalEligible) * 100))
                : 0;

            return [
                'komisariat' => $komisariat,
                'members_count' => $rows->count(),
                'hadir_count' => $totalHadir,
                'izin_count' => $totalIzin,
                'eligible_count' => $totalEligible,
                'rate' => $rate,
            ];
        });
    }
}
