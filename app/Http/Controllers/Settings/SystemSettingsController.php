<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Country;
use App\Models\PriceIndex;
use App\Models\RoleMetadata;
use App\Services\SystemPresetService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingsController extends Controller
{
    public function __construct(private readonly SystemPresetService $presets)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Settings/SystemSettings', [
            'catalogs' => $this->presets->catalogs(),
            'currencies' => Currency::query()->orderBy('sort_order')->orderBy('code')->get(['id', 'code', 'name', 'symbol', 'is_active']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2', 'iso3', 'phone_code', 'region', 'subregion', 'currency_code', 'currency_name', 'is_coffee_producer', 'coffee_production_bags']),
            'priceIndexes' => PriceIndex::query()->orderBy('item')->get(['id', 'item', 'current_price', 'percentage_fluctuation', 'status']),
            'applicationDefaults' => [
                'name' => config('app.name'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
            ],
        ]);
    }

    public function storePreset(Request $request, string $group, string $item): RedirectResponse
    {
        $model = $this->presets->modelFor($group, $item);
        $validated = $this->validatePreset($request, $model);
        $fillable = (new $model())->getFillable();
        $attributes = array_intersect_key($validated, array_flip($fillable));

        DB::transaction(function () use ($model, $attributes, $fillable): void {
            if (in_array('is_active', $fillable, true) && ! array_key_exists('is_active', $attributes)) {
                $attributes['is_active'] = true;
            }

            if (in_array('sort_order', $fillable, true) && ! array_key_exists('sort_order', $attributes)) {
                $attributes['sort_order'] = ((int) $model::query()->max('sort_order')) + 1;
            }

            $model::query()->create($attributes);
        });

        return back()->with('success', 'Preset added successfully.');
    }

    public function updatePreset(Request $request, string $group, string $item, int $record): RedirectResponse
    {
        $model = $this->presets->modelFor($group, $item);
        $preset = $model::query()->findOrFail($record);
        $validated = $this->validatePreset($request, $model, $preset);
        $attributes = array_intersect_key($validated, array_flip($preset->getFillable()));

        DB::transaction(fn () => $preset->update($attributes));

        return back()->with('success', 'Preset updated successfully.');
    }

    /**
     * Deactivation preserves references in historic lots and transactions.
     */
    public function deactivatePreset(string $group, string $item, int $record): RedirectResponse
    {
        $model = $this->presets->modelFor($group, $item);
        /** @var Model $preset */
        $preset = $model::query()->findOrFail($record);

        abort_unless(in_array('is_active', $preset->getFillable(), true), 422);
        abort_if($model === RoleMetadata::class && $preset->slug === 'admin', 422, 'The administrator role cannot be deactivated here.');
        $preset->forceFill(['is_active' => false])->save();

        return back()->with('success', 'Preset deactivated. Existing records remain unchanged.');
    }

    private function validatePreset(Request $request, string $model, ?Model $preset = null): array
    {
        $instance = new $model();
        $fillable = $instance->getFillable();
        if (in_array('slug', $fillable, true) && ! $preset) {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }
        $rules = [
            'name' => ['required', 'string', 'max:255', Rule::unique($instance->getTable(), 'name')->ignore($preset?->getKey())],
        ];

        if (in_array('slug', $fillable, true) && ! $preset) {
            $rules['slug'] = [
                'required',
                'string',
                'max:255',
                Rule::unique($instance->getTable(), 'slug')->ignore($preset?->getKey()),
            ];
        }
        if (in_array('description', $fillable, true)) {
            $rules['description'] = ['nullable', 'string', 'max:2000'];
        }
        if (in_array('sort_order', $fillable, true)) {
            $rules['sort_order'] = ['nullable', 'integer', 'min:0', 'max:65535'];
        }
        if (in_array('is_active', $fillable, true)) {
            $rules['is_active'] = ['sometimes', 'boolean'];
        }
        if (in_array('category', $fillable, true)) {
            $rules['category'] = ['required', 'string', 'max:100'];
        }
        foreach (['port', 'country', 'region', 'flavor_profile', 'ph_range', 'drainage'] as $field) {
            if (in_array($field, $fillable, true)) {
                $required = $model === \App\Models\FobMetadata::class && in_array($field, ['port', 'country'], true);
                $rules[$field] = [$required ? 'required' : 'nullable', 'string', 'max:255'];
            }
        }
        foreach (['fertility', 'coffee_suitability'] as $field) {
            if (in_array($field, $fillable, true)) {
                $rules[$field] = ['required', Rule::in(['High', 'Medium', 'Low'])];
            }
        }

        $validated = $request->validate($rules);
        return $validated;
    }
}
