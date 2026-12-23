<?php

namespace App\Http\Controllers\Cooperative;

use App\Http\Controllers\Controller;
use App\Http\Resources\CooperativeResource;
use App\Models\Cooperative;
use App\Models\CooperativeMember;
use App\Models\FarmCertification;
use App\Models\FarmCollection;
use App\Models\Farmer;
use App\Models\Lot;
use App\Http\Resources\CooperativeMemberResource;
use App\Services\CooperativeMemberService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CooperativeController extends Controller
{
    public function __construct(private readonly CooperativeMemberService $members)
    {
    }

    /**
     * Display the cooperative directory.
     */
    public function index(): Response
    {
        $cooperatives = Cooperative::query()
            ->withCount('members')
            ->latest()
            ->get();

        return Inertia::render('Cooperative/CooperativesPage', [
            'cooperatives' => CooperativeResource::collection($cooperatives)->resolve(),
        ]);
    }

    /**
     * Show the cooperative registration form.
     */
    public function create(): Response
    {
        return Inertia::render('Cooperative/Create');
    }

    /**
     * Display the cooperative profile page.
     */
    public function show(Cooperative $cooperative): Response
    {
        $cooperative->loadCount('members');
        $members = $cooperative->members()
            ->with(['farmer' => fn ($query) => $query->withCount('farms')])
            ->latest()
            ->get();
        $linkedFarmerIds = $members->pluck('farmer_id')->filter()->unique()->values();
        $collectionVolumes = FarmCollection::query()
            ->whereHas('farm', fn ($query) => $query->whereIn('farmer_id', $linkedFarmerIds))
            ->selectRaw("COALESCE(NULLIF(unit, ''), 'kg') as unit, COUNT(*) as records_count, SUM(quantity) as total_quantity")
            ->groupBy('unit')
            ->orderBy('unit')
            ->get()
            ->map(fn (FarmCollection $collection) => [
                'unit' => (string) $collection->unit,
                'records_count' => (int) $collection->records_count,
                'total_quantity' => (float) $collection->total_quantity,
            ]);
        $certificationQuery = FarmCertification::query()
            ->whereHas('farm', fn ($query) => $query->whereIn('farmer_id', $linkedFarmerIds));
        $certificationStatusCounts = (clone $certificationQuery)
            ->selectRaw("CASE WHEN status = 'active' AND expiry_date < ? THEN 'expired' ELSE status END as effective_status, COUNT(*) as records_count", [today()->toDateString()])
            ->groupBy('effective_status')
            ->pluck('records_count', 'effective_status');
        $recentCertifications = (clone $certificationQuery)
            ->with(['metadata:id,name', 'farm:id,name,farmer_id'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        $cooperativeLotsQuery = Lot::query()
            ->whereHas('lotBatchFarmCollections.farmCollection.farm', fn ($query) => $query->whereIn('farmer_id', $linkedFarmerIds));
        $recentLots = (clone $cooperativeLotsQuery)
            ->with('lotBatchFarmCollections.batch:id,batch_number')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        $memberTypes = $members->countBy('member_type');

        return Inertia::render('Cooperative/CooperativeProfile', [
            'cooperative' => CooperativeResource::make($cooperative)->resolve(),
            'members' => CooperativeMemberResource::collection($members)->resolve(),
            'profileStats' => [
                'members_count' => (int) $cooperative->members_count,
                'member_types' => [
                    'farmer' => (int) $memberTypes->get('farmer', 0),
                    'trader' => (int) $memberTypes->get('trader', 0),
                    'other' => (int) $memberTypes->get('other', 0),
                ],
                'farms_count' => (int) $members->sum(fn (CooperativeMember $member) => (int) ($member->farmer?->farms_count ?? 0)),
                'collections_count' => (int) $collectionVolumes->sum('records_count'),
                'collection_volumes' => $collectionVolumes->values()->all(),
            ],
            'certificationSummary' => [
                'total' => (int) $certificationStatusCounts->sum(),
                'active' => (int) $certificationStatusCounts->get('active', 0),
                'pending' => (int) $certificationStatusCounts->get('pending', 0),
                'attention' => (int) ($certificationStatusCounts->get('expired', 0)
                    + $certificationStatusCounts->get('suspended', 0)
                    + $certificationStatusCounts->get('revoked', 0)),
                'recent' => $recentCertifications->map(fn (FarmCertification $certification) => [
                    'id' => $certification->id,
                    'name' => $certification->certification_name ?: $certification->metadata?->name ?: 'Certification',
                    'farm_name' => $certification->farm?->name,
                    'status' => $certification->effectiveStatus(),
                    'expiry_date' => optional($certification->expiry_date)?->toDateString(),
                ])->values()->all(),
            ],
            'inventorySummary' => [
                'lots_count' => (int) (clone $cooperativeLotsQuery)->count(),
                'total_weight_kg' => (float) ((clone $cooperativeLotsQuery)->sum('net_weight_kg') ?? 0),
                'recent_lots' => $recentLots->map(fn (Lot $lot) => [
                    'id' => $lot->id,
                    'lot_number' => $lot->lot_number ?: $lot->lot_name ?: 'Lot '.$lot->id,
                    'coffee' => trim(collect([$lot->variety, $lot->grade])->filter()->implode(' · ')) ?: 'Coffee specifications not recorded',
                    'origin' => collect([$lot->origin, $lot->region])->filter()->implode(', ') ?: null,
                    'process' => $lot->process,
                    'weight_kg' => $lot->net_weight_kg !== null ? (float) $lot->net_weight_kg : null,
                    'quality_score' => $lot->quality_score !== null ? (float) $lot->quality_score : null,
                    'status' => $lot->status,
                    'batch_numbers' => $lot->lotBatchFarmCollections
                        ->pluck('batch.batch_number')
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                ])->values()->all(),
            ],
            'canManageMembers' => Gate::allows('create', Farmer::class),
        ]);
    }

    /** Display the full profile for a cooperative member. */
    public function showMember(Cooperative $cooperative, CooperativeMember $member): Response
    {
        abort_unless((int) $member->cooperative_id === (int) $cooperative->id, 404);

        $member->load([
            'cooperative',
            'farmer' => fn ($query) => $query->withCount('farms')->with([
                'farms' => fn ($farms) => $farms->with(['collections' => fn ($collections) => $collections
                    ->orderByDesc('collection_date')
                    ->orderByDesc('id')]),
            ]),
        ]);

        $farms = $member->farmer?->farms ?? collect();

        return Inertia::render('Cooperative/MemberProfile', [
            'cooperative' => CooperativeResource::make($cooperative)->resolve(),
            'member' => CooperativeMemberResource::make($member)->resolve(),
            'canManageMembers' => Gate::allows('create', Farmer::class),
            'canRecordCollections' => $farms->contains(fn ($farm) => Gate::allows('create', [FarmCollection::class, $farm])),
        ]);
    }

    /** Update the cooperative's own member record. */
    public function updateMember(Request $request, Cooperative $cooperative, CooperativeMember $member): RedirectResponse
    {
        Gate::authorize('create', Farmer::class);
        abort_unless((int) $member->cooperative_id === (int) $cooperative->id, 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'district' => ['nullable', 'string', 'max:255'],
            'county' => ['nullable', 'string', 'max:255'],
            'subcounty' => ['nullable', 'string', 'max:255'],
            'parish' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'membership_category' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $member->update($validated);

        return back()->with('success', 'Cooperative member details updated.');
    }

    /** Register a Cooperative Farmer, Trader, or Other member. */
    public function storeMember(Request $request, Cooperative $cooperative): RedirectResponse
    {
        Gate::authorize('create', Farmer::class);

        $validated = $request->validate([
            'member_type' => ['required', Rule::in(CooperativeMember::TYPES)],
            'business_name' => ['nullable', 'string', 'max:255'],
            'business_registration_number' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50', 'required_if:member_type,farmer'],
            'tel' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['required', 'string', 'in:male,female,other'],
            'district' => ['required', 'string', 'max:255'],
            'subcounty' => ['nullable', 'string', 'max:255'],
            'parish' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'membership_category' => ['required', 'string', 'max:100'],
            'membership_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $farmer = null;
        if ($validated['member_type'] === 'farmer') {
            $nationalId = $this->normalizeIdentity($validated['national_id']);
            $farmer = Farmer::query()
                ->whereRaw("LOWER(REPLACE(REPLACE(TRIM(national_id), ' ', ''), '-', '')) = ?", [$nationalId])
                ->first();
        }

        $this->members->create($cooperative, [
            'member_type' => $validated['member_type'],
            'farmer_id' => $validated['member_type'] === 'farmer' ? $farmer?->id : null,
            'business_name' => $validated['member_type'] === 'trader' ? ($validated['business_name'] ?? null) : null,
            'business_registration_number' => $validated['member_type'] === 'trader' ? ($validated['business_registration_number'] ?? null) : null,
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'],
            'national_id' => $validated['national_id'] ?? null,
            'telephone' => $validated['tel'],
            'email' => $validated['email'] ?? null,
            'country' => 'Uganda',
            'district' => $validated['district'],
            'subcounty' => $validated['subcounty'] ?? null,
            'parish' => $validated['parish'] ?? null,
            'village' => $validated['village'] ?? null,
            'address' => $validated['address'] ?? null,
            'membership_category' => $validated['membership_category'],
            'notes' => $validated['membership_notes'] ?? null,
        ], $request->user());

        return redirect()->route('cooperative.show', $cooperative)
            ->with('success', 'Cooperative member added successfully.');
    }

    /** Backwards-compatible endpoint for linking an existing platform farmer. */
    public function attachMember(Request $request, Cooperative $cooperative, Farmer $farmer): RedirectResponse
    {
        Gate::authorize('update', $farmer);

        $validated = $request->validate([
            'membership_category' => ['required', 'string', 'max:100'],
            'membership_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->members->create($cooperative, [
            'farmer_id' => $farmer->id,
            'member_type' => 'farmer',
            'first_name' => $farmer->first_name,
            'middle_name' => $farmer->middle_name,
            'last_name' => $farmer->last_name,
            'gender' => $farmer->gender,
            'national_id' => $farmer->national_id,
            'telephone' => $farmer->tel,
            'email' => $farmer->email,
            'country' => $farmer->country,
            'region' => $farmer->region,
            'district' => $farmer->district,
            'county' => $farmer->county,
            'subcounty' => $farmer->subcounty,
            'parish' => $farmer->parish,
            'village' => $farmer->village,
            'membership_category' => $validated['membership_category'],
            'notes' => $validated['membership_notes'] ?? null,
        ], $request->user());

        return redirect()->route('cooperative.show', $cooperative)
            ->with('success', 'Existing farmer added to the cooperative.');
    }

    /**
     * Store a newly created cooperative.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['required', 'string', 'max:100', 'unique:cooperatives,registration_number'],
            'contact_person' => ['required', 'string', 'max:255'],
            'telephone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'sub_county' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $cooperative = DB::transaction(function () use ($validated): Cooperative {
            $cooperative = Cooperative::query()->create([
                ...$validated,
                'code' => null,
                'status' => $validated['status'] ?? 'active',
            ]);

            $code = sprintf('COOP-UG-%06d', $cooperative->id);
            if (Cooperative::query()->where('code', $code)->exists()) {
                $code = sprintf('COOP-UG-%06d-%s', $cooperative->id, Str::upper(Str::random(6)));
            }

            $cooperative->forceFill(['code' => $code])->save();

            return $cooperative;
        });

        return redirect()
            ->route('cooperative.show', $cooperative)
            ->with('success', 'Cooperative registered successfully.');
    }

    /** Update cooperative profile information. */
    public function update(Request $request, Cooperative $cooperative): RedirectResponse
    {
        Gate::authorize('create', Farmer::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100', Rule::unique('cooperatives', 'registration_number')->ignore($cooperative->id)],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'sub_county' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $cooperative->update($validated);

        return redirect()->route('cooperative.show', $cooperative)
            ->with('success', 'Cooperative profile updated successfully.');
    }

    private function normalizeIdentity(?string $value): string
    {
        return mb_strtolower(preg_replace('/[^a-z0-9]/i', '', trim((string) $value)) ?? '');
    }
}
