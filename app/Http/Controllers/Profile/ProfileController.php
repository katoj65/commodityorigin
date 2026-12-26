<?php

namespace App\Http\Controllers\Profile;

use App\Helpers\ImageUploadHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessMemberResource;
use App\Http\Resources\BusinessProfileResource;
use App\Models\RoleMetadata;
use App\Services\BusinessMemberService;
use App\Services\BusinessProfileService;
use App\Services\CurrencyService;
use App\Services\ProfileService;
use App\Services\UserSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profiles,
        private readonly BusinessProfileService $businessProfiles,
        private readonly BusinessMemberService $businessMembers,
        private readonly CurrencyService $currencies,
        private readonly UserSessionService $sessions,
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage — the user's personal
     * extended profile. Trading activity is saved separately from the
     * personal/business profile type and system role.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->tradingRole() || $user->hasRole('admin'), 403, 'Select how you will trade before creating your profile.');

        $validated = $request->validate([
            'profile_type' => ['required', 'in:personal,business'],
            'business_profile' => ['nullable', 'array'],
            'business_profile.business_name' => ['required_if:profile_type,business', 'nullable', 'string', 'max:255'],
            'business_profile.business_type' => ['required_if:profile_type,business', 'nullable', 'string', Rule::in($this->businessProfiles->businessTypeOptions()->all())],
            'business_profile.contact_email' => ['nullable', 'email', 'max:255'],
            'business_profile.contact_phone' => ['nullable', 'string', 'max:255'],
            'business_profile.address_line_1' => ['required_if:profile_type,business', 'nullable', 'string', 'max:255'],
            'business_profile.address_line_2' => ['nullable', 'string', 'max:255'],
            'business_profile.city' => ['required_if:profile_type,business', 'nullable', 'string', 'max:255'],
            'business_profile.state' => ['required_if:profile_type,business', 'nullable', 'string', 'max:255'],
            'business_profile.country' => ['required_if:profile_type,business', 'nullable', 'string', 'max:255'],
            'business_profile.postal_code' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['required_if:profile_type,personal', 'nullable', 'date', 'before_or_equal:today'],
            'gender' => ['required_if:profile_type,personal', 'nullable', 'in:male,female,prefer_not_to_say'],
            'address_line_1' => ['required_if:profile_type,personal', 'nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required_if:profile_type,personal', 'nullable', 'string', 'max:255'],
            'state' => ['required_if:profile_type,personal', 'nullable', 'string', 'max:255'],
            'country' => ['required_if:profile_type,personal', 'nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ImageUploadHelper::rules(),
            'trading_preferences' => ['nullable', 'array'],
            'trading_preferences.buyer' => ['nullable', 'array'],
            'trading_preferences.buyer.sourcing_interests' => ['nullable', 'array'],
            'trading_preferences.buyer.sourcing_interests.*' => ['string', 'max:120'],
            'trading_preferences.buyer.preferred_origins' => ['nullable', 'array'],
            'trading_preferences.buyer.preferred_origins.*' => ['string', 'max:120'],
            'trading_preferences.buyer.coffee_types' => ['nullable', 'array'],
            'trading_preferences.buyer.coffee_types.*' => ['string', 'max:120'],
            'trading_preferences.buyer.grades' => ['nullable', 'array'],
            'trading_preferences.buyer.grades.*' => ['string', 'max:120'],
            'trading_preferences.buyer.typical_quantity' => ['nullable', 'string', 'max:120'],
            'trading_preferences.buyer.destination_markets' => ['nullable', 'array'],
            'trading_preferences.buyer.destination_markets.*' => ['string', 'max:120'],
            'trading_preferences.seller' => ['nullable', 'array'],
            'trading_preferences.seller.coffee_origins' => ['nullable', 'array'],
            'trading_preferences.seller.coffee_origins.*' => ['string', 'max:120'],
            'trading_preferences.seller.varieties' => ['nullable', 'array'],
            'trading_preferences.seller.varieties.*' => ['string', 'max:120'],
            'trading_preferences.seller.available_grades' => ['nullable', 'array'],
            'trading_preferences.seller.available_grades.*' => ['string', 'max:120'],
            'trading_preferences.seller.supply_capacity' => ['nullable', 'string', 'max:120'],
            'trading_preferences.seller.processing_methods' => ['nullable', 'array'],
            'trading_preferences.seller.processing_methods.*' => ['string', 'max:120'],
            'trading_preferences.seller.export_destinations' => ['nullable', 'array'],
            'trading_preferences.seller.export_destinations.*' => ['string', 'max:120'],
        ]);

        if (! $user->canBuyCoffee()) {
            unset($validated['trading_preferences']['buyer']);
        }
        if (! $user->canSellCoffee()) {
            unset($validated['trading_preferences']['seller']);
        }

        $profileType = $validated['profile_type'];
        unset($validated['profile_type']);
        $businessData = $validated['business_profile'] ?? [];
        unset($validated['business_profile']);

        if ($profileType === 'business') {
            foreach (['address_line_1', 'address_line_2', 'city', 'state', 'country', 'postal_code'] as $field) {
                $validated[$field] = $businessData[$field] ?? null;
            }
        }

        $validated['trading_preferences'] = $validated['trading_preferences'] ?? [];

        $photoPath = ImageUploadHelper::store($request->file('photo'), 'profile-photos');
        unset($validated['photo']);

        if ($photoPath) {
            $validated['profile_photo'] = $photoPath;
        }

        DB::transaction(function () use ($user, $validated, $profileType, $businessData): void {
            $this->profiles->save($user, $validated);

            if ($profileType === 'business') {
                $this->businessProfiles->save($user, [
                    ...$businessData,
                ]);
            }

            $this->profiles->setAccountType($user, $profileType);
        });

        return redirect()->route('dashboard')->with('success', 'Profile saved successfully.');
    }

    /**
     * Update the authenticated user's selected role.
     */
    public function updateRole(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => [
                'required',
                'string',
                Rule::in(['buyer', 'seller', 'buyer_seller']),
                Rule::exists('roles_metadata', 'slug')->where(fn ($query) => $query->where('is_active', true)),
            ],
        ]);

        $this->profiles->selectTradingRole($request->user(), $request->string('role')->toString());

        return back()->with('success', 'Trading activity saved.');
    }

    /**
     * Update the authenticated user's preferred settlement currency.
     */
    public function updateCurrency(Request $request): RedirectResponse
    {
        $request->validate([
            'currency_code' => [
                'required',
                'string',
                Rule::exists('currencies', 'code')->where(fn ($query) => $query->where('is_active', true)),
            ],
        ]);

        $this->currencies->setUserCurrency($request->user(), $request->string('currency_code')->toString());

        return back()->with('success', 'Currency updated successfully.');
    }

    /**
     * Display the authenticated user's profile page. Which Vue component
     * renders is decided here, by role, rather than in the frontend — a
     * business account sees its business profile, everyone else sees the
     * personal one.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();
        $sessions = $this->sessions->forUser($request);
        $tradingRoles = RoleMetadata::query()
            ->whereIn('slug', ['buyer', 'seller', 'buyer_seller'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'description']);

        if ($user->profile_type === 'business' || $user->role === 'business') {
            $businessProfile = $this->businessProfiles->forUser($user->id);

            return Inertia::render('Profile/BusinessProfile', [
                'sessions' => $sessions,
                'tradingRole' => $user->tradingRole(),
                'tradingRoles' => $tradingRoles,
                'businessProfile' => $businessProfile ? BusinessProfileResource::make($businessProfile)->resolve() : null,
                'businessTypeOptions' => $this->businessProfiles->businessTypeOptions(),
                'businessMembers' => $businessProfile
                    ? BusinessMemberResource::collection($this->businessMembers->forBusiness($businessProfile->id))->resolve()
                    : [],
            ]);
        }

        return Inertia::render('Profile/PersonalProfile', [
            'sessions' => $sessions,
            'tradingRole' => $user->tradingRole(),
            'tradingRoles' => $tradingRoles,
        ]);
    }

    /**
     * Update the authenticated user's extended profile details. Unlike
     * store() (used during onboarding), this does not touch profile_type /
     * users.role — editing your bio or address shouldn't change your
     * account role.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', 'in:male,female,prefer_not_to_say'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ImageUploadHelper::rules(),
        ]);

        $request->user()->update([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
        ]);
        unset($validated['first_name'], $validated['last_name']);

        $photoPath = ImageUploadHelper::store($request->file('photo'), 'profile-photos');
        unset($validated['photo']);

        if ($photoPath) {
            $validated['profile_photo'] = $photoPath;
        }

        $this->profiles->save($request->user(), $validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update the authenticated user's business profile details.
     */
    public function updateBusiness(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['required', 'string', Rule::in($this->businessProfiles->businessTypeOptions())],
            'industry' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:255'],
            'employee_count' => ['nullable', 'integer', 'min:0'],
            'year_established' => ['nullable', 'integer', 'min:1800', 'max:'.date('Y')],
            'description' => ['nullable', 'string', 'max:2000'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:255'],
            'logo' => ImageUploadHelper::rules(),
        ]);

        $logoPath = ImageUploadHelper::store($request->file('logo'), 'business-logos');
        unset($validated['logo']);

        if ($logoPath) {
            $validated['logo'] = $logoPath;
        }

        $this->businessProfiles->save($request->user(), $validated);

        return back()->with('success', 'Business profile updated successfully.');
    }

    /**
     * Delete the authenticated user's business profile (and, by cascade,
     * its registered members). The user keeps their account and role —
     * they land back on an empty business profile page afterward.
     */
    public function destroyBusiness(Request $request): RedirectResponse
    {
        $businessProfile = $this->businessProfiles->forUser($request->user()->id);

        abort_unless($businessProfile, 404);

        $businessProfile->delete();

        return redirect()->route('profile.show')->with('success', 'Business profile deleted successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
