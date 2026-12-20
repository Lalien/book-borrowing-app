<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A class session. Named SchoolClass because "Class" is reserved in PHP. */
class SchoolClass extends Model
{
    protected $table = 'classes';

    protected $fillable = ['name', 'teacher', 'description', 'starts_at', 'duration_minutes', 'capacity'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'class_enrollments', 'class_id', 'member_id')
            ->withPivot('attended')
            ->withTimestamps();
    }
}
