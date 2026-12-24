<?php

namespace App\Services;

use App\Models\AcidityMetadata;
use App\Models\AftertasteMetadata;
use App\Models\AromaMetadata;
use App\Models\BatchActivityMetadata;
use App\Models\BodyMetadata;
use App\Models\CertificationMetadata;
use App\Models\ClimateMetadata;
use App\Models\ClimateZoneMetadata;
use App\Models\CommodityOriginMetadata;
use App\Models\ComplianceMetadata;
use App\Models\CropGradeMetadata;
use App\Models\CropMetadata;
use App\Models\CropVarietyMetadata;
use App\Models\DeliveryMethodMetadata;
use App\Models\DeliveryTermsMetadata;
use App\Models\DocumentMetadata;
use App\Models\DocumentationMetadata;
use App\Models\DryingMethodMetadata;
use App\Models\EnvironmentMetadata;
use App\Models\FarmCollectionActivityMetadata;
use App\Models\FarmCultivationMetadata;
use App\Models\FarmInputMetadata;
use App\Models\FarmManagementMetadata;
use App\Models\FarmingPracticeMetadata;
use App\Models\FlavorMetadata;
use App\Models\FobMetadata;
use App\Models\IncotermMetadata;
use App\Models\LandMetadata;
use App\Models\LotActivityMetadata;
use App\Models\MarketMetadata;
use App\Models\MillingMetadata;
use App\Models\OriginMetadata;
use App\Models\PaymentMetadata;
use App\Models\PickMethodMetadata;
use App\Models\ProcessingMetadata;
use App\Models\QualityMetadata;
use App\Models\RegulatoryComplianceMetadata;
use App\Models\RelationshipOwnerMetadata;
use App\Models\RipenessGradeMetadata;
use App\Models\RoleMetadata;
use App\Models\SeasonMetadata;
use App\Models\SensoryMetadata;
use App\Models\SocialImpactMetadata;
use App\Models\SoilMetadata;
use App\Models\SoilProfileMetadata;
use App\Models\SustainableMetadata;
use App\Models\SustainabilityPracticesMetadata;
use App\Models\SustainabilityVerificationMetadata;
use App\Models\UserDesignationMetadata;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SystemPresetService
{
    /** @return array<string, array{label: string, icon: string, description: string, items: array<string, array{label: string, model: class-string<Model>}>}> */
    public function definitions(): array
    {
        return [
            'coffee' => [
                'label' => 'Coffee references',
                'icon' => 'bi-cup-hot',
                'description' => 'Values used when recording and searching coffee.',
                'items' => [
                    'varieties' => ['label' => 'Coffee types and varieties', 'model' => CropVarietyMetadata::class],
                    'grades' => ['label' => 'Grades', 'model' => CropGradeMetadata::class],
                    'processing' => ['label' => 'Processing methods', 'model' => ProcessingMetadata::class],
                    'drying' => ['label' => 'Drying methods', 'model' => DryingMethodMetadata::class],
                    'milling' => ['label' => 'Milling methods', 'model' => MillingMetadata::class],
                    'seasons' => ['label' => 'Harvest seasons', 'model' => SeasonMetadata::class],
                    'origins' => ['label' => 'Origins', 'model' => OriginMetadata::class],
                    'crops' => ['label' => 'Crop records', 'model' => CropMetadata::class],
                    'commodity-origins' => ['label' => 'Commodity origins', 'model' => CommodityOriginMetadata::class],
                ],
            ],
            'trade' => [
                'label' => 'Trade terms',
                'icon' => 'bi-file-earmark-text',
                'description' => 'Commercial choices presented during offers and transactions.',
                'items' => [
                    'incoterms' => ['label' => 'Incoterms', 'model' => IncotermMetadata::class],
                    'delivery-methods' => ['label' => 'Delivery methods', 'model' => DeliveryMethodMetadata::class],
                    'delivery-terms' => ['label' => 'Delivery terms', 'model' => DeliveryTermsMetadata::class],
                    'payment-terms' => ['label' => 'Payment terms', 'model' => PaymentMetadata::class],
                    'fob-terms' => ['label' => 'FOB terms', 'model' => FobMetadata::class],
                    'market-categories' => ['label' => 'Market categories', 'model' => MarketMetadata::class],
                ],
            ],
            'quality' => [
                'label' => 'Quality and evidence',
                'icon' => 'bi-patch-check',
                'description' => 'Quality, verification and document choices used across records.',
                'items' => [
                    'quality' => ['label' => 'Quality attributes', 'model' => QualityMetadata::class],
                    'sensory' => ['label' => 'Sensory categories', 'model' => SensoryMetadata::class],
                    'aroma' => ['label' => 'Aroma profiles', 'model' => AromaMetadata::class],
                    'flavor' => ['label' => 'Flavor profiles', 'model' => FlavorMetadata::class],
                    'body' => ['label' => 'Body profiles', 'model' => BodyMetadata::class],
                    'acidity' => ['label' => 'Acidity profiles', 'model' => AcidityMetadata::class],
                    'aftertaste' => ['label' => 'Aftertaste profiles', 'model' => AftertasteMetadata::class],
                    'ripeness' => ['label' => 'Ripeness grades', 'model' => RipenessGradeMetadata::class],
                    'certifications' => ['label' => 'Certifications', 'model' => CertificationMetadata::class],
                    'documents' => ['label' => 'Document types', 'model' => DocumentMetadata::class],
                    'documentation' => ['label' => 'Documentation categories', 'model' => DocumentationMetadata::class],
                    'compliance' => ['label' => 'Compliance references', 'model' => ComplianceMetadata::class],
                    'regulatory-compliance' => ['label' => 'Regulatory references', 'model' => RegulatoryComplianceMetadata::class],
                    'sustainability-verification' => ['label' => 'Sustainability verification', 'model' => SustainabilityVerificationMetadata::class],
                ],
            ],
            'farm' => [
                'label' => 'Farm and traceability references',
                'icon' => 'bi-tree',
                'description' => 'Preset choices for farm, production and sustainability records.',
                'items' => [
                    'climate-zones' => ['label' => 'Climate zones', 'model' => ClimateZoneMetadata::class],
                    'climate' => ['label' => 'Climate references', 'model' => ClimateMetadata::class],
                    'soil' => ['label' => 'Soil types', 'model' => SoilMetadata::class],
                    'soil-profiles' => ['label' => 'Soil profiles', 'model' => SoilProfileMetadata::class],
                    'picking' => ['label' => 'Picking methods', 'model' => PickMethodMetadata::class],
                    'farming-practices' => ['label' => 'Farming practices', 'model' => FarmingPracticeMetadata::class],
                    'farm-management' => ['label' => 'Farm management', 'model' => FarmManagementMetadata::class],
                    'farm-inputs' => ['label' => 'Farm inputs', 'model' => FarmInputMetadata::class],
                    'farm-cultivation' => ['label' => 'Farm cultivation', 'model' => FarmCultivationMetadata::class],
                    'sustainability-practices' => ['label' => 'Sustainability practices', 'model' => SustainabilityPracticesMetadata::class],
                    'sustainability' => ['label' => 'Sustainability labels', 'model' => SustainableMetadata::class],
                    'land' => ['label' => 'Land types', 'model' => LandMetadata::class],
                    'environment' => ['label' => 'Environment references', 'model' => EnvironmentMetadata::class],
                    'social-impact' => ['label' => 'Social impact references', 'model' => SocialImpactMetadata::class],
                ],
            ],
            'workflow' => [
                'label' => 'Roles and activity labels',
                'icon' => 'bi-diagram-3',
                'description' => 'Preset labels used by accounts and operational history.',
                'items' => [
                    'roles' => ['label' => 'Trading roles', 'model' => RoleMetadata::class],
                    'user-designations' => ['label' => 'User designations', 'model' => UserDesignationMetadata::class],
                    'ownership-relationships' => ['label' => 'Ownership relationships', 'model' => RelationshipOwnerMetadata::class],
                    'batch-activities' => ['label' => 'Batch activities', 'model' => BatchActivityMetadata::class],
                    'lot-activities' => ['label' => 'Lot activities', 'model' => LotActivityMetadata::class],
                    'collection-activities' => ['label' => 'Farm collection activities', 'model' => FarmCollectionActivityMetadata::class],
                ],
            ],
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function catalogs(): Collection
    {
        return collect($this->definitions())->map(function (array $group, string $key): array {
            $group['key'] = $key;
            $group['items'] = collect($group['items'])->map(function (array $definition, string $itemKey): array {
                $model = $definition['model'];
                $instance = new $model();
                $fillable = $instance->getFillable();
                $columns = array_values(array_filter(['id', 'name', 'slug', 'description', 'sort_order', 'is_active', 'category'], fn (string $column): bool => in_array($column, $fillable, true) || $column === 'id'));
                $query = $model::query();
                if (in_array('sort_order', $fillable, true)) {
                    $query->orderBy('sort_order');
                }
                $records = $query->orderBy('name')->get($columns);
                $activeRecords = in_array('is_active', $fillable, true) ? $records->where('is_active', true) : $records;

                return [
                    'key' => $itemKey,
                    'label' => $definition['label'],
                    'model' => class_basename($model),
                    'total' => $records->count(),
                    'active' => $activeRecords->count(),
                    'values' => $records->map(fn (Model $record): array => $record->only([
                        'id', 'name', 'slug', 'description', 'sort_order', 'is_active', 'category', 'port', 'country',
                        'region', 'flavor_profile', 'ph_range', 'drainage', 'fertility', 'coffee_suitability',
                    ]))->values(),
                    'hasMore' => $activeRecords->count() > 5,
                    'fields' => array_values(array_intersect([
                        'slug', 'description', 'sort_order', 'is_active', 'category', 'port', 'country',
                        'region', 'flavor_profile', 'ph_range', 'drainage', 'fertility', 'coffee_suitability',
                    ], $fillable)),
                ];
            })->values();

            return $group;
        })->values();
    }

    /** @return class-string<Model> */
    public function modelFor(string $group, string $item): string
    {
        $definition = $this->definitions()[$group]['items'][$item] ?? null;
        abort_unless($definition, 404);

        return $definition['model'];
    }
}
