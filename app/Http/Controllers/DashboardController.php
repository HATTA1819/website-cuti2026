<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Services\GoogleSheetsService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): RedirectResponse
    {
        $user = Auth::user();
        if ($user->isPegawai()) {
            return redirect()->route('portal.dashboard');
        }

        return redirect()->route('admin.dashboard');
    }

    public function pegawaiDashboard(): RedirectResponse
    {
        // Smoothly redirects to Employee Portal
        return redirect()->route('portal.dashboard');
    }

    public function adminDashboard(GoogleSheetsService $sheetsService): View
    {
        $currentYear = Carbon::now()->year;
        $today = Carbon::today()->format('Y-m-d');

        // 4 Stat Cards
        $totalPengajuan = LeaveRequest::whereYear('tanggal_mulai', $currentYear)->count();
        $perluVerifikasi = LeaveRequest::where('status', 'Pending')->count();

        $pegawaiCutiHariIni = LeaveRequest::where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->count();

        $hariCutiDisetujui = LeaveRequest::where('status', 'Disetujui')
            ->whereYear('tanggal_mulai', $currentYear)
            ->sum('jumlah_hari');

        // Monthly recap of approved leave days (January - December)
        $monthlyRecap = [];
        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        for ($m = 1; $m <= 12; $m++) {
            $days = LeaveRequest::where('status', 'Disetujui')
                ->whereYear('tanggal_mulai', $currentYear)
                ->whereMonth('tanggal_mulai', $m)
                ->sum('jumlah_hari');
            $monthlyRecap[] = (int) $days;
        }

        // Latest 6 requests
        $recentRequests = LeaveRequest::orderBy('id', 'desc')->take(6)->get();

        // Google Sheets Status
        $sheetsConfigured = $sheetsService->isConfigured();
        $sheetsUrl = $sheetsService->getSpreadsheetUrl();

        return view('admin.dashboard', compact(
            'currentYear',
            'totalPengajuan',
            'perluVerifikasi',
            'pegawaiCutiHariIni',
            'hariCutiDisetujui',
            'monthlyRecap',
            'monthLabels',
            'recentRequests',
            'sheetsConfigured',
            'sheetsUrl'
        ));
    }
}
