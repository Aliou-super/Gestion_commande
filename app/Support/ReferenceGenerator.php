<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReferenceGenerator
{
    /**
     * Génère une référence unique du type CMD-20261202-A1B2C.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function make(string $prefix, string $modelClass): string
    {
        $date = now()->format('Ymd');

        do {
            $reference = $prefix.'-'.$date.'-'.Str::upper(Str::random(5));
        } while ($modelClass::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
