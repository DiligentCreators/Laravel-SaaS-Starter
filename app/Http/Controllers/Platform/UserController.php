<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display the Central user directory.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $search = $filters['q'] ?? null;

        $users = User::query()
            ->withCount('teams')
            ->with('platformAdmin')
            ->when($search, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isPlatformAdmin' => $user->platformAdmin !== null,
                'workspacesCount' => $user->teams_count,
                'createdAt' => $user->created_at?->toIso8601String(),
                'status' => $user->email_verified_at ? 'verified' : 'unverified',
                'statusLabel' => $user->email_verified_at ? 'Verified' : 'Unverified',
            ]);

        return Inertia::render('platform/users/index', [
            'users' => $users,
            'filters' => [
                'q' => $search ?? '',
            ],
        ]);
    }
}
