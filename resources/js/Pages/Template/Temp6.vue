<script setup>
import { computed, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const toastMessage = ref('');
const activeCopilotOutput = ref(
    'FMR-UG-000184 (John Bosco Kato) holds Tier-3 verification across NIRA, biometrics, Masaka cadastral deeds, and MTN MoMo escrow with zero EUDR deforestation flags.'
);

const farmer = {
    id: 'FMR-UG-000184',
    fullName: 'John Bosco Kato',
    role: 'Smallholder Master Producer',
    coop: 'Masaka Coffee Farmers Co-op',
    union: 'Masaka District Union (MDCPU)',
    nationality: 'Ugandan',
    dob: '14 Mar 1982',
    nin: 'CM8204••••••4821',
    gender: 'Male',
    phone: '+256 772 ••••48',
    authority: 'UCDA & Bean Origin',
    areaHa: 5.6,
    plotsCount: 2,
    annualHarvest: '18.5 MT Cherry',
    issued: '12 JAN 2025',
    renewal: '12 JAN 2028',
    chainAnchor: '0x78aF...9e21',
    mrz: 'UCDA-PROV<<KATO<<JOHN<<BOSCO<<<<<<<<<<<<FMR000184UG99',
    portraitUrl:
        'https://lh3.googleusercontent.com/aida-public/AB6AXuCJPODskHr-xQKcsSUkDzIem-Jj7V0N0OCkv-OG8I3ZckJWH2iuXhE0gOqaIJUX66YJ8fi8Mz2jITYMT2qDzMyLdzZTdoy3HCcAN7lyh4Fy9nVP-fKAsmDeucWjrJvExjA2cXhnpq2EmESBZCSk3bVsw0-V0Nej1WoOgby_gpwNc2uHUIlk3o8Pq-yyEkHorfcw91-_lyTpH2FMDE3c2OIWnsOjQ-uxBWW32DzA7sNYRuZQf8-j8zEFwQ',
    language: 'Luganda / English',
    category: 'Smallholder Producer',
    tenureYears: '22 Years (2nd Generation)',
    dependents: '6 Registered Dependents',
    literacy: 'High (USSD & App Enabled)',
    location: {
        country: 'Uganda',
        region: 'Central (Buganda)',
        district: 'Masaka',
        subCounty: 'Buwunga',
        parish: 'Mazigo',
        village: 'Kyamuyimbwa',
        gps: '-0.334112° S, 31.738924° E',
        elevation: '1,280m ASL · Lake Victoria Basin',
    },
};

const verificationChecks = [
    { vector: 'Ugandan National ID (NIRA)', ref: 'CM8204••••••4821', source: 'NIRA API Gateway Match', timestamp: '14 Jan 2024, 11:20 EAT', verifier: 'Grace Nabakooza (UCDA)', status: 'Verified', icon: 'bi-person-vcard', tone: 'success' },
    { vector: 'Biometric Live Facial & Thumbprint', ref: 'BIO-HASH: #8F22-A9B1', source: 'Field Agent Handheld Terminal', timestamp: '15 Jan 2024, 09:45 EAT', verifier: 'Edward Mukasa (BO Officer)', status: 'Match 99.4%', icon: 'bi-fingerprint', tone: 'info' },
    { vector: 'Cadastral Land Title & Customary Tenure', ref: 'DEED-BUW-88219', source: 'Ministry of Lands, Housing & Urban Dev', timestamp: '18 Feb 2024, 14:10 EAT', verifier: 'Masaka District Land Board', status: 'Verified Title', icon: 'bi-map', tone: 'warning' },
    { vector: 'UCDA Coffee Producer License', ref: 'LIC-UCDA-2024-884', source: 'Uganda Coffee Development Authority', timestamp: '02 Mar 2024, 16:30 EAT', verifier: 'Central Registry Desk', status: 'Active License', icon: 'bi-award', tone: 'success' },
    { vector: 'Mobile Money Wallet (Settlement Escrow)', ref: 'MTN MoMo: 256772••••48', source: 'MTN Uganda Financial Telecom Escrow', timestamp: '12 Jan 2025, 08:15 EAT', verifier: 'Automated KYC Daemon', status: 'Wallet Linked', icon: 'bi-phone', tone: 'warning' },
];

const agronomicBadges = [
    { label: 'Shade-Grown Agroforestry', icon: 'bi-tree', tone: 'success' },
    { label: 'Rainfed & Mulched', icon: 'bi-droplet', tone: 'info' },
    { label: 'Zero Synthetic Herbicide', icon: 'bi-shield-check', tone: 'warning' },
    { label: 'African Raised Bed Sun Drying', icon: 'bi-sun', tone: 'neutral' },
];

const farmParcels = [
    {
        code: 'FARM-UG-00281',
        name: 'Kato Family Homestead & Canopy Plot',
        tenure: 'Verified Freehold',
        tenureType: 'success',
        totalArea: '4.50 Hectares',
        canopy: '3.80 Hectares',
        variety: 'Robusta Indigenous Old Strains',
        inventory: '14.2 MT Cherry',
        eudr: '0.00 (Zero Deforestation)',
        trees: '~3,600 Plants',
        vertices: 'Polygon: 18 Vertices Georeferenced',
    },
    {
        code: 'FARM-UG-00419',
        name: 'Buwunga Agroforest Plot B',
        tenure: 'Customary Leasehold',
        tenureType: 'info',
        totalArea: '2.00 Hectares',
        canopy: '1.80 Hectares',
        variety: 'Clonal Coffee (Screen 18 Clones)',
        inventory: '6.5 MT Cherry',
        eudr: '0.00 (Zero Deforestation)',
        trees: '~1,900 Plants',
        vertices: 'Polygon: 12 Vertices Georeferenced',
    },
];

const bridgeSteps = [
    { step: '1. Farmer', title: 'John Bosco Kato', meta: 'FMR-UG-000184', icon: 'bi-person', featured: 'soft' },
    { step: '2. Farms', title: '2 Registered Plots', meta: '5.6 Ha Total', icon: 'bi-tree', featured: 'none' },
    { step: '3. Harvests', title: '14 Batches Logged', meta: '2024/2025 Crop', icon: 'bi-basket', featured: 'none' },
    { step: '4. Collections', title: '32 Scale Slips', meta: 'MoMo Auto-Paid', icon: 'bi-receipt', featured: 'none' },
    { step: '5. Central Lots', title: '8 Milling Lots', meta: 'Masaka Hub', icon: 'bi-layers', featured: 'none' },
    { step: '6. Export', title: '4 Tokenized Lots', meta: 'EUDR Verified', icon: 'bi-globe2', featured: 'dark' },
];

const documents = [
    { title: 'National Identification (NIRA Certified Scan)', meta: 'SHA256: 4a2f8c...9021 · Valid thru 2032', icon: 'bi-file-earmark-pdf', tone: 'danger' },
    { title: 'UCDA Farmer Registration Certificate', meta: 'REF: UCDA-REG-8841-KATO · Valid thru 2026', icon: 'bi-file-earmark-check', tone: 'success' },
    { title: 'EUDR GPS Cadastral Polygon Deed & Satellite Assay', meta: 'Sentinel-2 Surface Optical Pass · No Deforestation', icon: 'bi-map', tone: 'info' },
    { title: 'Fairtrade Small Producer Attestation', meta: 'FLO ID: 41829 · Audit Grade A', icon: 'bi-patch-check', tone: 'warning' },
];

const auditLogs = [
    { time: '12 Jan 2025, 08:30 EAT', title: 'Biometric Identity Card Re-Certified', desc: 'ID validity renewed for 3 years following seasonal ground audit.', active: true },
    { time: '28 Nov 2024, 15:44 EAT', title: 'Harvest Slips Settled via MTN MoMo', desc: 'UGX 4,200,000 paid for 1,400 kg ripe cherry lot #24-11.', active: true },
    { time: '14 Aug 2024, 10:12 EAT', title: 'EUDR Satellite Boundary Verification Passed', desc: 'Automated radar check confirmed 0.0ha forest loss.', active: true },
    { time: '14 Jan 2024, 11:00 EAT', title: 'Initial Sovereign Registration', desc: 'Enrolled into Bean Origin Network by Masaka District Union.', active: false },
];

const copilotActions = [
    {
        label: 'Summarize Farmer Profile',
        reply: 'John Bosco Kato (FMR-UG-000184) manages 5.6 ha across 2 Masaka parcels (~5,500 trees), 22 years experience, 5/5 KYC checks passed.',
    },
    {
        label: 'Verify EUDR GPS Polygons',
        reply: 'FARM-UG-00281 (18 vertices) and FARM-UG-00419 (12 vertices) match Sentinel-2 post-Dec 31, 2020 baseline with 0.00 deforestation risk.',
    },
    {
        label: 'Show Linked Export Batches',
        reply: '4 tokenized export lots reference FMR-UG-000184 via 8 Masaka milling lots and 32 MTN MoMo-settled scale slips.',
    },
];

const passedCount = computed(() => verificationChecks.length);

function notify(msg) {
    toastMessage.value = msg;
    setTimeout(() => {
        if (toastMessage.value === msg) toastMessage.value = '';
    }, 3200);
}
</script>

<template>
    <MainLayout title="Farmer Identification Card">
        <div class="fid-page">
            <el-alert
                v-if="toastMessage"
                type="success"
                :title="toastMessage"
                show-icon
                closable
                @close="toastMessage = ''"
            />

            <header class="fid-card fid-hero">
                <div class="fid-hero__top">
                    <nav aria-label="breadcrumb" class="fid-breadcrumb">
                        <span>My Farms</span> / <span>Farmers Directory</span> / <strong>Farmer Identification</strong>
                    </nav>
                    <el-tag type="success" size="small" effect="plain">
                        <span class="fid-dot"></span> Verified Sovereign Identity
                    </el-tag>
                </div>

                <div class="fid-hero__main">
                    <div>
                        <div class="fid-title-row">
                            <h1 class="fid-title">Farmer Identification Card</h1>
                            <span class="fid-chip">ISO/IEC 7810 ID-1 Standard</span>
                        </div>
                        <p class="fid-muted-sm">
                            Official digital identity record for a registered coffee farmer in the Bean Origin sovereign provenance network, linked with national registers and cadastral plots.
                        </p>
                    </div>
                    <div class="fid-actions no-print">
                        <el-button class="fid-btn" @click="window.print()">
                            <i class="bi bi-printer" aria-hidden="true"></i><span>Print Card</span>
                        </el-button>
                        <el-button class="fid-btn" @click="notify('Exporting certified Farmer ID PDF...')">
                            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Download PDF</span>
                        </el-button>
                        <el-button class="fid-btn" @click="notify('Farmer provenance profile link copied.')">
                            <i class="bi bi-share" aria-hidden="true"></i><span>Share Profile</span>
                        </el-button>
                        <el-button type="primary" class="fid-btn fid-btn--primary" @click="notify('Cryptographic seal verified against anchor 0x78aF...9e21.')">
                            <i class="bi bi-shield-check" aria-hidden="true"></i><span>Verify Cryptographic Seal</span>
                        </el-button>
                    </div>
                </div>
            </header>

            <section class="fid-id-wrap" aria-label="Farmer Identification Card">
                <article class="fid-id-card">
                    <div class="fid-id-header">
                        <div class="fid-id-header__left">
                            <span class="fid-id-emblem"><i class="bi bi-flower1" aria-hidden="true"></i></span>
                            <strong>Republic of Uganda · Coffee Provenance ID</strong>
                            <span class="fid-id-sub">UCDA &amp; Bean Origin Sovereign Ledger</span>
                        </div>
                        <span class="fid-mono-xs fid-id-eudr">EUDR Compliant 2026</span>
                    </div>

                    <div class="fid-id-body">
                        <div class="fid-id-photo-col">
                            <div class="fid-portrait-frame">
                                <img :src="farmer.portraitUrl" :alt="`${farmer.fullName} portrait`" class="fid-portrait">
                                <span class="fid-holo-badge"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> VERIFIED PRODUCER</span>
                                <span class="fid-photo-mark">BO-PROV-SECURE</span>
                            </div>
                            <div class="fid-id-block">
                                <small>Bean Origin Farmer ID</small>
                                <div class="fid-farmer-code">{{ farmer.id }}</div>
                            </div>
                            <div class="fid-coop-pill">
                                <i class="bi bi-people" aria-hidden="true"></i>
                                <span>{{ farmer.coop }}</span>
                            </div>
                        </div>

                        <div class="fid-id-meta-col">
                            <div>
                                <small class="fid-upper">Full Legal Name</small>
                                <h2 class="fid-farmer-name">{{ farmer.fullName }}</h2>
                                <div class="fid-role-line"><i class="bi bi-shield-check" aria-hidden="true"></i> {{ farmer.role }}</div>
                            </div>

                            <div class="fid-meta-grid">
                                <div><small>Nationality</small><strong>🇺🇬 {{ farmer.nationality }}</strong></div>
                                <div><small>Date of Birth</small><strong class="fid-mono">{{ farmer.dob }}</strong></div>
                                <div><small>National ID (NIN)</small><strong class="fid-mono">{{ farmer.nin }}</strong></div>
                                <div><small>Gender</small><strong>{{ farmer.gender }}</strong></div>
                                <div><small>Primary Contact</small><strong class="fid-mono">{{ farmer.phone }}</strong></div>
                                <div><small>Issuing Authority</small><strong>{{ farmer.authority }}</strong></div>
                            </div>

                            <div class="fid-row-between fid-prod-row">
                                <div><small>Total Coffee Area</small><strong>{{ farmer.areaHa }} Hectares <span>({{ farmer.plotsCount }} Plots)</span></strong></div>
                                <div><small>Est. Annual Harvest</small><strong class="fid-mono">{{ farmer.annualHarvest }}</strong></div>
                            </div>
                        </div>

                        <div class="fid-id-qr-col">
                            <div class="fid-qr-box" @click="notify('Provenance QR payload validated.')">
                                <svg viewBox="0 0 100 100" fill="currentColor" aria-label="Provenance QR code">
                                    <path d="M0,0 h30 v30 h-30 z M10,10 h10 v10 h-10 z"></path>
                                    <path d="M70,0 h30 v30 h-30 z M80,10 h10 v10 h-10 z"></path>
                                    <path d="M0,70 h30 v30 h-30 z M10,80 h10 v10 h-10 z"></path>
                                    <rect x="35" y="5" width="8" height="8"></rect>
                                    <rect x="50" y="10" width="12" height="6"></rect>
                                    <rect x="40" y="25" width="6" height="15"></rect>
                                    <rect x="10" y="40" width="15" height="6"></rect>
                                    <rect x="35" y="45" width="25" height="10" fill="var(--dp-primary)"></rect>
                                    <rect x="70" y="40" width="8" height="20"></rect>
                                    <rect x="85" y="45" width="10" height="15"></rect>
                                    <rect x="45" y="70" width="12" height="10"></rect>
                                    <rect x="65" y="75" width="20" height="8"></rect>
                                    <rect x="80" y="88" width="15" height="8"></rect>
                                    <rect x="35" y="85" width="10" height="12"></rect>
                                </svg>
                                <span class="fid-qr-center"><i class="bi bi-cup-hot" aria-hidden="true"></i></span>
                            </div>
                            <span class="fid-mono-xs">Scan for Provenance Proof</span>

                            <div class="fid-proof-box">
                                <div class="fid-row-between"><span>Issued:</span><strong class="fid-mono">{{ farmer.issued }}</strong></div>
                                <div class="fid-row-between"><span>Renewal:</span><strong class="fid-mono">{{ farmer.renewal }}</strong></div>
                                <div class="fid-row-between"><span>Chain Anchor:</span><strong class="fid-mono fid-text-primary">{{ farmer.chainAnchor }}</strong></div>
                            </div>

                            <div class="fid-seal">
                                <small>Sovereign Provenance Seal</small>
                                <div class="fid-seal-bar"></div>
                            </div>
                        </div>
                    </div>

                    <div class="fid-id-mrz">
                        <span class="fid-mono">{{ farmer.mrz }}</span>
                        <span><i class="bi bi-fingerprint" aria-hidden="true"></i> BIOMETRIC ENROLLED &amp; GPS VALIDATED</span>
                    </div>
                </article>
            </section>

            <section class="fid-card fid-records">
                <div class="fid-record-head">
                    <div>
                        <h3>Identity &amp; Statutory Verification Matrix</h3>
                        <p>Tier-3 AML/KYC smallholder compliance protocol required for cross-border settlement.</p>
                    </div>
                    <el-tag type="success" size="small" effect="plain">
                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        Overall Status: Complete ({{ passedCount }}/{{ passedCount }} Checks Passed)
                    </el-tag>
                </div>

                <div class="fid-table-frame">
                    <el-table :data="verificationChecks" stripe class="fid-el-table">
                        <el-table-column label="Verification Vector" min-width="230">
                            <template #default="{ row }">
                                <div class="fid-vec-cell">
                                    <span class="fid-vec-icon"><i class="bi" :class="row.icon" aria-hidden="true"></i></span>
                                    <strong>{{ row.vector }}</strong>
                                </div>
                            </template>
                        </el-table-column>
                        <el-table-column prop="ref" label="Identifier / Document Ref" min-width="170">
                            <template #default="{ row }"><span class="fid-mono">{{ row.ref }}</span></template>
                        </el-table-column>
                        <el-table-column prop="source" label="Validation Source" min-width="190" />
                        <el-table-column prop="timestamp" label="Timestamp" min-width="155">
                            <template #default="{ row }"><span class="fid-mono-xs">{{ row.timestamp }}</span></template>
                        </el-table-column>
                        <el-table-column prop="verifier" label="Authorized Verifier" min-width="165" />
                        <el-table-column label="Compliance Status" width="145" align="right">
                            <template #default="{ row }">
                                <el-tag type="success" size="small" effect="plain"><i class="bi bi-check" aria-hidden="true"></i> {{ row.status }}</el-tag>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>
            </section>

            <section class="fid-split-2">
                <article class="fid-card">
                    <div class="fid-card__head">
                        <h4><i class="bi bi-person-check fid-text-primary" aria-hidden="true"></i> Personal Demographics &amp; Standing</h4>
                        <span class="fid-mono-xs">REG: 14 JAN 2024</span>
                    </div>
                    <div class="fid-demo-grid">
                        <div><small>Primary Language</small><strong>{{ farmer.language }}</strong></div>
                        <div><small>Producer Category</small><strong>{{ farmer.category }}</strong></div>
                        <div><small>Primary Co-operative</small><strong>{{ farmer.union }}</strong></div>
                        <div><small>Years in Coffee Farming</small><strong>{{ farmer.tenureYears }}</strong></div>
                        <div><small>Household Beneficiaries</small><strong>{{ farmer.dependents }}</strong></div>
                        <div><small>Digital Literacy Index</small><strong>{{ farmer.literacy }}</strong></div>
                    </div>
                    <div class="fid-divider">
                        <small class="fid-upper">Verified Agronomic Protocols</small>
                        <div class="fid-badges">
                            <span v-for="b in agronomicBadges" :key="b.label" class="fid-badge" :class="`is-${b.tone}`">
                                <i class="bi" :class="b.icon" aria-hidden="true"></i> {{ b.label }}
                            </span>
                        </div>
                    </div>
                </article>

                <article class="fid-card">
                    <div class="fid-card__head">
                        <h4><i class="bi bi-geo-alt fid-text-primary" aria-hidden="true"></i> Administrative Origin &amp; Geolocation</h4>
                        <el-tag type="success" size="small" effect="plain">WGS 84</el-tag>
                    </div>
                    <div class="fid-geo-grid">
                        <div><small>Country</small><strong>{{ farmer.location.country }}</strong></div>
                        <div><small>Region</small><strong>{{ farmer.location.region }}</strong></div>
                        <div><small>District</small><strong>{{ farmer.location.district }}</strong></div>
                        <div><small>Sub-County</small><strong>{{ farmer.location.subCounty }}</strong></div>
                        <div><small>Parish</small><strong>{{ farmer.location.parish }}</strong></div>
                        <div><small>Village</small><strong>{{ farmer.location.village }}</strong></div>
                    </div>
                    <div class="fid-map-box">
                        <svg viewBox="0 0 300 120" preserveAspectRatio="none" aria-hidden="true">
                            <polygon points="40,25 180,15 260,70 190,110 30,85" fill="rgba(0,69,50,0.12)" stroke="var(--dp-primary)" stroke-width="2" stroke-dasharray="4 2"></polygon>
                            <circle cx="140" cy="55" r="5" fill="var(--dp-primary)"></circle>
                        </svg>
                        <div class="fid-pin-card">
                            <span class="fid-pin-icon"><i class="bi bi-broadcast-pin" aria-hidden="true"></i></span>
                            <div>
                                <small>Centroid GPS Coordinates</small>
                                <strong class="fid-mono">{{ farmer.location.gps }}</strong>
                                <span class="fid-text-primary">{{ farmer.location.elevation }}</span>
                            </div>
                        </div>
                    </div>
                </article>
            </section>

            <section class="fid-card">
                <div class="fid-card__head">
                    <div>
                        <h3>Registered Farm Parcels &amp; Cadastral Holdings</h3>
                        <p>Geofenced agricultural parcels owned and managed by John Bosco Kato with zero-deforestation certification.</p>
                    </div>
                    <el-button size="small" @click="notify('Opening Masaka cadastral GIS polygon viewer...')">
                        <i class="bi bi-bounding-box" aria-hidden="true"></i> Open Cadastral GIS Viewer
                    </el-button>
                </div>
                <div class="fid-split-2">
                    <article v-for="farm in farmParcels" :key="farm.code" class="fid-parcel">
                        <div>
                            <div class="fid-row-between">
                                <div>
                                    <span class="fid-code-pill">{{ farm.code }}</span>
                                    <h4>{{ farm.name }}</h4>
                                </div>
                                <el-tag :type="farm.tenureType" size="small" effect="plain">{{ farm.tenure }}</el-tag>
                            </div>
                            <div class="fid-parcel-grid">
                                <div><small>Total Area</small><strong class="fid-mono">{{ farm.totalArea }}</strong></div>
                                <div><small>Coffee Canopy</small><strong class="fid-mono fid-text-primary">{{ farm.canopy }}</strong></div>
                                <div><small>Primary Botanical Variety</small><strong>{{ farm.variety }}</strong></div>
                                <div><small>Active Season Inventory</small><strong class="fid-mono fid-text-primary">{{ farm.inventory }}</strong></div>
                            </div>
                            <div class="fid-row-between fid-muted-xs">
                                <span>EUDR Risk Score: <strong class="fid-text-primary">{{ farm.eudr }}</strong></span>
                                <span>Trees: <strong>{{ farm.trees }}</strong></span>
                            </div>
                        </div>
                        <div class="fid-parcel__foot">
                            <span class="fid-mono-xs">{{ farm.vertices }}</span>
                            <a href="#" class="fid-link" @click.prevent="notify(`Opening dossier for ${farm.code}.`)">View Farm Dossier →</a>
                        </div>
                    </article>
                </div>
            </section>

            <section class="fid-card">
                <div class="fid-card__head">
                    <div>
                        <h3>Sovereign Traceability &amp; Supply Chain Bridge</h3>
                        <p>Visual chain-of-custody demonstrating how this farmer identity anchors tokenized export consignments.</p>
                    </div>
                </div>
                <div class="fid-bridge-grid">
                    <article v-for="b in bridgeSteps" :key="b.step" class="fid-bridge-step" :class="`is-${b.featured}`">
                        <span class="fid-bridge-icon"><i class="bi" :class="b.icon" aria-hidden="true"></i></span>
                        <small>{{ b.step }}</small>
                        <strong>{{ b.title }}</strong>
                        <span class="fid-mono-xs">{{ b.meta }}</span>
                    </article>
                </div>
                <div class="fid-bridge-note">
                    <span><i class="bi bi-shield-lock fid-text-primary" aria-hidden="true"></i> Zero-Deforestation Protocol: All coffee under FMR-UG-000184 has verified non-forest conversion status post-December 31, 2020.</span>
                    <a href="#" class="fid-link" @click.prevent="notify('Downloading EUDR Due Diligence Statement (DDS)...')">Download Due Diligence Statement (DDS) →</a>
                </div>
            </section>

            <section class="fid-grid-12">
                <article class="fid-card fid-col-7">
                    <div class="fid-card__head">
                        <h4><i class="bi bi-folder2-open fid-text-primary" aria-hidden="true"></i> Certified Documents &amp; Records</h4>
                        <a href="#" class="fid-link" @click.prevent="notify('Renewal upload drawer opened.')">+ Upload Renewal</a>
                    </div>
                    <div class="fid-stack-sm">
                        <div v-for="doc in documents" :key="doc.title" class="fid-doc-row">
                            <div class="fid-vec-cell">
                                <span class="fid-doc-icon" :class="`is-${doc.tone}`"><i class="bi" :class="doc.icon" aria-hidden="true"></i></span>
                                <div>
                                    <strong>{{ doc.title }}</strong>
                                    <small class="fid-mono-xs">{{ doc.meta }}</small>
                                </div>
                            </div>
                            <div class="fid-actions">
                                <el-button size="small" @click="notify(`Previewing ${doc.title}.`)">View</el-button>
                                <el-button size="small" @click="notify(`Downloading ${doc.title}.`)"><i class="bi bi-download" aria-hidden="true"></i></el-button>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="fid-card fid-col-5">
                    <div class="fid-card__head">
                        <h4><i class="bi bi-clock-history fid-text-primary" aria-hidden="true"></i> Digital Verification Audit Trail</h4>
                        <el-tag type="success" size="small" effect="plain">Immutable</el-tag>
                    </div>
                    <div class="fid-timeline">
                        <div v-for="log in auditLogs" :key="log.time" class="fid-timeline__item">
                            <span class="fid-timeline__dot" :class="{ 'is-active': log.active }"></span>
                            <div class="fid-mono-xs">{{ log.time }}</div>
                            <strong>{{ log.title }}</strong>
                            <p class="fid-muted-xs">{{ log.desc }}</p>
                        </div>
                    </div>
                    <a href="#" class="fid-link fid-center" @click.prevent="notify('Exporting cryptographic audit manifest...')">
                        Download Complete Cryptographic Audit Manifest →
                    </a>
                </article>
            </section>

            <section id="ai-assistant-toggle" class="fid-copilot no-print">
                <div class="fid-copilot__head">
                    <span class="fid-copilot__icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
                    <div>
                        <h4>Bean Origin AI Copilot · Farmer Verification Intelligence</h4>
                        <p>Contextual query engine for cross-border buyer audits and statutory provenance.</p>
                    </div>
                </div>
                <div class="fid-actions">
                    <el-button
                        v-for="act in copilotActions"
                        :key="act.label"
                        size="small"
                        class="fid-copilot__btn"
                        @click="activeCopilotOutput = act.reply"
                    >
                        "{{ act.label }}"
                    </el-button>
                </div>
                <div class="fid-copilot__reply">{{ activeCopilotOutput }}</div>
            </section>
        </div>
    </MainLayout>
</template>

<style scoped>
.bi { line-height: 1; }
.fid-page { width: 100%; min-width: 0; font-family: var(--dp-font-sans); display: flex; flex-direction: column; gap: 14px; color: var(--dp-on-surface); }
.fid-mono { font-family: var(--dp-font-mono); }
.fid-mono-xs { font-family: var(--dp-font-mono); font-size: .7rem; color: var(--dp-on-surface-variant); }
.fid-muted-xs { color: var(--dp-on-surface-variant); font-size: .72rem; margin: 0; }
.fid-muted-sm { color: var(--dp-on-surface-variant); font-size: .8rem; margin: 4px 0 0; }
.fid-upper { display: block; font-size: .66rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.fid-text-primary { color: var(--dp-primary); }
.fid-link { font-size: .75rem; font-weight: 700; color: var(--dp-primary); text-decoration: none; }
.fid-center { text-align: center; }
.fid-dot { display: inline-block; width: 7px; height: 7px; border-radius: 999px; background: var(--dp-primary); margin-right: 4px; }

.fid-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--card-border); border-radius: var(--radius-card); padding: 16px; display: flex; flex-direction: column; gap: 12px; }
.fid-hero__top, .fid-hero__main, .fid-card__head, .fid-row-between { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.fid-breadcrumb { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--dp-on-surface-variant); }
.fid-breadcrumb strong { color: var(--dp-primary); }
.fid-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.fid-title { margin: 0; font-size: 1.65rem; font-weight: 800; letter-spacing: -.025em; }
.fid-chip { padding: 3px 8px; border-radius: 5px; background: var(--dp-surface-container); border: 1px solid var(--card-border); font-family: var(--dp-font-mono); font-size: .7rem; font-weight: 700; color: var(--dp-on-surface-variant); }

