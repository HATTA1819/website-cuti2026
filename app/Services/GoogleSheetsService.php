<?php

namespace App\Services;

use App\Models\LeaveHistory;
use App\Models\LeaveRequest;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleSheetsService
{
    protected ?string $spreadsheetId;

    protected ?string $serviceAccountJson;

    protected string $storagePath;

    public function __construct()
    {
        $this->spreadsheetId = config('services.google_sheets.spreadsheet_id')
            ?: SystemSetting::get('google_sheet_id', env('GOOGLE_SHEET_ID'));

        $this->serviceAccountJson = config('services.google_sheets.service_account_json')
            ?: SystemSetting::get('google_service_account_json', env('GOOGLE_SERVICE_ACCOUNT_JSON'));

        $this->storagePath = storage_path('app/google_sheets');
        if (! File::isDirectory($this->storagePath)) {
            File::makeDirectory($this->storagePath, 0755, true);
        }
    }

    public function getSpreadsheetId(): ?string
    {
        return $this->spreadsheetId;
    }

    public function isConfigured(): bool
    {
        return ! empty($this->spreadsheetId) && ! empty($this->serviceAccountJson);
    }

    public function getSpreadsheetUrl(): ?string
    {
        if ($this->spreadsheetId) {
            return "https://docs.google.com/spreadsheets/d/{$this->spreadsheetId}/edit";
        }

        return null;
    }

    /**
     * Get Google OAuth2 Access Token using RS256 JWT
     */
    protected function getAccessToken(): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $keyData = json_decode($this->serviceAccountJson, true);
            if (! $keyData || ! isset($keyData['private_key'], $keyData['client_email'])) {
                // If it's a file path
                if (File::exists($this->serviceAccountJson)) {
                    $keyData = json_decode(File::get($this->serviceAccountJson), true);
                }
            }

            if (! $keyData || ! isset($keyData['private_key'], $keyData['client_email'])) {
                Log::warning('Google Sheets: Invalid service account JSON.');

                return null;
            }

            $now = time();
            $header = ['alg' => 'RS256', 'typ' => 'JWT'];
            $claim = [
                'iss' => $keyData['client_email'],
                'scope' => 'https://www.googleapis.com/auth/spreadsheets https://www.googleapis.com/auth/drive',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ];

            $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
            $base64UrlClaim = $this->base64UrlEncode(json_encode($claim));

            $signature = '';
            $privateKey = openssl_pkey_get_private($keyData['private_key']);
            if (! $privateKey) {
                Log::warning('Google Sheets: Could not parse private key.');

                return null;
            }

            openssl_sign($base64UrlHeader.'.'.$base64UrlClaim, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            $base64UrlSignature = $this->base64UrlEncode($signature);

            $jwt = $base64UrlHeader.'.'.$base64UrlClaim.'.'.$base64UrlSignature;

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::error('Google Sheets: Token exchange failed: '.$response->body());

            return null;
        } catch (Exception $e) {
            Log::error('Google Sheets auth exception: '.$e->getMessage());

            return null;
        }
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Test connection to Google Sheets
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Spreadsheet ID atau Service Account JSON belum dikonfigurasi.',
            ];
        }

        $token = $this->getAccessToken();
        if (! $token) {
            return [
                'success' => false,
                'message' => 'Gagal mengautentikasi Service Account ke Google OAuth2.',
            ];
        }

        try {
            $response = Http::withToken($token)
                ->get("https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}");

            if ($response->successful()) {
                $title = $response->json('properties.title', 'Google Spreadsheet');

                return [
                    'success' => true,
                    'message' => "Koneksi berhasil! Terhubung ke spreadsheet: '{$title}'",
                    'title' => $title,
                ];
            }

            return [
                'success' => false,
                'message' => 'Gagal mengakses spreadsheet. Pastikan Service Account Email telah di-share dengan akses Editor. Error: '.$response->json('error.message', $response->body()),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Koneksi gagal: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Sync Users sheet with current data
     */
    public function syncUsersSheet(): bool
    {
        $headers = [
            'ID', 'NIP', 'Nama', 'Email', 'Role', 'Jabatan', 'Divisi',
            'Kuota Cuti', 'Cuti Terpakai', 'Sisa Cuti', 'Status Aktif', 'Dibuat Pada', 'Diperbarui Pada',
        ];

        $users = User::orderBy('id')->get();
        $rows = [$headers];

        foreach ($users as $user) {
            $rows[] = [
                $user->id,
                $user->nip ?? '',
                $user->name,
                $user->email,
                $user->role,
                $user->jabatan ?? '',
                $user->divisi ?? '',
                $user->kuota_cuti,
                $user->cuti_terpakai,
                $user->sisa_cuti,
                $user->status_aktif ? 'Aktif' : 'Nonaktif',
                $user->created_at?->format('Y-m-d H:i:s') ?? '',
                $user->updated_at?->format('Y-m-d H:i:s') ?? '',
            ];
        }

        $this->saveLocalMirror('Users', $rows);

        if ($this->isConfigured()) {
            return $this->writeToGoogleSheet('Users!A1:M'.count($rows), $rows);
        }

        return true;
    }

    /**
     * Sync Leave Requests sheet with current data
     */
    public function syncLeaveRequestsSheet(): bool
    {
        $headers = [
            'ID', 'Kode Pengajuan', 'User ID', 'NIP', 'Nama Pegawai', 'Divisi', 'Jenis Cuti',
            'Tanggal Mulai', 'Tanggal Selesai', 'Jumlah Hari', 'Alasan', 'Pegawai Pengganti',
            'Status', 'Disetujui Oleh', 'Catatan Admin', 'Dibuat Pada', 'Diperbarui Pada',
        ];

        $requests = LeaveRequest::orderBy('id')->get();
        $rows = [$headers];

        foreach ($requests as $req) {
            $rows[] = [
                $req->id,
                $req->request_code,
                $req->user_id,
                $req->nip,
                $req->nama_pegawai,
                $req->divisi ?? '',
                $req->jenis_cuti,
                $req->tanggal_mulai?->format('Y-m-d'),
                $req->tanggal_selesai?->format('Y-m-d'),
                $req->jumlah_hari,
                $req->alasan,
                $req->pengganti ?? '',
                $req->status,
                $req->disetujui_oleh ?? '',
                $req->catatan_admin ?? '',
                $req->created_at?->format('Y-m-d H:i:s') ?? '',
                $req->updated_at?->format('Y-m-d H:i:s') ?? '',
            ];
        }

        $this->saveLocalMirror('Leave Requests', $rows);

        if ($this->isConfigured()) {
            return $this->writeToGoogleSheet('Leave Requests!A1:Q'.count($rows), $rows);
        }

        return true;
    }

    /**
     * Sync Leave History sheet with current data
     */
    public function syncLeaveHistorySheet(): bool
    {
        $headers = [
            'ID', 'Leave Request ID', 'Kode Pengajuan', 'Aksi', 'Status Lama',
            'Status Baru', 'Diubah Oleh', 'Catatan', 'Waktu',
        ];

        $histories = LeaveHistory::orderBy('id')->get();
        $rows = [$headers];

        foreach ($histories as $hist) {
            $rows[] = [
                $hist->id,
                $hist->leave_request_id,
                $hist->request_code,
                $hist->aksi,
                $hist->status_lama ?? '',
                $hist->status_baru,
                $hist->diubah_oleh,
                $hist->catatan ?? '',
                $hist->created_at?->format('Y-m-d H:i:s') ?? '',
            ];
        }

        $this->saveLocalMirror('Leave History', $rows);

        if ($this->isConfigured()) {
            return $this->writeToGoogleSheet('Leave History!A1:I'.count($rows), $rows);
        }

        return true;
    }

    /**
     * Sync all 3 sheets to Google Sheets
     */
    public function syncAll(): array
    {
        $u = $this->syncUsersSheet();
        $r = $this->syncLeaveRequestsSheet();
        $h = $this->syncLeaveHistorySheet();

        SystemSetting::set('last_google_sheets_sync', Carbon::now()->toIso8601String());

        return [
            'users' => $u,
            'leave_requests' => $r,
            'leave_history' => $h,
            'configured' => $this->isConfigured(),
        ];
    }

    /**
     * Write values array to a specific range in Google Sheet
     */
    protected function writeToGoogleSheet(string $range, array $values): bool
    {
        $token = $this->getAccessToken();
        if (! $token || ! $this->spreadsheetId) {
            return false;
        }

        try {
            // First ensure sheet exists
            $sheetName = explode('!', $range)[0];
            $this->ensureSheetExists($sheetName, $token);

            // Clear existing values in that sheet range
            Http::withToken($token)
                ->post("https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$sheetName}!A1:Z5000:clear");

            // Update with new values
            $response = Http::withToken($token)
                ->put("https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}/values/{$sheetName}!A1?valueInputOption=USER_ENTERED", [
                    'values' => $values,
                ]);

            return $response->successful();
        } catch (Exception $e) {
            Log::error("Google Sheets write error ({$range}): ".$e->getMessage());

            return false;
        }
    }

    /**
     * Ensure a sheet tab exists in the spreadsheet
     */
    protected function ensureSheetExists(string $title, string $token): void
    {
        try {
            $res = Http::withToken($token)->get("https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}");
            if (! $res->successful()) {
                return;
            }

            $sheets = $res->json('sheets', []);
            foreach ($sheets as $s) {
                if (strcasecmp($s['properties']['title'] ?? '', $title) === 0) {
                    return; // Already exists
                }
            }

            // Add sheet
            Http::withToken($token)->post("https://sheets.googleapis.com/v4/spreadsheets/{$this->spreadsheetId}:batchUpdate", [
                'requests' => [
                    [
                        'addSheet' => [
                            'properties' => [
                                'title' => $title,
                            ],
                        ],
                    ],
                ],
            ]);
        } catch (Exception $e) {
            Log::warning("Could not ensure sheet tab {$title}: ".$e->getMessage());
        }
    }

    /**
     * Save local JSON mirror of sheet data
     */
    protected function saveLocalMirror(string $sheetName, array $rows): void
    {
        $filename = strtolower(str_replace(' ', '_', $sheetName)).'.json';
        File::put($this->storagePath.'/'.$filename, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Get local mirror rows
     */
    public function getLocalMirror(string $sheetName): array
    {
        $filename = strtolower(str_replace(' ', '_', $sheetName)).'.json';
        $path = $this->storagePath.'/'.$filename;
        if (File::exists($path)) {
            return json_decode(File::get($path), true) ?: [];
        }

        return [];
    }

    /**
     * Export sheet as CSV string
     */
    public function exportCsv(string $sheetName): string
    {
        $rows = $this->getLocalMirror($sheetName);
        if (empty($rows)) {
            if ($sheetName === 'Users') {
                $this->syncUsersSheet();
            } elseif ($sheetName === 'Leave Requests') {
                $this->syncLeaveRequestsSheet();
            } else {
                $this->syncLeaveHistorySheet();
            }
            $rows = $this->getLocalMirror($sheetName);
        }

        $output = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }
}
