<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * Jalur cadangan untuk membuat akun demo awal di hosting yang tidak
 * menyediakan akses terminal/SSH. Dilindungi token rahasia (config
 * app.bootstrap_token / env BOOTSTRAP_TOKEN) dan hanya aktif selama
 * tabel users masih kosong (lihat BootstrapDefaultAccounts).
 */
class SystemController extends Controller
{
    public function bootstrapAdmin(string $token): Response
    {
        $expected = config('app.bootstrap_token');

        if (! $expected || ! hash_equals($expected, $token)) {
            abort(404);
        }

        Artisan::call('app:bootstrap-default-accounts');

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }
}
