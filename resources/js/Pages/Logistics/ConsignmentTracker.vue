<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

/* ── Exact-content port of the uploaded "Consignment Tracker" mockup
   (code.html + DESIGN.md), restyled with this app's own --dp-* theme
   tokens and Bootstrap Icons instead of the mockup's Tailwind palette and
   Material Symbols — same convention as Logistics/Index.vue.

   This page is intentionally 100% static: every record below is dummy
   data declared right here in the component, and the search below only
   ever matches against this local array. Nothing on this page reads from
   or writes to the database — no helper, no model, no Eloquent call. The
   `tracking` prop (set by the "Track Consignment" modal / the Logistics
   index page) only seeds which dummy record is shown first; from then on
   everything is plain client-side state. ─────────────────────────────── */
const props = defineProps({
    tracking: { type: String, default: null },
});

const dummyDirectory = [
    {
        reference: 'SHP-2026-0089',
        containerNumber: 'MSCU-9481029',
        masterBl: 'MEDUKLA88912',
        status: 'IN MARITIME TRANSIT',
        statusTone: 'primary',
        linkedOrder: 'ORD-2026-0091',
        linkedTrade: 'TRD-UG-2026-00398',
        contractType: 'CIF Jebel Ali (Incoterms 2020)',
        escrowValue: '$94,200.00 USD',
        corridor: {
            origin: { label: 'Origin Processing Center', value: 'Masaka Union Dry Mill, Uganda', icon: 'building' },
            discharge: { label: 'Maritime Discharge Port', value: 'Port of Jebel Ali (Berth 14, UAE)', icon: 'pin-map-fill' },
            consignee: { label: 'Final Consignee Drop', value: 'Al Quoz Roastery Hub, Dubai', icon: 'shop' },
            progressPercent: 70,
        },
        metrics: [
            { label: 'Estimated Arrival (ETA)', icon: 'clock-history', value: 'Oct 12, 2026 · 14:00 GST', foot: 'On Schedule (-4 hrs ahead of vessel)', footIcon: 'check-circle-fill', footTone: 'primary' },
            { label: 'Carrier & Vessel', icon: 'water', value: 'MSC ALTAIR', foot: 'Voyage UG-9418 · Managed by AGL East Africa' },
            { label: 'Cargo & Specification', icon: 'cup-hot', value: '19.2 MT (320 Bags)', foot: 'Ugandan Robusta Screen 18 · Lot #00482' },
            { label: 'Telemetry & E-Seal', icon: 'broadcast-pin', value: 'RECTS #88912 INTACT', foot: 'Temp: 22.4°C · RH: 61.2% Safe', footTone: 'primary' },
        ],
        route: {
            liveNode: 'Gulf of Oman Corridor',
            liveCoords: '18.291° N, 58.402° E',
            corridorLengthKm: '4,860 km',
            traversedKm: '3,420 km',
            traversedPercent: 70,
            remainingKm: '1,440 km',
            telemetryStatus: 'Connected (99% Conf.)',
            waypoints: [
                { n: 1, label: 'Masaka Mill', note: 'Sept 24 ✓', done: true },
                { n: 2, label: 'Kampala ICD', note: 'Phyto Cleared ✓', done: true },
                { n: 3, label: 'Malaba OSBP', note: 'RECTS Seal ✓', done: true },
                { n: 4, label: 'Naivasha SGR', note: 'Rail Linked ✓', done: true },
                { n: 5, label: 'Mombasa B16', note: 'Stowed Oct 02 ✓', done: true },
                { n: 6, label: 'Arabian Sea / Gulf of Oman', note: 'Speed: 16.4 kn · Heading: 038° NE', current: true },
                { n: 7, label: 'Jebel Ali Berth 14', note: 'ETA Oct 12', projected: true },
                { n: 8, label: 'Al Quoz Hub', note: 'Final Drop Oct 14', projected: true },
            ],
        },
        milestones: [
            { title: 'Gulf of Aden International Security Convoy', date: 'Oct 04, 08:30 EAT', desc: 'Vessel MSC Altair crossed corridor escort transit lane safely. AIS Ping received. Speed 16.4 knots. Telemetry beacon battery 94%.', meta: 'Verified by UKMTO Corridor Relay · Hash: 0x992b...a3f1', icon: 'broadcast-pin', current: true },
            { title: 'Vessel Stowed aboard MSC Altair (Berth 16 Mombasa)', date: 'Oct 02, 18:45 EAT', desc: 'Loaded onto Bay 04, Tier 02, underdeck stowage (cool climate protection). Electronic Bill of Lading (eBL #MEDUKLA88912) generated and endorsed.', meta: 'B/L Issue Agent: Mediterranean Shipping Company (Mombasa Agency)', icon: 'water' },
            { title: 'Naivasha SGR Intermodal Rail Transfer', date: 'Sept 29, 14:10 EAT', desc: 'Container MSCU-9481029 transshipped from road multi-axle carrier to Kenya Railways Standard Gauge Rail freight train #FR-881 heading direct to Port Kilindini.', icon: 'train-front' },
            { title: 'Border Clearance at Malaba OSBP', date: 'Sept 27, 09:20 EAT', desc: 'Uganda Revenue Authority & Kenya Revenue Authority joint inspection. RECTS electronic transit seal #88912 integrity validated with zero tamper events.', icon: 'shield-check' },
            { title: 'UCDA Quality & EUDR Geolocation Validation (Kampala)', date: 'Sept 25, 11:00 EAT', desc: 'Export phytosanitary certificate issued. Satellite cadastral polygons confirmed zero deforestation compliant. Green coffee grading verified Screen 18.', icon: 'clipboard-check' },
            { title: 'Farmgate Collection & Mill Dispatch', date: 'Sept 24, 07:30 EAT', desc: '320 GrainPro hermetic bags stuffed into container MSCU-9481029 at Masaka Union Dry Mill. Average moisture 12.4%. RECTS seal affixed.', icon: 'tree' },
        ],
        milestonesVerified: '6 of 8 Steps Verified',
        telemetry: {
            internalTemp: '22.4', tempNote: 'Target: 18 - 24°C (Stable)',
            humidity: '61.2', humidityNote: 'Safe Hermetic (<65% max)',
        },
        sensors: [
            { label: 'E-Seal Tamper', value: 'Locked / Secure', icon: 'lock-fill', tone: 'primary' },
            { label: 'Shock & G-Force', value: '< 0.2G (Normal)', icon: 'speedometer2' },
            { label: 'Dry-Packs', value: 'Desiccant Active', icon: 'egg-fried', tone: 'secondary' },
        ],
        packaging: {
            containerWeight: '19,200 kg Net',
            bagsTotal: '320 GrainPro Bags',
            rows: [
                { range: 'Bags 001 – 080', subLot: 'Sub-Lot #01 · Screen 18', mass: '4,800 kg', moisture: '12.3%', rfid: 'RF-99120-UG' },
                { range: 'Bags 081 – 160', subLot: 'Sub-Lot #02 · Screen 18', mass: '4,800 kg', moisture: '12.5%', rfid: 'RF-99121-UG' },
                { range: 'Bags 161 – 240', subLot: 'Sub-Lot #03 · Screen 18', mass: '4,800 kg', moisture: '12.4%', rfid: 'RF-99122-UG' },
                { range: 'Bags 241 – 320', subLot: 'Sub-Lot #04 · Screen 18', mass: '4,800 kg', moisture: '12.4%', rfid: 'RF-99123-UG' },
            ],
        },
        provider: {
            name: 'AGL East Africa (Africa Global Logistics)',
            badge: 'Accredited Corridor Carrier',
            description: 'Official freight forwarding and multimodal terminal management agent handling Masaka ICD to Jebel Ali maritime corridor.',
            coordinator: { name: 'Sarah Namubiru', phone: '+256 414 250 800', email: 'corridor-desk@agl-eastafrica.com' },
            destinationDesk: { name: 'DP World Logistics Desk (Jebel Ali T2)', phone: 'Direct: +971 4 881 5555', note: 'Radio VHF Ch. 14 / Berth 14' },
        },
        documents: [
            { icon: 'file-earmark-text', title: 'Electronic Bill of Lading (eBL)', ref: '#MEDUKLA88912', tag: 'Validated', tagTone: 'primary' },
            { icon: 'tree', title: 'UCDA Phyto Certificate', ref: '#CERT-UG-2026-9941', tag: 'Cleared', tagTone: 'primary' },
            { icon: 'globe', title: 'EUDR Cadastral Polygon', ref: 'Polygon-ID #88214', tag: 'Cryptosealed', tagTone: 'secondary' },
            { icon: 'qr-code', title: 'RECTS Cargo Seal Cert', ref: 'Seal-Ref #88912-URA', tag: 'Verified', tagTone: 'primary' },
            { icon: 'cash-coin', title: 'Commercial Invoice & Escrow', ref: '$94,200 CIF #INV-2026-0091', tag: 'Escrow Locked', tagTone: 'neutral' },
            { icon: 'shield-lock', title: 'East Africa Transit Bond', ref: 'Bond Entry #BND-KLA-1184', tag: 'Executed', tagTone: 'primary' },
        ],
        linked: [
            { label: 'Order', value: 'ORD-2026-0091' },
            { label: 'Trade', value: 'TRD-UG-2026-00398' },
            { label: 'Coffee Lot', value: 'LOT-UG-RB-00482' },
            { label: 'Batch Master', value: 'BAT-2026-0048' },
            { label: 'Commercial Offer', value: 'OFF-1048' },
            { label: 'Escrow Contract', value: 'ESC-UG-DXB-982', tone: 'secondary' },
        ],
    },
    {
        reference: 'SHP-2026-0084',
        containerNumber: 'MSK-8819034',
        masterBl: 'BL-MSK-0084771',
        status: 'CUSTOMS HOLD (MALABA)',
        statusTone: 'error',
        linkedOrder: 'ORD-2026-0084',
        linkedTrade: 'TRD-UG-2026-00341',
        contractType: 'FOB Mombasa (Incoterms 2020)',
        escrowValue: '$68,400.00 USD',
        corridor: {
            origin: { label: 'Origin Processing Center', value: 'Mbale Union Dry Mill, Uganda', icon: 'building' },
            discharge: { label: 'Maritime Discharge Port', value: 'Port of Hamburg (Waltershof, DE)', icon: 'pin-map-fill' },
            consignee: { label: 'Final Consignee Drop', value: 'Hamburg Roasters Cooperative', icon: 'shop' },
            progressPercent: 45,
        },
        metrics: [
            { label: 'Estimated Arrival (ETA)', icon: 'clock-history', value: 'Oct 28, 2026', foot: 'Delayed (+2 Days)', footIcon: 'exclamation-triangle-fill', footTone: 'error' },
            { label: 'Carrier & Vessel', icon: 'water', value: 'MAERSK EASTERN / ARAS', foot: 'Voyage MSK-0491' },
            { label: 'Cargo & Specification', icon: 'cup-hot', value: '20 MT (333 Bags)', foot: 'Bugisu AA Organic · Lot #00189' },
            { label: 'Telemetry & E-Seal', icon: 'broadcast-pin', value: 'RECTS #84771 HOLD FLAGGED', foot: '+14h OSBP dwell delay', footTone: 'error' },
        ],
        route: {
            liveNode: 'Malaba OSBP Corridor',
            liveCoords: '0.622° N, 34.275° E',
            corridorLengthKm: '5,200 km',
            traversedKm: '2,340 km',
            traversedPercent: 45,
            remainingKm: '2,860 km',
            telemetryStatus: 'Connected (94% Conf.)',
            waypoints: [
                { n: 1, label: 'Mbale Mill', note: 'Sept 18 ✓', done: true },
                { n: 2, label: 'Tororo ICD', note: 'Loaded ✓', done: true },
                { n: 3, label: 'Malaba OSBP', note: 'Hold Flagged', current: true },
                { n: 4, label: 'Mombasa B18', note: 'Pending', projected: true },
                { n: 5, label: 'Port of Hamburg', note: 'ETA Oct 28', projected: true },
            ],
        },
        milestones: [
            { title: 'Customs Hold — Documentation Review', date: 'Oct 06, 10:15 EAT', desc: 'Uganda Revenue Authority flagged a phytosanitary paperwork discrepancy for re-verification. Cargo held at bonded yard pending clearance.', meta: 'Opened by URA Malaba Station', icon: 'exclamation-triangle-fill', current: true },
            { title: 'Border Inspection at Malaba OSBP', date: 'Oct 05, 16:40 EAT', desc: 'Joint URA/KRA inspection initiated. RECTS seal #84771 scanned, awaiting manifest cross-check.', icon: 'shield-check' },
            { title: 'Naivasha SGR Intermodal Rail Transfer', date: 'Oct 01, 09:05 EAT', desc: 'Container MSK-8819034 transshipped onto Kenya Railways freight train bound for Mombasa.', icon: 'train-front' },
            { title: 'Farmgate Collection & Mill Dispatch', date: 'Sept 18, 08:00 EAT', desc: '333 GrainPro hermetic bags stuffed at Mbale Union Dry Mill. Average moisture 11.9%. RECTS seal affixed.', icon: 'tree' },
        ],
        milestonesVerified: '4 of 6 Steps Verified',
        telemetry: { internalTemp: '23.1', tempNote: 'Target: 18 - 24°C (Stable)', humidity: '58.4', humidityNote: 'Safe Hermetic (<65% max)' },
        sensors: [
            { label: 'E-Seal Tamper', value: 'Flagged / Review', icon: 'lock-fill', tone: 'error' },
            { label: 'Shock & G-Force', value: '< 0.2G (Normal)', icon: 'speedometer2' },
            { label: 'Dry-Packs', value: 'Desiccant Active', icon: 'egg-fried', tone: 'secondary' },
        ],
        packaging: {
            containerWeight: '20,000 kg Net',
            bagsTotal: '333 GrainPro Bags',
            rows: [
                { range: 'Bags 001 – 111', subLot: 'Sub-Lot #01 · AA', mass: '6,660 kg', moisture: '11.8%', rfid: 'RF-84771-UG' },
                { range: 'Bags 112 – 222', subLot: 'Sub-Lot #02 · AA', mass: '6,660 kg', moisture: '12.0%', rfid: 'RF-84772-UG' },
                { range: 'Bags 223 – 333', subLot: 'Sub-Lot #03 · AA', mass: '6,680 kg', moisture: '11.9%', rfid: 'RF-84773-UG' },
            ],
        },
        provider: {
            name: 'Maersk Eastern Africa / Aras Logistics',
            badge: 'Accredited Corridor Carrier',
            description: 'Freight forwarding agent handling Mbale ICD to Hamburg maritime corridor, including Malaba border clearance liaison.',
            coordinator: { name: 'Patrick Okello', phone: '+256 414 221 904', email: 'corridor-desk@maersk-ea.com' },
            destinationDesk: { name: 'Hamburg Port Logistics Desk (Waltershof)', phone: 'Direct: +49 40 428 47 0', note: 'Radio VHF Ch. 12' },
        },
        documents: [
            { icon: 'file-earmark-text', title: 'Bill of Lading (Draft)', ref: '#BL-MSK-0084771', tag: 'Pending', tagTone: 'neutral' },
            { icon: 'tree', title: 'UCDA Phyto Certificate', ref: '#CERT-UG-2026-8814', tag: 'Under Review', tagTone: 'error' },
            { icon: 'qr-code', title: 'RECTS Cargo Seal Cert', ref: 'Seal-Ref #84771-URA', tag: 'Flagged', tagTone: 'error' },
        ],
        linked: [
            { label: 'Order', value: 'ORD-2026-0084' },
            { label: 'Trade', value: 'TRD-UG-2026-00341' },
            { label: 'Coffee Lot', value: 'LOT-UG-AB-00189' },
            { label: 'Escrow Contract', value: 'ESC-UG-HAM-771', tone: 'secondary' },
        ],
    },
    {
        reference: 'SHP-2026-0091',
        containerNumber: 'SGN-TRK-4412',
        masterBl: 'WB-SGN-004412',
        status: 'ROAD TRANSIT (NAKURU)',
        statusTone: 'neutral',
        linkedOrder: 'ORD-2026-0091-B',
        linkedTrade: 'TRD-UG-2026-00402',
        contractType: 'FCA Kampala (Incoterms 2020)',
        escrowValue: '$51,200.00 USD',
        corridor: {
            origin: { label: 'Origin Processing Center', value: 'Mubende Estate Mill, Uganda', icon: 'building' },
            discharge: { label: 'Maritime Discharge Port', value: 'Mombasa Kilindini Berth 16, Kenya', icon: 'pin-map-fill' },
            consignee: { label: 'Final Consignee Drop', value: 'Kilindini Bonded Warehouse', icon: 'shop' },
            progressPercent: 85,
        },
        metrics: [
            { label: 'Estimated Arrival (ETA)', icon: 'clock-history', value: 'Oct 04, 2026', foot: 'On Schedule (Speed: 58 km/h)', footIcon: 'check-circle-fill', footTone: 'primary' },
            { label: 'Carrier & Vessel', icon: 'truck', value: 'SIGINON ROAD HAULAGE', foot: 'Fleet GPS #991' },
            { label: 'Cargo & Specification', icon: 'cup-hot', value: '40 MT (2x FCL 20ft)', foot: 'Fine Robusta · Lot #00502' },
            { label: 'Telemetry & E-Seal', icon: 'broadcast-pin', value: 'RECTS #UG4492 INTACT', foot: 'Temp: 21.8°C · RH: 59.0% Safe', footTone: 'primary' },
        ],
        route: {
            liveNode: 'Eldoret–Nakuru Highway',
            liveCoords: '0.303° S, 36.080° E',
            corridorLengthKm: '620 km',
            traversedKm: '527 km',
            traversedPercent: 85,
            remainingKm: '93 km',
            telemetryStatus: 'Connected (99% Conf.)',
            waypoints: [
                { n: 1, label: 'Mubende Estate', note: 'Sept 30 ✓', done: true },
                { n: 2, label: 'Kampala ICD', note: 'UCDA Cleared ✓', done: true },
                { n: 3, label: 'Malaba OSBP', note: 'Seal Verified ✓', done: true },
                { n: 4, label: 'Nakuru Highway', note: 'Speed 58 km/h', current: true },
                { n: 5, label: 'Kilindini Berth 16', note: 'ETA Oct 04', projected: true },
            ],
        },
        milestones: [
            { title: 'Eldoret–Nakuru Highway Transit', date: 'Oct 03, 13:20 EAT', desc: 'Fleet GPS #991 confirms steady progress along the A104 corridor. Average speed 58 km/h, zero route deviation.', meta: 'Tracked via Siginon Fleet Telemetry', icon: 'truck', current: true },
            { title: 'Border Clearance at Malaba OSBP', date: 'Oct 01, 11:05 EAT', desc: 'RECTS electronic transit seal #UG4492 integrity validated. Joint URA/KRA inspection passed with zero tamper events.', icon: 'shield-check' },
            { title: 'UCDA Quality Validation (Kampala)', date: 'Sept 30, 15:40 EAT', desc: 'Export documentation issued for double-FCL consignment. Grading verified Fine Robusta, zero defects over threshold.', icon: 'clipboard-check' },
            { title: 'Farmgate Collection & Mill Dispatch', date: 'Sept 30, 06:50 EAT', desc: 'Two 20ft FCL containers stuffed at Mubende Estate Mill. Average moisture 12.1%. RECTS seal affixed.', icon: 'tree' },
        ],
        milestonesVerified: '4 of 5 Steps Verified',
        telemetry: { internalTemp: '21.8', tempNote: 'Target: 18 - 24°C (Stable)', humidity: '59.0', humidityNote: 'Safe Hermetic (<65% max)' },
        sensors: [
            { label: 'E-Seal Tamper', value: 'Locked / Secure', icon: 'lock-fill', tone: 'primary' },
            { label: 'Fleet GPS Signal', value: 'Strong (991)', icon: 'broadcast' },
            { label: 'Dry-Packs', value: 'Desiccant Active', icon: 'egg-fried', tone: 'secondary' },
        ],
        packaging: {
            containerWeight: '40,000 kg Net',
            bagsTotal: '666 Jute Sacks',
            rows: [
                { range: 'FCL 1 · Bags 001 – 333', subLot: 'Sub-Lot #01 · Fine Robusta', mass: '20,000 kg', moisture: '12.0%', rfid: 'RF-4412-A-UG' },
                { range: 'FCL 2 · Bags 334 – 666', subLot: 'Sub-Lot #02 · Fine Robusta', mass: '20,000 kg', moisture: '12.2%', rfid: 'RF-4412-B-UG' },
            ],
        },
        provider: {
            name: 'Siginon Road Haulage',
            badge: 'Accredited Corridor Carrier',
            description: 'Multi-axle road haulage operator handling Mubende Estate to Mombasa Kilindini overland corridor via Malaba OSBP.',
            coordinator: { name: 'James Wanyama', phone: '+254 722 441 018', email: 'fleet-desk@siginon.com' },
            destinationDesk: { name: 'Kilindini Bonded Warehouse Desk', phone: 'Direct: +254 41 222 9981', note: 'Berth 16 Gate Office' },
        },
        documents: [
            { icon: 'file-earmark-text', title: 'Road Waybill', ref: '#WB-SGN-004412', tag: 'Active', tagTone: 'primary' },
            { icon: 'tree', title: 'UCDA Phyto Certificate', ref: '#CERT-UG-2026-9120', tag: 'Cleared', tagTone: 'primary' },
            { icon: 'qr-code', title: 'RECTS Cargo Seal Cert', ref: 'Seal-Ref #UG4492', tag: 'Verified', tagTone: 'primary' },
        ],
        linked: [
            { label: 'Order', value: 'ORD-2026-0091-B' },
            { label: 'Trade', value: 'TRD-UG-2026-00402' },
            { label: 'Coffee Lot', value: 'LOT-UG-RB-00502' },
        ],
    },
    {
        reference: 'SHP-2026-0078',
        containerNumber: 'EK-CARGO-2104',
        masterBl: 'AWB-EK-730-2104',
        status: 'OUT FOR FINAL DELIVERY',
        statusTone: 'fixed',
        linkedOrder: 'ORD-2026-0078',
        linkedTrade: 'TRD-UG-2026-00287',
        contractType: 'DAP Dubai (Incoterms 2020)',
        escrowValue: '$18,900.00 USD',
        corridor: {
            origin: { label: 'Origin Processing Center', value: 'Kapchorwa Microlot Station, Uganda', icon: 'building' },
            discharge: { label: 'Air Cargo Gateway', value: 'Dubai World Central (DWC), UAE', icon: 'pin-map-fill' },
            consignee: { label: 'Final Consignee Drop', value: 'Al Quoz Roastery Hub, Dubai', icon: 'shop' },
            progressPercent: 98,
        },
        metrics: [
            { label: 'Estimated Arrival (ETA)', icon: 'clock-history', value: 'Today, 14:00', foot: 'Pre-Cleared DXB Customs', footIcon: 'check-circle-fill', footTone: 'primary' },
            { label: 'Carrier & Vessel', icon: 'cup-hot', value: 'EMIRATES SKYCARGO', foot: 'Flight EK-730 B777F' },
            { label: 'Cargo & Specification', icon: 'cup-hot', value: '1.5 MT (30 Bags)', foot: 'Q90+ Microlot Honey Anaerobic' },
            { label: 'Telemetry & E-Seal', icon: 'broadcast-pin', value: 'COLD-CHAIN INTACT', foot: 'Temp: 18.0°C · RH: 55.0% Safe', footTone: 'primary' },
        ],
        route: {
            liveNode: 'Al Quoz Roastery Bay',
            liveCoords: '25.121° N, 55.231° E',
            corridorLengthKm: '3,980 km',
            traversedKm: '3,900 km',
            traversedPercent: 98,
            remainingKm: '80 km',
            telemetryStatus: 'Connected (99% Conf.)',
            waypoints: [
                { n: 1, label: 'Kapchorwa Station', note: 'Sept 27 ✓', done: true },
                { n: 2, label: 'Entebbe (EBB)', note: 'Loaded EK-730 ✓', done: true },
                { n: 3, label: 'Dubai DWC', note: 'Customs Cleared ✓', done: true },
                { n: 4, label: 'Al Quoz Bay 4', note: 'Unloading', current: true },
            ],
        },
        milestones: [
            { title: 'Roastery Bay 4 Unloading', date: 'Today, 11:40 GST', desc: 'Express cold-chain palletized cargo arrived at Al Quoz Roastery Hub. Final hand-off inspection in progress.', meta: 'Received by Al Quoz Receiving Dock', icon: 'shop', current: true },
            { title: 'Dubai DWC Customs Pre-Clearance', date: 'Today, 06:15 GST', desc: 'Pre-cleared under UAE express air cargo lane. Cold-chain integrity confirmed on arrival scan.', icon: 'shield-check' },
            { title: 'Air Cargo Loaded at Entebbe (EBB)', date: 'Yesterday, 22:10 EAT', desc: 'Flight EK-730 B777F departed Entebbe International with palletized microlot cargo in temperature-controlled hold.', icon: 'cup-hot' },
            { title: 'Microlot Processing & Dispatch', date: 'Sept 27, 09:00 EAT', desc: '30 vacuum-sealed bags of Q90+ anaerobic honey-processed microlot dispatched from Kapchorwa Station.', icon: 'tree' },
        ],
        milestonesVerified: '4 of 4 Steps Verified',
        telemetry: { internalTemp: '18.0', tempNote: 'Target: 16 - 20°C (Cold-Chain)', humidity: '55.0', humidityNote: 'Safe Hermetic (<65% max)' },
        sensors: [
            { label: 'Cold-Chain Lock', value: 'Locked / Secure', icon: 'lock-fill', tone: 'primary' },
            { label: 'Shock & G-Force', value: '< 0.1G (Normal)', icon: 'speedometer2' },
            { label: 'Dry-Packs', value: 'Desiccant Active', icon: 'egg-fried', tone: 'secondary' },
        ],
        packaging: {
            containerWeight: '1,500 kg Net',
            bagsTotal: '30 Vacuum-Sealed Bags',
            rows: [
                { range: 'Bags 01 – 15', subLot: 'Sub-Lot #01 · Q90+ Honey', mass: '750 kg', moisture: '10.8%', rfid: 'RF-2104-A-UG' },
                { range: 'Bags 16 – 30', subLot: 'Sub-Lot #02 · Q90+ Honey', mass: '750 kg', moisture: '10.9%', rfid: 'RF-2104-B-UG' },
            ],
        },
        provider: {
            name: 'Emirates SkyCargo',
            badge: 'Accredited Corridor Carrier',
            description: 'Express cold-chain air cargo operator handling Entebbe to Dubai World Central microlot corridor.',
            coordinator: { name: 'Fatima Al Suwaidi', phone: '+971 4 214 4444', email: 'cargo-desk@skycargo.com' },
            destinationDesk: { name: 'Al Quoz Roastery Receiving Dock', phone: 'Direct: +971 4 881 2200', note: 'Bay 4 Gate Office' },
        },
        documents: [
            { icon: 'file-earmark-text', title: 'Air Waybill (AWB)', ref: '#AWB-EK-730-2104', tag: 'Validated', tagTone: 'primary' },
            { icon: 'tree', title: 'UCDA Phyto Certificate', ref: '#CERT-UG-2026-9344', tag: 'Cleared', tagTone: 'primary' },
            { icon: 'cash-coin', title: 'Commercial Invoice & Escrow', ref: '$18,900 DAP #INV-2026-0078', tag: 'Escrow Locked', tagTone: 'neutral' },
        ],
        linked: [
            { label: 'Order', value: 'ORD-2026-0078' },
            { label: 'Trade', value: 'TRD-UG-2026-00287' },
            { label: 'Coffee Lot', value: 'LOT-UG-AB-00214' },
            { label: 'Escrow Contract', value: 'ESC-UG-DXB-287', tone: 'secondary' },
        ],
    },
];

