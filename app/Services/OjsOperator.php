<?php

namespace App\Services;

use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OjsOperator
{
    private function account(string $column, $value)
    {
        return DB::connection('ojs_db')->table('users')->where($column, $value)->where('disabled', 0)->whereNull('auth_id')->whereRaw('COALESCE(must_change_password,0)=0')->first(['user_id', 'username', 'email', 'password']);
    }

    private function groups()
    {
        return DB::connection('ojs_db')->table('user_user_groups as m')->join('user_groups as g', 'm.user_group_id', '=', 'g.user_group_id');
    }

    private function scope($row): array
    {
        $q = $this->groups()->where('m.user_id', $row->user_id)
            ->where(fn ($q) => $q->whereNull('m.date_start')->orWhere('m.date_start', '<=', DB::raw('CURRENT_TIMESTAMP')))
            ->where(fn ($q) => $q->whereNull('m.date_end')->orWhere('m.date_end', '>', DB::raw('CURRENT_TIMESTAMP')));
        if ((clone $q)->where('g.role_id', 1)->where(fn ($q) => $q->whereNull('g.context_id')->orWhere('g.context_id', 0))->exists()) {
            return ['site'];
        }
        if (! in_array($row->username, config('services.ojs.managers'), true)) {
            return [];
        }

        return $q->where('g.role_id', 16)->whereIn('g.user_group_id', config('services.ojs.groups'))->where('g.context_id', '>', 0)->pluck('g.context_id')->all();
    }

    private function signature($row)
    {
        return hash_hmac('sha256', $row->user_id.'|'.$row->password, config('app.key'));
    }

    public function login(Request $r, array $input): bool
    {
        $row = $this->account('username', $input['username']);
        if (! $row || strlen($input['password']) > 72 || ! password_verify($input['password'], $row->password) || ! $this->scope($row)) {
            return false;
        }
        $r->session()->put(['operator' => $row->user_id, 'signature' => $this->signature($row)]);

        return true;
    }

    public function current(Request $r): ?GenericUser
    {
        if (! $r->hasSession() || ! $r->session()->has('operator')) {
            return null;
        }
        try {
            $row = $this->account('user_id', $r->session()->get('operator'));
            if ($row && hash_equals($this->signature($row), (string) $r->session()->get('signature')) && ($scope = $this->scope($row))) {
                return new GenericUser(['id' => $row->user_id, 'name' => $row->username, 'email' => $row->email, 'is_admin' => true, 'scope' => $scope]);
            }
        } catch (\Throwable) {
        }

        return null;
    }

    public function restrict($query, ?GenericUser $admin)
    {
        if (! $admin || $admin->scope === ['site']) {
            return $query;
        }

        return $query->whereIn('user_id', $this->groups()->select('m.user_id')->whereIn('g.context_id', $admin->scope)->whereIn('g.role_id', [65536, 1048576]))
            ->whereNotIn('user_id', $this->groups()->select('m.user_id')->where(fn ($q) => $q->whereNull('g.context_id')->orWhereNotIn('g.context_id', $admin->scope)->orWhereNotIn('g.role_id', [65536, 1048576])));
    }
}