.fid-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.fid-btn.el-button { min-height: 34px; height: 34px; margin: 0; padding: 0 11px; border-radius: var(--radius-control); font-size: .75rem; font-weight: 700; }
.fid-btn.el-button i { margin-right: 4px; }
.fid-btn--primary.el-button, .fid-btn--primary.el-button:hover { background: #000; border-color: #000; color: #fff; }

.fid-id-wrap { display: block; width: 100%; min-width: 0; }
.fid-id-card { width: 100%; max-width: none; background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; overflow: hidden; box-shadow: 0 6px 18px rgba(0, 69, 50, .06); }
.fid-id-header { background: linear-gradient(90deg, var(--dp-primary), var(--dp-primary-container)); color: var(--dp-on-primary); padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: .78rem; }
.fid-id-header__left { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.fid-id-emblem { width: 24px; height: 24px; border-radius: 6px; background: rgba(255, 255, 255, .14); display: inline-flex; align-items: center; justify-content: center; }
.fid-id-sub { color: var(--dp-on-primary-container); font-size: .7rem; }
.fid-id-eudr { color: var(--dp-primary-fixed); font-weight: 700; }

.fid-id-body { padding: 18px; display: grid; grid-template-columns: minmax(180px, 220px) minmax(0, 1fr) minmax(185px, 205px); gap: 18px; background: radial-gradient(circle at 100% 100%, rgba(6, 95, 70, .05), transparent 45%); }
.fid-portrait-frame { position: relative; width: 100%; aspect-ratio: 11 / 12; border-radius: 12px; overflow: hidden; border: 2px solid var(--dp-outline-variant); background: var(--dp-surface-container-low); }
.fid-portrait { width: 100%; height: 100%; object-fit: cover; object-position: top; }
.fid-holo-badge { position: absolute; top: 8px; left: 8px; padding: 3px 7px; border-radius: 5px; font-size: .62rem; font-weight: 800; color: var(--dp-on-surface); background: linear-gradient(135deg, #dcfce7, #fef3c7); border: 1px solid var(--dp-primary-fixed-dim); }
.fid-photo-mark { position: absolute; right: 8px; bottom: 6px; font-family: var(--dp-font-mono); font-size: .6rem; font-weight: 700; color: #fff; text-shadow: 0 1px 2px rgba(0, 0, 0, .6); }
.fid-id-block { margin-top: 10px; }
.fid-id-block small { display: block; font-size: .64rem; font-weight: 800; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fid-farmer-code { margin-top: 3px; display: inline-block; padding: 4px 8px; border-radius: 6px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); font-family: var(--dp-font-mono); font-size: .82rem; font-weight: 800; }
.fid-coop-pill { margin-top: 10px; padding: 6px 9px; border-radius: 7px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); display: flex; align-items: center; gap: 6px; font-size: .72rem; font-weight: 600; }

.fid-id-meta-col { display: flex; flex-direction: column; justify-content: space-between; gap: 12px; }
.fid-farmer-name { margin: 2px 0; font-size: 1.45rem; font-weight: 900; }
.fid-role-line { font-size: .78rem; font-weight: 700; color: var(--dp-primary); display: flex; align-items: center; gap: 5px; }
.fid-meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; padding: 12px 0; border-top: 1px solid var(--card-border); border-bottom: 1px solid var(--card-border); }
.fid-meta-grid small, .fid-prod-row small { display: block; font-size: .64rem; font-weight: 700; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fid-meta-grid strong, .fid-prod-row strong { font-size: .82rem; font-weight: 700; }

.fid-id-qr-col { border-left: 1px solid var(--card-border); padding-left: 16px; display: flex; flex-direction: column; align-items: center; justify-content: space-between; gap: 8px; text-align: center; }
.fid-qr-box { position: relative; width: 104px; height: 104px; padding: 8px; border-radius: 10px; border: 1px solid var(--dp-outline-variant); background: #fff; cursor: pointer; }
.fid-qr-box svg { width: 100%; height: 100%; }
.fid-qr-center { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
.fid-qr-center i { width: 22px; height: 22px; border-radius: 999px; background: #fff; color: var(--dp-primary); display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; box-shadow: 0 1px 3px rgba(0, 0, 0, .15); }
.fid-proof-box { width: 100%; padding: 8px 10px; border-radius: 8px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); font-size: .68rem; display: flex; flex-direction: column; gap: 3px; }
.fid-seal { width: 100%; }
.fid-seal small { font-size: .58rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fid-seal-bar { height: 6px; border-radius: 999px; margin-top: 4px; background: linear-gradient(90deg, var(--dp-primary), var(--dp-secondary), var(--dp-primary-container)); }
.fid-id-mrz { background: var(--dp-surface-container-low); border-top: 1px solid var(--card-border); padding: 8px 20px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: .68rem; color: var(--dp-on-surface-variant); }

.fid-records { padding: 0; gap: 0; overflow: hidden; }
.fid-record-head { padding: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid var(--dp-outline-variant); }
.fid-card__head h3, .fid-card__head h4 { margin: 0; font-size: .96rem; font-weight: 800; display: flex; align-items: center; gap: 6px; }
.fid-card__head p { margin: 2px 0 0; font-size: .78rem; color: var(--dp-on-surface-variant); }
.fid-table-frame { background: var(--dp-surface-container-lowest); }
:deep(.fid-el-table) { --el-table-border-color: var(--dp-outline-variant); --el-table-header-bg-color: var(--dp-surface-container-low); font-size: .8rem; }
.fid-vec-cell { display: flex; align-items: center; gap: 8px; }
.fid-vec-icon { width: 26px; height: 26px; border-radius: 6px; background: var(--dp-surface-container-low); color: var(--dp-primary); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }

.fid-split-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.fid-demo-grid, .fid-geo-grid { display: grid; gap: 12px; }
.fid-demo-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.fid-geo-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.fid-demo-grid small, .fid-geo-grid small { display: block; font-size: .66rem; text-transform: uppercase; color: var(--dp-on-surface-variant); font-weight: 700; }
.fid-demo-grid strong, .fid-geo-grid strong { font-size: .82rem; }
.fid-divider { border-top: 1px solid var(--card-border); padding-top: 12px; }
.fid-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.fid-badge { padding: 4px 8px; border-radius: 6px; font-size: .72rem; font-weight: 600; border: 1px solid var(--card-border); background: var(--dp-surface-container-low); }
.fid-badge.is-success { background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); border-color: transparent; }
.fid-badge.is-warning { background: var(--dp-secondary-fixed); color: var(--dp-on-secondary-fixed); border-color: transparent; }

.fid-map-box { position: relative; height: 140px; border-radius: 10px; border: 1px solid var(--card-border); background: var(--dp-surface-container-low); overflow: hidden; display: flex; align-items: center; justify-content: center; }
.fid-map-box svg { position: absolute; inset: 0; width: 100%; height: 100%; }
.fid-pin-card { position: relative; z-index: 1; background: rgba(255, 255, 255, .96); border: 1px solid var(--dp-outline-variant); border-radius: 9px; padding: 9px 12px; display: flex; align-items: center; gap: 10px; }
.fid-pin-icon { width: 30px; height: 30px; border-radius: 999px; background: var(--dp-primary); color: var(--dp-on-primary); display: inline-flex; align-items: center; justify-content: center; }
.fid-pin-card small { display: block; font-size: .62rem; font-weight: 700; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.fid-pin-card strong { display: block; font-size: .8rem; }
.fid-pin-card span { font-size: .68rem; font-weight: 600; }

.fid-parcel { border: 1px solid var(--card-border); border-radius: 10px; padding: 14px; background: var(--dp-surface-container-low); display: flex; flex-direction: column; justify-content: space-between; gap: 12px; }
.fid-code-pill { display: inline-block; padding: 2px 7px; border-radius: 5px; background: var(--dp-primary-fixed); color: var(--dp-on-primary-fixed); font-family: var(--dp-font-mono); font-size: .68rem; font-weight: 700; }
.fid-parcel h4 { margin: 6px 0 0; font-size: .92rem; font-weight: 800; }
.fid-parcel-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 10px 0; }
.fid-parcel-grid div { background: var(--dp-surface-container-lowest); padding: 8px 10px; border-radius: 7px; border: 1px solid var(--card-border); }
.fid-parcel-grid small { display: block; font-size: .64rem; color: var(--dp-on-surface-variant); }
.fid-parcel-grid strong { font-size: .8rem; }
.fid-parcel__foot { border-top: 1px solid var(--card-border); padding-top: 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }

.fid-bridge-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
.fid-bridge-step { border: 1px solid var(--card-border); border-radius: 10px; padding: 12px; background: var(--dp-surface-container-low); display: flex; flex-direction: column; align-items: center; text-align: center; gap: 4px; }
.fid-bridge-step.is-soft { background: var(--dp-primary-fixed); border-color: var(--dp-primary-fixed-dim); }
.fid-bridge-step.is-dark { background: var(--dp-primary); color: var(--dp-on-primary); border-color: var(--dp-primary); }
.fid-bridge-step.is-dark .fid-mono-xs { color: var(--dp-on-primary-container); }
.fid-bridge-icon { width: 32px; height: 32px; border-radius: 999px; background: var(--dp-primary-container); color: var(--dp-on-primary); display: inline-flex; align-items: center; justify-content: center; font-size: .85rem; }
.fid-bridge-step small { font-size: .64rem; font-weight: 800; text-transform: uppercase; }
.fid-bridge-step strong { font-size: .8rem; }
.fid-bridge-note { padding: 10px 12px; border-radius: 8px; background: var(--dp-surface-container-low); border: 1px solid var(--card-border); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: .78rem; }

.fid-grid-12 { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 14px; }
.fid-col-7 { grid-column: span 7; }
.fid-col-5 { grid-column: span 5; }
.fid-stack-sm { display: flex; flex-direction: column; gap: 8px; }
.fid-doc-row { padding: 10px; border-radius: 8px; border: 1px solid var(--card-border); background: var(--dp-surface-container-low); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.fid-doc-row strong { display: block; font-size: .82rem; }
.fid-doc-icon { width: 32px; height: 32px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; background: var(--dp-surface-container-lowest); color: var(--dp-primary); }
.fid-doc-icon.is-danger { color: var(--el-color-danger, #ba1a1a); }
.fid-doc-icon.is-warning { color: var(--dp-on-secondary-container); }

.fid-timeline { position: relative; padding-left: 18px; display: flex; flex-direction: column; gap: 12px; }
.fid-timeline::before { content: ''; position: absolute; left: 4px; top: 6px; bottom: 6px; width: 2px; background: var(--card-border); }
.fid-timeline__item { position: relative; }
.fid-timeline__dot { position: absolute; left: -18px; top: 4px; width: 10px; height: 10px; border-radius: 999px; background: var(--dp-outline-variant); border: 2px solid #fff; }
.fid-timeline__dot.is-active { background: var(--dp-primary); }
.fid-timeline__item strong { display: block; font-size: .82rem; }

.fid-copilot { background: linear-gradient(90deg, var(--dp-primary), var(--dp-primary-container)); color: var(--dp-on-primary); border-radius: var(--radius-card); padding: 18px; display: flex; flex-direction: column; gap: 12px; }
.fid-copilot__head { display: flex; align-items: center; gap: 12px; }
.fid-copilot__icon { width: 38px; height: 38px; border-radius: 9px; background: rgba(255, 255, 255, .14); display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; }
.fid-copilot h4 { margin: 0; font-size: .92rem; font-weight: 800; }
.fid-copilot p { margin: 2px 0 0; font-size: .78rem; color: var(--dp-on-primary-container); }
.fid-copilot__btn.el-button { background: rgba(255, 255, 255, .14); border-color: rgba(255, 255, 255, .28); color: #fff; font-weight: 700; }
.fid-copilot__reply { padding: 10px 12px; border-radius: 8px; background: rgba(0, 0, 0, .2); font-size: .8rem; color: #fff; }

@media (max-width: 1120px) {
    .fid-id-body { grid-template-columns: 1fr; }
    .fid-id-qr-col { border-left: 0; border-top: 1px solid var(--card-border); padding-left: 0; padding-top: 14px; }
    .fid-bridge-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fid-col-7, .fid-col-5 { grid-column: span 12; }
}
@media (max-width: 760px) {
    .fid-split-2, .fid-geo-grid, .fid-bridge-grid { grid-template-columns: 1fr; }
    .fid-card { padding: 12px; }
    .fid-id-header, .fid-id-mrz { padding-left: 14px; padding-right: 14px; }
    .fid-id-body { padding: 14px; }
    .fid-hero__main { align-items: flex-start; }
    .fid-actions { width: 100%; }
    .fid-actions .el-button { flex: 1 1 145px; }
}
@media print {
    .no-print { display: none !important; }
    .fid-id-card { box-shadow: none !important; border: 2px solid var(--dp-primary) !important; }
}
</style>
