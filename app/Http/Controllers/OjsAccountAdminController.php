<?php

namespace App\Http\Controllers;

use App\Services\FileAudit;
use App\Services\OjsAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class OjsAccountAdminController extends Controller
{
    public function index(Request $r, OjsAccounts $accounts)
    {
        $q = $r->validate(['page' => 'nullable|integer|min:1|max:1000000', 'q' => 'nullable|string|min:2|max:120'])['q'] ?? '';
        try {
            $rows = $accounts->search($q, $r->user());
            $logs = FileAudit::recent($r->user());

            return response()->view('admin.ojs-users.index', compact('q', 'rows', 'logs'));
        } catch (Throwable) {
            return response('Data tidak tersedia. Periksa koneksi dan konfigurasi database.', 503);
        }
    }

    public function change(Request $r, OjsAccounts $accounts, string $id, string $action)
    {
        $reset = $action === 'reset';
        $v = Validator::make($r->only(['username', 'email', 'disabled', 'reason', 'password', 'force']) + ['id' => $id], [
            'id' => 'required|integer|min:1', 'username' => 'required|string|max:255', 'email' => 'required|string|max:255', 'disabled' => 'required|boolean',
            'reason' => ['required', 'string', 'min:3', 'max:230', 'not_regex:/[\x00-\x1f\x7f]/'],
            'password' => $reset ? ['required', 'string', 'min:8', 'max:72', 'not_regex:/[\x00-\x1f\x7f]/'] : 'prohibited',
            'force' => $reset ? 'required|boolean' : 'prohibited',
        ]);
        if ($v->fails()) {
            return response()->json(['message' => 'Periksa data akun, alasan (3-230 karakter) dan password (minimal 8 karakter).'], 422);
        }
        $d = $v->validated();
        if ($reset && (strlen($d['password']) > 72 || str_contains($d['reason'], $d['password']))) {
            return response()->json(['message' => 'Maksimal 72 byte. Jangan tulis password dalam alasan.'], 422);
        }
        try {
            $message = $accounts->change((object) ['user_id' => $id, 'username' => $d['username'], 'email' => $d['email'], 'disabled' => $d['disabled']], $d['reason'], $d['password'] ?? null, $d['force'] ?? true, $r);

            return response()->json(['verified' => true, 'message' => $message, 'confirmation' => $reset ? 'Password berhasil direset' : ($d['disabled'] ? 'Akun berhasil diaktifkan' : 'Akun berhasil dinonaktifkan')])->header('Cache-Control', 'no-store, private');
        } catch (Throwable) {
            return response()->json(['message' => 'Hasil belum terkonfirmasi. Muat ulang dan periksa akun, konfigurasi serta audit sebelum mengulang.'], 503);
        }
    }
}
