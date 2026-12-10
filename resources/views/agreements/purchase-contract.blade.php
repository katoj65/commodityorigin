<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Agreement {{ $reference }} v{{ $version }}</title>
    <style>
        body{font-family:Arial,sans-serif;color:#18251d;line-height:1.55;max-width:900px;margin:40px auto;padding:0 28px}
        h1,h2{color:#174d2d}h1{font-size:25px;border-bottom:2px solid #174d2d;padding-bottom:12px}
        h2{font-size:16px;margin:28px 0 8px}.meta,.party,.terms{border:1px solid #d8e1da;border-radius:8px;padding:14px;margin:12px 0}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.label{color:#66746a;font-size:12px;text-transform:uppercase;font-weight:bold}
        .value{font-size:14px;white-space:pre-wrap}.signature{border-top:1px solid #7b8a7e;margin-top:18px;padding-top:10px}
        .notice{background:#f3f6f3;padding:12px;border-radius:6px;font-size:12px;color:#536158}
        @media print{body{margin:0 auto}.party,.terms,.meta{break-inside:avoid}}
    </style>
</head>
<body>
    <h1>Physical Coffee Purchase Agreement</h1>
    <div class="meta grid">
        <div><div class="label">Agreement reference</div><div class="value">{{ $reference }} · Version {{ $version }}</div></div>
        <div><div class="label">Agreement date</div><div class="value">{{ data_get($agreement, 'agreement_date', 'Not recorded') }}</div></div>
        <div><div class="label">Purchase request</div><div class="value">{{ data_get($agreement, 'request_reference', 'Not recorded') }}</div></div>
    </div>

    <h2>Buyer</h2>
    <div class="party grid">
        @foreach(['business_name' => 'Business name', 'registration_number' => 'Registration number', 'tax_id' => 'Tax ID', 'address_line_1' => 'Address', 'city' => 'City', 'state' => 'Region', 'country' => 'Country', 'contact_email' => 'Email', 'contact_phone' => 'Telephone'] as $key => $label)
            <div><div class="label">{{ $label }}</div><div class="value">{{ data_get($agreement, 'buyer.'.$key) ?: 'Not provided' }}</div></div>
        @endforeach
    </div>

    <h2>Seller</h2>
    <div class="party grid">
        @foreach(['business_name' => 'Business name', 'registration_number' => 'Registration number', 'tax_id' => 'Tax ID', 'address_line_1' => 'Address', 'city' => 'City', 'state' => 'Region', 'country' => 'Country', 'contact_email' => 'Email', 'contact_phone' => 'Telephone'] as $key => $label)
            <div><div class="label">{{ $label }}</div><div class="value">{{ data_get($agreement, 'seller.'.$key) ?: 'Not provided' }}</div></div>
        @endforeach
    </div>

    <h2>Coffee and specifications</h2>
    <div class="terms grid">
        @foreach(['crop_type' => 'Coffee type', 'variety' => 'Variety', 'grade' => 'Grade', 'screen_size' => 'Screen size', 'quality_specifications' => 'Quality specifications', 'processing_method' => 'Processing method'] as $key => $label)
            <div><div class="label">{{ $label }}</div><div class="value">{{ data_get($agreement, 'coffee.'.$key) ?: 'Not provided' }}</div></div>
        @endforeach
    </div>

    <h2>Commercial terms</h2>
    <div class="terms grid">
        @foreach(['quantity' => 'Quantity', 'unit' => 'Unit', 'unit_price' => 'Unit price', 'total_value' => 'Total contract value', 'currency' => 'Currency', 'origin' => 'Origin', 'destination' => 'Destination', 'delivery_terms' => 'Delivery terms', 'incoterm' => 'Incoterm', 'expected_delivery_date' => 'Expected delivery date', 'payment_terms' => 'Payment terms', 'packaging' => 'Packaging', 'quality_conditions' => 'Quality conditions', 'inspection_conditions' => 'Inspection conditions', 'additional_conditions' => 'Additional conditions'] as $key => $label)
            <div><div class="label">{{ $label }}</div><div class="value">{{ data_get($agreement, 'commercial.'.$key) ?: 'Not provided' }}</div></div>
        @endforeach
    </div>

    <h2>Responsibilities and legal terms</h2>
    <div class="terms">
        @foreach(['buyer_responsibilities' => 'Buyer responsibilities', 'seller_responsibilities' => 'Seller responsibilities', 'compliance_requirements' => 'Compliance and documentation', 'governing_law' => 'Governing law', 'dispute_resolution' => 'Dispute resolution'] as $key => $label)
            <div style="margin-bottom:12px"><div class="label">{{ $label }}</div><div class="value">{{ data_get($agreement, 'terms.'.$key) ?: 'Not provided' }}</div></div>
        @endforeach
    </div>

    @if(count($signatures))
        <h2>Electronic signature records</h2>
        <div class="terms grid">
            @foreach($signatures as $signature)
                <div class="signature">
                    <div class="label">{{ ucfirst($signature->party_role) }} · {{ $signature->businessProfile?->business_name }}</div>
                    <div class="value">{{ $signature->signature_representation }}</div>
                    <div class="value">{{ $signature->signer_name }}{{ $signature->signer_title ? ' · '.$signature->signer_title : '' }}</div>
                    <div class="value">Signed {{ $signature->signed_at?->toIso8601String() }} · Agreement hash {{ $signature->agreement_hash }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <p class="notice">This document records the terms captured in Bean Origin. A typed electronic signature is an authenticated signature record and is not represented as a qualified electronic signature. Parties should review the stated terms and obtain independent legal advice where appropriate.</p>
</body>
</html>
