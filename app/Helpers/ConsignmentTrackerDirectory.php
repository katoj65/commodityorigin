<?php

namespace App\Helpers;

/**
 * The illustrative consignment-tracking dataset shown on the Consignment
 * Tracker page. No Shipment/Consignment model exists in this app yet, so
 * this directory lives here — same convention as LogisticsProviderDirectory
 * — keyed by the same four demo shipment references already seeded in
 * Logistics/Index.vue's "Active Consignment Register" (SHP-2026-0089,
 * SHP-2026-0084, SHP-2026-0091, SHP-2026-0078), so a lookup from either
 * page resolves to the same consignment.
 */
class ConsignmentTrackerDirectory
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            self::flagship(),
            self::customsHold(),
            self::roadTransit(),
            self::outForDelivery(),
        ];
    }

    /**
     * Find a consignment by its tracking reference, container number, or
     * master B/L — case-insensitive, matching how the mockup's own
     * "Recent Lookups" shortcuts work.
     */
    public static function find(string $tracking): ?array
    {
        $needle = strtoupper(trim($tracking));

        foreach (self::all() as $consignment) {
            $haystack = [$consignment['reference'], $consignment['containerNumber'], $consignment['masterBl']];

            if (in_array($needle, array_map('strtoupper', $haystack), true)) {
                return $consignment;
            }
        }

        return null;
    }

    /**
     * SHP-2026-0089 — the full "Gate-to-Discharge" record ported 1:1 from
     * the uploaded Consignment Tracker mockup (code.html + screenshot).
     *
     * @return array<string, mixed>
     */
    private static function flagship(): array
    {
        return [
            'reference' => 'SHP-2026-0089',
            'status' => 'In Maritime Transit',
            'statusTone' => 'primary',
            'containerNumber' => 'MSCU-9481029',
            'masterBl' => 'MEDUKLA88912',
            'linkedOrder' => 'ORD-2026-0091',
            'linkedTrade' => 'TRD-UG-2026-00398',
            'contractType' => 'CIF Jebel Ali (Incoterms 2020)',
            'escrowValue' => '$94,200.00 USD',
            'corridor' => [
                'origin' => ['label' => 'Origin Processing Center', 'value' => 'Masaka Union Dry Mill, Uganda', 'icon' => 'building'],
                'discharge' => ['label' => 'Maritime Discharge Port', 'value' => 'Port of Jebel Ali (Berth 14, UAE)', 'icon' => 'pin-map-fill'],
                'consignee' => ['label' => 'Final Consignee Drop', 'value' => 'Al Quoz Roastery Hub, Dubai', 'icon' => 'shop'],
                'progressPercent' => 70,
            ],
            'metrics' => [
                ['label' => 'Estimated Arrival (ETA)', 'icon' => 'clock-history', 'value' => 'Oct 12, 2026 · 14:00 GST', 'note' => 'On Schedule (-4 hrs ahead of vessel)', 'tone' => 'primary'],
                ['label' => 'Carrier & Vessel', 'icon' => 'water', 'value' => 'MSC ALTAIR', 'note' => 'Voyage UG-9418 · Managed by AGL East Africa'],
                ['label' => 'Cargo & Specification', 'icon' => 'cup-hot', 'value' => '19.2 MT (320 Bags)', 'note' => 'Ugandan Robusta Screen 18 · Lot #00482'],
                ['label' => 'Telemetry & E-Seal', 'icon' => 'broadcast', 'value' => 'RECTS #88912 INTACT', 'note' => 'Temp: 22.4°C · RH: 61.2% Safe', 'dot' => true],
            ],
            'route' => [
                'corridorLengthKm' => 4860,
                'traversedKm' => 3420,
                'traversedPercent' => 70,
                'remainingKm' => 1440,
                'telemetryStatus' => 'Connected (99% Conf.)',
                'liveNode' => 'Gulf of Oman Corridor',
                'liveCoords' => '18.291° N, 58.402° E',
                'waypoints' => [
                    ['seq' => 1, 'position' => 6, 'label' => 'Masaka Mill', 'note' => 'Sept 24 ✓', 'state' => 'done'],
                    ['seq' => 2, 'position' => 17, 'label' => 'Kampala ICD', 'note' => 'Phyto Cleared ✓', 'state' => 'done'],
                    ['seq' => 3, 'position' => 28, 'label' => 'Malaba OSBP', 'note' => 'RECTS Seal ✓', 'state' => 'done'],
                    ['seq' => 4, 'position' => 40, 'label' => 'Naivasha SGR', 'note' => 'Rail Linked ✓', 'state' => 'done'],
                    ['seq' => 5, 'position' => 52, 'label' => 'Mombasa B16', 'note' => 'Stowed Oct 02 ✓', 'state' => 'done'],
                    ['seq' => 6, 'position' => 66, 'label' => 'Arabian Sea / Gulf of Oman', 'note' => 'Speed 16.4 kn · Heading 038° NE', 'state' => 'current'],
                    ['seq' => 7, 'position' => 82, 'label' => 'Jebel Ali Berth 14', 'note' => 'ETA Oct 12', 'state' => 'projected'],
                    ['seq' => 8, 'position' => 95, 'label' => 'Al Quoz Hub', 'note' => 'Final Drop Oct 14', 'state' => 'projected'],
                ],
            ],
            'milestones' => [
                ['icon' => 'shield-check', 'title' => 'Gulf of Aden International Security Convoy', 'time' => 'Oct 04, 08:30 EAT', 'description' => 'Vessel MSC Altair crossed corridor escort transit lane safely. AIS Ping received. Speed 16.4 knots. Telemetry beacon battery 94%.', 'meta' => 'Verified by UKMTO Corridor Relay · Hash: 0x992b...a3f1', 'current' => true],
                ['icon' => 'water', 'title' => 'Vessel Stowed aboard MSC Altair (Berth 16 Mombasa)', 'time' => 'Oct 02, 18:45 EAT', 'description' => 'Loaded onto Bay 04, Tier 02, underdeck stowage (cool climate protection). Electronic Bill of Lading (eBL #MEDUKLA88912) generated and endorsed.', 'meta' => 'B/L Issue Agent: Mediterranean Shipping Company (Mombasa Agency)'],
                ['icon' => 'train-front', 'title' => 'Naivasha SGR Intermodal Rail Transfer', 'time' => 'Sept 29, 14:10 EAT', 'description' => 'Container MSCU-9481029 transshipped from road multi-axle carrier to Kenya Railways Standard Gauge Rail freight train #FR-881 heading direct to Port Kilindini.'],
                ['icon' => 'patch-check', 'title' => 'Border Clearance at Malaba OSBP', 'time' => 'Sept 27, 09:20 EAT', 'description' => 'Uganda Revenue Authority & Kenya Revenue Authority joint inspection. RECTS electronic transit seal #88912 integrity validated with zero tamper events.'],
                ['icon' => 'clipboard-check', 'title' => 'UCDA Quality & EUDR Geolocation Validation (Kampala)', 'time' => 'Sept 25, 11:00 EAT', 'description' => 'Export phytosanitary certificate issued. Satellite cadastral polygons confirmed zero deforestation compliant. Green coffee grading verified Screen 18.'],
                ['icon' => 'tree', 'title' => 'Farmgate Collection & Mill Dispatch', 'time' => 'Sept 24, 07:30 EAT', 'description' => '320 GrainPro hermetic bags stuffed into container MSCU-9481029 at Masaka Union Dry Mill. Average moisture 12.4%. RECTS seal affixed.'],
            ],
            'telemetry' => [
                'internalTemp' => 22.4,
                'tempTarget' => 'Target: 18 - 24°C (Stable)',
                'humidity' => 61.2,
                'humidityNote' => 'Safe Hermetic (<65% max)',
                'trendDays' => ['Sep 28', 'Sep 30', 'Oct 02', 'Oct 04', 'Today (Live)'],
            ],
            'sensors' => [
                ['icon' => 'lock-fill', 'label' => 'E-Seal Tamper', 'value' => 'Locked / Secure', 'tone' => 'primary'],
                ['icon' => 'speedometer2', 'label' => 'Shock & G-Force', 'value' => '< 0.2G (Normal)', 'tone' => 'muted'],
                ['icon' => 'moisture', 'label' => 'Dry-Packs', 'value' => 'Desiccant Active', 'tone' => 'secondary'],
            ],
            'packaging' => [
                'containerWeight' => '19,200 kg Net',
                'bagsTotal' => '320 GrainPro Bags',
                'rows' => [
                    ['range' => 'Bags 001 – 080', 'subLot' => 'Sub-Lot #01 · Screen 18', 'mass' => '4,800 kg', 'moisture' => '12.3%', 'rfid' => 'RF-99120-UG', 'verified' => true],
                    ['range' => 'Bags 081 – 160', 'subLot' => 'Sub-Lot #02 · Screen 18', 'mass' => '4,800 kg', 'moisture' => '12.5%', 'rfid' => 'RF-99121-UG', 'verified' => true],
                    ['range' => 'Bags 161 – 240', 'subLot' => 'Sub-Lot #03 · Screen 18', 'mass' => '4,800 kg', 'moisture' => '12.4%', 'rfid' => 'RF-99122-UG', 'verified' => true],
                    ['range' => 'Bags 241 – 320', 'subLot' => 'Sub-Lot #04 · Screen 18', 'mass' => '4,800 kg', 'moisture' => '12.4%', 'rfid' => 'RF-99123-UG', 'verified' => true],
                ],
            ],
            'provider' => [
                'name' => 'AGL East Africa (Africa Global Logistics)',
                'badge' => 'Accredited Corridor Carrier',
                'description' => 'Official freight forwarding and multimodal terminal management agent handling Masaka ICD to Jebel Ali maritime corridor.',
                'coordinator' => ['label' => 'Corridor Coordinator', 'name' => 'Sarah Namubiru', 'phone' => '+256 414 250 800', 'email' => 'corridor-desk@agl-eastafrica.com'],
                'destinationDesk' => ['label' => 'Destination Port Handling Desk', 'name' => 'DP World Logistics Desk (Jebel Ali T2)', 'phone' => 'Direct: +971 4 881 5555', 'note' => 'Radio VHF Ch. 14 / Berth 14'],
            ],
            'documents' => [
                ['icon' => 'file-earmark-text', 'title' => 'Electronic Bill of Lading (eBL)', 'ref' => '#MEDUKLA88912', 'status' => 'Validated', 'statusTone' => 'primary'],
                ['icon' => 'tree', 'title' => 'UCDA Phyto Certificate', 'ref' => '#CERT-UG-2026-9941', 'status' => 'Cleared', 'statusTone' => 'primary'],
                ['icon' => 'globe-americas', 'title' => 'EUDR Cadastral Polygon', 'ref' => 'Polygon-ID #88214', 'status' => 'Cryptosealed', 'statusTone' => 'secondary'],
                ['icon' => 'qr-code', 'title' => 'RECTS Cargo Seal Cert', 'ref' => 'Seal-Ref #88912-URA', 'status' => 'Verified', 'statusTone' => 'primary'],
                ['icon' => 'cash-coin', 'title' => 'Commercial Invoice & Escrow', 'ref' => '$94,200 CIF #INV-2026-0091', 'status' => 'Escrow Locked', 'statusTone' => 'neutral'],
                ['icon' => 'shield-lock', 'title' => 'East Africa Transit Bond', 'ref' => 'Bond Entry #BND-KLA-1184', 'status' => 'Executed', 'statusTone' => 'primary'],
            ],
            'ai' => [
                'confidence' => 96,
                'message' => 'No delays detected on maritime corridor through Strait of Hormuz. Monsoonal weather risks are low (wave height 1.2m). Landed outturn scheduled within contract window. Escrow release trigger prepared for buyer outturn signoff at Al Quoz hub.',
                'actions' => [
                    ['icon' => 'pin-map-fill', 'label' => 'Check Port Dwell at Jebel Ali'],
                    ['icon' => 'calculator', 'label' => 'Simulate Escrow Settlement Date'],
                    ['icon' => 'send', 'label' => 'Notify Roaster Buyer', 'primary' => true],
                ],
            ],
            'linked' => [
                ['label' => 'Order', 'value' => 'ORD-2026-0091'],
                ['label' => 'Trade', 'value' => 'TRD-UG-2026-00398'],
                ['label' => 'Coffee Lot', 'value' => 'LOT-UG-RB-00482'],
                ['label' => 'Batch Master', 'value' => 'BAT-2026-0048'],
                ['label' => 'Commercial Offer', 'value' => 'OFF-1048'],
                ['label' => 'Escrow Contract', 'value' => 'ESC-UG-DXB-982', 'tone' => 'secondary'],
            ],
        ];
    }

    /**
     * SHP-2026-0084 — same shape as the flagship record, condensed. Base
     * facts (carrier, route, container, lot, ETA) match the "Active
     * Consignment Register" row in Logistics/Index.vue exactly.
     *
     * @return array<string, mixed>
     */
    private static function customsHold(): array
    {
        return [
            'reference' => 'SHP-2026-0084',
            'status' => 'Customs Hold (Malaba)',
            'statusTone' => 'error',
            'containerNumber' => 'MSK-8819034',
            'masterBl' => 'MAEU7731205',
            'linkedOrder' => 'ORD-2026-0084',
            'linkedTrade' => 'TRD-UG-2026-00371',
            'contractType' => 'CIF Hamburg (Incoterms 2020)',
            'escrowValue' => '$71,400.00 USD',
            'corridor' => [
                'origin' => ['label' => 'Origin Processing Center', 'value' => 'Mbale Union Washing Station, Uganda', 'icon' => 'building'],
                'discharge' => ['label' => 'Maritime Discharge Port', 'value' => 'Port of Hamburg (Germany)', 'icon' => 'pin-map-fill'],
                'consignee' => ['label' => 'Final Consignee Drop', 'value' => 'Hamburg Roastery Collective', 'icon' => 'shop'],
                'progressPercent' => 35,
            ],
            'metrics' => [
                ['label' => 'Estimated Arrival (ETA)', 'icon' => 'clock-history', 'value' => 'Oct 28, 2026', 'note' => 'Delayed (+2 Days)', 'tone' => 'error'],
                ['label' => 'Carrier & Vessel', 'icon' => 'water', 'value' => 'Maersk Eastern / Aras', 'note' => 'Voyage MSK-0491'],
                ['label' => 'Cargo & Specification', 'icon' => 'cup-hot', 'value' => '20 MT (333 Bags)', 'note' => 'Bugisu AA Organic · Lot #00189'],
                ['label' => 'Telemetry & E-Seal', 'icon' => 'broadcast', 'value' => 'RECTS #UG4471 HELD', 'note' => '+14h OSBP Dwell Delay', 'tone' => 'error'],
            ],
            'route' => [
                'corridorLengthKm' => 5920,
                'traversedKm' => 2070,
                'traversedPercent' => 35,
                'remainingKm' => 3850,
                'telemetryStatus' => 'Connected (96% Conf.)',
                'liveNode' => 'Malaba OSBP Customs Yard',
                'liveCoords' => '0.645° N, 34.275° E',
                'waypoints' => [
                    ['seq' => 1, 'position' => 10, 'label' => 'Mbale Union', 'note' => 'Sept 20 ✓', 'state' => 'done'],
                    ['seq' => 2, 'position' => 35, 'label' => 'Malaba OSBP', 'note' => 'Customs Hold', 'state' => 'current'],
                    ['seq' => 3, 'position' => 58, 'label' => 'Mombasa Kilindini', 'note' => 'Projected', 'state' => 'projected'],
                    ['seq' => 4, 'position' => 90, 'label' => 'Port of Hamburg', 'note' => 'ETA Oct 28', 'state' => 'projected'],
                ],
            ],
            'milestones' => [
                ['icon' => 'exclamation-triangle', 'title' => 'Held for Documentation Review at Malaba OSBP', 'time' => 'Oct 01, 16:20 EAT', 'description' => 'Uganda Revenue Authority flagged the organic certification packet for secondary review. RECTS seal #UG4471 remains intact; no tamper events logged.', 'meta' => 'Case Ref: URA-HOLD-88204', 'current' => true],
                ['icon' => 'truck', 'title' => 'Road Haulage Departed Mbale Union', 'time' => 'Sept 29, 06:40 EAT', 'description' => 'Container MSK-8819034 dispatched by multi-axle carrier toward Malaba OSBP border crossing.'],
                ['icon' => 'tree', 'title' => 'Farmgate Collection & Washing Station Dispatch', 'time' => 'Sept 20, 08:15 EAT', 'description' => '333 GrainPro hermetic bags stuffed into container MSK-8819034 at Mbale Union Washing Station. Average moisture 11.8%. RECTS seal affixed.'],
            ],
            'telemetry' => [
                'internalTemp' => 23.1,
                'tempTarget' => 'Target: 18 - 24°C (Stable)',
                'humidity' => 58.4,
                'humidityNote' => 'Safe Hermetic (<65% max)',
                'trendDays' => ['Sep 24', 'Sep 26', 'Sep 28', 'Sep 30', 'Today (Live)'],
            ],
            'sensors' => [
                ['icon' => 'lock-fill', 'label' => 'E-Seal Tamper', 'value' => 'Locked / Secure', 'tone' => 'primary'],
                ['icon' => 'speedometer2', 'label' => 'Shock & G-Force', 'value' => '< 0.3G (Normal)', 'tone' => 'muted'],
                ['icon' => 'moisture', 'label' => 'Dry-Packs', 'value' => 'Desiccant Active', 'tone' => 'secondary'],
            ],
            'packaging' => [
                'containerWeight' => '20,000 kg Net',
                'bagsTotal' => '333 GrainPro Bags',
                'rows' => [
                    ['range' => 'Bags 001 – 167', 'subLot' => 'Sub-Lot #01 · Bugisu AA', 'mass' => '10,020 kg', 'moisture' => '11.7%', 'rfid' => 'RF-88410-UG', 'verified' => true],
                    ['range' => 'Bags 168 – 333', 'subLot' => 'Sub-Lot #02 · Bugisu AA', 'mass' => '9,980 kg', 'moisture' => '11.9%', 'rfid' => 'RF-88411-UG', 'verified' => true],
                ],
            ],
            'provider' => [
                'name' => 'Maersk Line Eastern Africa',
                'badge' => 'Global Carrier',
                'description' => 'Ocean carrier and documentation agent of record handling the Mbale Union to Hamburg corridor, including the Malaba OSBP customs desk.',
                'coordinator' => ['label' => 'Corridor Coordinator', 'name' => 'Peter Okello', 'phone' => '+256 414 220 011', 'email' => 'eastafrica@maersk.com'],
                'destinationDesk' => ['label' => 'Destination Port Handling Desk', 'name' => 'Hamburg Terminal Operations Desk', 'phone' => 'Direct: +49 40 428 470', 'note' => 'HHLA Container Terminal Altenwerder'],
            ],
            'documents' => [
                ['icon' => 'file-earmark-text', 'title' => 'Bill of Lading', 'ref' => '#MAEU7731205', 'status' => 'Issued', 'statusTone' => 'primary'],
                ['icon' => 'tree', 'title' => 'Organic Certification Packet', 'ref' => '#ORG-UG-2026-4471', 'status' => 'Under Review', 'statusTone' => 'error'],
                ['icon' => 'qr-code', 'title' => 'RECTS Cargo Seal Cert', 'ref' => 'Seal-Ref #UG4471', 'status' => 'Verified', 'statusTone' => 'primary'],
            ],
            'ai' => [
                'confidence' => 82,
                'message' => 'Customs hold at Malaba OSBP is documentation-related, not a cargo integrity issue — RECTS seal remains tamper-free. Historical resolution time for this hold type averages 36-48 hours. Recommend notifying the Hamburg buyer of the revised ETA now.',
                'actions' => [
                    ['icon' => 'exclamation-triangle', 'label' => 'View Hold Case Details'],
                    ['icon' => 'calculator', 'label' => 'Recalculate Landed Cost Impact'],
                    ['icon' => 'send', 'label' => 'Notify Hamburg Buyer', 'primary' => true],
                ],
            ],
            'linked' => [
                ['label' => 'Order', 'value' => 'ORD-2026-0084'],
                ['label' => 'Trade', 'value' => 'TRD-UG-2026-00371'],
                ['label' => 'Coffee Lot', 'value' => 'LOT-UG-AB-00189'],
                ['label' => 'Escrow Contract', 'value' => 'ESC-UG-HAM-740', 'tone' => 'secondary'],
            ],
        ];
    }

    /**
     * SHP-2026-0091 — road haulage consignment, same shape, condensed.
     *
     * @return array<string, mixed>
     */
    private static function roadTransit(): array
    {
        return [
            'reference' => 'SHP-2026-0091',
            'status' => 'Road Transit (Nakuru)',
            'statusTone' => 'neutral',
            'containerNumber' => 'SGN-TRK-4412',
            'masterBl' => 'SGN-WB-99104',
            'linkedOrder' => 'ORD-2026-0091-B',
            'linkedTrade' => 'TRD-UG-2026-00402',
            'contractType' => 'FOB Mombasa (Incoterms 2020)',
            'escrowValue' => '$138,000.00 USD',
            'corridor' => [
                'origin' => ['label' => 'Origin Processing Center', 'value' => 'Mubende Estate, Uganda', 'icon' => 'building'],
                'discharge' => ['label' => 'Maritime Discharge Port', 'value' => 'Mombasa Kilindini (Berth 16)', 'icon' => 'pin-map-fill'],
                'consignee' => ['label' => 'Final Consignee Drop', 'value' => 'Mombasa Bonded Export Terminal', 'icon' => 'shop'],
                'progressPercent' => 55,
            ],
            'metrics' => [
                ['label' => 'Estimated Arrival (ETA)', 'icon' => 'clock-history', 'value' => 'Oct 04, 2026', 'note' => 'On Schedule (Speed: 58 km/h)', 'tone' => 'primary'],
                ['label' => 'Carrier & Vessel', 'icon' => 'truck', 'value' => 'Siginon Road Haulage', 'note' => 'Fleet GPS #991'],
                ['label' => 'Cargo & Specification', 'icon' => 'cup-hot', 'value' => '40 MT (2× FCL 20ft)', 'note' => 'Fine Robusta · Lot #00502'],
                ['label' => 'Telemetry & E-Seal', 'icon' => 'broadcast', 'value' => 'RECTS #UG4492 INTACT', 'note' => 'GPS Live · Fleet #991', 'dot' => true],
            ],
            'route' => [
                'corridorLengthKm' => 980,
                'traversedKm' => 540,
                'traversedPercent' => 55,
                'remainingKm' => 440,
                'telemetryStatus' => 'Connected (99% Conf.)',
                'liveNode' => 'Eldoret-Nakuru Highway',
                'liveCoords' => '0.303° S, 36.080° E',
                'waypoints' => [
                    ['seq' => 1, 'position' => 8, 'label' => 'Mubende Estate', 'note' => 'Sept 30 ✓', 'state' => 'done'],
                    ['seq' => 2, 'position' => 30, 'label' => 'Malaba Border', 'note' => 'RECTS Seal ✓', 'state' => 'done'],
                    ['seq' => 3, 'position' => 55, 'label' => 'Nakuru Highway', 'note' => 'Speed 58 km/h', 'state' => 'current'],
                    ['seq' => 4, 'position' => 90, 'label' => 'Kilindini Berth 16', 'note' => 'ETA Oct 04', 'state' => 'projected'],
                ],
            ],
            'milestones' => [
                ['icon' => 'geo-alt', 'title' => 'GPS Checkpoint — Eldoret-Nakuru Highway', 'time' => 'Oct 02, 10:05 EAT', 'description' => 'Fleet GPS #991 reporting steady progress at 58 km/h along the designated highway corridor. No deviations from planned route.', 'meta' => 'Live Telemetry: Siginon Fleet Ops', 'current' => true],
                ['icon' => 'patch-check', 'title' => 'Border Clearance at Malaba OSBP', 'time' => 'Sept 30, 15:40 EAT', 'description' => 'Uganda Revenue Authority & Kenya Revenue Authority joint inspection cleared. RECTS electronic transit seal #UG4492 affixed, zero tamper events.'],
                ['icon' => 'tree', 'title' => 'Farmgate Collection & Estate Dispatch', 'time' => 'Sept 30, 06:00 EAT', 'description' => 'Two 20ft FCL containers (SGN-TRK-4412) loaded with Fine Robusta double lot at Mubende Estate.'],
            ],
            'telemetry' => [
                'internalTemp' => 24.8,
                'tempTarget' => 'Target: 18 - 26°C (Stable)',
                'humidity' => 54.1,
                'humidityNote' => 'Safe Hermetic (<65% max)',
                'trendDays' => ['Sep 30', 'Oct 01', 'Oct 02', 'Oct 03', 'Today (Live)'],
            ],
            'sensors' => [
                ['icon' => 'lock-fill', 'label' => 'E-Seal Tamper', 'value' => 'Locked / Secure', 'tone' => 'primary'],
                ['icon' => 'speedometer2', 'label' => 'Shock & G-Force', 'value' => '< 0.4G (Normal)', 'tone' => 'muted'],
                ['icon' => 'moisture', 'label' => 'Dry-Packs', 'value' => 'Desiccant Active', 'tone' => 'secondary'],
            ],
            'packaging' => [
                'containerWeight' => '40,000 kg Net',
                'bagsTotal' => '666 Standard Jute Sacks',
                'rows' => [
                    ['range' => 'Container A', 'subLot' => 'Sub-Lot #01 · Fine Robusta', 'mass' => '20,000 kg', 'moisture' => '12.1%', 'rfid' => 'RF-77310-UG', 'verified' => true],
                    ['range' => 'Container B', 'subLot' => 'Sub-Lot #02 · Fine Robusta', 'mass' => '20,000 kg', 'moisture' => '12.0%', 'rfid' => 'RF-77311-UG', 'verified' => true],
                ],
            ],
            'provider' => [
                'name' => 'Siginon Road Haulage',
                'badge' => 'Regional Road Carrier',
                'description' => 'Multi-axle road haulage operator handling the Mubende Estate to Mombasa Kilindini export corridor.',
                'coordinator' => ['label' => 'Fleet Dispatch Coordinator', 'name' => 'James Mwirigi', 'phone' => '+254 711 220 884', 'email' => 'dispatch@siginon.co.ke'],
                'destinationDesk' => ['label' => 'Destination Port Handling Desk', 'name' => 'Kilindini Export Terminal Desk', 'phone' => 'Direct: +254 41 222 1400', 'note' => 'Berth 16 Bonded Yard'],
            ],
            'documents' => [
                ['icon' => 'file-earmark-text', 'title' => 'Waybill', 'ref' => '#SGN-WB-99104', 'status' => 'Issued', 'statusTone' => 'primary'],
                ['icon' => 'qr-code', 'title' => 'RECTS Cargo Seal Cert', 'ref' => 'Seal-Ref #UG4492', 'status' => 'Verified', 'statusTone' => 'primary'],
                ['icon' => 'tree', 'title' => 'UCDA Phyto Certificate', 'ref' => '#CERT-UG-2026-9977', 'status' => 'Cleared', 'statusTone' => 'primary'],
            ],
            'ai' => [
                'confidence' => 94,
                'message' => 'Road corridor is tracking on schedule at a steady 58 km/h average. No congestion reported ahead on the Nakuru-Mombasa highway segment. Arrival at Kilindini Berth 16 remains within the contract window.',
                'actions' => [
                    ['icon' => 'geo-alt', 'label' => 'View Live Fleet GPS Feed'],
                    ['icon' => 'calculator', 'label' => 'Simulate Berth Slot Confirmation'],
                    ['icon' => 'send', 'label' => 'Notify Export Terminal', 'primary' => true],
                ],
            ],
            'linked' => [
                ['label' => 'Order', 'value' => 'ORD-2026-0091-B'],
                ['label' => 'Trade', 'value' => 'TRD-UG-2026-00402'],
                ['label' => 'Coffee Lot', 'value' => 'LOT-UG-RB-00502'],
                ['label' => 'Escrow Contract', 'value' => 'ESC-UG-MBA-611', 'tone' => 'secondary'],
            ],
        ];
    }

    /**
     * SHP-2026-0078 — air freight consignment, final delivery, condensed.
     *
     * @return array<string, mixed>
     */
    private static function outForDelivery(): array
    {
        return [
            'reference' => 'SHP-2026-0078',
            'status' => 'Out for Final Delivery',
            'statusTone' => 'fixed',
            'containerNumber' => 'EK-CARGO-2104',
            'masterBl' => 'EK-AWB-7730291',
            'linkedOrder' => 'ORD-2026-0078',
            'linkedTrade' => 'TRD-UG-2026-00355',
            'contractType' => 'CPT Dubai (Incoterms 2020)',
            'escrowValue' => '$28,500.00 USD',
            'corridor' => [
                'origin' => ['label' => 'Origin Processing Center', 'value' => 'Microlot Honey Station, Uganda', 'icon' => 'building'],
                'discharge' => ['label' => 'Air Cargo Discharge', 'value' => 'Dubai World Central (DWC)', 'icon' => 'pin-map-fill'],
                'consignee' => ['label' => 'Final Consignee Drop', 'value' => 'Roastery Bay 4, Dubai', 'icon' => 'shop'],
                'progressPercent' => 92,
            ],
            'metrics' => [
                ['label' => 'Estimated Arrival (ETA)', 'icon' => 'clock-history', 'value' => 'Today, 14:00', 'note' => 'Pre-Cleared DXB Customs', 'tone' => 'primary'],
                ['label' => 'Carrier & Vessel', 'icon' => 'airplane', 'value' => 'Emirates SkyCargo', 'note' => 'Flight EK-730 B777F'],
                ['label' => 'Cargo & Specification', 'icon' => 'cup-hot', 'value' => '1.5 MT (Palletized)', 'note' => 'Q90+ Microlot Honey Anaerobic · Lot #00214'],
                ['label' => 'Telemetry & E-Seal', 'icon' => 'broadcast', 'value' => 'COLD-CHAIN INTACT', 'note' => 'Climate-Controlled Hold 18°C', 'dot' => true],
            ],
            'route' => [
                'corridorLengthKm' => 3540,
                'traversedKm' => 3260,
                'traversedPercent' => 92,
                'remainingKm' => 280,
                'telemetryStatus' => 'Connected (99% Conf.)',
                'liveNode' => 'Dubai World Central (DWC)',
                'liveCoords' => '24.896° N, 55.161° E',
                'waypoints' => [
                    ['seq' => 1, 'position' => 10, 'label' => 'Entebbe (EBB)', 'note' => 'Today, 03:10 ✓', 'state' => 'done'],
                    ['seq' => 2, 'position' => 55, 'label' => 'Direct Cargo Freighter', 'note' => 'Flight EK-730 ✓', 'state' => 'done'],
                    ['seq' => 3, 'position' => 88, 'label' => 'Dubai World Central', 'note' => 'Customs Cleared', 'state' => 'current'],
                    ['seq' => 4, 'position' => 97, 'label' => 'Roastery Bay 4', 'note' => 'ETA Today 14:00', 'state' => 'projected'],
                ],
            ],
            'milestones' => [
                ['icon' => 'truck', 'title' => 'Final-Mile Delivery Dispatched to Roastery Bay 4', 'time' => 'Today, 11:20 GST', 'description' => 'Climate-controlled last-mile van en route from Dubai World Central cargo terminal to the consignee roastery, cold-chain maintained at 18°C.', 'meta' => 'Live Dispatch: DWC Ground Ops', 'current' => true],
                ['icon' => 'patch-check', 'title' => 'DXB Customs Pre-Clearance Completed', 'time' => 'Today, 08:45 GST', 'description' => 'Dubai Customs pre-cleared the air waybill ahead of physical arrival under the express cold-chain program.'],
                ['icon' => 'airplane', 'title' => 'Direct Freighter Departure — Entebbe (EBB) to Dubai (DWC)', 'time' => 'Today, 03:10 EAT', 'description' => 'Flight EK-730 (B777F) departed Entebbe International Airport with climate-controlled cargo hold stable at 18°C.'],
            ],
            'telemetry' => [
                'internalTemp' => 18.2,
                'tempTarget' => 'Target: 16 - 20°C (Stable)',
                'humidity' => 49.6,
                'humidityNote' => 'Safe Hermetic (<65% max)',
                'trendDays' => ['06:00', '09:00', '12:00', '13:00', 'Now (Live)'],
            ],
            'sensors' => [
                ['icon' => 'lock-fill', 'label' => 'E-Seal Tamper', 'value' => 'Locked / Secure', 'tone' => 'primary'],
                ['icon' => 'thermometer-half', 'label' => 'Cold-Chain Integrity', 'value' => 'Zero Deviation', 'tone' => 'primary'],
                ['icon' => 'moisture', 'label' => 'Dry-Packs', 'value' => 'Desiccant Active', 'tone' => 'secondary'],
            ],
            'packaging' => [
                'containerWeight' => '1,500 kg Net',
                'bagsTotal' => '30 Vacuum-Sealed Micro-Pallets',
                'rows' => [
                    ['range' => 'Pallets 01 – 30', 'subLot' => 'Microlot Honey Anaerobic', 'mass' => '1,500 kg', 'moisture' => '10.9%', 'rfid' => 'RF-20144-UG', 'verified' => true],
                ],
            ],
            'provider' => [
                'name' => 'Emirates SkyCargo Express (Air Freight)',
                'badge' => 'Micro-Lot Priority',
                'description' => 'Climate-controlled express air cargo carrier handling direct Entebbe to Dubai World Central micro-lot shipments.',
                'coordinator' => ['label' => 'Cargo Desk Coordinator', 'name' => 'Amina Nabirye', 'phone' => '+256 417 330 220', 'email' => 'cargo-desk@skycargo.com'],
                'destinationDesk' => ['label' => 'Destination Air Cargo Desk', 'name' => 'Dubai World Central Cargo Desk', 'phone' => 'Direct: +971 4 224 0404', 'note' => 'Cold-Chain Reception Bay 2'],
            ],
            'documents' => [
                ['icon' => 'file-earmark-text', 'title' => 'Air Waybill (AWB)', 'ref' => '#EK-AWB-7730291', 'status' => 'Validated', 'statusTone' => 'primary'],
                ['icon' => 'thermometer-half', 'title' => 'Cold-Chain Compliance Cert', 'ref' => '#CC-2026-00214', 'status' => 'Verified', 'statusTone' => 'primary'],
                ['icon' => 'tree', 'title' => 'UCDA Phyto Certificate', 'ref' => '#CERT-UG-2026-9985', 'status' => 'Cleared', 'statusTone' => 'primary'],
            ],
            'ai' => [
                'confidence' => 98,
                'message' => 'Cold-chain integrity held at zero deviation for the full flight duration. Customs pre-clearance is complete — final-mile delivery to the roastery is the only remaining step, on schedule for 14:00 today.',
                'actions' => [
                    ['icon' => 'truck', 'label' => 'Track Final-Mile Van'],
                    ['icon' => 'qr-code', 'label' => 'View Cold-Chain QR Log'],
                    ['icon' => 'send', 'label' => 'Notify Consignee', 'primary' => true],
                ],
            ],
            'linked' => [
                ['label' => 'Order', 'value' => 'ORD-2026-0078'],
                ['label' => 'Trade', 'value' => 'TRD-UG-2026-00355'],
                ['label' => 'Coffee Lot', 'value' => 'LOT-UG-AB-00214'],
                ['label' => 'Escrow Contract', 'value' => 'ESC-UG-DXB-355', 'tone' => 'secondary'],
            ],
        ];
    }
}
