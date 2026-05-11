<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    // LOGIN
     public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }

        $user = Auth::user();
        
        // Hapus token lama
        $user->tokens()->delete();
        
        // Buat token baru
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'foto' => $user->foto
            ]
        ]);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        
        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }

    // GET PROFILE
    public function profile(Request $request)
    {
        $user = $request->user();
        
        // Load bidang relation jika ada
        $bidang = $user->bidang ? $user->bidang->nama : null;
        
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'bidang_id' => $user->bidang_id,
            'bidang_nama' => $bidang,
            'nip' => $user->nip,
            'jenis_kelamin' => $user->jenis_kelamin,
            'no_telp' => $user->no_telp,
            'agama' => $user->agama,
            'jabatan' => $user->jabatan,
            'alamat' => $user->alamat,
            'date_of_birth' => $user->date_of_birth,
            'tempat_lahir' => $user->tempat_lahir,
            'foto' => $user->foto,
            'foto_url' => $user->foto ? asset('storage/' . $user->foto) : null,
            'created_at' => $user->created_at
        ]);
    }


    // UPDATE PROFILE
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
        ]);
        
        if ($request->has('name')) {
            $user->name = $request->name;
        }
        
        if ($request->has('email')) {
            $user->email = $request->email;
        }
        
        $user->save();
        
        return response()->json([
            'message' => 'Profile berhasil diupdate',
            'user' => $user
        ]);
    }

    // UPDATE PASSWORD
    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|min:6'
        ]);
        
        $user = $request->user();
        $user->password = bcrypt($request->password);
        $user->save();
        
        return response()->json([
            'message' => 'Password berhasil diubah'
        ]);
    }

    // UPLOAD FOTO
    public function uploadFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);
        
        $user = $request->user();
        
        // Hapus foto lama
        if ($user->foto && file_exists(public_path('storage/' . $user->foto))) {
            unlink(public_path('storage/' . $user->foto));
        }
        
        // Simpan foto baru
        $path = $request->file('foto')->store('foto-users', 'public');
        $user->foto = $path;
        $user->save();
        
        return response()->json([
            'message' => 'Foto berhasil diupload',
            'foto_url' => asset('storage/' . $path),
            'foto' => $path
        ]);
    }

    // HAPUS FOTO
    public function hapusFoto(Request $request)
    {
        $user = $request->user();
        
        if ($user->foto && file_exists(public_path('storage/' . $user->foto))) {
            unlink(public_path('storage/' . $user->foto));
        }
        
        $user->foto = null;
        $user->save();
        
        return response()->json([
            'message' => 'Foto berhasil dihapus'
        ]);
    }
}