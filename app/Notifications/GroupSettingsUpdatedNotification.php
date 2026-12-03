<?php

namespace App\Notifications;

use App\Models\Group;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GroupSettingsUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Group $group,
        public User $actor,
        public string $summary,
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
            'title' => 'Pengaturan Grup Diperbarui',
            'body' => "{$this->actor->name} memperbarui pengaturan {$this->group->name}: {$this->summary}.",
            'group_id' => $this->group->id,
            'group_name' => $this->group->name,
            'category' => 'group_settings',
            'url' => route('groups.settings.edit', $this->group),
        ];
    }
}
