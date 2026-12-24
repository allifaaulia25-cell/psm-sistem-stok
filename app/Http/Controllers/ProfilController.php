<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('profil.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user  = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'password.min' => 'Password minimal8 karakter.',
        ]);

        $user->name = $data['name'];

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('profil.edit')->with('sukses', 'Profil berhasil diperbarui.');
    }
}