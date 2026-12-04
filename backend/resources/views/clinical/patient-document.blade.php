<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Sinichi medical document preview</title>
<style>
@page { margin: 66px 48px 58px; }
body { font: 11pt DejaVu Sans, sans-serif; color: #163139; }
header { position: fixed; top: -47px; left: 0; right: 0; background: #f9eacb; color: #5b360d; padding: 8px; font-size: 9pt; font-weight: bold; }
footer { position: fixed; bottom: -42px; left: 0; right: 0; color: #5b360d; font-size: 9pt; }
h1 { color: #0d5350; font-size: 20pt; }
h2 { margin-top: 22px; font-size: 14pt; page-break-after: avoid; }
p { margin: 0 0 8px; line-height: 1.35; white-space: pre-wrap; overflow-wrap: anywhere; }
strong { font-weight: bold; }
</style>
</head>
<body>
<header>SYNTHETIC PREVIEW · NOT VALID FOR MEDICAL USE</header>
<footer>Sinichi team testing only. Not for dispensing, referral, or clinical use.</footer>
<h1>{{ $document->kind==='prescription' ? 'Prescription preview' : 'Referral preview' }}</h1>
<p><strong>Patient:</strong> {{ $document->patient_snapshot['name'] ?? '' }}</p>
<p><strong>Clinician:</strong> {{ $document->issuer_snapshot['name'] ?? '' }}</p>
<p><strong>Recorded:</strong> {{ $document->attested_at->copy()->timezone('Asia/Manila')->format('d M Y, g:i a') }} PHT</p>
@if($document->kind==='prescription')
    @foreach($document->payload['items'] as $item)
        <h2>Item {{ $loop->iteration }}</h2>
        @foreach(['generic_name'=>'Generic name','strength'=>'Strength','form'=>'Dosage form','dose'=>'Dose','route'=>'Route','frequency'=>'Frequency','duration'=>'Duration','quantity'=>'Quantity','instructions'=>'Instructions'] as $key=>$label)
            @if(!empty($item[$key]))
                <p><strong>{{ $label }}:</strong> {{ $item[$key] }}</p>
            @endif
        @endforeach
    @endforeach
@else
    <h2>Referral details</h2>
    @foreach(['destination'=>'Receiving facility','reason'=>'Reason','urgency'=>'Urgency','instructions'=>'Instructions'] as $key=>$label)
        @if(!empty($document->payload[$key]))
            <p><strong>{{ $label }}:</strong> {{ $document->payload[$key] }}</p>
        @endif
    @endforeach
@endif
</body>
</html>
