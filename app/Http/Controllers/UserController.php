<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    /**
     * Product identities plus the built-in admin slugs shown on list pages.
     */
    private const ROLES = ['customer', 'vendor', 'admin', 'super_admin', 'influencer', 'field_agent', 'employee'];

    /**
     * Fixed product identities. Staff slugs live in the roles table.
     *
     * @var list<string>
     */
    private const PRODUCT_ROLES = ['customer', 'vendor', 'influencer', 'field_agent', 'employee'];

    /**
     * Apply shared filtering and sorting to a user query.
     *
     * @return array{role_filter: string|null, sort_by: string, sort_order: string}
     */
    private function applyFiltersAndSorting(Request $request, Builder $query): array
    {
        $roleFilter = $request->input('role');
        if ($roleFilter) {
            if ($roleFilter === 'staff') {
                $query->whereIn('role', User::staffSlugs());
            } else {
                $roles = array_intersect(explode(',', $roleFilter), $this->filterableRoleSlugs());
                if (! empty($roles)) {
                    $query->whereIn('role', $roles);
                }
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');

        $allowedSorts = ['name', 'email', 'phone', 'role', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->latest();
        }

        return [
            'role_filter' => $roleFilter,
            'sort_by' => $sortBy,
            'sort_order' => $sortOrder,
        ];
    }

    /**
     * Display a listing of users, optionally filtered by role.
     */
    public function index(Request $request)
    {
        $query = User::query()
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_team_field_agent', 'email_verified_at', 'created_at']);

        $filters = $this->applyFiltersAndSorting($request, $query);
        $activeRole = $filters['role_filter'];

        $users = $query->paginate(15)->withQueryString()
            ->through(function (User $user) use ($activeRole) {
                $data = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'created_at' => $user->created_at?->toIso8601String(),
                ];

                $data['is_team_field_agent'] = (bool) $user->is_team_field_agent;

                if ($activeRole === 'field_agent') {
                    $totalVisits = $user->vendorVisitsAsAgent()->whereIn('status', ['submitted'])->count();

                    $data['visits_completed_count'] = $totalVisits;
                    $data['pass_rate'] = null; // pass rate is deprecated
                }

                return $data;
            });

        return Inertia::render('users/index', [
            'users' => $users,
            'roles' => self::ROLES,
            'canDelete' => Auth::user()->isAdmin(),
            'activeRole' => $filters['role_filter'],
            'filters' => [
                'search' => $request->input('search'),
                'role' => $filters['role_filter'],
                'sort_by' => $filters['sort_by'],
                'sort_order' => $filters['sort_order'],
            ],
        ]);
    }

    /**
     * Export users list as a PDF file.
     */
    public function exportPdf(Request $request): Response
    {
        $query = User::query()
            ->select(['id', 'name', 'email', 'phone', 'role', 'created_at']);

        $filters = $this->applyFiltersAndSorting($request, $query);

        $users = $query->get();

        // Role breakdown stats
        $roleBreakdown = $users->groupBy('role')->map->count();

        $pdf = Pdf::loadView('exports.users-pdf', [
            'users' => $users,
            'totalUsers' => $users->count(),
            'roleBreakdown' => $roleBreakdown,
            'roleFilter' => $filters['role_filter'],
            'searchFilter' => $request->input('search'),
            'generatedAt' => now()->format('F j, Y \a\t g:i A'),
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('users-report.pdf');
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        $user->load(['interests', 'personalityTraits', 'shops', 'products', 'services', 'latestVendorApplication', 'musicGenres', 'addresses']);
        $user->loadCount(['orders', 'reviews', 'wishlists']);

        $totalSpent = $user->orders()->sum('total');
        $avgRating = $user->reviews()->avg('rating');

        $recentOrders = $user->orders()
            ->latest()
            ->take(5)
            ->get(['id', 'order_number', 'status', 'total', 'currency', 'created_at']);

        $recentReviews = $user->reviews()
            ->latest()
            ->take(3)
            ->get(['id', 'rating', 'comment', 'created_at']);

        $vendorApplication = null;
        if ($user->latestVendorApplication) {
            $app = $user->latestVendorApplication;
            $vendorApplication = [
                'id' => $app->id,
                'status' => $app->status,
                'current_step' => $app->current_step,
                'completed_step' => $app->completed_step,
                'is_registered_vendor' => $app->isRegisteredVendor(),

                // Step 1: Ghana Card
                'ghana_card_front' => $app->ghana_card_front
                    ? Storage::url($app->ghana_card_front)
                    : null,
                'ghana_card_back' => $app->ghana_card_back
                    ? Storage::url($app->ghana_card_back)
                    : null,

                // Step 2: Business Registration Flags
                'has_business_certificate' => $app->has_business_certificate,
                'has_tin' => $app->has_tin,

                // Step 3A: Registered Vendor Documents
                'business_certificate_document' => $app->business_certificate_document
                    ? Storage::url($app->business_certificate_document)
                    : null,
                'tin_document' => $app->tin_document
                    ? Storage::url($app->tin_document)
                    : null,

                // Step 3B: Unregistered Vendor Documents
                'selfie_image' => $app->selfie_image
                    ? Storage::url($app->selfie_image)
                    : null,
                'proof_of_business' => $app->proof_of_business
                    ? Storage::url($app->proof_of_business)
                    : null,
                'mobile_money_number' => $app->mobile_money_number,
                'mobile_money_provider' => $app->mobile_money_provider,

                // Social Media
                'facebook_handle' => $app->facebook_handle,
                'instagram_handle' => $app->instagram_handle,
                'twitter_handle' => $app->twitter_handle,

                // Review Details
                'submitted_at' => $app->submitted_at,
                'reviewed_at' => $app->reviewed_at,
                'rejection_reason' => $app->rejection_reason,
            ];
        }

        return Inertia::render('users/show', [
            'user' => [
                ...$user->only(['id', 'name', 'email', 'phone', 'role', 'bio', 'date_of_birth', 'gender', 'favorite_color', 'favorite_music_genre', 'email_verified_at', 'phone_verified_at', 'is_popular', 'created_at', 'updated_at']),
                'avatar' => storage_url($user->avatar),
                'provider' => $user->provider,
                'orders_count' => $user->orders_count,
                'reviews_count' => $user->reviews_count,
                'wishlists_count' => $user->wishlists_count,
                'total_spent' => (float) $totalSpent,
                'avg_rating' => $avgRating ? round((float) $avgRating, 1) : null,
                'recent_orders' => $recentOrders,
                'recent_reviews' => $recentReviews,
                'addresses' => $user->addresses->map(fn ($a) => [
                    'id' => $a->id,
                    'label' => $a->label,
                    'name' => $a->name,
                    'address_line_1' => $a->address_line_1,
                    'city' => $a->city,
                    'state' => $a->state,
                    'postal_code' => $a->postal_code,
                    'country' => $a->country,
                    'is_default' => $a->is_default,
                ]),
                'music_genres' => $user->musicGenres->map(fn ($g) => ['id' => $g->id, 'name' => $g->name]),
                'interests' => $user->interests->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'icon' => $i->icon]),
                'personality_traits' => $user->personalityTraits->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'icon' => $t->icon]),
                'shops' => $user->shops->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'location' => $s->location,
                    'is_active' => $s->is_active,
                    'products_count' => $s->products()->count(),
                    'services_count' => $s->services()->count(),
                ]),
                'products_count' => $user->products()->count(),
                'services_count' => $user->services()->count(),
                'vendor_application' => $vendorApplication,
            ],
            'roles' => self::ROLES,
            'canDelete' => Auth::user()->isAdmin(),
        ]);
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user)
    {
        $currentUser = Auth::user();

        // Only super_admin can edit super_admin users
        if ($user->isSuperAdmin() && ! $currentUser->isSuperAdmin()) {
            return back()->with('error', 'You do not have permission to edit super admin users.');
        }

        return Inertia::render('users/edit', [
            'user' => [
                ...$user->only(['id', 'name', 'email', 'phone', 'role', 'bio', 'date_of_birth', 'gender', 'is_popular']),
                'avatar' => storage_url($user->avatar),
            ],
            'roles' => $this->rolesForEdit($currentUser, $user),
            'canEditRole' => $currentUser->isSuperAdmin() || ! $user->isAdmin(),
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $currentUser = Auth::user();

        // Only super_admin can edit super_admin users
        if ($user->isSuperAdmin() && ! $currentUser->isSuperAdmin()) {
            return back()->with('error', 'You do not have permission to edit super admin users.');
        }

        $allowedRoles = $this->rolesAssignableBy($currentUser, $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'role' => ['required', 'in:'.implode(',', $allowedRoles)],
            'bio' => ['nullable', 'string', 'max:500'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'is_popular' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'r2');
            $validated['avatar'] = $avatarPath;
        }

        if ($user->isSuperAdmin() && $validated['role'] !== 'super_admin' && User::query()->where('role', 'super_admin')->count() < 2) {
            return back()->with('error', 'You cannot remove the last super admin.');
        }

        // Prevent demoting yourself from super_admin
        if ($user->id === $currentUser->id && $user->isSuperAdmin() && $validated['role'] !== 'super_admin') {
            return back()->with('error', 'You cannot demote yourself from super admin.');
        }

        $oldRole = $user->role;

        $user->update($validated);

        if (array_key_exists('role', $validated) && $oldRole !== $user->role) {
            app(AuditService::class)->record(
                'user.role_changed',
                $user,
                $request->user(),
                extra: ['old_role' => $oldRole, 'new_role' => $user->role],
                retentionClass: 'critical'
            );
        }

        return redirect()->route('users.show', $user)->with('success', 'User updated successfully.');
    }

    /**
     * Toggle a field agent between team and individual modes.
     */
    public function switchFieldAgentType(Request $request, User $user): RedirectResponse
    {
        if (! $user->isFieldAgent()) {
            return back()->with('error', 'Only field agents can have their team status switched.');
        }

        $previous = (bool) $user->is_team_field_agent;
        $user->update(['is_team_field_agent' => ! $previous]);

        app(AuditService::class)->record(
            'field_agent.type_switched',
            $user,
            $request->user(),
            extra: [
                'old_type' => $previous ? 'team' : 'individual',
                'new_type' => $previous ? 'individual' : 'team',
            ],
            retentionClass: 'critical'
        );

        $label = $previous ? 'individual' : 'team';

        return back()->with('success', "Field agent switched to {$label}.");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user)
    {
        if (! Auth::user()->isSuperAdmin()) {
            return back()->with('error', 'Only super admins can delete users.');
        }

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }

    /**
     * Product roles plus every staff slug. "staff" is a filter token, not a slug.
     *
     * @return list<string>
     */
    private function filterableRoleSlugs(): array
    {
        return array_values(array_unique(array_merge(
            self::PRODUCT_ROLES,
            User::staffSlugs(),
        )));
    }

    /**
     * @return list<string>
     */
    private function rolesAssignableBy(User $actor, User $target): array
    {
        if ($actor->isSuperAdmin()) {
            return $this->filterableRoleSlugs();
        }

        if ($target->hasStaffRole() || $target->isAdmin()) {
            return [$target->role];
        }

        return ['customer', 'vendor'];
    }

    /**
     * Options shown on the edit form. Matches the set update() will accept.
     *
     * @return list<string>
     */
    private function rolesForEdit(User $actor, User $target): array
    {
        return $this->rolesAssignableBy($actor, $target);
    }
}
