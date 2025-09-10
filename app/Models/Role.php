<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'permissions',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'permissions' => 'array',
    ];
}
