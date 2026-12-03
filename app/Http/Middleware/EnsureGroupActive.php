<?php

namespace App\Http\Middleware;

use App\Models\Group;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGroupActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $group = $request->route('group');

        if ($group instanceof Group && $group->isArchived()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Grup sudah diarsipkan dan bersifat hanya-baca.',
                ], 422);
            }

            return back()->with('error', 'Grup sudah diarsipkan sehingga tidak dapat mencatat atau mengubah transaksi.');
        }

        return $next($request);
    }
}
