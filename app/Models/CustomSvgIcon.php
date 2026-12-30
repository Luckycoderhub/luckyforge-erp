<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CustomSvgIcon extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'path_data',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('custom_svg_icon_registry'));
        static::deleted(fn () => Cache::forget('custom_svg_icon_registry'));
    }

    public function toSvg(string $class = 'w-5 h-5 shrink-0'): string
    {
        $pathData = e($this->path_data);
        $class = e($class);

        return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$pathData.'"/></svg>';
    }
}
