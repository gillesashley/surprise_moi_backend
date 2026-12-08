<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Display the staff roles.
     */
    public function index(): Response
    {
        $roles = Role::query()
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'is_system' => $role->is_system,
                'users_count' => (int) $role->users_count,
            ])
            ->values();

        return Inertia::render('roles/index', [
            'roles' => $roles,
        ]);
    }

    /**
     * Show the form for creating a staff role.
     */
    public function create(): Response
    {
        return Inertia::render('roles/edit', [
            'role' => null,
            'readOnly' => false,
            'groups' => $this->permissionGroups(),
        ]);
    }

    /**
     * Store a newly created staff role.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $slug = $this->slugFromName($validated['name']);

        $role = Role::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        $this->syncPermissions($role, $validated['permissions'] ?? []);
        Role::forgetCaches($role->slug);

        return redirect()->route('roles.edit', $role)
            ->with('success', 'Role created successfully.');
    }

    /**
     * Show the form for editing a staff role.
     */
    public function edit(Role $role): Response
    {
        return Inertia::render('roles/edit', [
            'role' => $this->rolePayload($role),
            'readOnly' => $role->is_system,
            'groups' => $this->permissionGroups(),
        ]);
    }

    /**
     * Update the role name, description, and permissions. The slug never changes.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->is_system) {
            abort(403);
        }

        $validated = $request->validated();

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $this->syncPermissions($role, $validated['permissions'] ?? []);
        Role::forgetCaches($role->slug);

        return back()->with('success', 'Role updated successfully.');
    }

    /**
     * Delete a role that is not a system role and has no users.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            abort(403);
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'This role is still assigned to users.');
        }

        $slug = $role->slug;
        $role->delete();
        Role::forgetCaches($slug);

        return redirect()->route('roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * @param  list<string>  $keys
     */
    private function syncPermissions(Role $role, array $keys): void
    {
        $expanded = [];

        foreach ($keys as $key) {
            $expanded[] = $key;
            $viewKey = PermissionCatalog::viewKeyFor($key);

            if ($viewKey !== null) {
                $expanded[] = $viewKey;
            }
        }

        $ids = Permission::query()
            ->whereIn('key', array_values(array_unique($expanded)))
            ->pluck('id')
            ->all();

        $role->permissions()->sync($ids);
    }

    private function slugFromName(string $name): string
    {
        $slug = Str::slug($name, '_');

        if (
            $slug === ''
            || $slug === 'super_admin'
            || in_array($slug, PermissionCatalog::RESERVED_SLUGS, true)
            || Role::query()->where('slug', $slug)->exists()
        ) {
            throw ValidationException::withMessages([
                'name' => 'This name is reserved or already used.',
            ]);
        }

        return $slug;
    }

    /**
     * @return list<array{group: string, permissions: list<array{key: string, group: string, label: string, kind: string, sort: int}>}>
     */
    private function permissionGroups(): array
    {
        $grouped = [];

        foreach (PermissionCatalog::definitions() as $definition) {
            $grouped[$definition['group']][] = $definition;
        }

        $groups = [];

        foreach ($grouped as $group => $permissions) {
            $groups[] = [
                'group' => $group,
                'permissions' => $permissions,
            ];
        }

        return $groups;
    }

    /**
     * @return array{id: int, name: string, slug: string, description: string|null, is_system: bool, permissions: list<string>}
     */
    private function rolePayload(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'description' => $role->description,
            'is_system' => $role->is_system,
            'permissions' => $role->permissions()->orderBy('permissions.sort')->pluck('key')->values()->all(),
        ];
    }
}