function findDummy(query) {
    const needle = (query ?? '').trim().toUpperCase();
    if (!needle) return null;
    return dummyDirectory.find((c) => [c.reference, c.containerNumber, c.masterBl].some((v) => v?.toUpperCase() === needle)) ?? null;
}

const selectedRef = ref(props.tracking && findDummy(props.tracking) ? props.tracking : dummyDirectory[0].reference);

const displayConsignment = computed(() => findDummy(selectedRef.value));
const notFound = computed(() => selectedRef.value.trim() !== '' && !displayConsignment.value);

/* Milestones are stored most-recent-first (index 0 = current status), which
   reads naturally as a log but is backwards for a "what happened, in what
   order" timeline. Reverse to oldest → newest so the current step lands
   last, like scrolling down a shipment's actual journey. */
const chronologicalMilestones = computed(() => [...(displayConsignment.value?.milestones ?? [])].reverse());

/* The next not-yet-reached waypoint (from the corridor route map) appended
   as a greyed-out "Upcoming" step, so the timeline also answers "what's
   next" instead of stopping at "where things stand right now". */
const nextWaypoint = computed(() => displayConsignment.value?.route?.waypoints?.find((wp) => wp.projected) ?? null);

const milestoneProgress = computed(() => {
    const match = /(\d+)\s+of\s+(\d+)/.exec(displayConsignment.value?.milestonesVerified ?? '');
    if (!match) return null;
    const done = Number(match[1]);
    const total = Number(match[2]);
    return { done, total, percent: Math.round((done / total) * 100) };
});

