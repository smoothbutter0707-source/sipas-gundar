<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $user->load('mahasiswa');

        if ($user->isMahasiswa()) {
            return view('mahasiswa.profil', [
                'user' => $user,
                'mahasiswa' => $user->mahasiswa,
            ]);
        }

        $roleKey = $user->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.profil', [
            'role' => $roleKey,
            'user' => $user,
        ]);
    }
}
