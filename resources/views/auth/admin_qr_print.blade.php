{{--
    ADMIN PAGE (Print): Print-friendly version of ALL guest slot QR codes — for printing and handing out to guests.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print All Guest QR Codes</title>
    <style>
        /* QR Print — print-friendly styling of the guest QR printing page. */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; }

        .qr-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .qr-item {
            border: 2px solid #000;
            border-radius: 8px;
            padding: 4px 8px;
            text-align: center;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .qr-item .qr-logo { height: 30px; }
        .qr-item .qr-univ { font-size: 10px; font-weight: 700; }
        .qr-item .qr-img-wrap { width: 200px; height: 200px; margin: 0 auto; overflow: hidden; }
        .qr-item img.qr-img { width: 228px; height: 228px; margin: -14px; object-fit: cover; }
        .qr-item .slot-code {
            font-size: 12px;
            font-weight: 700;
            margin-top: 0;
        }

        .btn-print {
            display: inline-block;
            margin: 20px auto 0;
            padding: 10px 24px;
            background: #8B0000;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-print:hover { background: #6e0000; }
        .print-actions { text-align: center; }

        @media print {
            .print-actions { display: none; }
            body { padding: 10px; }
        }
    </style>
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
