<?php

namespace App\Http\Middleware;

use App\Models\Group;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureGroupMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $group = $request->route('group');
        $user = $request->user();

        if (! $group instanceof Group || $user === null) {
            abort(403, 'Akses grup tidak valid.');
        }

        $role = $user->roleInGroup($group);

        if ($role === null) {
            abort(403, 'Anda bukan anggota aktif dari grup ini.');
        }

        $group->loadMissing('settings');
        $request->attributes->set('groupRole', $role);
        View::share('currentGroupRole', $role);

        return $next($request);
    }
}
