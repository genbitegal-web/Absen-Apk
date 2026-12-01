<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403, 'Admin tidak memiliki riwayat presensi pribadi.');

        $attendances = Attendance::query()
            ->with(['event.komisariat:id,code,name'])
            ->where('user_id', $user->id)
            ->orderByDesc('checked_in_at')
            ->paginate(12);

        $stats = [
            'hadir' => Attendance::where('user_id', $user->id)->where('status', AttendanceStatus::Hadir)->count(),
            'izin' => Attendance::where('user_id', $user->id)->whereIn('status', [AttendanceStatus::Izin, AttendanceStatus::Sakit])->count(),
            'total' => Attendance::where('user_id', $user->id)->count(),
        ];

        return view('attendance.history', compact('attendances', 'stats'));
    }
}
