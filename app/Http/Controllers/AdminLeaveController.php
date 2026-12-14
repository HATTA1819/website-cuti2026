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

class AdminLeaveController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $query = LeaveRequest::with(['user', 'histories'])->orderBy('id', 'desc');

        if ($status !== 'all' && in_array($status, ['Pending', 'Disetujui', 'Ditolak', 'Dibatalkan'], true)) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pegawai', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('request_code', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%");
            });
        }

        $requests = $query->paginate(12)->withQueryString();

        // Counts for tab badges
        $counts = [
            'all' => LeaveRequest::count(),
            'Pending' => LeaveRequest::where('status', 'Pending')->count(),
            'Disetujui' => LeaveRequest::where('status', 'Disetujui')->count(),
            'Ditolak' => LeaveRequest::where('status', 'Ditolak')->count(),
        ];

        return view('admin.verifikasi', compact('requests', 'status', 'search', 'counts'));
    }

    public function approve(Request $request, int $id, GoogleSheetsService $sheetsService): RedirectResponse
    {
        /** @var User $admin */
        $admin = Auth::user();

        $leave = LeaveRequest::with('user')->findOrFail($id);

        if ($leave->status !== 'Pending') {
            return back()->with('error', "Pengajuan {$leave->request_code} sudah berstatus {$leave->status}.");
        }

        $adminNote = $request->input('catatan_admin', 'Disetujui oleh '.$admin->name);

        DB::beginTransaction();
        try {
            // 1. Approve this leave
            $leave->update([
                'status' => 'Disetujui',
                'disetujui_oleh' => $admin->name,
                'catatan_admin' => $adminNote,
            ]);

            // Deduct user's quota if Cuti Tahunan
            if ($leave->jenis_cuti === 'Cuti Tahunan' && $leave->user) {
                $user = $leave->user;
                $user->cuti_terpakai += $leave->jumlah_hari;
                $user->sisa_cuti = max(0, $user->kuota_cuti - $user->cuti_terpakai);
                $user->save();
            }

            // Log history for approved request
            LeaveHistory::create([
                'leave_request_id' => $leave->id,
                'request_code' => $leave->request_code,
                'aksi' => 'Disetujui',
                'status_lama' => 'Pending',
                'status_baru' => 'Disetujui',
                'diubah_oleh' => $admin->name,
                'catatan' => $adminNote,
                'created_at' => Carbon::now(),
            ]);

            // 2. AUTOMATIC CONFLICT REJECTION:
            // Find any OTHER pending requests overlapping with this approved date range
            $startDate = $leave->tanggal_mulai->format('Y-m-d');
            $endDate = $leave->tanggal_selesai->format('Y-m-d');

            $conflictingPending = LeaveRequest::where('id', '!=', $leave->id)
                ->where('status', 'Pending')
                ->whereDate('tanggal_mulai', '<=', $endDate)
                ->whereDate('tanggal_selesai', '>=', $startDate)
                ->get();

            $autoRejectedCount = 0;
            foreach ($conflictingPending as $conflicting) {
                $autoReason = "Ditolak otomatis oleh sistem karena tanggal bertabrakan dengan pengajuan {$leave->nama_pegawai} ({$leave->request_code}) yang telah disetujui lebih dulu.";

                $conflicting->update([
                    'status' => 'Ditolak',
                    'disetujui_oleh' => 'Sistem Otomatis (via '.$admin->name.')',
                    'catatan_admin' => $autoReason,
                ]);

                LeaveHistory::create([
                    'leave_request_id' => $conflicting->id,
                    'request_code' => $conflicting->request_code,
                    'aksi' => 'Ditolak Otomatis',
                    'status_lama' => 'Pending',
                    'status_baru' => 'Ditolak',
                    'diubah_oleh' => 'Sistem Otomatis',
                    'catatan' => $autoReason,
                    'created_at' => Carbon::now(),
                ]);

                $autoRejectedCount++;
            }

            DB::commit();

            // 3. Update all 3 Google Sheets
            $sheetsService->syncAll();

            $msg = "Pengajuan cuti {$leave->request_code} ({$leave->nama_pegawai}) berhasil disetujui.";
            if ($autoRejectedCount > 0) {
                $msg .= " Sebanyak {$autoRejectedCount} pengajuan cuti pending lain yang bertabrakan tanggalnya telah otomatis ditolak oleh sistem.";
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal menyetujui pengajuan cuti: '.$e->getMessage());
        }
    }

    public function reject(Request $request, int $id, GoogleSheetsService $sheetsService): RedirectResponse
    {
        /** @var User $admin */
        $admin = Auth::user();

        $request->validate([
            'catatan_admin' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'catatan_admin.required' => 'Mohon sertakan alasan penolakan cuti.',
        ]);

        $leave = LeaveRequest::findOrFail($id);

        if ($leave->status !== 'Pending') {
            return back()->with('error', "Pengajuan {$leave->request_code} sudah berstatus {$leave->status}.");
        }

        DB::beginTransaction();
        try {
            $reason = $request->input('catatan_admin');

            $leave->update([
                'status' => 'Ditolak',
                'disetujui_oleh' => $admin->name,
                'catatan_admin' => $reason,
            ]);

            LeaveHistory::create([
                'leave_request_id' => $leave->id,
                'request_code' => $leave->request_code,
                'aksi' => 'Ditolak',
                'status_lama' => 'Pending',
                'status_baru' => 'Ditolak',
                'diubah_oleh' => $admin->name,
                'catatan' => $reason,
                'created_at' => Carbon::now(),
            ]);

            DB::commit();

            $sheetsService->syncLeaveRequestsSheet();
            $sheetsService->syncLeaveHistorySheet();

            return back()->with('success', "Pengajuan cuti {$leave->request_code} telah ditolak.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Gagal menolak pengajuan cuti: '.$e->getMessage());
        }
    }

    public function employees(Request $request): View
    {
        $search = $request->input('search');
        $divisi = $request->input('divisi');

        $query = User::withCount([
            'leaveRequests as total_cuti' => fn ($q) => $q->where('status', 'Disetujui'),
            'leaveRequests as pending_cuti' => fn ($q) => $q->where('status', 'Pending'),
        ])->orderBy('id', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($divisi) {
            $query->where('divisi', $divisi);
        }

        $employees = $query->paginate(15)->withQueryString();
        $divisiList = User::whereNotNull('divisi')->distinct()->pluck('divisi');

        return view('admin.pegawai', compact('employees', 'search', 'divisi', 'divisiList'));
    }
}