const statusTagClass = (tone) => ({
    primary: 'ct-tag--primary',
    error: 'ct-tag--error',
    fixed: 'ct-tag--fixed',
    neutral: 'ct-tag--neutral',
}[tone] ?? 'ct-tag--neutral');

const toneTextClass = (tone) => (tone === 'error' ? 'ct-tone-error' : tone === 'primary' ? 'ct-tone-text' : '');
</script>

<template>
    <MainLayout title="Consignment Tracker">
        <div class="ct-page">
            <!-- ── Header ───────────────────────────────────────────────────── -->
            <section class="ct-headbar">
                <div class="ct-headrow">
                    <div>
                        <div class="ct-headrow__title-line">
                            <h1 class="ct-title">Consignment Tracker</h1>
                        </div>
                        <p class="ct-subtitle">Track your cargo, monitor shipment progress, and stay informed from collection to delivery</p>
                    </div>
                    <div class="ct-head-actions">
                        <button type="button" class="ct-btn ct-btn--muted"><span class="bi bi-share"></span> Share Tracking Link</button>
                        <button type="button" class="ct-btn ct-btn--muted"><span class="bi bi-bell"></span> Subscribe to Alerts</button>
                        <button type="button" class="ct-btn ct-btn--primary"><span class="bi bi-file-earmark-pdf"></span> Download Manifest &amp; Phyto (PDF)</button>
                    </div>
                </div>
            </section>

            <!-- ── Not-found state ─────────────────────────────────────────────── -->
            <section v-if="notFound" class="ct-card ct-not-found">
                <span class="bi bi-exclamation-triangle-fill"></span>
                <div>
                    <div class="ct-strong">No consignment found for "{{ selectedRef }}"</div>
                    <div class="ct-muted">Try one of the recent lookups above, or search by container number / Master B/L.</div>
                </div>
            </section>

            <template v-if="displayConsignment">
                <!-- ── Master overview card ────────────────────────────────────── -->
                <section class="ct-card ct-master">
                    <div class="ct-master__head">
                        <div class="ct-master__head-main">
                            <div class="ct-master__ref-row">
                                <span class="ct-ref">{{ displayConsignment.reference }}</span>
                                <span class="ct-tag ct-tag--status" :class="statusTagClass(displayConsignment.statusTone)"><span class="ct-dot ct-dot--sm"></span> {{ displayConsignment.status }}</span>
                                <span class="ct-tag ct-tag--mono">Container: {{ displayConsignment.containerNumber }}</span>
                            </div>
                            <div class="ct-master__meta">
                                <span><span class="bi bi-file-earmark-text"></span> Master B/L: <strong>{{ displayConsignment.masterBl }}</strong></span>
                                <span><span class="bi bi-receipt"></span> Linked Order: <strong>{{ displayConsignment.linkedOrder }}</strong></span>
                                <span><span class="bi bi-arrow-left-right"></span> Linked Trade: <strong>{{ displayConsignment.linkedTrade }}</strong></span>
                                <span><span class="bi bi-file-text"></span> Contract Type: <strong class="ct-tone-text">{{ displayConsignment.contractType }}</strong></span>
                            </div>
                        </div>
                        <div class="ct-escrow">
                            <div>
                                <span class="ct-eyebrow">Escrow Secured Value</span>
                                <span class="ct-escrow__value">{{ displayConsignment.escrowValue }}</span>
                            </div>
                            <div class="ct-escrow__icon"><span class="bi bi-lock-fill"></span></div>
                        </div>
                    </div>

                    <div class="ct-corridor-strip">
                        <div class="ct-corridor-node">
                            <div class="ct-corridor-node__icon"><span class="bi" :class="`bi-${displayConsignment.corridor.origin.icon}`"></span></div>
                            <div>
                                <span class="ct-eyebrow">{{ displayConsignment.corridor.origin.label }}</span>
                                <span class="ct-corridor-node__value">{{ displayConsignment.corridor.origin.value }}</span>
                            </div>
                        </div>
                        <div class="ct-corridor-line">
                            <div class="ct-corridor-line__track"><div class="ct-corridor-line__fill" :style="{ width: displayConsignment.corridor.progressPercent + '%' }"></div></div>
                            <span class="bi bi-water"></span>
                            <div class="ct-corridor-line__track"></div>
                        </div>
                        <div class="ct-corridor-node">
                            <div class="ct-corridor-node__icon ct-corridor-node__icon--accent"><span class="bi" :class="`bi-${displayConsignment.corridor.discharge.icon}`"></span></div>
                            <div>
                                <span class="ct-eyebrow">{{ displayConsignment.corridor.discharge.label }}</span>
                                <span class="ct-corridor-node__value">{{ displayConsignment.corridor.discharge.value }}</span>
                            </div>
                        </div>
                        <div class="ct-corridor-node">
                            <div class="ct-corridor-node__icon"><span class="bi" :class="`bi-${displayConsignment.corridor.consignee.icon}`"></span></div>
                            <div>
                                <span class="ct-eyebrow">{{ displayConsignment.corridor.consignee.label }}</span>
                                <span class="ct-corridor-node__value">{{ displayConsignment.corridor.consignee.value }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="ct-metric-grid">
                        <div v-for="m in displayConsignment.metrics" :key="m.label" class="ct-metric">
                            <div class="ct-metric__head">
                                <span class="ct-eyebrow">{{ m.label }}</span>
                                <span class="bi" :class="[`bi-${m.icon}`, 'ct-tone-text']"></span>
                            </div>
                            <div class="ct-metric__value">{{ m.value }}</div>
                            <div class="ct-metric__foot" :class="toneTextClass(m.footTone)">
                                <span v-if="m.footIcon" class="bi" :class="`bi-${m.footIcon}`"></span> {{ m.foot }}
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ── Corridor route & waypoints ──────────────────────────────── -->
                <section class="ct-card">
                    <div class="ct-card__head">
                        <div>
                            <span class="ct-eyebrow ct-eyebrow--accent">End-to-End Intermodal Transit</span>
                            <h2 class="ct-card__title">Corridor Geolocation &amp; Live AIS Telemetry</h2>
                        </div>
                        <div class="ct-live-node">
                            <span class="ct-dot"></span> Live Node: <strong>{{ displayConsignment.route.liveNode }}</strong>
                            <span class="ct-tag ct-tag--mono">{{ displayConsignment.route.liveCoords }}</span>
                        </div>
                    </div>

                    <div class="ct-route-track">
                        <div class="ct-route-track__line">
                            <div class="ct-route-track__fill" :style="{ width: displayConsignment.route.traversedPercent + '%' }"></div>
                        </div>
                        <div class="ct-route-track__nodes">
                            <div v-for="wp in displayConsignment.route.waypoints" :key="wp.n" class="ct-waypoint" :class="{ 'ct-waypoint--current': wp.current, 'ct-waypoint--projected': wp.projected }">
                                <span class="ct-waypoint__dot">{{ wp.n }}</span>
                                <p class="ct-waypoint__label">{{ wp.label }}</p>
                                <p class="ct-waypoint__note">{{ wp.note }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="ct-route-stats">
                        <div class="ct-route-stat">
                            <span class="ct-eyebrow"><span class="bi bi-rulers"></span> Total Corridor Length</span>
                            <span class="ct-route-stat__value">{{ displayConsignment.route.corridorLengthKm }}</span>
                        </div>
                        <div class="ct-route-stat">
                            <span class="ct-eyebrow"><span class="bi bi-graph-up"></span> Traversed Progress</span>
                            <div class="ct-route-stat__row">
                                <span class="ct-route-stat__value ct-tone-text">{{ displayConsignment.route.traversedKm }} ({{ displayConsignment.route.traversedPercent }}%)</span>
                                <div class="ct-route-stat__bar"><div :style="{ width: displayConsignment.route.traversedPercent + '%' }"></div></div>
                            </div>
                        </div>
                        <div class="ct-route-stat">
                            <span class="ct-eyebrow"><span class="bi bi-signpost-split"></span> Distance Remaining</span>
                            <span class="ct-route-stat__value">{{ displayConsignment.route.remainingKm }}</span>
                        </div>
                        <div class="ct-route-stat">
                            <span class="ct-eyebrow"><span class="bi bi-broadcast"></span> Maritime AIS Telemetry</span>
                            <span class="ct-route-stat__value ct-tone-text"><span class="bi bi-wifi"></span> {{ displayConsignment.route.telemetryStatus }}</span>
                        </div>
                    </div>
                </section>

                <!-- ── Milestone timeline + telemetry split ────────────────────── -->
                <div class="ct-split">
                    <section class="ct-card ct-split__main">
                        <div class="ct-card__head">
                            <div>
                                <span class="ct-eyebrow ct-eyebrow--accent"><span class="bi bi-link-45deg"></span> Chain of Custody &amp; Hand-offs</span>
                                <h2 class="ct-card__title">Shipment Journey Timeline</h2>
                            </div>
                            <span class="ct-tag ct-tag--neutral">{{ displayConsignment.milestonesVerified }}</span>
                        </div>

                        <div v-if="milestoneProgress" class="ct-progress">
                            <div class="ct-progress__bar"><div class="ct-progress__fill" :style="{ width: milestoneProgress.percent + '%' }"></div></div>
                            <span class="ct-progress__label">{{ milestoneProgress.done }} of {{ milestoneProgress.total }} custody hand-offs verified · reads oldest → newest below</span>
                        </div>

                        <div class="ct-timeline">
                            <div v-for="(ms, i) in chronologicalMilestones" :key="i" class="ct-timeline__item" :class="{ 'ct-timeline__item--current': ms.current }">
                                <div class="ct-timeline__dot" :class="{ 'ct-timeline__dot--current': ms.current }">
                                    <span class="bi" :class="ms.current ? 'bi-broadcast' : 'bi-check-lg'"></span>
                                </div>
                                <div class="ct-timeline__card" :class="{ 'ct-timeline__card--current': ms.current }">
                                    <span class="ct-timeline__status" :class="ms.current ? 'ct-timeline__status--current' : 'ct-timeline__status--done'">
                                        <span class="bi" :class="ms.current ? 'bi-broadcast' : 'bi-check-circle-fill'"></span>
                                        {{ ms.current ? 'Current Status' : 'Completed' }}
                                    </span>
                                    <div class="ct-timeline__row">
                                        <span class="ct-strong">{{ ms.title }}</span>
                                        <span class="ct-timeline__date" :class="{ 'ct-tone-text': ms.current }">{{ ms.date }}</span>
                                    </div>
                                    <p class="ct-timeline__desc">{{ ms.desc }}</p>
                                    <div v-if="ms.meta" class="ct-timeline__footmeta"><span class="bi bi-shield-check"></span> {{ ms.meta }}</div>
                                </div>
                            </div>

                            <div v-if="nextWaypoint" class="ct-timeline__item ct-timeline__item--upcoming">
                                <div class="ct-timeline__dot ct-timeline__dot--upcoming"><span class="bi bi-hourglass-split"></span></div>
                                <div class="ct-timeline__card ct-timeline__card--upcoming">
                                    <span class="ct-timeline__status ct-timeline__status--upcoming"><span class="bi bi-signpost-split"></span> Upcoming — Not Yet Reached</span>
                                    <div class="ct-timeline__row">
                                        <span class="ct-strong ct-muted">{{ nextWaypoint.label }}</span>
                                        <span class="ct-timeline__date ct-muted">{{ nextWaypoint.note }}</span>
                                    </div>
                                    <p class="ct-timeline__desc">Next scheduled hand-off on this corridor — not yet confirmed.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="ct-split__side">
                        <section class="ct-card">
                            <div class="ct-card__head">
                                <div>
                                    <span class="ct-eyebrow ct-eyebrow--accent">Real-Time Atmosphere Sensing</span>
                                    <h2 class="ct-card__title">Container Microclimate</h2>
                                </div>
                                <span class="ct-ping"></span>
                            </div>
                            <div class="ct-telemetry-grid">
                                <div class="ct-telemetry-card">
                                    <span class="ct-eyebrow">Internal Air Temp</span>
                                    <div class="ct-telemetry-card__value">{{ displayConsignment.telemetry.internalTemp }}<span class="ct-telemetry-card__unit">°C</span></div>
                                    <span class="ct-telemetry-card__foot ct-tone-text"><span class="bi bi-dash"></span> {{ displayConsignment.telemetry.tempNote }}</span>
                                </div>
                                <div class="ct-telemetry-card">
                                    <span class="ct-eyebrow">Relative Humidity (RH)</span>
                                    <div class="ct-telemetry-card__value ct-tone-text">{{ displayConsignment.telemetry.humidity }}<span class="ct-telemetry-card__unit ct-tone-text">%</span></div>
                                    <span class="ct-telemetry-card__foot ct-tone-text"><span class="bi bi-shield-fill-check"></span> {{ displayConsignment.telemetry.humidityNote }}</span>
                                </div>
                            </div>
                            <div class="ct-sensor-row">
                                <div v-for="s in displayConsignment.sensors" :key="s.label" class="ct-sensor">
                                    <span class="bi" :class="[`bi-${s.icon}`, s.tone === 'primary' ? 'ct-tone-text' : s.tone === 'secondary' ? 'ct-tone-secondary' : s.tone === 'error' ? 'ct-tone-error' : '']"></span>
                                    <div class="ct-sensor__label">{{ s.label }}</div>
                                    <div class="ct-sensor__value" :class="s.tone === 'error' ? 'ct-tone-error' : s.tone === 'secondary' ? 'ct-tone-secondary' : 'ct-tone-text'">{{ s.value }}</div>
                                </div>
                            </div>
                        </section>

                        <!-- ── Packaging manifest ──────────────────────────────────── -->
                        <section class="ct-card">
                            <div class="ct-card__head">
                                <div>
                                    <span class="ct-eyebrow ct-eyebrow--accent">Hermetic Packaging Manifest</span>
                                    <h2 class="ct-card__title">Stowage Sub-Lot &amp; RFID Breakdown</h2>
                                </div>
                            </div>
                            <div class="ct-manifest-tags">
                                <span class="ct-tag ct-tag--neutral">Container Weight: <strong>{{ displayConsignment.packaging.containerWeight }}</strong></span>
                                <span class="ct-tag ct-tag--fixed">{{ displayConsignment.packaging.bagsTotal }}</span>
                            </div>
                            <div class="ct-table-wrap">
                                <table class="ct-table">
                                    <thead>
                                        <tr>
                                            <th>Bag Sequence Range</th>
                                            <th>Sub-Lot Ref</th>
                                            <th>Net Mass</th>
                                            <th>Grain Moisture</th>
                                            <th>RFID Barcode / Tag</th>
                                            <th class="ct-table__end">Physical Verification</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="row in displayConsignment.packaging.rows" :key="row.range">
                                            <td class="ct-mono ct-strong">{{ row.range }}</td>
                                            <td>{{ row.subLot }}</td>
                                            <td>{{ row.mass }}</td>
                                            <td class="ct-tone-text ct-strong">{{ row.moisture }}</td>
                                            <td class="ct-mono ct-muted">{{ row.rfid }}</td>
                                            <td class="ct-table__end"><span class="ct-verified"><span class="bi bi-check-circle-fill"></span> Inspected &amp; Sealed</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>

                <!-- ── Provider dossier ────────────────────────────────────────── -->
                <section class="ct-card ct-provider">
                    <div class="ct-provider__main">
                        <div class="ct-provider__icon"><span class="bi bi-truck"></span></div>
                        <div>
                            <div class="ct-provider__name-row">
                                <h3 class="ct-provider__name">{{ displayConsignment.provider.name }}</h3>
                                <span class="ct-tag ct-tag--fixed">{{ displayConsignment.provider.badge }}</span>
                            </div>
                            <p class="ct-provider__desc">{{ displayConsignment.provider.description }}</p>
                            <div class="ct-provider__contacts">
                                <div class="ct-provider__contact">
                                    <span class="ct-eyebrow"><span class="bi bi-person-badge"></span> Corridor Coordinator</span>
                                    <span class="ct-strong">{{ displayConsignment.provider.coordinator.name }}</span>
                                    <span class="ct-mono ct-muted"><span class="bi bi-telephone"></span> {{ displayConsignment.provider.coordinator.phone }}</span>
                                    <span class="ct-tone-text"><span class="bi bi-envelope"></span> {{ displayConsignment.provider.coordinator.email }}</span>
                                </div>
                                <div class="ct-provider__contact">
                                    <span class="ct-eyebrow"><span class="bi bi-building"></span> Destination Handling Desk</span>
                                    <span class="ct-strong">{{ displayConsignment.provider.destinationDesk.name }}</span>
                                    <span class="ct-mono ct-muted"><span class="bi bi-telephone"></span> {{ displayConsignment.provider.destinationDesk.phone }}</span>
                                    <span class="ct-muted"><span class="bi bi-broadcast"></span> {{ displayConsignment.provider.destinationDesk.note }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ct-provider__actions">
                        <button type="button" class="ct-btn ct-btn--primary"><span class="bi bi-chat-dots"></span> Message Provider</button>
                        <button type="button" class="ct-btn ct-btn--muted"><span class="bi bi-telephone"></span> Call Desk</button>
                        <button type="button" class="ct-btn ct-btn--danger"><span class="bi bi-exclamation-triangle"></span> File Query</button>
                    </div>
                </section>

                <!-- ── Documents ────────────────────────────────────────────────── -->
                <section class="ct-card">
                    <div class="ct-card__head">
                        <div>
                            <span class="ct-eyebrow ct-eyebrow--accent">Digital Trade Documentation</span>
                            <h2 class="ct-card__title">Verified Certificates &amp; Customs Packets</h2>
                        </div>
                        <button type="button" class="ct-link-btn"><span class="bi bi-download"></span> Download All As ZIP</button>
                    </div>
                    <div class="ct-doc-grid">
                        <div v-for="d in displayConsignment.documents" :key="d.title" class="ct-doc">
                            <div class="ct-doc__head">
                                <div class="ct-doc__title-row">
                                    <span class="bi" :class="[`bi-${d.icon}`, 'ct-tone-text']" style="font-size: 20px;"></span>
                                    <div>
                                        <span class="ct-strong ct-small">{{ d.title }}</span>
                                        <span class="ct-mono ct-muted ct-tiny">{{ d.ref }}</span>
                                    </div>
                                </div>
                                <span class="ct-tag" :class="statusTagClass(d.tagTone)">{{ d.tag }}</span>
                            </div>
                            <div class="ct-doc__actions">
                                <a href="#" class="ct-tone-text ct-strong"><span class="bi bi-eye"></span> View</a>
                                <a href="#" class="ct-muted"><span class="bi bi-download"></span> Download</a>
                                <button type="button" class="ct-mono ct-tiny ct-verify-btn"><span class="bi bi-shield-check"></span> Verify Hash</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ── Linked records ──────────────────────────────────────────── -->
                <section class="ct-card ct-linked">
                    <span class="ct-eyebrow"><span class="bi bi-link-45deg"></span> Linked Trading Graph:</span>
                    <div class="ct-linked__chips">
                        <span v-for="l in displayConsignment.linked" :key="l.label" class="ct-linked__chip">
                            <span class="ct-muted">{{ l.label }}:</span>
                            <span class="ct-mono ct-strong" :class="l.tone === 'secondary' ? 'ct-tone-secondary' : 'ct-tone-text'">{{ l.value }}</span>
                        </span>
                    </div>
                </section>
            </template>
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }

.ct-page { font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 24px; color: var(--dp-on-surface); }
.ct-mono { font-family: var(--dp-font-mono); }
.ct-muted { color: var(--dp-on-surface-variant); }
.ct-strong { font-weight: 700; color: var(--dp-on-surface); }
.ct-small { font-size: 11px; }
.ct-tiny { font-size: 10px; }
.ct-tone-text { color: var(--dp-primary); }
.ct-tone-secondary { color: var(--dp-on-secondary-container); }
.ct-tone-error { color: var(--dp-error); }
.ct-eyebrow { display: block; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); }
.ct-eyebrow .bi { font-size: 11px; margin-right: 3px; }
.ct-eyebrow--accent { color: var(--dp-on-secondary-container); margin-bottom: 2px; }

/* Breadcrumb + header */
.ct-headbar { display: flex; flex-direction: column; gap: 14px; }
.ct-headrow { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.ct-headrow__title-line { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.ct-title { font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; color: var(--dp-on-surface); margin: 0; }
.ct-subtitle { font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); margin: 6px 0 0; line-height: 1.5; }
.ct-dot { width: 7px; height: 7px; border-radius: 999px; background: var(--dp-primary); flex-shrink: 0; }
.ct-dot--sm { width: 6px; height: 6px; }
.ct-ping { width: 10px; height: 10px; border-radius: 999px; background: var(--dp-primary); animation: ct-ping 1.6s cubic-bezier(0, 0, .2, 1) infinite; }
@keyframes ct-ping { 75%, 100% { transform: scale(1.8); opacity: 0; } }

.ct-head-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.ct-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; padding: 0 16px; border-radius: 8px; border: none; font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; white-space: nowrap; font-family: var(--dp-font-sans); transition: opacity .12s ease, background .12s ease; }
.ct-btn .bi { font-size: 16px; }
.ct-btn--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.ct-btn--primary:hover { opacity: .9; }
.ct-btn--muted { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.ct-btn--muted:hover { background: var(--dp-surface-container-highest); }
.ct-btn--danger { background: var(--dp-surface-container-high); color: var(--dp-error); }
.ct-btn--danger:hover { background: var(--dp-error-container); }

/* Card shell */
.ct-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; gap: 16px; }
.ct-card__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.ct-card__title { font-size: .875rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }

.ct-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 4px; font-size: 9.5px; font-weight: 800; white-space: nowrap; background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.ct-tag--primary { background: var(--dp-primary); color: var(--dp-on-primary); }
.ct-tag--fixed { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); }
.ct-tag--secondary { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.ct-tag--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.ct-tag--error { background: var(--dp-error); color: #fff; }
.ct-tag--mono { font-family: var(--dp-font-mono); background: var(--dp-surface-container); color: var(--dp-on-surface-variant); }
.ct-tag--status { font-size: 11px; padding: 3px 10px; }

/* Not found */
.ct-not-found { flex-direction: row; align-items: center; gap: 14px; background: var(--dp-error-container); border-color: transparent; }
.ct-not-found > .bi { font-size: 22px; color: var(--dp-error); }

/* Master card */
.ct-master__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 16px; border-bottom: 1px solid var(--dp-outline-variant); }
.ct-master__head-main { display: flex; flex-direction: column; gap: 10px; }
.ct-master__ref-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.ct-ref { font-size: 1.15rem; font-weight: 800; color: var(--dp-on-surface); }
.ct-master__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; font-size: 11.5px; color: var(--dp-on-surface-variant); }
.ct-master__meta .bi { font-size: 12px; margin-right: 2px; color: var(--dp-on-surface-variant); }
.ct-escrow { display: flex; align-items: center; gap: 10px; }
.ct-escrow__value { display: block; font-size: 1.1rem; font-weight: 800; color: var(--dp-on-surface); }
.ct-escrow__icon { width: 38px; height: 38px; border-radius: 8px; background: var(--dp-primary-fixed); color: var(--dp-primary); display: flex; align-items: center; justify-content: center; }

