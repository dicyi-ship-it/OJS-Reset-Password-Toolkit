<?php

namespace App\Services;

class LocalKey
{
    public static function get(): string
    {
        $file = storage_path('app/private/app.key');
        $handle = fopen($file, 'c+');
        try {
            if (! flock($handle, LOCK_EX)) {
                throw new \RuntimeException;
            }
            $key = stream_get_contents($handle);
            if ($key === '') {
                $key = 'base64:'.base64_encode(random_bytes(32));
                if (fwrite($handle, $key) !== strlen($key)) {
                    throw new \RuntimeException;
                }
            }

            return $key;
        } finally {
            fclose($handle);
        }
    }
}
