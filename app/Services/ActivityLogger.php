<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        Group $group,
        ?User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        array $metadata = [],
    ): ActivityLog {
        return ActivityLog::query()->create([
            'group_id' => $group->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);
    }
}
