<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Login terpadu: Halaman Login → Input NIP/Email & Password → Validasi Login
 * → (gagal) Pesan Kesalahan | (berhasil) diarahkan sesuai Role Pengguna.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $fieldType = filter_var($validated['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'nip';
        $credentials = [
            $fieldType => $validated['login'],
            'password' => $validated['password'],
        ];

        // Validasi Login: password dicocokkan dengan hash bcrypt di database
        if (! Auth::validate($credentials)) {
            return $this->loginFailed('NIP/Email atau password yang Anda masukkan salah.');
        }

        /** @var User $user */
        $user = User::where($fieldType, $validated['login'])->firstOrFail();

        if (! $user->status_aktif) {
            return $this->loginFailed('Akun Anda dinonaktifkan oleh Human Capital. Silakan hubungi Super Admin.');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectByRole($user, intended: true)
            ->with('success', "Selamat datang, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Arahkan pengguna ke dashboard sesuai perannya (Super Admin, Admin, Pegawai).
     */
    private function redirectByRole(User $user, bool $intended = false): RedirectResponse
    {
        $target = match (true) {
            $user->isSuperAdmin() => route('admin.dashboard'),
            $user->isAdmin1() => route('admin.dashboard'),
            default => route('portal.dashboard'),
        };

        return $intended ? redirect()->intended($target) : redirect()->to($target);
    }

    private function loginFailed(string $message): RedirectResponse
    {
        return back()->onlyInput('login')->withErrors(['login' => $message]);
    }
}
