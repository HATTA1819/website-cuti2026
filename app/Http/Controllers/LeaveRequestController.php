<?php

namespace App\Http\Controllers;

use App\Models\LeaveHistory;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\GoogleSheetsService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $initialDays = 0;
        if ($startDate && $endDate) {
            $initialDays = LeaveRequest::countWorkDays($startDate, $endDate);
        }

        $currentYear = Carbon::now()->year;

        return view('cuti.ajukan', compact('user', 'startDate', 'endDate', 'initialDays', 'currentYear'));
    }

    public function store(Request $request, GoogleSheetsService $sheetsService): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'jenis_cuti' => ['required', 'string', 'in:Cuti Tahunan,Cuti Sakit,Cuti Alasan Penting,Cuti Melahirkan,Cuti Bersama'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'pengganti' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai cuti tidak boleh di masa lampau.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'alasan.min' => 'Alasan cuti minimal 5 karakter.',
        ]);

        $startDate = $validated['tanggal_mulai'];
        $endDate = $validated['tanggal_selesai'];

        // 1. Calculate working days (excluding weekend)
        $workDays = LeaveRequest::countWorkDays($startDate, $endDate);
        if ($workDays <= 0) {
            return back()->withInput()->withErrors([
                'tanggal_mulai' => 'Rentang tanggal yang dipilih hanya terdiri dari hari libur/akhir pekan (0 hari kerja).',
            ]);
        }

        // 2. Validate quota for Cuti Tahunan
        if ($validated['jenis_cuti'] === 'Cuti Tahunan') {
            if ($workDays > $user->sisa_cuti) {
                return back()->withInput()->withErrors([
                    'tanggal_mulai' => "Jumlah hari kerja cuti ({$workDays} hari) melebihi sisa kuota cuti tahunan Anda ({$user->sisa_cuti} hari).",
                ]);
            }
        }

        // 3. STRICT BACKEND OVERLAP / CONFLICT VALIDATION
        // Check if ANY other employee already has Pending or Disetujui leave overlapping these dates
        $conflicts = LeaveRequest::findConflictingLeaves($startDate, $endDate);

        if ($conflicts->isNotEmpty()) {
            $firstConflict = $conflicts->first();
            $statusLabel = $firstConflict->status === 'Pending' ? 'sedang dipesan (Pending)' : 'sudah disetujui';

            return back()->withInput()->withErrors([
                'tanggal_mulai' => "Tanggal tersebut bertabrakan dengan jadwal cuti pegawai lain: {$firstConflict->nama_pegawai} ({$firstConflict->tanggal_mulai->format('d/m/Y')} s.d. {$firstConflict->tanggal_selesai->format('d/m/Y')}) yang berstatus {$statusLabel}. Sistem bank tidak mengizinkan tanggal yang sama.",
            ]);
        }

        // 4. Save leave request and log history in transaction
        DB::beginTransaction();
        try {
            // Generate unique request code: CUTI-YYYYMM-00X
            $monthCode = Carbon::now()->format('Ym');
            $latestCount = LeaveRequest::where('request_code', 'like', "CUTI-{$monthCode}-%")->count() + 1;
            $requestCode = sprintf('CUTI-%s-%03d', $monthCode, $latestCount);

            $leaveRequest = LeaveRequest::create([
                'request_code' => $requestCode,
                'user_id' => $user->id,
                'nip' => $user->nip ?? 'PG-'.$user->id,
                'nama_pegawai' => $user->name,
                'divisi' => $user->divisi ?? 'Operasional Bank',
                'jenis_cuti' => $validated['jenis_cuti'],
                'tanggal_mulai' => $startDate,
                'tanggal_selesai' => $endDate,
                'jumlah_hari' => $workDays,
                'alasan' => $validated['alasan'],
                'pengganti' => $validated['pengganti'] ?? null,
                'status' => 'Pending',
                'disetujui_oleh' => null,
                'catatan_admin' => null,
            ]);

            // Create initial history log
            LeaveHistory::create([
                'leave_request_id' => $leaveRequest->id,
                'request_code' => $requestCode,
                'aksi' => 'Diajukan',
                'status_lama' => null,
                'status_baru' => 'Pending',
                'diubah_oleh' => $user->name,
                'catatan' => 'Pengajuan cuti resmi berhasil dikirim oleh pegawai.',
                'created_at' => Carbon::now(),
            ]);

            DB::commit();

            // 5. Automatic Google Sheets sync
            $sheetsService->syncLeaveRequestsSheet();
            $sheetsService->syncLeaveHistorySheet();

            return redirect()->route('cuti.riwayat')
                ->with('success', "Pengajuan cuti {$requestCode} berhasil diajukan dan sedang menunggu verifikasi Admin.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors([
                'general' => 'Terjadi kesalahan saat menyimpan pengajuan: '.$e->getMessage(),
            ]);
        }
    }

    public function myHistory(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = LeaveRequest::where('user_id', $user->id)
            ->with('histories')
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('year')) {
            $query->whereYear('tanggal_mulai', $request->input('year'));
        }

        $requests = $query->paginate(10)->withQueryString();
        $currentYear = Carbon::now()->year;

        return view('cuti.riwayat', compact('user', 'requests', 'currentYear'));
    }

    public function cancel(Request $request, int $id, GoogleSheetsService $sheetsService): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $leave = LeaveRequest::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($leave->status !== 'Pending') {
            return back()->with('error', 'Hanya pengajuan cuti berstatus Pending yang dapat dibatalkan.');
        }

        $leave->update([
            'status' => 'Dibatalkan',
            'catatan_admin' => 'Dibatalkan oleh pemohon.',
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave->id,
            'request_code' => $leave->request_code,
            'aksi' => 'Dibatalkan',
            'status_lama' => 'Pending',
            'status_baru' => 'Dibatalkan',
            'diubah_oleh' => $user->name,
            'catatan' => 'Pengajuan cuti dibatalkan oleh pegawai sendiri.',
            'created_at' => Carbon::now(),
        ]);

        $sheetsService->syncLeaveRequestsSheet();
        $sheetsService->syncLeaveHistorySheet();

        return back()->with('success', "Pengajuan cuti {$leave->request_code} berhasil dibatalkan.");
    }
}
