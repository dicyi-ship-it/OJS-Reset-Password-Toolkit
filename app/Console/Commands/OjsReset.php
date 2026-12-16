<?php

namespace App\Console\Commands;

use App\Services\OjsAccounts;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class OjsReset extends Command
{
    protected $signature = 'ojs:reset {identifier}';

    protected $description = 'Reset interaktif akun OJS';

    public function handle(OjsAccounts $accounts): int
    {
        try {
            $key = trim($this->argument('identifier'));
            if (! $this->input->isInteractive() || $key === '' || strlen($key) > 255) {
                return self::FAILURE;
            }
            $rows = $accounts->users()->where('username', $key)->orWhere('email', $key)->limit(2)->get();
            if ($rows->count() !== 1) {
                $this->error('Akun tidak ditemukan atau ambigu.');

                return self::FAILURE;
            }
            $u = $rows->first();
            $this->table(['ID', 'Username', 'Email', 'Disabled', 'Login terakhir'], [(array) $u]);
            if (! $this->confirm('Reset password akun ini?', false)) {
                return self::SUCCESS;
            }
            $reason = trim((string) $this->ask('Alasan reset'));
            if (mb_strlen($reason) < 3 || mb_strlen($reason) > 230 || preg_match('/[\x00-\x1f\x7f]/', $reason)) {
                $this->error('Alasan wajib 3–230 karakter.');

                return self::FAILURE;
            }
            $this->output->writeln($accounts->change($u, $reason, $accounts::generate()), OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        } catch (\Throwable) {
            $this->error('Periksa konfigurasi, akun dan audit sebelum mengulang.');

            return self::FAILURE;
        }
    }
}
