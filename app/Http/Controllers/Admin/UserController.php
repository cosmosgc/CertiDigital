<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display the user management index page.
     */
    public function index()
    {
        foreach (['admin', 'instructor', 'student'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $roles = Role::orderBy('name')->get();

        return view('admin.users.index', compact('roles'));
    }

    /**
     * Return a paginated listing of all users (JSON), with optional search.
     */
    public function list(Request $request)
    {
        $query = User::with('roles')->orderBy('name');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return response()->json($users, Response::HTTP_OK);
    }

    /**
     * Sync any set of roles on the given user (web + API).
     * Body: { "roles": ["admin", "student"] }
     */
    public function syncRoles(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ]);

        $roles = $validated['roles'] ?? [];
        $current = $request->user();

        // Prevent an admin from removing their own admin role (would lock out).
        if ($current && (int) $user->id === (int) $current->id
            && $user->hasRole('admin') && ! in_array('admin', $roles, true)) {
            return response()->json([
                'message' => 'You cannot revoke your own admin role.',
            ], Response::HTTP_FORBIDDEN);
        }

        $user->syncRoles($roles);

        return response()->json([
            'user' => $user->load('roles'),
            'roles' => $user->getRoleNames(),
        ], Response::HTTP_OK);
    }

    /**
     * Toggle the `admin` role on the given user (kept for backwards compat).
     */
    public function toggleAdmin(Request $request, User $user)
    {
        $current = $request->user();

        if ($current && $user->id === $current->id && $user->hasRole('admin')) {
            return response()->json([
                'message' => 'You cannot revoke your own admin role.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->hasRole('admin')) {
            $user->removeRole('admin');
        } else {
            $user->assignRole('admin');
        }

        return response()->json([
            'user' => $user->load('roles'),
            'hasRole' => $user->hasRole('admin'),
        ], Response::HTTP_OK);
    }

    /**
     * Delete a user (cannot delete yourself).
     */
    public function destroy(Request $request, User $user)
    {
        $current = $request->user();

        if ($current && (int) $user->id === (int) $current->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], Response::HTTP_FORBIDDEN);
        }

        $user->delete();

        return response()->json(['deleted' => true], Response::HTTP_OK);
    }

    /**
     * Create a new role (e.g. "secretaria", "financeiro").
     * Body: { "name": "secretaria" }
     */
    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/', Rule::unique('roles', 'name')],
        ]);

        $role = Role::create(['name' => $validated['name']]);

        return response()->json(['role' => $role], Response::HTTP_CREATED);
    }
}