.ct-corridor-strip { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.ct-corridor-node { display: flex; align-items: center; gap: 10px; min-width: 180px; }
.ct-corridor-node__icon { width: 32px; height: 32px; border-radius: 7px; background: var(--dp-surface-container-high); color: var(--dp-on-secondary-container); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ct-corridor-node__icon--accent { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); }
.ct-corridor-node__value { font-size: 11.5px; font-weight: 700; color: var(--dp-on-surface); }
.ct-corridor-line { display: flex; align-items: center; flex: 1; max-width: 260px; gap: 4px; color: var(--dp-on-surface-variant); }
.ct-corridor-line .bi { color: var(--dp-primary); font-size: 16px; margin: 0 2px; }
.ct-corridor-line__track { flex: 1; height: 2px; background: var(--dp-surface-container-highest); position: relative; border-radius: 999px; overflow: hidden; }
.ct-corridor-line__fill { position: absolute; inset: 0; width: 0; background: var(--dp-primary); }

.ct-metric-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
.ct-metric { background: var(--dp-surface-container-low); border-radius: 8px; padding: 14px; }
.ct-metric__head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
.ct-metric__head .bi { font-size: 16px; }
.ct-metric__value { font-size: .95rem; font-weight: 800; color: var(--dp-on-surface); }
.ct-metric__foot { font-size: 10.5px; font-weight: 600; margin-top: 6px; color: var(--dp-on-surface-variant); display: flex; align-items: center; gap: 4px; }

/* Route track (simplified, data-driven replacement for the mockup's pixel-positioned SVG) */
.ct-live-node { display: flex; align-items: center; gap: 8px; font-size: 11.5px; color: var(--dp-on-surface-variant); }
.ct-route-track { background: var(--dp-surface-container-low); border-radius: 10px; padding: 24px 20px 16px; overflow-x: auto; }
.ct-route-track__line { height: 3px; background: var(--dp-surface-container-highest); border-radius: 999px; position: relative; margin: 0 10px 28px; min-width: 640px; }
.ct-route-track__fill { position: absolute; inset: 0; width: 0; background: var(--dp-primary); border-radius: 999px; }
.ct-route-track__nodes { display: flex; justify-content: space-between; gap: 8px; min-width: 640px; }
.ct-waypoint { flex: 1; text-align: center; min-width: 70px; }
.ct-waypoint__dot { display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 10px; font-weight: 800; }
.ct-waypoint--projected .ct-waypoint__dot { background: var(--dp-surface-container-highest); color: var(--dp-on-surface); }
.ct-waypoint--current .ct-waypoint__dot { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); box-shadow: 0 0 0 4px color-mix(in srgb, var(--dp-primary-fixed) 50%, transparent); }
.ct-waypoint__label { font-size: 10px; font-weight: 700; color: var(--dp-on-surface); margin: 5px 0 1px; line-height: 1.25; }
.ct-waypoint__note { font-size: 9px; color: var(--dp-on-surface-variant); margin: 0; }
.ct-waypoint--current .ct-waypoint__note { color: var(--dp-primary); font-weight: 700; }

