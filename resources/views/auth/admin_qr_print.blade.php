{{--
    PAGE NG ADMIN (Print): Print-friendly na bersyon ng LAHAT ng guest slot QR codes — para i-print at ipamigay sa mga bisita.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print All Guest QR Codes</title>
    @vite(['resources/css/qr_print.css'])
</head>
<body>

    <div class="qr-grid">
        @foreach($slots as $slot)
            <div class="qr-item">
                <img class="qr-logo" src="{{ Vite::asset('resources/assets/logo.png') }}" alt="Logo">
                <div class="qr-univ">Batangas State University</div>
                @if($slot->qr_code)
                    <div class="qr-img-wrap"><img class="qr-img" src="data:image/svg+xml;base64,{{ base64_encode($slot->qr_code) }}" alt="QR {{ $slot->slot_code }}"></div>
                @else
                    <div style="width:200px;height:200px;border:1px dashed #ccc;display:flex;align-items:center;justify-content:center;margin:0 auto;color:#999;font-size:12px;">No QR</div>
                @endif
                <div class="slot-code">{{ $slot->slot_code }}</div>
            </div>
        @endforeach
    </div>

    <div class="print-actions">
        <button class="btn-print" onclick="window.print();">Print</button>
    </div>

</body>
</html>
