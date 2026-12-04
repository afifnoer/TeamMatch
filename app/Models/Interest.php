<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Interest extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    public function userInterests(): HasMany
    {
        return $this->hasMany(UserInterest::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_interests')
            ->using(UserInterest::class)
            ->withPivot(['id', 'created_at']);
    }

    public function teamInterests(): HasMany
    {
        return $this->hasMany(TeamInterest::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_interests')
            ->using(TeamInterest::class)
            ->withPivot(['id', 'created_at']);
    }
}