.ct-route-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
.ct-route-stat { background: var(--dp-surface-container-low); border-radius: 8px; padding: 12px; }
.ct-route-stat__value { font-size: .85rem; font-weight: 700; color: var(--dp-on-surface); }
.ct-route-stat__row { display: flex; align-items: center; gap: 10px; margin-top: 2px; }
.ct-route-stat__bar { width: 50px; height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; }
.ct-route-stat__bar div { height: 100%; background: var(--dp-primary); }

/* Split: timeline + telemetry */
.ct-split { display: grid; grid-template-columns: minmax(0, 7fr) minmax(260px, 5fr); gap: 16px; align-items: start; }
.ct-split__main, .ct-split__side { min-width: 0; }
.ct-split__side { display: flex; flex-direction: column; gap: 16px; }
@media (max-width: 1024px) { .ct-split { grid-template-columns: 1fr; } }

/* Progress summary above the timeline */
.ct-progress { display: flex; flex-direction: column; gap: 6px; }
.ct-progress__bar { height: 6px; border-radius: 999px; background: var(--dp-surface-container-high); overflow: hidden; }
.ct-progress__fill { height: 100%; background: var(--dp-primary); border-radius: 999px; transition: width .2s ease; }
.ct-progress__label { font-size: 10.5px; color: var(--dp-on-surface-variant); }

