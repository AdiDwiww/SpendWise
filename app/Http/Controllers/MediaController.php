<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function avatar(User $user): StreamedResponse
    {
        if (! $user->avatar_path || ! Storage::disk('public')->exists($user->avatar_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($user->avatar_path);
    }

    public function groupPhoto(Group $group): StreamedResponse
    {
        if (! $group->photo_path || ! Storage::disk('public')->exists($group->photo_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($group->photo_path);
    }

    public function attachment(Group $group, Attachment $attachment): StreamedResponse
    {
        if ((int) $attachment->group_id !== (int) $group->id) {
            abort(404);
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk($attachment->disk)->response(
            $attachment->file_path,
            $attachment->original_name,
        );
    }
}
