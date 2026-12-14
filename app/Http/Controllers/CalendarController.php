<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', Carbon::now()->year);
        $month = (int) $request->input('month', Carbon::now()->month);

        if ($month < 1 || $month > 12) {
            $month = Carbon::now()->month;
        }

        $currentDate = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $currentDate->daysInMonth;

        // Day of week for 1st day of month (Monday = 1, Sunday = 7)
        $startDayOfWeek = $currentDate->dayOfWeekIso;

        $monthStart = $currentDate->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $currentDate->copy()->endOfMonth()->format('Y-m-d');

        // Fetch all active leave requests in this month
        $leavesInMonth = LeaveRequest::whereIn('status', ['Pending', 'Disetujui'])
            ->where('tanggal_mulai', '<=', $monthEnd)
            ->where('tanggal_selesai', '>=', $monthStart)
            ->get();

        // Build day-by-day mapping
        $daysData = [];
        $todayStr = Carbon::today()->format('Y-m-d');

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj = Carbon::createFromDate($year, $month, $d);
            $dateStr = $dateObj->format('Y-m-d');
            $isWeekend = $dateObj->isWeekend();

            // Check if any leave overlaps with this date
            $matchedLeaves = $leavesInMonth->filter(function ($leave) use ($dateStr) {
                return $leave->tanggal_mulai->format('Y-m-d') <= $dateStr
                    && $leave->tanggal_selesai->format('Y-m-d') >= $dateStr;
            });

            $hasApproved = $matchedLeaves->contains('status', 'Disetujui');
            $hasPending = $matchedLeaves->contains('status', 'Pending');

            $status = 'available';
            if ($hasApproved) {
                $status = 'approved'; // Hijau
            } elseif ($hasPending) {
                $status = 'pending';  // Kuning / Sedang dipesan
            }

            $daysData[$d] = [
                'day' => $d,
                'date' => $dateStr,
                'is_weekend' => $isWeekend,
                'is_today' => ($dateStr === $todayStr),
                'status' => $status,
                'leaves' => $matchedLeaves->values()->map(fn ($l) => [
                    'nama' => $l->nama_pegawai,
                    'nip' => $l->nip,
                    'jenis' => $l->jenis_cuti,
                    'status' => $l->status,
                    'jumlah_hari' => $l->jumlah_hari,
                    'alasan' => $l->alasan,
                ])->toArray(),
            ];
        }

        $prevMonthDate = $currentDate->copy()->subMonth();
        $nextMonthDate = $currentDate->copy()->addMonth();

        $user = Auth::user();

        return view('calendar.index', compact(
            'year',
            'month',
            'currentDate',
            'daysInMonth',
            'startDayOfWeek',
            'daysData',
            'prevMonthDate',
            'nextMonthDate',
            'leavesInMonth',
            'user'
        ));
    }

    /**
     * API for calendar events and collision checking
     */
    public function apiEvents(Request $request): JsonResponse
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate && $endDate) {
            $workDays = LeaveRequest::countWorkDays($startDate, $endDate);
            $conflicts = LeaveRequest::findConflictingLeaves($startDate, $endDate);

            return response()->json([
                'valid' => $conflicts->isEmpty(),
                'work_days' => $workDays,
                'conflicts' => $conflicts->map(fn ($c) => [
                    'nama_pegawai' => $c->nama_pegawai,
                    'status' => $c->status,
                    'tanggal_mulai' => $c->tanggal_mulai->format('d/m/Y'),
                    'tanggal_selesai' => $c->tanggal_selesai->format('d/m/Y'),
                ]),
            ]);
        }

        // Return all booked dates
        $allLeaves = LeaveRequest::whereIn('status', ['Pending', 'Disetujui'])
            ->get(['id', 'nama_pegawai', 'tanggal_mulai', 'tanggal_selesai', 'status', 'jenis_cuti']);

        return response()->json($allLeaves);
    }
}