.ct-timeline { display: flex; flex-direction: column; gap: 18px; padding-left: 22px; position: relative; }
.ct-timeline::before { content: ''; position: absolute; left: 9px; top: 6px; bottom: 6px; width: 2px; background: var(--dp-surface-container-highest); }
.ct-timeline__item { position: relative; }
.ct-timeline__dot { position: absolute; left: -22px; top: 2px; width: 19px; height: 19px; border-radius: 999px; background: var(--dp-primary-fixed); color: var(--dp-primary); display: flex; align-items: center; justify-content: center; font-size: 10px; }
.ct-timeline__dot--current { background: var(--dp-primary); color: var(--dp-on-primary); box-shadow: 0 0 0 4px color-mix(in srgb, var(--dp-primary-fixed) 60%, transparent); }
.ct-timeline__dot--upcoming { background: var(--dp-surface-container-highest); color: var(--dp-on-surface-variant); }
.ct-timeline__card { background: var(--dp-surface-container-low); border-radius: 8px; padding: 12px 14px; }
.ct-timeline__card--current { background: var(--dp-primary-container); }
.ct-timeline__card--current .ct-strong { color: var(--dp-on-primary-container); }
.ct-timeline__card--upcoming { background: transparent; border: 1px dashed var(--dp-outline-variant); }
.ct-timeline__item--upcoming { opacity: .8; }
.ct-timeline__status { display: inline-flex; align-items: center; gap: 4px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 6px; }
.ct-timeline__status--done { color: var(--dp-primary); }
.ct-timeline__status--current { color: var(--dp-on-primary-container); }
.ct-timeline__status--upcoming { color: var(--dp-on-surface-variant); }
.ct-timeline__row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 4px; }
.ct-timeline__date { font-size: 10.5px; font-weight: 700; color: var(--dp-on-surface-variant); }
.ct-timeline__desc { font-size: 11.5px; color: var(--dp-on-surface-variant); margin: 0; line-height: 1.5; }
.ct-timeline__card--current .ct-timeline__desc { color: var(--dp-on-primary-container); }
.ct-timeline__footmeta { margin-top: 6px; font-size: 10px; color: var(--dp-on-surface-variant); display: flex; align-items: center; gap: 4px; }

