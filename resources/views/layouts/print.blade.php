<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/balmukund-logo-luxury-web.png') }}">
    <title>{{ $documentTitle }} | {{ config('app.name') }}</title>
    <style>
        @if($isPdf && $pdfFontData)
        @font-face { font-family: 'Noto Gujarati PDF'; src: url('data:font/ttf;base64,{{ $pdfFontData }}') format('truetype'); font-weight: 400; font-style: normal; }
        @font-face { font-family: 'Noto Gujarati PDF'; src: url('data:font/ttf;base64,{{ $pdfFontBoldData }}') format('truetype'); font-weight: 700; font-style: normal; }
        @endif
        @page { size: A4; margin: 12mm 11mm 15mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #32131a; background: #eee9dd; font-family: @if($isPdf)'Noto Gujarati PDF'@else'Noto Sans Gujarati', 'Nirmala UI', 'Segoe UI'@endif, sans-serif; font-size: 12px; line-height: 1.45; }
        .print-actions { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 10px; padding: 12px; background: #35000b; }
        .print-actions a, .print-actions button { padding: 9px 15px; border: 1px solid #e1b449; border-radius: 999px; background: linear-gradient(100deg,#d6a332,#f0cd68); color: #321006; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .print-actions .secondary { background: transparent; color: #fff; }
        .document { position: relative; width: 210mm; min-height: 297mm; margin: 20px auto; padding: 13mm 12mm 17mm; border: 2px solid #c48b22; background: linear-gradient(180deg,#fffdf7 0,#fff 45%,#fffdf8 100%); box-shadow: 0 12px 45px rgba(46,38,24,.14); }
        .one-page-document { padding-bottom:38mm; }
        .document::before { position:absolute; inset:5px; border:1px solid #e1bd69; content:''; pointer-events:none; }
        .doc-head { width: 100%; padding: 0 3px 5px; }
        .doc-head-table { width:100%; border-collapse:collapse; table-layout:fixed; }
        .doc-head-table td { padding:0; border:0; vertical-align:middle; }
        .doc-logo-cell { width:29%; border-right:1px solid #d3a34a !important; }
        .doc-brand-center { width:49%; text-align:center; }
        .doc-feather-cell { width:22%; text-align:right; }
        .print-brand-logo { display: inline-block; width: 128px; height: 80px; object-fit: contain; vertical-align: middle; }
        .doc-feather-cell img { width:118px; height:84px; object-fit:contain; }
        .print-corner { position:absolute; z-index:2; width:74px; height:74px; object-fit:contain; pointer-events:none; }
        .print-corner-tl { top:-2px; left:-2px; }
        .print-corner-tr { top:-2px; right:-2px; transform:scaleX(-1); }
        .print-corner-bl { bottom:-2px; left:-2px; transform:scaleY(-1); }
        .print-corner-br { right:-2px; bottom:-2px; transform:scale(-1); }
        .ornament-line { position:relative; height:14px; }
        .ornament-line::before { position:absolute; top:6px; right:0; left:0; height:1px; background:#c48b22; content:''; }
        .ornament-line span { position:absolute; top:3px; left:50%; z-index:1; width:7px; height:7px; margin-left:-4px; transform:rotate(45deg); border:1px solid #c48b22; background:#fffdf8; }
        .ornament-line span:first-child { margin-left:-14px; width:5px; height:5px; top:4px; }
        .ornament-line span:last-child { margin-left:7px; width:5px; height:5px; top:4px; }
        h1, h2, h3, p { margin: 0; }
        .doc-brand-center h1 { color:#4a0614; font-family: Georgia, 'Noto Gujarati PDF', serif; font-size: 20px; }
        .doc-brand-center p { margin-top:2px; color:#5f1725; font-size:12px; font-weight:700; }
        .doc-brand-center small { color:#807164; font-size:8px; letter-spacing:.04em; text-transform:uppercase; }
        .doc-owner { display:block; margin-top:3px; color:#8f5e10; font-size:8px; font-weight:700; letter-spacing:.02em; }
        .doc-mini-divider { position:relative; display:block; width:64%; height:8px; margin:4px auto 0; border-top:1px solid #c48b22; }
        .doc-mini-divider::after { position:absolute; top:-3px; left:50%; width:6px; height:6px; margin-left:-3px; transform:rotate(45deg); border:1px solid #c48b22; background:#fffdf8; content:''; }
        .muted { color: #746f65; }
        .print-document-title { display:table; width:100%; padding:9px 4px 7px; }
        .print-document-title > div, .print-document-title > strong { display:table-cell; vertical-align:bottom; }
        .print-document-title > div { width:72%; }
        .print-document-title > strong { color:#5a3424; font-size:10px; text-align:right; }
        .print-document-title h2 { color:#4a0614; font-size:17px; line-height:1.25; }
        .print-document-title div > span { display:block; margin-top:4px; }
        .print-document-title div > span > strong { margin-right:7px; color:#94620e; font-size:14px; }
        .meta { width: 100%; margin: 10px 0; border-collapse: separate; border-spacing: 7px 0; table-layout: fixed; }
        .meta-box { width: 33.333%; min-height: 68px; padding: 9px; border: 1px solid #e2c98e; border-radius: 8px; background:#fffaf0; vertical-align: top; }
        .label { display: block; margin-bottom: 5px; color: #8a6119; font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .print-meta-icon { display:inline-block; width:20px; height:20px; margin-right:5px; vertical-align:middle; }
        .print-meta-icon img { display:block; width:20px; height:20px; object-fit:contain; }
        .meta-box strong { display: block; font-size: 13px; }
        .meta-box span { display: block; color: #746f65; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { padding: 9px 7px; border-bottom: 1px solid #8e5c08; background: #b67e18; color: #fff8e8; font-size: 10px; text-align: left; text-transform: uppercase; }
        td { padding: 7px; border-bottom: 1px solid #eee9df; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .totals-wrap { width: 100%; margin-top: 10px; table-layout: fixed; }
        .totals-wrap > tbody > tr > td { border: 0; padding: 0; vertical-align: top; }
        .totals-wrap > tbody > tr > td:first-child { padding-right: 28px; }
        .totals-wrap > tbody > tr > .totals { width: 265px; }
        .notes { padding: 11px; border:1px solid #ead8b2; border-radius: 8px; background: #fffaf0; }
        .totals > div { display: table; width: 100%; padding: 5px 0; }
        .totals > div > span, .totals > div > strong { display: table-cell; }
        .totals > div > strong { text-align: right; white-space: nowrap; }
        .totals .grand { margin-top: 5px; padding-top: 9px; border-top: 2px solid #c18c29; color:#4a0614; font-size: 14px; font-weight: 800; }
        .totals .due { margin-top: 5px; padding: 8px; border-radius: 7px; background: linear-gradient(100deg,#ffe69a,#fff4c7); color: #633c00; font-weight: 800; }
        .section { margin-top: 14px; }
        .payment-section { page-break-inside: auto; }
        .section h3 { margin-bottom: 8px; color: #4a0614; font-size: 13px; }
        .status { display: inline-block; padding: 4px 8px; border-radius: 20px; background: #e7f4ec; color: #176642; font-size: 9px; font-weight: 800; text-transform: uppercase; }
        .status-reversed { background: #f9e4e4; color: #963838; }
        .print-footer-block { width:100%; page-break-inside:avoid; }
        .thank-you { display:table; width:100%; margin-top:0; padding-top:7px; color:#4a0614; page-break-inside:avoid; }
        .thank-you > div { display:table-cell; vertical-align:middle; }
        .thank-you-script { width:42%; color:#a26e12; font-family:Georgia,serif; font-size:28px; font-style:italic; }
        .thank-you-script small { display:block; color:#6f6255; font-family:@if($isPdf)'Noto Gujarati PDF'@else'sans-serif'@endif; font-size:9px; font-style:normal; text-transform:uppercase; }
        .thank-you-copy { width:38%; border-left:1px solid #d4a84c; color:#71685d; font-size:9px; text-align:center; }
        .thank-you-feather { width:20%; text-align:right; }
        .thank-you-feather img { width:88px; height:74px; object-fit:contain; transform:rotate(18deg); filter:saturate(1.15) brightness(1.06); }
        .footer-note { display:none; }
        .one-page-document > .print-footer-block { position:absolute; right:12mm; bottom:13mm; left:12mm; width:auto; }
        body.pdf-mode { background: #fff; }
        body.pdf-mode .document { width: auto; min-height: 0; margin: 0; padding: 4mm; box-shadow: none; }
        body.pdf-mode .receipt-document { min-height:266mm; padding-bottom:30mm; }
        body.pdf-mode .invoice-print-document > .print-footer-block { position:fixed; bottom:10mm; left:4mm; width:180mm; margin:0; }
        body.pdf-mode .receipt-document > .print-footer-block { position:absolute; bottom:26mm; left:4mm; width:180mm; margin:0; }
        @media print {
            body { background: #fff; }
            .print-actions { display: none !important; }
            .document { width: auto; min-height: 0; margin: 0; padding: 6mm; box-shadow: none; }
            .receipt-document { min-height:266mm; padding-bottom:32mm; }
            .invoice-print-document > .print-footer-block { position:fixed; bottom:10mm; left:6mm; width:calc(100% - 12mm); margin:0; }
            .receipt-document > .print-footer-block { position:absolute; bottom:26mm; left:6mm; width:calc(100% - 12mm); margin:0; }
        }
        @media screen and (max-width: 820px) {
            .document { width: 100%; min-height: 0; margin: 0; padding: 20px 14px; }
            body:not(.pdf-mode) .doc-head-table, body:not(.pdf-mode) .doc-head-table tbody, body:not(.pdf-mode) .doc-head-table tr, body:not(.pdf-mode) .doc-head-table td { display:block; width:100%; }
            body:not(.pdf-mode) .doc-brand-center, body:not(.pdf-mode) .doc-feather-cell { margin-top:10px; text-align:left; }
            body:not(.pdf-mode) .doc-logo-cell { border-right:0 !important; }
            .table-scroll { overflow-x: auto; }
            table { min-width: 660px; }
        }
    </style>
</head>
<body class="{{ $isPdf ? 'pdf-mode' : '' }}">
@unless($isPdf)
    <div class="print-actions">
        <a class="secondary" href="{{ $backUrl }}">Back</a>
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ $pdfUrl }}">Download PDF</a>
    </div>
@endunless

@yield('document')
</body>
</html>
