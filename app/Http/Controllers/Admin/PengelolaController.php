<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PengelolaController extends Controller
{
    /**
     * Pastikan hanya role admin atau pengelola yang dapat mengakses manajemen akun.
     */
    private function ensureCanManageUsers(): void
    {
        $user = auth()->user();

        if (!$user || !$user->isPengelola()) {
            abort(403, 'Anda tidak memiliki akses ke halaman manajemen akun pengelola.');
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->ensureCanManageUsers();

        $isVerified = $request->session()->has('pengelola_pin_verified');
        
        $users = [];
        if ($isVerified) {
            $users = User::whereIn('role', ['admin', 'pengelola', 'penarik'])
                ->latest()
                ->get();
        }

        return Inertia::render('Admin/Pengelola/Index', [
            'isVerified' => $isVerified,
            'users' => $users,
            'wilayahOptions' => [
                'dawuhan' => 'Dawuhan',
                'kubangsari_kulon' => 'Kubangsari Kulon',
                'kubangsari_wetan' => 'Kubangsari Wetan',
                'sokarame' => 'Sokarame',
                'tiparjaya' => 'Tiparjaya',
            ],
        ]);
    }

    /**
     * Verify the PIN to access the management area.
     */
    public function verifyPin(Request $request)
    {
        $this->ensureCanManageUsers();

        $request->validate([
            'pin' => 'required|string',
        ]);

        $user = auth()->user();

        // Check if user has a PIN set
        if (!$user->pin) {
            if ($request->pin === '123456') {
                $request->session()->put('pengelola_pin_verified', true);
                return redirect()->back();
            }

            return back()->withErrors(['pin' => 'PIN salah.']);
        }

        if ($request->pin === $user->pin) {
            $request->session()->put('pengelola_pin_verified', true);
            return redirect()->back();
        }

        return back()->withErrors(['pin' => 'PIN salah.']);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->ensureCanManageUsers();

        // Ensure verified
        if (!$request->session()->has('pengelola_pin_verified')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'pin' => 'nullable|string|min:4|max:8',
            'role' => 'required|in:admin,pengelola,penarik',
            'wilayah' => 'nullable|in:dawuhan,kubangsari_kulon,kubangsari_wetan,sokarame,tiparjaya',
            'ukuran_kertas' => 'nullable|in:58,80,a4',
        ]);

        // Validasi: Jika role penarik, wilayah wajib diisi
        if ($validated['role'] === 'penarik' && empty($validated['wilayah'])) {
            return back()->withErrors(['wilayah' => 'Wilayah wajib diisi untuk role penarik']);
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'wilayah' => $validated['wilayah'] ?? null,
            'pin' => $validated['pin'],
            'ukuran_kertas' => $validated['ukuran_kertas'] ?? '80',
        ]);

        return redirect()->back()->with('success', 'Akun pengelola berhasil dibuat.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $this->ensureCanManageUsers();

        // Ensure verified
        if (!$request->session()->has('pengelola_pin_verified')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'pin' => 'nullable|string|min:4|max:8',
            'role' => 'required|in:admin,pengelola,penarik',
            'wilayah' => 'nullable|in:dawuhan,kubangsari_kulon,kubangsari_wetan,sokarame,tiparjaya',
            'ukuran_kertas' => 'nullable|in:58,80,a4',
        ]);

        // Validasi: Jika role penarik, wilayah wajib diisi
        if ($validated['role'] === 'penarik' && empty($validated['wilayah'])) {
            return back()->withErrors(['wilayah' => 'Wilayah wajib diisi untuk role penarik']);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->wilayah = $validated['wilayah'] ?? null;
        $user->ukuran_kertas = $validated['ukuran_kertas'] ?? '80';
        
        if ($validated['password']) {
            $user->password = Hash::make($validated['password']);
        }
        
        if ($validated['pin']) {
            $user->pin = $validated['pin'];
        }

        $user->save();

        return redirect()->back()->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user)
    {
        $this->ensureCanManageUsers();

        // Ensure verified
        if (!$request->session()->has('pengelola_pin_verified')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'Tidak dapat menghapus akun sendiri.']);
        }

        $user->delete();

        return redirect()->back()->with('success', 'Akun berhasil dihapus.');
    }
}
