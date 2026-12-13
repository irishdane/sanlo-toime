<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = ['name'];

    public function scholars(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::ROLE_SCHOLAR)->whereNull('archived_at');
    }

    public function heads(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'head_section')->whereNull('users.archived_at');
    }
}
