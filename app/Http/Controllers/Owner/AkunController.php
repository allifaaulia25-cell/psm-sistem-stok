<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        $saya  = $request->user()->id;
        $users = User::orderBy('name')->get();

        $menunggu = $users->where('is_active', false)
            ->whereNull('disetujui_at')
            ->sortBy('created_at')
            ->values();

        $aktifSemua = $users->where('is_active', true);
        $aktif = $aktifSemua->where('id', '!=', $saya)
            ->concat($aktifSemua->where('id', $saya))
            ->values();

        $nonaktif = $users->where('is_active', false)
            ->whereNotNull('disetujui_at')
            ->values();

        return view('owner.index', compact('users', 'menunggu', 'aktif', 'nonaktif'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403);

        $data = $request->validate([
            'role' => ['required_if:is_active,1', 'nullable', Rule::in(['ppic_bahanbaku', 'admin', 'owner'])],
            'is_active' => ['required', 'boolean'],
        ], [
            'role.required_if' => 'Pilih role dulu sebelum mengaktifkan akun.',
        ]);

        $tadiMenunggu = ! $user->is_active && $user->disetujui_at === null;

        // Setelah ditinjau owner, akun tidak lagi berstatus menunggu
        $data['disetujui_at'] = $user->disetujui_at ?? now();

        $user->forceFill($data)->save();

        $pesan = match (true) {
            $tadiMenunggu && $user->is_active => 'Akun ' . $user->name . ' disetujui.',
            $tadiMenunggu                     => 'Pendaftaran ' . $user->name . ' ditolak.',
            default                           => 'Akun diperbarui.',
        };

        return back()->with('sukses', $pesan);
    }
}