.ct-telemetry-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.ct-telemetry-card { background: var(--dp-surface-container-low); border-radius: 8px; padding: 12px; }
.ct-telemetry-card__value { font-size: 1.5rem; font-weight: 800; color: var(--dp-on-surface); margin-top: 2px; }
.ct-telemetry-card__unit { font-size: 11px; font-weight: 600; }
.ct-telemetry-card__foot { display: block; font-size: 10px; font-weight: 700; margin-top: 6px; }
.ct-sensor-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.ct-sensor { background: var(--dp-surface-container-low); border-radius: 8px; padding: 10px; text-align: center; }
.ct-sensor .bi { font-size: 16px; }
.ct-sensor__label { font-size: 9.5px; font-weight: 700; color: var(--dp-on-surface); margin-top: 4px; }
.ct-sensor__value { font-size: 9px; font-weight: 700; margin-top: 2px; }

/* Packaging manifest */
.ct-manifest-tags { display: flex; align-items: center; gap: 8px; }
.ct-table-wrap { overflow-x: auto; margin: 0 -20px; width: calc(100% + 40px); }
.ct-table { width: 100%; min-width: 640px; border-collapse: collapse; text-align: left; font-size: var(--dp-content-font-size); }
.ct-table thead tr { background: var(--dp-surface-container-low); }
.ct-table th { padding: 10px 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; color: var(--dp-on-surface-variant); }
.ct-table th:first-child { border-radius: 8px 0 0 8px; padding-left: 20px; }
.ct-table th:last-child { border-radius: 0 8px 8px 0; padding-right: 20px; }
.ct-table td { padding: 12px; vertical-align: middle; border-bottom: 1px solid var(--dp-outline-variant); }
.ct-table td:first-child { padding-left: 20px; }
.ct-table td:last-child { padding-right: 20px; }
.ct-table tbody tr:last-child td { border-bottom: none; }
.ct-table__end { text-align: right; }
.ct-verified { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; color: var(--dp-primary); }

