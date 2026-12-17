<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Support\HariLibur;
use Dompdf\Dompdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminController extends Controller
{
    // ==========================================
    // 1. MANAJEMEN AKUN & ROLE
    // ==========================================
    public function users(Request $request): View
    {
        $role = $request->input('role', 'all');
        $search = $request->input('search');
        $perPage = (int) $request->input('per_page', 20);

        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $query = User::orderBy('id', 'asc');

        if ($role !== 'all' && in_array($role, ['pegawai', 'admin1', 'superadmin'], true)) {
            $query->where('role', $role);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate($perPage)->withQueryString();

        $roleCounts = [
            'all' => User::count(),
            'pegawai' => User::where('role', 'pegawai')->count(),
            'admin1' => User::where('role', 'admin1')->count(),
            'superadmin' => User::where('role', 'superadmin')->count(),
        ];

        return view('superadmin.users', compact('users', 'role', 'search', 'perPage', 'roleCounts'));
    }

    public function createUser(Request $request, GoogleSheetsService $sheetsService): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:50', 'unique:users,nip'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'string', 'in:pegawai,admin1,superadmin'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'divisi' => ['nullable', 'string', 'max:100'],
            'kuota_cuti' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $defaultQuota = (int) $validated['kuota_cuti'];

        User::create([
            'nip' => $validated['nip'],
            'name' => $validated['name'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'jabatan' => $validated['jabatan'] ?? 'Pegawai Bank',
            'divisi' => $validated['divisi'] ?? 'Operasional Cabang',
            'kuota_cuti' => $defaultQuota,
            'cuti_terpakai' => 0,
            'sisa_cuti' => $defaultQuota,
            'status_aktif' => true,
        ]);

        // Automatically sync to Google Sheets Users
        $sheetsService->syncUsersSheet();

        return back()->with('success', "Akun pegawai {$validated['name']} ({$validated['nip']}) berhasil ditambahkan dan disinkronkan ke Google Sheets.");
    }

    public function updateUser(Request $request, int $id, GoogleSheetsService $sheetsService): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:pegawai,admin1,superadmin'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'divisi' => ['nullable', 'string', 'max:100'],
            'kuota_cuti' => ['required', 'integer', 'min:0', 'max:50'],
            'status_aktif' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        // Prevent self-demoting the logged-in superadmin if it's the only one
        if ($user->id === Auth::id() && $validated['role'] !== 'superadmin') {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri menjadi selain Super Admin.');
        }

        $user->nip = $validated['nip'];
        $user->name = $validated['name'];
        $user->role = $validated['role'];
        $user->jabatan = $validated['jabatan'];
        $user->divisi = $validated['divisi'];

        // Recalculate remaining quota if quota changes
        $oldQuota = $user->kuota_cuti;
        $newQuota = (int) $validated['kuota_cuti'];
        $user->kuota_cuti = $newQuota;
        $user->sisa_cuti = max(0, $newQuota - $user->cuti_terpakai);

        $user->status_aktif = $request->boolean('status_aktif');

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $sheetsService->syncUsersSheet();

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui dan disinkronkan ke Google Sheets.");
    }

    public function deleteUser(int $id, GoogleSheetsService $sheetsService): RedirectResponse
    {
        if ($id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user = User::findOrFail($id);
        $name = $user->name;
        $user->delete();

        $sheetsService->syncUsersSheet();

        return back()->with('success', "Akun {$name} berhasil dihapus dari sistem dan Google Sheets.");
    }

    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::findOrFail($id);
        $user->password = Hash::make($request->input('new_password'));
        $user->save();

        return back()->with('success', "Password untuk akun {$user->name} berhasil direset.");
    }

    /**
     * Impor akun pegawai massal dari file CSV (kolom: NIP, Role, Nama, Password, Divisi, Jabatan, Kuota Cuti).
     */
    public function importUsers(Request $request, GoogleSheetsService $sheetsService): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (! $header) {
            fclose($handle);

            return back()->with('error', 'File CSV kosong atau tidak terbaca.');
        }

        // Buang BOM UTF-8 bila ada pada kolom pertama
        $header[0] = preg_replace('/^\x{FEFF}/u', '', (string) $header[0]);

        $columnMap = [
            'nip' => 'nip',
            'role' => 'role',
            'nama' => 'name',
            'name' => 'name',
            'password' => 'password',
            'divisi' => 'divisi',
            'jabatan' => 'jabatan',
            'kuotacuti' => 'kuota_cuti',
        ];

        $fields = [];
        foreach ($header as $column) {
            $normalized = str_replace([' ', '_'], '', strtolower(trim((string) $column)));
            $fields[] = $columnMap[$normalized] ?? null;
        }

        // Hindari set_time_limit menghentikan impor massal di tengah jalan.
        set_time_limit(120);

        $created = 0;
        $errors = [];
        $rowNumber = 1;
        $hashedPasswords = [];
        $rowsToInsert = [];
        $seenNips = User::pluck('nip')->flip()->all();
        $now = now();

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if (count(array_filter($row, fn ($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            $data = [];
            foreach ($fields as $index => $field) {
                if ($field) {
                    $data[$field] = trim((string) ($row[$index] ?? ''));
                }
            }

            $nip = $data['nip'] ?? '';
            $name = $data['name'] ?? '';
            $role = strtolower(trim($data['role'] ?? 'pegawai')) ?: 'pegawai';
            $password = $data['password'] ?? '';
            $kuotaCuti = is_numeric($data['kuota_cuti'] ?? null) ? (int) $data['kuota_cuti'] : 14;

            if ($nip === '' || $name === '') {
                $errors[] = "Baris {$rowNumber}: NIP dan Nama wajib diisi.";

                continue;
            }

            if (! in_array($role, ['pegawai', 'admin1', 'superadmin'], true)) {
                $errors[] = "Baris {$rowNumber} ({$nip}): Role '{$role}' tidak valid.";

                continue;
            }

            if (isset($seenNips[$nip])) {
                $errors[] = "Baris {$rowNumber} ({$nip}): NIP sudah terdaftar, dilewati.";

                continue;
            }

            if (strlen($password) < 6) {
                $errors[] = "Baris {$rowNumber} ({$nip}): Password minimal 6 karakter.";

                continue;
            }

            $hashedPasswords[$password] ??= Hash::make($password);
            $seenNips[$nip] = true;

            $rowsToInsert[] = [
                'nip' => $nip,
                'name' => $name,
                'password' => $hashedPasswords[$password],
                'role' => $role,
                'divisi' => $data['divisi'] ?: null,
                'jabatan' => $data['jabatan'] ?: null,
                'kuota_cuti' => $kuotaCuti,
                'cuti_terpakai' => 0,
                'sisa_cuti' => $kuotaCuti,
                'status_aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $created++;
        }

        fclose($handle);

        foreach (array_chunk($rowsToInsert, 200) as $chunk) {
            User::insert($chunk);
        }

        if ($created > 0) {
            $sheetsService->syncUsersSheet();
        }

        return back()
            ->with('success', "Impor selesai: {$created} akun berhasil dibuat.")
            ->with('import_errors', $errors);
    }

    /**
     * Unduh contoh template CSV untuk impor akun pegawai massal.
     */
    public function downloadImportTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Template_Import_Pegawai.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, ['NIP', 'Role', 'Nama', 'Password', 'Divisi', 'Jabatan', 'Kuota Cuti']);
            fputcsv($handle, ['PG100', 'pegawai', 'Contoh Nama Pegawai', 'password', 'Pelayanan Nasabah', 'Teller', '14']);

            fclose($handle);
        }, 200, $headers);
    }

    // ==========================================
    // 2. LAPORAN CUTI
    // ==========================================
    /**
     * Susun query laporan cuti beserta filter aktif agar konsisten di web, PDF, dan CSV.
     *
     * @return array{0: Builder<LeaveRequest>, 1: array<string, ?string>}
     */
    private function buildReportQuery(Request $request): array
    {
        $filters = [
            'startDate' => $request->input('start_date'),
            'endDate' => $request->input('end_date'),
            'status' => $request->input('status', 'all'),
            'divisi' => $request->input('divisi', 'all'),
            'jenisCuti' => $request->input('jenis_cuti', 'all'),
        ];

        $query = LeaveRequest::with(['user', 'histories'])->orderBy('tanggal_mulai', 'desc');

        if ($filters['startDate']) {
            $query->where('tanggal_mulai', '>=', $filters['startDate']);
        }
        if ($filters['endDate']) {
            $query->where('tanggal_selesai', '<=', $filters['endDate']);
        }
        if ($filters['status'] !== 'all' && $filters['status']) {
            $query->where('status', $filters['status']);
        }
        if ($filters['divisi'] !== 'all' && $filters['divisi']) {
            $query->where('divisi', $filters['divisi']);
        }
        if ($filters['jenisCuti'] !== 'all' && $filters['jenisCuti']) {
            $query->where('jenis_cuti', $filters['jenisCuti']);
        }

        return [$query, $filters];
    }

    public function reports(Request $request, GoogleSheetsService $sheetsService): View
    {
        [$query, $filters] = $this->buildReportQuery($request);
        $startDate = $filters['startDate'];
        $endDate = $filters['endDate'];
        $status = $filters['status'];
        $divisi = $filters['divisi'];
        $jenisCuti = $filters['jenisCuti'];

        $reports = (clone $query)->paginate(20)->withQueryString();

        // Summary Statistics
        $totalPengajuan = (clone $query)->count();
        $totalHariDisetujui = (clone $query)->where('status', 'Disetujui')->sum('jumlah_hari');
        $totalPegawaiCuti = (clone $query)->where('status', 'Disetujui')->distinct('user_id')->count('user_id');

        $divisiList = User::whereNotNull('divisi')->distinct()->pluck('divisi');
        $sheetsConfigured = $sheetsService->isConfigured();
        $sheetsUrl = $sheetsService->getSpreadsheetUrl();

        return view('superadmin.laporan', compact(
            'reports',
            'startDate',
            'endDate',
            'status',
            'divisi',
            'jenisCuti',
            'totalPengajuan',
            'totalHariDisetujui',
            'totalPegawaiCuti',
            'divisiList',
            'sheetsConfigured',
            'sheetsUrl'
        ));
    }

    public function exportReportPdf(Request $request): Response
    {
        [$query, $filters] = $this->buildReportQuery($request);
        $reports = (clone $query)->get();

        $totalPengajuan = (clone $query)->count();
        $totalHariDisetujui = (clone $query)->where('status', 'Disetujui')->sum('jumlah_hari');
        $totalPegawaiCuti = (clone $query)->where('status', 'Disetujui')->distinct('user_id')->count('user_id');

        $bankName = SystemSetting::get('bank_name', 'Bank Mandiri');
        $branchName = SystemSetting::get('branch_name', 'Kantor Cabang Utama');

        $html = view('superadmin.laporan-pdf', [
            'reports' => $reports,
            'startDate' => $filters['startDate'],
            'endDate' => $filters['endDate'],
            'status' => $filters['status'],
            'divisi' => $filters['divisi'],
            'totalPengajuan' => $totalPengajuan,
            'totalHariDisetujui' => $totalHariDisetujui,
            'totalPegawaiCuti' => $totalPegawaiCuti,
            'bankName' => $bankName,
            'branchName' => $branchName,
            'printedAt' => now()->format('d/m/Y H:i'),
            'printedBy' => Auth::user(),
        ])->render();

        $dompdf = new Dompdf(['defaultFont' => 'Helvetica', 'isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'Laporan_Cuti_Bank_'.date('Ymd_His').'.pdf';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }

    public function exportReportCsv(Request $request): StreamedResponse
    {
        [$query] = $this->buildReportQuery($request);
        $data = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Laporan_Cuti_Bank_'.date('Ymd_His').'.csv"',
        ];

        return response()->stream(function () use ($data) {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Kode Pengajuan', 'NIP', 'Nama Pegawai', 'Divisi', 'Jenis Cuti',
                'Tanggal Mulai', 'Tanggal Selesai', 'Jumlah Hari Kerja', 'Alasan',
                'Pegawai Pengganti', 'Status', 'Disetujui Oleh', 'Catatan Admin', 'Tanggal Pengajuan',
            ]);

            foreach ($data as $item) {
                fputcsv($handle, [
                    $item->request_code,
                    $item->nip,
                    $item->nama_pegawai,
                    $item->divisi,
                    $item->jenis_cuti,
                    $item->tanggal_mulai->format('d/m/Y'),
                    $item->tanggal_selesai->format('d/m/Y'),
                    $item->jumlah_hari,
                    $item->alasan,
                    $item->pengganti,
                    $item->status,
                    $item->disetujui_oleh,
                    $item->catatan_admin,
                    $item->created_at->format('d/m/Y H:i'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    // ==========================================
    // 3. KONFIGURASI SISTEM & GOOGLE SHEETS
    // ==========================================
    public function systemConfig(GoogleSheetsService $sheetsService): View
    {
        $spreadsheetId = SystemSetting::get('google_sheet_id', env('GOOGLE_SHEET_ID'));
        $serviceAccountJson = SystemSetting::get('google_service_account_json', env('GOOGLE_SERVICE_ACCOUNT_JSON'));
        $defaultLeave = SystemSetting::get('default_annual_leave', 14);
        $bankName = SystemSetting::get('bank_name', 'Bank Mandiri');
        $branchName = SystemSetting::get('branch_name', 'Kantor Cabang Utama');
        $lastSync = SystemSetting::get('last_google_sheets_sync');

        $isConfigured = $sheetsService->isConfigured();
        $spreadsheetUrl = $sheetsService->getSpreadsheetUrl();
        $hariLiburText = HariLibur::raw();
        $hariLiburCount = count(HariLibur::all());

        return view('superadmin.konfigurasi', compact(
            'hariLiburText',
            'hariLiburCount',
            'spreadsheetId',
            'serviceAccountJson',
            'defaultLeave',
            'bankName',
            'branchName',
            'lastSync',
            'isConfigured',
            'spreadsheetUrl'
        ));
    }

    /**
     * Simpan daftar tanggal merah (satu baris: "YYYY-MM-DD Nama Libur").
     */
    public function saveHariLibur(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hari_libur' => ['nullable', 'string', 'max:20000'],
        ]);

        $text = (string) ($validated['hari_libur'] ?? '');
        $invalid = HariLibur::invalidLines($text);

        if ($invalid !== []) {
            return back()->withInput()->withErrors([
                'hari_libur' => 'Format baris tidak valid: "'.trim($invalid[0]).'". Gunakan format: 2026-12-25 Hari Raya Natal',
            ]);
        }

        HariLibur::save($text);

        return back()->with('success', 'Daftar tanggal merah berhasil disimpan ('.count(HariLibur::all()).' tanggal).');
    }

    public function saveSystemConfig(Request $request, GoogleSheetsService $sheetsService): RedirectResponse
    {
        $validated = $request->validate([
            'google_sheet_id' => ['nullable', 'string', 'max:255'],
            'google_service_account_json' => ['nullable', 'string'],
            'default_annual_leave' => ['required', 'integer', 'min:1', 'max:50'],
            'bank_name' => ['required', 'string', 'max:100'],
            'branch_name' => ['required', 'string', 'max:100'],
        ]);

        SystemSetting::set('google_sheet_id', trim($validated['google_sheet_id'] ?? ''));
        SystemSetting::set('default_annual_leave', (int) $validated['default_annual_leave']);
        SystemSetting::set('bank_name', trim($validated['bank_name']));
        SystemSetting::set('branch_name', trim($validated['branch_name']));

        // If JSON file uploaded
        if ($request->hasFile('service_account_file')) {
            $jsonContent = file_get_contents($request->file('service_account_file')->getRealPath());
            SystemSetting::set('google_service_account_json', $jsonContent);
        } elseif (! empty($validated['google_service_account_json'])) {
            SystemSetting::set('google_service_account_json', trim($validated['google_service_account_json']));
        }

        return back()->with('success', 'Konfigurasi sistem berhasil disimpan.');
    }

    public function testGoogleSheets(GoogleSheetsService $sheetsService): RedirectResponse
    {
        $res = $sheetsService->testConnection();
        if ($res['success']) {
            return back()->with('success', $res['message']);
        }

        return back()->with('error', $res['message']);
    }

    public function syncGoogleSheets(GoogleSheetsService $sheetsService): RedirectResponse
    {
        $res = $sheetsService->syncAll();
        if ($res['configured']) {
            return back()->with('success', 'Seluruh data (Users, Leave Requests, Leave History) berhasil disinkronkan langsung ke Google Sheets!');
        }

        return back()->with('success', 'Seluruh data berhasil disimpan ke Google Sheets Local Mirror (Siap disinkronkan kapan saja saat akun Google Sheets ditautkan).');
    }

    public function downloadSheetCsv(string $sheet, GoogleSheetsService $sheetsService): StreamedResponse
    {
        $sheetName = match (strtolower($sheet)) {
            'users' => 'Users',
            'leave_requests', 'leaverequests' => 'Leave Requests',
            default => 'Leave History',
        };

        $csv = $sheetsService->exportCsv($sheetName);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.str_replace(' ', '_', $sheetName).'_'.date('Ymd_His').'.csv"',
        ];

        return response()->stream(function () use ($csv) {
            echo chr(0xEF).chr(0xBB).chr(0xBF); // UTF-8 BOM
            echo $csv;
        }, 200, $headers);
    }
}
