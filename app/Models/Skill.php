<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Skill extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'category',
    ];

    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_skills')
            ->using(UserSkill::class)
            ->withPivot(['id', 'level', 'created_at']);
    }

    public function teamRequirementSkills(): HasMany
    {
        return $this->hasMany(TeamRequirementSkill::class);
    }

    public function teamRequirements(): BelongsToMany
    {
        return $this->belongsToMany(TeamRequirement::class, 'team_requirement_skills')
            ->using(TeamRequirementSkill::class)
            ->withPivot(['id', 'created_at']);
    }
}