/* Provider dossier */
.ct-provider { flex-direction: row; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 20px; }
.ct-provider__main { display: flex; align-items: flex-start; gap: 14px; max-width: 640px; }
.ct-provider__icon { width: 44px; height: 44px; border-radius: 8px; background: var(--dp-surface-container-high); color: var(--dp-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ct-provider__icon .bi { font-size: 22px; }
.ct-provider__name-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.ct-provider__name { font-size: .9rem; font-weight: 800; color: var(--dp-on-surface); margin: 0; }
.ct-provider__desc { font-size: 11.5px; color: var(--dp-on-surface-variant); margin: 6px 0 0; line-height: 1.5; }
.ct-provider__contacts { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 14px; }
.ct-provider__contact { background: var(--dp-surface-container-low); border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 2px; font-size: 11px; }
.ct-provider__contact .bi { font-size: 11px; margin-right: 3px; }
.ct-provider__actions { display: flex; flex-direction: column; gap: 8px; width: 190px; }
@media (max-width: 640px) { .ct-provider__contacts { grid-template-columns: 1fr; } .ct-provider__actions { width: 100%; flex-direction: row; } }

/* Documents */
.ct-link-btn { display: inline-flex; align-items: center; gap: 5px; border: none; background: transparent; color: var(--dp-primary); font-size: 11.5px; font-weight: 700; cursor: pointer; font-family: var(--dp-font-sans); }
.ct-link-btn:hover { text-decoration: underline; }
.ct-doc-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.ct-doc { background: var(--dp-surface-container-low); border-radius: 8px; padding: 14px; display: flex; flex-direction: column; justify-content: space-between; gap: 10px; }
.ct-doc__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.ct-doc__title-row { display: flex; align-items: center; gap: 10px; }
.ct-doc__title-row > div { display: flex; flex-direction: column; gap: 2px; }
.ct-doc__actions { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 8px; border-top: 1px solid var(--dp-outline-variant); font-size: 11px; }
.ct-doc__actions a, .ct-doc__actions button { display: inline-flex; align-items: center; gap: 4px; }
.ct-doc__actions a { text-decoration: none; }
.ct-doc__actions a:hover { text-decoration: underline; }
.ct-doc__actions .bi { font-size: 12px; }
.ct-verify-btn { border: none; background: transparent; cursor: pointer; padding: 0; color: var(--dp-on-surface-variant); }
.ct-verify-btn:hover { color: var(--dp-primary); }

/* Linked records */
.ct-linked { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.ct-linked__chips { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.ct-linked__chip { display: inline-flex; align-items: center; gap: 5px; padding: 6px 10px; border-radius: 6px; background: var(--dp-surface-container-low); font-size: 11px; }

@media (max-width: 640px) {
    .ct-head-actions { width: 100%; }
    .ct-head-actions .ct-btn { flex: 1; justify-content: center; }
    .ct-telemetry-grid, .ct-sensor-row { grid-template-columns: 1fr 1fr; }
}
</style>
