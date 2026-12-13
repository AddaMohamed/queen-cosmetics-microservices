<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Format
{
    public static function date(?string $date): ?string
    {
        return $date ? Carbon::parse($date)->utc()->toIso8601String() : null;
    }

    public static function image(?string $file): ?string
    {
        return $file ? rtrim(config('app.url'), '/').'/images/'.$file : null;
    }
}
