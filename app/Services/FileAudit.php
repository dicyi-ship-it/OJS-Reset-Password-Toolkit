<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;

class FileAudit
{
    private static function path()
    {
        return config('services.ojs.audit');
    }

    public static function append(array $data, ?string $path = null): array
    {
        $data += ['id' => (string) Str::uuid(), 'created_at' => now()->toDateTimeString(), 'outcome' => 'pending'];
        $line = json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
        if (file_put_contents($path ?? self::path(), $line, FILE_APPEND | LOCK_EX) !== strlen($line)) {
            throw new RuntimeException;
        }

        return $data;
    }

    public static function recent($admin = null)
    {
        if (! file_exists(self::path())) {
            return collect();
        }
        $file = fopen(self::path(), 'rb');
        try {
            if (! flock($file, LOCK_SH)) {
                throw new RuntimeException;
            }
            $items = collect();
            while (($line = fgets($file)) !== false) {
                $row = json_decode($line, false, 512, JSON_THROW_ON_ERROR);
                if ($admin && $admin->scope !== ['site'] && $row->admin_user_id != $admin->id) {
                    continue;
                }
                $items->forget($row->id);
                $items->put($row->id, $row);
                if ($items->count() > 10) {
                    $items->shift();
                }
            }

            return $items->reverse()->values();
        } finally {
            fclose($file);
        }
    }
}
