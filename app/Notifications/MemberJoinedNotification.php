<?php

namespace App\Notifications;

use App\Models\Group;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MemberJoinedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Group $group,
        public User $newMember,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Anggota Baru Bergabung',
            'body' => "{$this->newMember->name} bergabung ke grup {$this->group->name}.",
            'group_id' => $this->group->id,
            'group_name' => $this->group->name,
            'category' => 'member_joined',
            'url' => route('groups.members.index', $this->group),
        ];
    }
}
