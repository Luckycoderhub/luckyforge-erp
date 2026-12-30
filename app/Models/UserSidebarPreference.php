<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSidebarPreference extends Model
{
    protected $fillable = [
        'user_id',
        'sidebar_item_id',
        'is_hidden',
        'custom_sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'custom_sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sidebarItem(): BelongsTo
    {
        return $this->belongsTo(SidebarItem::class);
    }
}
