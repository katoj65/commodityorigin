<?php

namespace App\Helpers;

/**
 * The illustrative logistics-provider directory shown on the Find
 * Logistics Provider page. No LogisticsProvider model exists in this
 * app yet, so the directory lives here — behind a helper, not scattered
 * client-side — so the initial page load and the search-panel filter
 * both read from one source of truth.
 *
 * Every field uses the exact casing the Vue page already renders
 * (camelCase), since this array flows straight into an Inertia/JSON
 * prop with no transformation layer in between.
 */
class LogisticsProviderDirectory
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'key' => 'agl', 'code' => 'AGL', 'name' => 'AGL East Africa (Africa Global Logistics)',
                'mode' => 'multimodal', 'requirements' => ['rects', 'eudr'], 'destinationPortCodes' => ['AEJEA'],
                'badge' => 'Top Match: Best Moisture Control', 'badgeTone' => 'fp-badge--primary',
                'sealIcon' => 'shield-fill', 'sealLabel' => 'UCDA Grade-A Carrier Seal',
                'metaLine' => 'Direct MSC Vessel Booking Slot', 'reliability' => '99.2% On-Time Reliability',
                'priceLabel' => 'Indicative Multimodal Rate', 'price' => '$3,850', 'perKgLabel' => '$0.2005 / kg · Spot Valid 7 Days', 'priceTone' => 'fp-tone-primary',
                'perKgValue' => 0.2005, 'transitDays' => 21,
                'route' => [
                    ['title' => 'Kampala Bonded ICD'],
                    ['title' => 'Naivasha SGR Terminal'],
                    ['title' => 'Mombasa Kilindini Port'],
                    ['title' => 'Jebel Ali Port (Berth 14)'],
                ],
                'features' => [
                    ['icon' => 'clock', 'label' => '21 Days (Gate-to-Discharge)'],
                    ['icon' => 'broadcast', 'label' => 'RECTS GPS Telemetry'],
                    ['icon' => 'patch-check-fill', 'label' => 'EUDR Polygon Compliant'],
                    ['label' => 'Hermetic Dry-Van Desiccant Pack'],
                ],
            ],
            [
                'key' => 'maersk', 'code' => 'MAERSK', 'name' => 'Maersk Line Eastern Africa',
                'mode' => 'ocean', 'requirements' => ['telemetry'], 'destinationPortCodes' => ['AEJEA', 'NLRTM', 'DEHAM'],
                'badge' => 'Global Carrier', 'badgeTone' => 'fp-badge--fixed',
                'sealIcon' => 'broadcast', 'sealLabel' => 'Captain Peter Live IoT Included',
                'metaLine' => 'Guaranteed Container Allocation', 'reliability' => 'Fastest Sea Loop',
                'priceLabel' => 'Guaranteed Spot Price', 'price' => '$4,120', 'perKgLabel' => '$0.2145 / kg · Spot Rate Lock Available', 'priceTone' => '',
                'perKgValue' => 0.2145, 'transitDays' => 19,
                'corridor' => 'Masaka Mill → Kampala ICD → Mombasa Berth 16 → Salalah Transshipment → Jebel Ali',
                'features' => [
                    ['icon' => 'droplet-half', 'label' => 'Relative Humidity Monitoring (≤62%)'],
                    ['icon' => 'credit-card', 'label' => 'Escrow Cargo Release Ready'],
                    ['label' => 'Direct Phyto Inspection Desk'],
                ],
            ],
            [
                'key' => 'bollore', 'code' => 'BOLLORÉ', 'name' => 'Bolloré Transport & Logistics / CMA CGM Desk',
                'mode' => 'road', 'requirements' => [], 'destinationPortCodes' => ['AEJEA'],
                'badge' => 'Lowest Rate', 'badgeTone' => 'fp-badge--secondary',
                'sealIcon' => 'building', 'sealLabel' => 'Bonded Storage at Mombasa Kilindini',
                'metaLine' => 'UCDA Export Phyto Expeditor Desk', 'reliability' => null,
                'priceLabel' => 'Economy Forwarder Rate', 'price' => '$3,690', 'perKgLabel' => '$0.1921 / kg · Standard Ocean Slot', 'priceTone' => 'fp-tone-primary',
                'perKgValue' => 0.1921, 'transitDays' => 24,
                'corridor' => 'Kampala Nakawa Hub → Malaba OSBP Border → Mombasa → Jebel Ali',
                'features' => [
                    ['icon' => 'shield-check', 'label' => 'Customs Bonded Escort Included'],
                    ['label' => 'All-Risk Cargo Insurance Options'],
                ],
            ],
            [
                'key' => 'emirates', 'code' => 'EMIRATES', 'name' => 'Emirates SkyCargo Express (Air Freight)',
                'mode' => 'air', 'requirements' => [], 'destinationPortCodes' => ['AEJEA'],
                'badge' => 'Micro-Lot Priority', 'badgeTone' => 'fp-badge--error',
                'sealIcon' => 'airplane-fill', 'sealLabel' => "Direct Entebbe (EBB) → Dubai (DWC)",
                'metaLine' => 'Climate-Controlled Cargo Hold (18°C Stable)', 'reliability' => null,
                'priceLabel' => 'Priority Air Tariff', 'price' => '$18,240', 'perKgLabel' => '$0.9500 / kg · 2.5 Days Arrival', 'priceTone' => 'fp-tone-error',
                'perKgValue' => 0.95, 'transitDays' => 2.5,
                'corridor' => "Entebbe Int'l Airport (EBB) → Direct Cargo Freighter EK9231 → Dubai World Central (DWC)",
                'features' => [
                    ['icon' => 'thermometer-half', 'label' => 'Zero Moisture Risk'],
                    ['label' => 'Q-Grader Cupping Lot Recommended'],
                ],
            ],
        ];
    }

    /**
     * Narrow the directory by Search Panel criteria.
     *
     * Only destination_port_code and transport_mode are applied — the
     * only two criteria this illustrative 4-provider directory actually
     * varies by. origin_region_id, commodity, packaging, net_weight_kg,
     * etc. are collected from the form for a realistic, complete UI, but
     * no provider in this directory is differentiated by them yet, so
     * applying them would just fabricate a distinction that doesn't
     * exist in the data. When a real LogisticsProvider model exists,
     * this is the method to extend.
     *
     * @param  array{destination_port_code?: ?string, transport_mode?: ?string}  $criteria
     * @return array<int, array<string, mixed>>
     */
    public static function search(array $criteria): array
    {
        $destinationPortCode = $criteria['destination_port_code'] ?? null;
        $transportMode = $criteria['transport_mode'] ?? null;

        return array_values(array_filter(
            self::all(),
            function (array $provider) use ($destinationPortCode, $transportMode): bool {
                if ($destinationPortCode && ! in_array($destinationPortCode, $provider['destinationPortCodes'], true)) {
                    return false;
                }

                if ($transportMode && $provider['mode'] !== $transportMode) {
                    return false;
                }

                return true;
            }
        ));
    }
}
