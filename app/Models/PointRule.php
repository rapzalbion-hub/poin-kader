<?php

namespace App\Models;

use App\Enums\ParticipationRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointRule extends Model
{
    protected $fillable = [
        'activity_category_id',
        'participation_role',
        'points',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'participation_role' => ParticipationRole::class,
            'points' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ActivityCategory::class, 'activity_category_id');
    }
}