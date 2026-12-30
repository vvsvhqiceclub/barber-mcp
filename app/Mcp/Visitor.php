<?php

namespace App\Mcp;

use Illuminate\Support\Str;

class Visitor
{
    public static function id(): string
    {
        return session()->remember('visitor', fn () => (string) Str::uuid());
    }
}
