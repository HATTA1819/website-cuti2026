<?php

namespace App\Http\Controllers;

use App\Models\LeaveHistory;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Support\HariLibur;
use App\Support\JenisAbsen;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    /**
     * Dashboard Pegawai (Employee Portal Home)
     */
    public function dashboard(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $currentYear = Carbon::now()->year;

        // Statistics required by User specification:
        // 1. Cuti yang telah digunakan (terpakai)
        $cutiTerpakai = $user->cuti_terpakai;

        // 2. Jumlah pengajuan yang masih Pending
        $pendingCount = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'Pending')
            ->count();

        // 3. Jumlah cuti yang telah Disetujui (tahun berjalan)
        $approvedCount = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'Disetujui')
            ->whereYear('tanggal_mulai', $currentYear)
            ->count();

        // 4. Jumlah cuti yang Ditolak
        $rejectedCount = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'Ditolak')
            ->whereYear('tanggal_mulai', $currentYear)
            ->count();

        // Latest leave requests
        $recentRequests = LeaveRequest::where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        // Today's date in Indonesian
        Carbon::setLocale('id');
        $todayFormatted = Carbon::now()->translatedFormat('l, d F Y');

        return view('portal.dashboard', compact(
            'user',
            'currentYear',
            'todayFormatted',
            'cutiTerpakai',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'recentRequests'
        ));
    }

    /**
     * Kalender Cuti Interaktif Mobile-Friendly
     * Warna: Hijau = Tersedia, Kuning = Pending, Merah = Disetujui
     */
    public function kalender(Request $request): View
    {
        $year = (int) $request->input('year', Carbon::now()->year);
        $month = (int) $request->input('month', Carbon::now()->month);

        if ($month < 1 || $month > 12) {
            $month = Carbon::now()->month;
        }

        $currentDate = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $currentDate->daysInMonth;
        $startDayOfWeek = $currentDate->dayOfWeekIso; // 1: Monday, 7: Sunday

        $monthStart = $currentDate->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $currentDate->copy()->endOfMonth()->format('Y-m-d');

        // Fetch all active leave requests in this month for bank visibility
        $leavesInMonth = LeaveRequest::whereIn('status', ['Pending', 'Disetujui'])
            ->whereDate('tanggal_mulai', '<=', $monthEnd)
            ->whereDate('tanggal_selesai', '>=', $monthStart)
            ->get();

        $daysData = [];
        $todayStr = Carbon::today()->format('Y-m-d');

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj = Carbon::createFromDate($year, $month, $d);
            $dateStr = $dateObj->format('Y-m-d');
            $isWeekend = $dateObj->isWeekend();

            $matchedLeaves = $leavesInMonth->filter(function ($leave) use ($dateStr) {
                return $leave->tanggal_mulai->format('Y-m-d') <= $dateStr
                    && $leave->tanggal_selesai->format('Y-m-d') >= $dateStr;
            });

            $hasApproved = $matchedLeaves->contains('status', 'Disetujui');
            $hasPending = $matchedLeaves->contains('status', 'Pending');

            // Portal color coding rules:
            // Hijau = Tersedia
            // Kuning = Pending
            // Merah = Disetujui
            if ($hasApproved) {
                $status = 'approved'; // Merah
            } elseif ($hasPending) {
                $status = 'pending';  // Kuning
            } else {
                $status = 'available'; // Hijau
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
                    'divisi' => $l->divisi,
                    'jenis' => $l->jenis_cuti,
                    'status' => $l->status,
                    'durasi' => $l->jumlah_hari,
                ])->toArray(),
            ];
        }

        $prevMonthDate = $currentDate->copy()->subMonth();
        $nextMonthDate = $currentDate->copy()->addMonth();

        return view('portal.kalender', compact(
            'year',
            'month',
            'currentDate',
            'daysInMonth',
            'startDayOfWeek',
            'daysData',
            'prevMonthDate',
            'nextMonthDate',
            'leavesInMonth'
        ));
    }

    /**
     * Form Pengajuan Cuti Khusus Pegawai
     */
    public function createLeave(Request $request): View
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

        $jenisTree = JenisAbsen::tree();
        $kategoriPotongKuota = JenisAbsen::KATEGORI_POTONG_KUOTA;

        // Status Block Leave tahun berjalan (menentukan apakah Ijin Potong Cuti boleh dipilih)
        $blockLeave = $this->blockLeaveQuery($user, $currentYear)
            ->whereIn('status', ['Pending', 'Disetujui'])
            ->orderByRaw("status = 'Disetujui' desc")
            ->first();
        $hariLibur = HariLibur::all();

        // Isian formulir cuti terakhir dipakai sebagai nilai awal agar pegawai tidak mengetik ulang
        $formulirAwal = LeaveRequest::where('user_id', $user->id)
            ->whereNotNull('data_formulir')
            ->latest('id')
            ->value('data_formulir') ?? [];
        $formulirAwal = is_array($formulirAwal) ? $formulirAwal : (json_decode($formulirAwal, true) ?: []);
        unset($formulirAwal['keterangan_lain']);

        return view('portal.ajukan', compact(
            'user', 'startDate', 'endDate', 'initialDays', 'currentYear',
            'jenisTree', 'kategoriPotongKuota', 'blockLeave', 'hariLibur', 'formulirAwal'
        ));
    }

    /**
     * Block Leave milik pegawai pada tahun tertentu.
     */
    private function blockLeaveQuery(User $user, int $year)
    {
        return LeaveRequest::where('user_id', $user->id)
            ->where('jenis_pengajuan', JenisAbsen::CUTI)
            ->where('jenis_absen', JenisAbsen::BLOCK_LEAVE)
            ->whereYear('tanggal_mulai', $year);
    }

    /**
     * Simpan Pengajuan Cuti dari Portal Pegawai
     */
    public function storeLeave(Request $request, GoogleSheetsService $sheetsService): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'jenis_pengajuan' => ['required', 'string', Rule::in(JenisAbsen::jenisList())],
            'kategori' => ['required', 'string', Rule::in(JenisAbsen::kategoriList((string) $request->input('jenis_pengajuan')))],
            'jenis_absen' => ['required', 'string', Rule::in(JenisAbsen::absenList((string) $request->input('jenis_pengajuan'), (string) $request->input('kategori')))],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today', function ($attribute, $value, $fail) {
                if (HariLibur::isHoliday(Carbon::parse($value))) {
                    $fail('Tanggal mulai tidak boleh jatuh pada tanggal merah ('.HariLibur::all()[Carbon::parse($value)->format('Y-m-d')].').');
                }
            }],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai', function ($attribute, $value, $fail) use ($request) {
                $mulai = $request->input('tanggal_mulai');
                if (! $mulai || ! strtotime($mulai) || ! strtotime($value)) {
                    return;
                }

                $libur = [];
                $cursor = Carbon::parse($mulai)->startOfDay();
                $akhir = Carbon::parse($value)->startOfDay();

                while ($cursor->lte($akhir)) {
                    if (HariLibur::isHoliday($cursor)) {
                        $libur[] = $cursor->translatedFormat('d M').' ('.HariLibur::all()[$cursor->format('Y-m-d')].')';
                    }
                    $cursor->addDay();
                }

                if ($libur !== []) {
                    $fail('Rentang cuti tidak boleh mencakup tanggal merah: '.implode(', ', $libur).'. Pisahkan pengajuan sebelum dan sesudah tanggal tersebut.');
                }
            }],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'keterangan_tambahan' => ['nullable', 'string', 'max:255'],

            // Isian manual untuk Formulir Permohonan Cuti (hanya jenis Cuti)
            'formulir' => ['nullable', 'array'],
            'formulir.mulai_dinas' => ['required_if:jenis_pengajuan,Cuti', 'nullable', 'date', 'before_or_equal:today'],
            'formulir.alamat_cuti' => ['required_if:jenis_pengajuan,Cuti', 'nullable', 'string', 'max:500'],
            'formulir.keterangan_lain' => ['nullable', 'string', 'max:255'],
            'formulir.pengganti_1' => ['required_if:jenis_pengajuan,Cuti', 'nullable', 'string', 'max:100'],
            'formulir.pengganti_2' => ['nullable', 'string', 'max:100'],
            'formulir.no_rekening' => ['nullable', 'string', 'max:50'],
            'formulir.kota' => ['required_if:jenis_pengajuan,Cuti', 'nullable', 'string', 'max:60'],
            'formulir.kepala_unit_nama' => ['nullable', 'string', 'max:100'],
            'formulir.kepala_unit_jabatan' => ['nullable', 'string', 'max:100'],
            'formulir.penyetuju_nama' => ['nullable', 'string', 'max:100'],
            'formulir.penyetuju_jabatan' => ['nullable', 'string', 'max:100'],
        ], [
            'formulir.mulai_dinas.required_if' => 'Isi tanggal Mulai Dinas Anda.',
            'formulir.mulai_dinas.before_or_equal' => 'Tanggal Mulai Dinas tidak boleh di masa depan.',
            'formulir.alamat_cuti.required_if' => 'Isi alamat lengkap & telepon selama cuti.',
            'formulir.pengganti_1.required_if' => 'Isi nama pegawai pengganti selama cuti.',
            'formulir.kota.required_if' => 'Isi kota tempat formulir ditandatangani.',
            'jenis_pengajuan.required' => 'Pilih jenis pengajuan: Izin atau Cuti.',
            'kategori.required' => 'Pilih kategori pengajuan.',
            'kategori.in' => 'Kategori tidak sesuai dengan jenis pengajuan yang dipilih.',
            'jenis_absen.required' => 'Pilih jenis absen.',
            'jenis_absen.in' => 'Jenis absen tidak sesuai dengan kategori yang dipilih.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh di masa lampau.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'alasan.min' => 'Keterangan minimal 5 karakter.',
        ]);

        $jenis = $validated['jenis_pengajuan'];
        $kategori = $validated['kategori'];
        $isCuti = $jenis === JenisAbsen::CUTI;
        $startDate = $validated['tanggal_mulai'];
        $endDate = $validated['tanggal_selesai'];

        // 1. Calculate working days
        $workDays = LeaveRequest::countWorkDays($startDate, $endDate);
        if ($workDays <= 0) {
            return back()->withInput()->withErrors([
                'tanggal_mulai' => 'Rentang tanggal yang dipilih hanya terdiri dari hari libur/akhir pekan (0 hari kerja).',
            ]);
        }

        // 1b. Aturan khusus Cuti Tahunan: Block Leave & Ijin Potong Cuti
        $jenisAbsen = $validated['jenis_absen'];
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        if ($isCuti && $jenisAbsen === JenisAbsen::BLOCK_LEAVE) {
            $wajib = JenisAbsen::BLOCK_LEAVE_HARI;

            if (! HariLibur::isWorkDay($start) || ! HariLibur::isWorkDay($end)) {
                return back()->withInput()->withErrors([
                    'tanggal_mulai' => 'Block Leave harus dimulai dan diakhiri pada hari kerja (bukan Sabtu/Minggu atau tanggal merah).',
                ]);
            }

            if ($workDays !== $wajib) {
                return back()->withInput()->withErrors([
                    'tanggal_mulai' => "Block Leave wajib tepat {$wajib} hari kerja berturut-turut (di luar Sabtu/Minggu & tanggal merah). Rentang yang dipilih berisi {$workDays} hari kerja.",
                ]);
            }

            $existing = $this->blockLeaveQuery($user, $start->year)
                ->whereIn('status', ['Pending', 'Disetujui'])
                ->first();
            if ($existing) {
                return back()->withInput()->withErrors([
                    'jenis_absen' => "Anda sudah memiliki Block Leave tahun {$start->year} ({$existing->request_code} - {$existing->status}). Block Leave hanya satu kali per tahun.",
                ]);
            }
        }

        if ($isCuti && $jenisAbsen === JenisAbsen::POTONG_CUTI) {
            $blockLeave = $this->blockLeaveQuery($user, $start->year)
                ->where('status', 'Disetujui')
                ->first();

            if (! $blockLeave) {
                return back()->withInput()->withErrors([
                    'jenis_absen' => "Ijin Potong Cuti baru bisa diajukan setelah Anda melaksanakan Block Leave tahun {$start->year} yang telah disetujui.",
                ]);
            }

            if ($start->lte($blockLeave->tanggal_selesai)) {
                return back()->withInput()->withErrors([
                    'tanggal_mulai' => 'Ijin Potong Cuti hanya bisa untuk tanggal setelah Block Leave Anda selesai ('.$blockLeave->tanggal_selesai->translatedFormat('d M Y').').',
                ]);
            }
        }

        // 2. Validate quota for categories that deduct annual leave
        if (JenisAbsen::potongKuota($kategori)) {
            if ($workDays > $user->sisa_cuti) {
                return back()->withInput()->withErrors([
                    'tanggal_mulai' => "Jumlah cuti ({$workDays} hari) melebihi sisa kuota cuti tahunan Anda ({$user->sisa_cuti} hari).",
                ]);
            }
        }

        // 3. STRICT BACKEND CONFLICT CHECK (khusus Cuti yang terencana):
        // Izin (sakit, duka, dll.) tidak bisa dijadwalkan sehingga tidak diblokir oleh jadwal pegawai lain.
        $conflicts = $isCuti ? LeaveRequest::findConflictingLeaves($startDate, $endDate) : collect();
        if ($conflicts->isNotEmpty()) {
            $conflict = $conflicts->first();
            $statusLabel = $conflict->status === 'Pending' ? 'sedang dipesan (Pending)' : 'sudah disetujui';

            return back()->withInput()->withErrors([
                'tanggal_mulai' => "Tanggal tersebut sudah dipilih/dipesan oleh pegawai lain ({$conflict->nama_pegawai} - {$statusLabel}). Sistem bank tidak mengizinkan tanggal yang sama.",
            ]);
        }

        // 4. Save leave request and log history in transaction
        DB::beginTransaction();
        try {
            $prefix = $isCuti ? 'CUTI' : 'IZIN';
            $monthCode = Carbon::now()->format('Ym');
            $latestCount = LeaveRequest::where('request_code', 'like', "{$prefix}-{$monthCode}-%")->count() + 1;
            $requestCode = sprintf('%s-%s-%03d', $prefix, $monthCode, $latestCount);

            $formulir = null;
            $pengganti = $validated['keterangan_tambahan'] ?? null;
            if ($isCuti) {
                $formulir = array_map(
                    fn ($v) => is_string($v) ? trim($v) : $v,
                    array_intersect_key($validated['formulir'] ?? [], array_flip([
                        'mulai_dinas', 'alamat_cuti', 'keterangan_lain', 'pengganti_1', 'pengganti_2', 'no_rekening',
                        'kota', 'kepala_unit_nama', 'kepala_unit_jabatan', 'penyetuju_nama', 'penyetuju_jabatan',
                    ]))
                );
                $pengganti = collect([$formulir['pengganti_1'] ?? null, $formulir['pengganti_2'] ?? null])
                    ->filter()->implode(', ') ?: $pengganti;
            }

            $leaveRequest = LeaveRequest::create([
                'request_code' => $requestCode,
                'user_id' => $user->id,
                'nip' => $user->nip ?? 'PG-'.$user->id,
                'nama_pegawai' => $user->name,
                'divisi' => $user->divisi ?? 'Operasional Bank',
                'jenis_pengajuan' => $jenis,
                'kategori' => $kategori,
                'kode_absen' => JenisAbsen::kodeOf($jenis, $kategori, $validated['jenis_absen']),
                'jenis_absen' => $validated['jenis_absen'],
                'jenis_cuti' => JenisAbsen::label($jenis, $kategori),
                'tanggal_mulai' => $startDate,
                'tanggal_selesai' => $endDate,
                'jumlah_hari' => $workDays,
                'alasan' => $validated['alasan'],
                'pengganti' => $pengganti,
                'data_formulir' => $formulir,
                'status' => 'Pending',
                'disetujui_oleh' => null,
                'catatan_admin' => null,
            ]);

            LeaveHistory::create([
                'leave_request_id' => $leaveRequest->id,
                'request_code' => $requestCode,
                'aksi' => 'Diajukan',
                'status_lama' => null,
                'status_baru' => 'Pending',
                'diubah_oleh' => $user->name,
                'catatan' => "Permohonan {$jenis} ({$validated['jenis_absen']}) diajukan melalui Employee Portal.",
                'created_at' => Carbon::now(),
            ]);

            DB::commit();

            // Automatic Google Sheets sync
            $sheetsService->syncLeaveRequestsSheet();
            $sheetsService->syncLeaveHistorySheet();

            return redirect()->route('portal.cuti.riwayat')
                ->with('success', 'Pengajuan '.strtolower($jenis)." {$requestCode} berhasil dikirim dan sedang menunggu verifikasi Admin.")
                ->with('formulir_id', $isCuti ? $leaveRequest->id : null);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors([
                'general' => 'Terjadi kesalahan sistem: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Riwayat Cuti Pribadi Pegawai
     */
    public function riwayat(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = LeaveRequest::where('user_id', $user->id)
            ->with('histories')
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $requests = $query->paginate(10)->withQueryString();
        $currentYear = Carbon::now()->year;

        return view('portal.riwayat', compact('user', 'requests', 'currentYear'));
    }

    /**
     * Unduh Formulir Permohonan Cuti (PDF) milik pegawai sendiri.
     */
    public function downloadFormulir(int $id): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $leave = LeaveRequest::where('user_id', $user->id)->findOrFail($id);
        abort_unless($leave->punyaFormulirCuti(), 404);

        $html = view('portal.formulir-cuti-pdf', [
            'leave' => $leave,
            'user' => $user,
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'Helvetica', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'Formulir-Cuti-'.$leave->request_code.'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Batalkan Pengajuan Sendiri (jika masih Pending)
     */
    public function cancelLeave(int $id, GoogleSheetsService $sheetsService): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $leave = LeaveRequest::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($leave->status !== 'Pending') {
            return back()->with('error', 'Hanya pengajuan cuti yang berstatus Pending yang dapat dibatalkan.');
        }

        $leave->update([
            'status' => 'Dibatalkan',
            'catatan_admin' => 'Dibatalkan oleh pemohon via Employee Portal.',
        ]);

        LeaveHistory::create([
            'leave_request_id' => $leave->id,
            'request_code' => $leave->request_code,
            'aksi' => 'Dibatalkan',
            'status_lama' => 'Pending',
            'status_baru' => 'Dibatalkan',
            'diubah_oleh' => $user->name,
            'catatan' => 'Permohonan dibatalkan mandiri oleh pegawai.',
            'created_at' => Carbon::now(),
        ]);

        $sheetsService->syncLeaveRequestsSheet();
        $sheetsService->syncLeaveHistorySheet();

        return back()->with('success', "Pengajuan cuti {$leave->request_code} berhasil dibatalkan.");
    }

    /**
     * Profil Pegawai
     */
    public function profile(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('portal.profil', compact('user'));
    }

    /**
     * Update Informasi Profil yang Diizinkan (nama & password)
     * Role, NIP, Divisi, dan Kuota TIDAK DAPAT diubah oleh pegawai.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $user->name = $validated['name'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    /**
     * Unggah / ganti foto profil pegawai.
     */
    public function updatePhoto(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $oldPath = $user->foto_profil;

        $user->foto_profil = $request->file('foto')->store('foto-profil', 'public');
        $user->save();

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil (kembali ke inisial nama).
     */
    public function deletePhoto(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
            $user->foto_profil = null;
            $user->save();
        }

        return back()->with('success', 'Foto profil dihapus.');
    }
}
