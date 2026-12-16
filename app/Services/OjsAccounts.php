<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class OjsAccounts
{
    public function users()
    {
        return DB::connection('ojs_db')->table('users')->select('user_id', 'username', 'email', 'disabled', 'date_last_login');
    }

    public function search(string $q, $admin)
    {
        $db = DB::connection('ojs_db');
        $names = $db->getSchemaBuilder()->hasTable('user_settings');
        $query = $this->users();
        if ($q === '') {
            $authors = $db->table('user_user_groups as m')->join('user_groups as g', 'g.user_group_id', '=', 'm.user_group_id')
                ->join('user_group_settings as s', 's.user_group_id', '=', 'g.user_group_id')
                ->where('g.role_id', 65536)->where('s.setting_name', 'nameLocaleKey')->where('s.setting_value', 'default.groups.name.author')
                ->where(fn ($b) => $b->whereNull('m.date_start')->orWhere('m.date_start', '<=', DB::raw('CURRENT_TIMESTAMP')))
                ->where(fn ($b) => $b->whereNull('m.date_end')->orWhere('m.date_end', '>', DB::raw('CURRENT_TIMESTAMP')));
            $query->whereIn('user_id', $authors->select('m.user_id'))->orderByDesc('user_id');
        } else {
            $like = '%'.addcslashes($q, '\\%_').'%';
            $query->where(function ($query) use ($like, $names, $db) {
                $query->where('username', 'like', $like)->orWhere('email', 'like', $like);
                if ($names) {
                    $settings = $db->table('user_settings')->whereIn('setting_name', ['givenName', 'familyName']);
                    $query->orWhereIn('user_id', (clone $settings)->select('user_id')->where('setting_value', 'like', $like));
                }
            });
        } app(OjsOperator::class)->restrict($query, $admin);
        if ($names) {
            $settings = $db->table('user_settings')->whereIn('setting_name', ['givenName', 'familyName']);
        }
        $rows = $query->orderBy('username')->simplePaginate(15)->appends(['q' => $q]);
        if ($names && $rows->isNotEmpty()) {
            $groups = $settings->whereIn('user_id', $rows->pluck('user_id'))->orderBy('locale')->get()->groupBy('user_id');
            foreach ($rows as $row) {
                $parts = $groups->get($row->user_id, collect())->groupBy('locale')->first()?->pluck('setting_value', 'setting_name');
                $row->full_name = trim(($parts['givenName'] ?? '').' '.($parts['familyName'] ?? ''));
            }
        }

        return $rows;
    }

    public static function generate(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $value = '';
        for ($i = 0; $i < 10; $i++) {
            $value .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $value;
    }

    public function change(object $target, string $reason, #[\SensitiveParameter] ?string $password, bool $force = true, ?Request $request = null): string
    {
        $db = DB::connection('ojs_db');
        $message = '';
        if ($password !== null) {
            $url = config('services.ojs.login_url');
            $login = filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://')
                ? "Login OJS: $url\n"
                : "Silakan masuk melalui halaman login jurnal OJS Anda.\n";
            if (config('hashing.driver') !== 'bcrypt') {
                throw new RuntimeException;
            }
            // OJS lama: sha1($username . $newPassword) hanya untuk referensi, jangan downgrade otomatis.
            $changes = ['password' => Hash::make($password), 'must_change_password' => (int) $force];
            $message = $login."Username: $target->username\nPassword baru: $password\n".($force ? 'Anda wajib mengganti password saat login pertama.' : 'Gunakan password ini untuk login. Anda tidak perlu membuat password baru saat login pertama.');
        } else {
            $changes = ['disabled' => 1 - (int) $target->disabled];
            $reason = ($changes['disabled'] ? 'Nonaktifkan: ' : 'Aktifkan: ').$reason;
        }
        // Catat sebelum menulis ke database OJS. Pending memerlukan rekonsiliasi jika proses terputus.
        $log = $db->transaction(function () use ($db, $target, $changes, $reason, $request) {
            $row = app(OjsOperator::class)->restrict($this->users(), $request?->user())->where('user_id', $target->user_id)->lockForUpdate()->first();
            if (! $row || $row->username !== $target->username || $row->email !== $target->email || (int) $row->disabled !== (int) $target->disabled) {
                throw new RuntimeException;
            }
            $log = FileAudit::append(['operator' => $request?->user()->name ?? 'CLI',
                'admin_user_id' => $request?->user()->id, 'ojs_user_id' => $row->user_id, 'ojs_username' => $row->username,
                'ojs_email' => $row->email, 'action_type' => isset($changes['password']) ? 'password_reset' : 'status_toggled',
                'reason' => $reason, 'ip_address' => $request?->ip(), 'user_agent' => mb_substr($request?->userAgent() ?? '', 0, 512)]);
            if ($db->table('users')->where('user_id', $row->user_id)->update($changes) !== 1) {
                throw new RuntimeException;
            }

            $stored = $db->table('users')->where('user_id', $row->user_id)->first(array_keys($changes));
            foreach ($changes as $field => $expected) {
                if (! isset($stored->$field) || (string) $stored->$field !== (string) $expected) {
                    throw new RuntimeException;
                }
            }

            return $log;
        });
        $log['outcome'] = 'success';
        FileAudit::append($log);

        return $message;
    }
}
