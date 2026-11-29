<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Dusun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PengaturanController extends Controller
{
    public function index()
    {
        return view('pengaturan.index', [
            'user' => auth()->user(),
            'usersList' => User::with('dusun')
                ->where('role', '!=', 'developer')
                ->orderBy('role')
                ->orderBy('name')
                ->get(),
            'dusunList' => Dusun::orderBy('nama')->get(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
        ]);

        $user->update($validated);

        return redirect()
            ->route('pengaturan.index')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $request->session()->regenerate();
        Log::info('User changed own password', ['user_id' => $request->user()->id, 'ip' => $request->ip()]);

        return redirect()
            ->route('pengaturan.index')
            ->with('success', 'Kata sandi berhasil diubah.');
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in(['super_admin', 'petugas_dusun'])],
            'dusun_id' => ['nullable', 'exists:dusun,id', 'required_if:role,petugas_dusun'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter kombinasi huruf dan angka.',
            'dusun_id.required_if' => 'Dusun wajib dipilih untuk Petugas Dusun.',
        ]);

        $created = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'dusun_id' => $validated['role'] === 'petugas_dusun' ? $validated['dusun_id'] : null,
        ]);

        Log::info('Super admin created user account', [
            'actor_id' => $request->user()->id,
            'target_user_id' => $created->id,
            'role' => $created->role,
        ]);
        ActivityLog::record('user.create', "Membuat akun {$created->name} ({$created->role})", $created->dusun_id ? (int) $created->dusun_id : null);

        return redirect()
            ->route('pengaturan.index')
            ->with('success', "Akun {$validated['name']} berhasil dibuat.");
    }

    public function updateUser(Request $request, User $user)
    {
        abort_if($user->isDeveloper(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in(['super_admin', 'petugas_dusun'])],
            'dusun_id' => ['nullable', 'exists:dusun,id', 'required_if:role,petugas_dusun'],
        ], [
            'dusun_id.required_if' => 'Dusun wajib dipilih untuk Petugas Dusun.',
        ]);

        // Cegah Super Admin menurunkan peran dirinya sendiri atau menghapus Super Admin terakhir
        if ($user->id === $request->user()->id && $validated['role'] !== 'super_admin') {
            return redirect()
                ->route('pengaturan.index')
                ->with('error', 'Anda tidak dapat menurunkan peran akun Super Admin Anda sendiri.');
        }

        if ($user->isSuperAdmin() && $validated['role'] !== 'super_admin' && User::where('role', 'super_admin')->count() <= 1) {
            return redirect()
                ->route('pengaturan.index')
                ->with('error', 'Sistem harus memiliki minimal satu akun Super Admin.');
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'dusun_id' => $validated['role'] === 'petugas_dusun' ? $validated['dusun_id'] : null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        Log::info('Super admin updated user account', [
            'actor_id' => $request->user()->id,
            'target_user_id' => $user->id,
            'role' => $user->role,
        ]);
        ActivityLog::record('user.update', "Memperbarui akun {$user->name} ({$user->role})", $user->dusun_id ? (int) $user->dusun_id : null);

        return redirect()
            ->route('pengaturan.index')
            ->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function resetUserPassword(Request $request, User $user)
    {
        abort_if($user->isDeveloper(), 404);

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        Log::info('Super admin reset user password', [
            'actor_id' => $request->user()->id,
            'target_user_id' => $user->id,
        ]);
        ActivityLog::record('user.password', "Mereset kata sandi akun {$user->name}", $user->dusun_id ? (int) $user->dusun_id : null);

        return redirect()
            ->route('pengaturan.index')
            ->with('success', "Kata sandi untuk {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(Request $request, User $user)
    {
        abort_if($user->isDeveloper(), 404);

        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('pengaturan.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isSuperAdmin() && User::where('role', 'super_admin')->count() <= 1) {
            return redirect()
                ->route('pengaturan.index')
                ->with('error', 'Tidak dapat menghapus satu-satunya akun Super Admin.');
        }

        $nama = $user->name;
        $targetId = $user->id;
        $user->delete();

        Log::info('Super admin deleted user account', [
            'actor_id' => $request->user()->id,
            'target_user_id' => $targetId,
        ]);
        ActivityLog::record('user.delete', "Menghapus akun {$nama}");

        return redirect()
            ->route('pengaturan.index')
            ->with('success', "Akun {$nama} berhasil dihapus.");
    }
}
