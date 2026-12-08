<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\Sppg;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['sppg', 'school']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $sppgs = Sppg::orderBy('name')->get();
        $schools = School::orderBy('name')->get();

        return view('users.create', compact('sppgs', 'schools'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,petugas_sppg,petugas_sekolah'],
            'sppg_id' => ['nullable', 'required_if:role,petugas_sppg', 'exists:sppgs,id'],
            'school_id' => ['nullable', 'required_if:role,petugas_sekolah', 'exists:schools,id'],
        ], [
            'sppg_id.required_if' => 'Unit SPPG wajib dipilih untuk Petugas SPPG.',
            'school_id.required_if' => 'Sekolah wajib dipilih untuk Petugas Sekolah.',
            'email.unique' => 'Alamat email ini telah terdaftar di sistem.',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        // Clean up unneeded foreign keys based on role
        if ($validated['role'] === 'admin') {
            $validated['sppg_id'] = null;
            $validated['school_id'] = null;
        } elseif ($validated['role'] === 'petugas_sppg') {
            $validated['school_id'] = null;
        } elseif ($validated['role'] === 'petugas_sekolah') {
            $validated['sppg_id'] = null;
        }

        User::create($validated);

        return redirect()->route('users.index')->with('success', 'Akun Pengguna berhasil dibuat.');
    }

    public function edit(User $user)
    {
        $sppgs = Sppg::orderBy('name')->get();
        $schools = School::orderBy('name')->get();

        return view('users.edit', compact('user', 'sppgs', 'schools'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:admin,petugas_sppg,petugas_sekolah'],
            'sppg_id' => ['nullable', 'required_if:role,petugas_sppg', 'exists:sppgs,id'],
            'school_id' => ['nullable', 'required_if:role,petugas_sekolah', 'exists:schools,id'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($validated['role'] === 'admin') {
            $validated['sppg_id'] = null;
            $validated['school_id'] = null;
        } elseif ($validated['role'] === 'petugas_sppg') {
            $validated['school_id'] = null;
        } elseif ($validated['role'] === 'petugas_sekolah') {
            $validated['sppg_id'] = null;
        }

        $user->update($validated);

        return redirect()->route('users.index')->with('success', 'Data Akun Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        if ($user->productions()->exists() || $user->foodWastes()->exists() || $user->confirmedDistributions()->exists()) {
            return back()->with('error', 'Akun pengguna ini tidak dapat dihapus karena telah memiliki jejak audit riwayat operasional.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Akun Pengguna berhasil dihapus.');
    }
}
