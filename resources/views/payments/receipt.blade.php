<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Receipt {{ $payment->receipt_number }}</title>
    @php
        $forPdf = $forPdf ?? false;
        $fontDir = isset($fontDir) ? rtrim(str_replace('\\', '/', $fontDir), '/') : str_replace('\\', '/', storage_path('fonts'));
    @endphp
    @unless($forPdf)
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;600;700&family=Noto+Sans+Sinhala:wght@400;600;700&family=Noto+Sans+Tamil:wght@400;600;700&display=swap" rel="stylesheet">
    @endunless
    <style>
        @if($forPdf)
        @font-face {
            font-family: 'Noto Sans';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $fontDir }}/NotoSans-Regular.ttf') format('truetype');
        }
        @font-face {
            font-family: 'Noto Sans';
            font-style: normal;
            font-weight: 700;
            src: url('{{ $fontDir }}/NotoSans-Bold.ttf') format('truetype');
        }
        @font-face {
            font-family: 'Noto Sans Sinhala';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $fontDir }}/NotoSansSinhala-Regular.ttf') format('truetype');
        }
        @font-face {
            font-family: 'Noto Sans Sinhala';
            font-style: normal;
            font-weight: 700;
            src: url('{{ $fontDir }}/NotoSansSinhala-Bold.ttf') format('truetype');
        }
        @font-face {
            font-family: 'Noto Sans Tamil';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $fontDir }}/NotoSansTamil-Regular.ttf') format('truetype');
        }
        @font-face {
            font-family: 'Noto Sans Tamil';
            font-style: normal;
            font-weight: 700;
            src: url('{{ $fontDir }}/NotoSansTamil-Bold.ttf') format('truetype');
        }
        @endif
        :root {
            --ink: #0f2a33;
            --muted: #5a7179;
            --line: #d7e4e8;
            --accent: #0e7490;
            --accent-soft: #ecfeff;
            --paper: #ffffff;
            --wash: #f3f8f9;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: var(--ink);
            background:
                radial-gradient(circle at top left, #dff7fb 0, transparent 42%),
                linear-gradient(180deg, #eef6f8 0%, #f7fbfc 45%, #eef4f6 100%);
            font-family: "Noto Sans", "Noto Sans Sinhala", "Noto Sans Tamil", DejaVu Sans, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body.thermal {
            background: #fff;
        }
        .toolbar {
            max-width: 210mm; /* A5 landscape width */
            margin: 16px auto 0;
            padding: 0 12px;
        }
        .toolbar-panel {
            background: rgba(255,255,255,0.92);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 12px 28px rgba(15, 42, 51, 0.06);
            overflow: hidden;
        }
        .toolbar-top {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px 20px;
            padding: 16px 18px;
            border-bottom: 1px solid var(--line);
            background: linear-gradient(180deg, #fff, var(--wash));
        }
        .toolbar-meta { min-width: 0; }
        .toolbar-kicker {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--accent);
        }
        .toolbar-title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.25;
        }
        .toolbar-sub {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 13px;
        }
        .toolbar-nav {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            flex-wrap: wrap;
        }
        .toolbar-section {
            padding: 14px 18px;
            border-bottom: 1px solid var(--line);
        }
        .toolbar-section:last-child { border-bottom: 0; }
        .toolbar-section-head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 6px 16px;
            margin-bottom: 10px;
        }
        .toolbar-section-title {
            margin: 0;
            font-size: 13px;
            font-weight: 700;
        }
        .toolbar-section-help {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.4;
            max-width: 420px;
        }
        .chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .chip, .toolbar a.chip, .toolbar button.chip {
            appearance: none;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            border-radius: 999px;
            padding: 8px 14px;
            font: inherit;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .chip:hover { border-color: #9ec4ce; background: var(--accent-soft); }
        .chip.active, .chip.primary, button.chip.primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .chip:disabled { opacity: .6; cursor: wait; }
        .pdf-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        a.pdf-card {
            display: block;
            text-decoration: none;
            color: inherit;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 12px 14px;
            background: #fff;
            transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }
        a.pdf-card:hover {
            border-color: #7eb8c5;
            background: var(--accent-soft);
            box-shadow: 0 8px 18px rgba(14, 116, 144, 0.08);
        }
        a.pdf-card.recommended {
            border-color: #9ec4ce;
            background: linear-gradient(180deg, #f0fbfd, #fff);
        }
        .pdf-card-top {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: center;
            margin-bottom: 6px;
        }
        .pdf-card-lang {
            font-size: 14px;
            font-weight: 700;
        }
        .pdf-card-tag {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--accent);
            background: var(--accent-soft);
            border-radius: 999px;
            padding: 3px 8px;
        }
        .pdf-card-desc {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }
        .pdf-card-file {
            margin: 8px 0 0;
            font-size: 11px;
            color: #3f6670;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        .sms-note { display: block; margin-top: 10px; font-size: 13px; }
        .sms-note.ok { color: #15803d; }
        .sms-note.bad { color: #b91c1c; }
        .sms-status {
            margin-top: 12px;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fff;
        }
        .sms-status.sent { border-color: #86efac; background: #f0fdf4; }
        .sms-status.failed { border-color: #fca5a5; background: #fef2f2; }
        .sms-status.pending { border-color: #fcd34d; background: #fffbeb; }
        .sms-status-title {
            margin: 0 0 4px;
            font-size: 13px;
            font-weight: 700;
        }
        .sms-status.sent .sms-status-title { color: #15803d; }
        .sms-status.failed .sms-status-title { color: #b91c1c; }
        .sms-status.pending .sms-status-title { color: #a16207; }
        .sms-status-detail {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }
        .sms-status-actions { margin-top: 10px; }
        @media (max-width: 640px) {
            .pdf-grid { grid-template-columns: 1fr; }
        }
        .sheet {
            max-width: 210mm; /* A5 landscape width */
            margin: 16px auto 40px;
            padding: 0 12px;
        }
        .receipt {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(15, 42, 51, 0.08);
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .body-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 14px;
            align-items: start;
        }
        .body-columns .section { margin-top: 0; }
        .signatures {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--line);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px 28px;
        }
        .signature-box {
            min-height: 72px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }
        .signature-line {
            border-bottom: 1px solid #94a3b8;
            height: 36px;
            margin-bottom: 6px;
        }
        .signature-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            font-weight: 700;
        }
        .signature-hint {
            margin-top: 2px;
            font-size: 11px;
            color: #6b828a;
        }
        .receipt-head {
            background:
                linear-gradient(135deg, rgba(14, 116, 144, 0.12), rgba(14, 116, 144, 0.02)),
                linear-gradient(180deg, #fff, var(--wash));
            border-bottom: 1px solid var(--line);
            padding: 18px 18px 14px;
            position: relative;
        }
        .receipt-head::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 4px;
            background: linear-gradient(90deg, #0891b2, #0e7490 45%, #155e75);
        }
        .brand {
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--accent);
            font-weight: 700;
            margin: 0 0 8px;
        }
        .title {
            margin: 0;
            font-size: 22px;
            line-height: 1.2;
            font-weight: 700;
        }
        .subtitle {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 14px;
        }
        .amount-block {
            margin-top: 18px;
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .amount-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            margin: 0 0 4px;
        }
        .amount-value {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            color: var(--accent);
            letter-spacing: -0.02em;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--accent-soft);
            color: #155e75;
            border: 1px solid #a5f3fc;
            border-radius: 999px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .body {
            padding: 14px 16px 16px;
        }
        .lang-pill {
            display: inline-block;
            margin: 0 0 10px;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--accent-soft);
            border: 1px solid #a5f3fc;
            color: #155e75;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .summary-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin: 16px 0 4px;
        }
        .summary-box {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px 12px;
        }
        .summary-box .label { margin-bottom: 2px; }
        .summary-box .value { font-size: 14px; color: var(--accent); }
        .section {
            margin-top: 18px;
            border: 1px solid var(--line);
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
        }
        .section-title {
            margin: 0;
            padding: 10px 14px;
            background: var(--wash);
            border-bottom: 1px solid var(--line);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #3f6670;
        }
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 24px;
            padding: 14px;
        }
        .field {
            border-top: 1px dashed var(--line);
            padding-top: 10px;
        }
        .field:nth-child(-n+2) { border-top: 0; padding-top: 0; }
        .field.full { grid-column: 1 / -1; }
        .label {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            margin-bottom: 4px;
        }
        .value {
            font-size: 15px;
            font-weight: 600;
            word-break: break-word;
        }
        .footer {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            color: var(--muted);
            font-size: 13px;
        }
        .thanks {
            color: var(--ink);
            font-weight: 600;
        }
        .footer-meta {
            font-size: 11px;
            color: #6b828a;
        }
        .lang-si { font-family: "Noto Sans Sinhala", "Noto Sans", sans-serif; }
        .lang-ta { font-family: "Noto Sans Tamil", "Noto Sans", sans-serif; font-weight: 400; }
        .bi-line {
            display: block;
        }
        .bi-en {
            display: block;
            font-family: "Noto Sans", DejaVu Sans, sans-serif;
        }
        /* DomPDF only has Tamil normal (400) + bold (700). Weight 600 falls back to ????? */
        .bi-ta {
            display: block;
            margin-top: 2px;
            font-family: "Noto Sans Tamil", DejaVu Sans, sans-serif;
            font-weight: 400;
            color: #3f6670;
        }
        .label .bi-ta,
        .amount-label .bi-ta,
        .section-title .bi-ta,
        .brand .bi-ta,
        .value .bi-ta,
        .signature-label .bi-ta,
        .signature-hint .bi-ta,
        .footer-meta .bi-ta,
        .thanks .bi-ta {
            font-family: "Noto Sans Tamil", DejaVu Sans, sans-serif;
            font-size: 0.92em;
            font-weight: 400;
            color: #5a7179;
        }
        .title .bi-ta {
            margin-top: 4px;
            font-family: "Noto Sans Tamil", DejaVu Sans, sans-serif;
            font-size: 0.72em;
            font-weight: 700;
            color: #155e75;
        }
        .badge .bi-ta {
            display: inline;
            margin-left: 4px;
            font-family: "Noto Sans Tamil", DejaVu Sans, sans-serif;
            font-weight: 400;
            color: inherit;
            font-size: 0.92em;
        }
        .thanks .bi-ta { color: #3f6670; }

        body.thermal .sheet { max-width: 320px; padding: 0 8px; }
        body.thermal .receipt { border-radius: 0; box-shadow: none; }
        body.thermal .receipt-head,
        body.thermal .body { padding: 16px; }
        body.thermal .title { font-size: 20px; }
        body.thermal .amount-value { font-size: 24px; }
        body.thermal .summary-row,
        body.thermal .grid { grid-template-columns: 1fr; gap: 10px; }
        body.thermal .body-columns { display: block; }
        body.thermal .body-col { display: block; width: 100%; }
        body.thermal .signatures { grid-template-columns: 1fr; }
        body.thermal .section { border-radius: 8px; }
        body.thermal .toolbar { max-width: 320px; }
        body.thermal .toolbar-panel { border-radius: 0; box-shadow: none; }
        body.thermal .pdf-grid { grid-template-columns: 1fr; }

        @page {
            size: A5 landscape;
            margin: 5mm;
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet {
                max-width: none;
                width: 100%;
                margin: 0;
                padding: 0;
            }
            .receipt {
                box-shadow: none;
                border: 0;
                border-radius: 0;
                margin: 0;
                page-break-after: avoid;
            }
            .signatures { page-break-inside: avoid; }
        }

        @media (max-width: 640px) {
            .grid { grid-template-columns: 1fr; }
            .body-columns { grid-template-columns: 1fr; }
            .signatures { grid-template-columns: 1fr; }
            .title { font-size: 24px; }
            .amount-value { font-size: 28px; }
        }

        @if($forPdf)
        /* DomPDF: fit one A5 landscape page. Avoid flex/grid — tables only. */
        @page { size: A5 landscape; margin: 4mm; }
        html, body {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 9px;
            line-height: 1.25;
        }
        .toolbar { display: none !important; }
        .sheet {
            max-width: none !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .receipt {
            box-shadow: none !important;
            border: 1px solid #d7e4e8;
            border-radius: 0 !important;
            margin: 0 !important;
            overflow: visible !important;
        }
        .receipt-head {
            background: #f3f8f9;
            padding: 5px 8px 4px !important;
            position: relative;
        }
        .receipt-head::after { height: 2px; }
        .brand { font-size: 8px !important; margin: 0 0 2px !important; letter-spacing: 0.04em; }
        .title { font-size: 12px !important; line-height: 1.15 !important; }
        .title .bi-ta { font-size: 10px !important; margin-top: 1px !important; }
        .subtitle { font-size: 8px !important; margin: 2px 0 0 !important; }
        .amount-block {
            display: table !important;
            width: 100%;
            margin-top: 4px !important;
            table-layout: fixed;
        }
        .amount-block > div {
            display: table-cell;
            vertical-align: bottom;
            width: 70%;
        }
        .amount-block .badge {
            display: table-cell !important;
            vertical-align: middle;
            text-align: right;
            float: none !important;
            width: 30%;
            padding: 3px 6px !important;
            font-size: 8px !important;
            border-radius: 4px !important;
            white-space: nowrap;
        }
        .amount-label { font-size: 7px !important; margin: 0 0 1px !important; }
        .amount-value { font-size: 14px !important; line-height: 1.1 !important; }
        .summary-row {
            display: table !important;
            width: 100%;
            table-layout: fixed;
            margin-top: 4px !important;
            border-spacing: 4px 0;
        }
        .summary-box {
            display: table-cell !important;
            width: 33%;
            vertical-align: top;
            padding: 3px 5px !important;
            border-radius: 3px !important;
            margin: 0 !important;
        }
        .summary-box .label { font-size: 6.5px !important; }
        .summary-box .value { font-size: 9px !important; }
        .body { padding: 4px 6px 4px !important; }
        .lang-pill { display: none !important; }
        .body-columns {
            display: table !important;
            width: 100% !important;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 5px 0;
            margin: 0 !important;
        }
        .body-col {
            display: table-cell !important;
            width: 50% !important;
            vertical-align: top !important;
        }
        .section {
            margin: 0 0 4px !important;
            border-radius: 3px !important;
            border: 1px solid #d7e4e8;
            page-break-inside: avoid;
        }
        .section-title {
            padding: 2px 5px !important;
            font-size: 8px !important;
            margin: 0 !important;
        }
        .grid {
            display: table !important;
            width: 100% !important;
            padding: 3px 5px 2px !important;
            border-collapse: collapse;
        }
        .field {
            display: inline-block !important;
            width: 48% !important;
            vertical-align: top !important;
            margin: 0 1% 3px 0 !important;
            border-top: 0 !important;
            padding-top: 0 !important;
        }
        .field.full {
            display: block !important;
            width: 100% !important;
            margin: 0 0 3px 0 !important;
        }
        .label { font-size: 6.5px !important; margin-bottom: 0 !important; line-height: 1.2 !important; }
        .value { font-size: 8.5px !important; font-weight: 700; line-height: 1.2 !important; }
        .bi-en { display: block; line-height: 1.15; }
        .bi-ta {
            display: block;
            margin-top: 0 !important;
            line-height: 1.15;
            font-size: inherit;
        }
        .signatures {
            display: table !important;
            width: 100% !important;
            table-layout: fixed;
            margin-top: 4px !important;
            padding-top: 4px !important;
            border-top: 1px solid #d7e4e8;
            border-spacing: 12px 0;
            page-break-inside: avoid;
        }
        .signature-box {
            display: table-cell !important;
            width: 50% !important;
            vertical-align: bottom !important;
            min-height: 0 !important;
            height: auto !important;
            padding: 0 2px !important;
        }
        .signature-line {
            height: 14px !important;
            margin-bottom: 2px !important;
            border-bottom: 1px solid #94a3b8;
        }
        .signature-label { font-size: 7px !important; }
        .signature-hint { font-size: 7px !important; margin-top: 0 !important; }
        .footer {
            display: table !important;
            width: 100%;
            margin-top: 3px !important;
            padding-top: 3px !important;
            border-top: 1px solid #d7e4e8;
            font-size: 7px !important;
        }
        .footer > div {
            display: table-cell;
            vertical-align: top;
            margin: 0 !important;
        }
        .footer-meta { text-align: right; font-size: 7px !important; }
        .thanks { font-size: 8px !important; }
        .lang-si { font-family: "Noto Sans Sinhala", "Noto Sans", DejaVu Sans, sans-serif; font-weight: 400; }
        .lang-ta { font-family: "Noto Sans Tamil", "Noto Sans", DejaVu Sans, sans-serif; font-weight: 400; }
        .bi-ta,
        .label .bi-ta,
        .amount-label .bi-ta,
        .section-title .bi-ta,
        .brand .bi-ta,
        .value .bi-ta,
        .badge .bi-ta,
        .signature-label .bi-ta,
        .signature-hint .bi-ta,
        .footer-meta .bi-ta,
        .thanks .bi-ta {
            font-family: "Noto Sans Tamil", DejaVu Sans, sans-serif !important;
            font-weight: 400 !important;
        }
        .title .bi-ta {
            font-family: "Noto Sans Tamil", DejaVu Sans, sans-serif !important;
            font-weight: 700 !important;
        }
        @endif
    </style>
</head>
@php
    $public = $public ?? false;
    $format = $format ?? 'a5';
    $language = $language ?? 'both';
    $labels = [
        'en' => [
            'scheme' => 'Dunsinane Water Supply Scheme',
            'title' => 'Payment Receipt',
            'lang_name' => 'English',
            'paid' => 'Applied to bill(s)',
            'cash_received' => 'Cash / payment received',
            'wallet_used' => 'Taken from wallet',
            'wallet_added' => 'Added to wallet',
            'wallet_balance' => 'Wallet balance now',
            'confirmed' => 'Payment confirmed',
            'receipt' => 'Receipt number',
            'date' => 'Payment date & time',
            'customer' => 'Customer',
            'account' => 'Account number',
            'phone' => 'Mobile number',
            'division' => 'Division',
            'address' => 'Address',
            'bill' => 'Bill number',
            'bill_period' => 'Billing period',
            'bill_due' => 'Bill due date',
            'bill_total' => 'Bill total',
            'method' => 'Payment method',
            'received' => 'Received by',
            'reference' => 'Reference',
            'notes' => 'Notes',
            'balance' => 'Open bill balance after payment',
            'section_customer' => 'Customer details',
            'section_payment' => 'Payment details',
            'section_bills' => 'Applied to bills',
            'section_settlement' => 'Settlement summary',
            'bill_applied' => 'Applied',
            'bill_remaining' => 'Bill balance now',
            'thanks' => 'Thank you for your payment.',
            'contact' => 'Keep this receipt for your records.',
            'generated' => 'Generated',
            'received_signature' => 'Received by (signature)',
            'authorized_signature' => 'Authorized signature',
            'signature_name' => 'Name / designation',
            'signature_date' => 'Date',
            'methods' => [
                'cash' => 'Cash',
                'bank_transfer' => 'Bank transfer',
                'cheque' => 'Cheque',
                'card' => 'Card',
                'wallet' => 'Wallet',
                'mobile_payment' => 'Mobile payment',
            ],
        ],
        'si' => [
            'scheme' => 'ඩන්සිනේන් ජල සැපයුම් ව්‍යාපෘතිය',
            'title' => 'ගෙවීම් රිසිට්පත',
            'lang_name' => 'සිංහල',
            'paid' => 'බිල්/බිල්වලට යොදන ලද්දේ',
            'cash_received' => 'ලැබුණු මුදල් / ගෙවීම',
            'wallet_used' => 'පසුම්බියෙන් ගත්තේ',
            'wallet_added' => 'පසුම්බියට එකතු කළේ',
            'wallet_balance' => 'දැන් පසුම්බි ශේෂය',
            'confirmed' => 'ගෙවීම තහවුරුයි',
            'receipt' => 'රිසිට් අංකය',
            'date' => 'ගෙවූ දිනය සහ වේලාව',
            'customer' => 'පාරිභෝගිකයා',
            'account' => 'ගිණුම් අංකය',
            'phone' => 'ජංගම අංකය',
            'division' => 'කොට්ඨාසය',
            'address' => 'ලිපිනය',
            'bill' => 'බිල් අංකය',
            'bill_period' => 'බිල් කාලය',
            'bill_due' => 'ගෙවිය යුතු දිනය',
            'bill_total' => 'බිල් මුළු මුදල',
            'method' => 'ගෙවීමේ ක්‍රමය',
            'received' => 'ලබාගත්තේ',
            'reference' => 'යොමු අංකය',
            'notes' => 'සටහන්',
            'balance' => 'ගෙවීමෙන් පසු විවෘත බිල් ශේෂය',
            'section_customer' => 'පාරිභෝගික විස්තර',
            'section_payment' => 'ගෙවීම් විස්තර',
            'section_bills' => 'බිල්වලට යෙදුම',
            'section_settlement' => 'පියවීම් සාරාංශය',
            'bill_applied' => 'යෙදුවේ',
            'bill_remaining' => 'දැන් බිල් ශේෂය',
            'thanks' => 'ඔබගේ ගෙවීමට ස්තූතියි.',
            'contact' => 'මෙම රිසිට්පත ඔබේ වාර්තා සඳහා තබාගන්න.',
            'generated' => 'නිකුත් කළේ',
            'received_signature' => 'ලබාගත්තේ (අත්සන)',
            'authorized_signature' => 'අධිකාරී අත්සන',
            'signature_name' => 'නම / තනතුර',
            'signature_date' => 'දිනය',
            'methods' => [
                'cash' => 'මුදල්',
                'bank_transfer' => 'බැංකු මාරුව',
                'cheque' => 'චෙක්පත',
                'card' => 'කාඩ්පත',
                'wallet' => 'පසුම්බිය',
                'mobile_payment' => 'ජංගම ගෙවීම',
            ],
        ],
        'ta' => [
            'scheme' => 'டன்சினேன் நீர் வழங்கல் திட்டம்',
            'title' => 'கட்டண ரசீது',
            'lang_name' => 'தமிழ்',
            'paid' => 'பில்(கள்)க்கு பயன்படுத்தியது',
            'cash_received' => 'பெற்ற தொகை',
            'wallet_used' => 'வாலட்டில் இருந்து',
            'wallet_added' => 'வாலட்டில் சேர்க்கப்பட்டது',
            'wallet_balance' => 'தற்போதைய வாலட் இருப்பு',
            'confirmed' => 'கட்டணம் உறுதி',
            'receipt' => 'ரசீது எண்',
            'date' => 'கட்டணத் தேதி & நேரம்',
            'customer' => 'வாடிக்கையாளர்',
            'account' => 'கணக்கு எண்',
            'phone' => 'கைபேசி எண்',
            'division' => 'பிரிவு',
            'address' => 'முகவரி',
            'bill' => 'பில் எண்',
            'bill_period' => 'பில் காலம்',
            'bill_due' => 'செலுத்த வேண்டிய தேதி',
            'bill_total' => 'பில் மொத்தம்',
            'method' => 'கட்டண முறை',
            'received' => 'பெற்றவர்',
            'reference' => 'குறிப்பு எண்',
            'notes' => 'குறிப்புகள்',
            'balance' => 'கட்டணத்திற்குப் பின் நிலுவைப் பில் மீதி',
            'section_customer' => 'வாடிக்கையாளர் விவரங்கள்',
            'section_payment' => 'கட்டண விவரங்கள்',
            'section_bills' => 'பில்களுக்கு பயன்படுத்தியது',
            'section_settlement' => 'செட்டில்மென்ட் சுருக்கம்',
            'bill_applied' => 'பயன்படுத்தியது',
            'bill_remaining' => 'தற்போதைய பில் மீதி',
            'thanks' => 'உங்கள் கட்டணத்திற்கு நன்றி.',
            'contact' => 'இந்த ரசீதை உங்கள் பதிவுகளுக்காக வைத்திருங்கள்.',
            'generated' => 'உருவாக்கப்பட்டது',
            'received_signature' => 'பெற்றவர் (கையொப்பம்)',
            'authorized_signature' => 'அங்கீகரிக்கப்பட்ட கையொப்பம்',
            'signature_name' => 'பெயர் / பதவி',
            'signature_date' => 'தேதி',
            'methods' => [
                'cash' => 'ரொக்கம்',
                'bank_transfer' => 'வங்கி பரிமாற்றம்',
                'cheque' => 'காசோலை',
                'card' => 'அட்டை',
                'wallet' => 'வாலட்',
                'mobile_payment' => 'மொபைல் கட்டணம்',
            ],
        ],
    ];
    $collectionPayments = $payment->collectionPayments();
    $isCollection = $collectionPayments->count() > 1;
    $displayPayment = $collectionPayments
        ->first(fn ($row) => $row->payment_method !== 'wallet')
        ?? $collectionPayments->first()
        ?? $payment;
    $methodKey = $displayPayment->payment_method;
    $en = $labels['en'];
    $ta = $labels['ta'];
    $bi = function (string $key) use ($en, $ta): array {
        $english = $en[$key] ?? $key;
        $tamil = $ta[$key] ?? $english;

        return [$english, $tamil];
    };
    $methodEn = $en['methods'][$methodKey] ?? str_replace('_', ' ', (string) $methodKey);
    $methodTa = $ta['methods'][$methodKey] ?? $methodEn;
    $cashReceived = $isCollection
        ? $payment->collectionCashReceived()
        : $payment->exactPaidAmount();
    $walletAdded = round((float) $collectionPayments->sum(fn ($row) => $row->walletAddedAmount()), 2);
    $walletUsed = $isCollection
        ? $payment->collectionWalletUsed()
        : round((float) ($payment->payment_method === 'wallet' ? $payment->amount : 0), 2);
    $appliedToBills = round((float) $collectionPayments->sum('amount'), 2);
    $openBillBalance = round((float) $collectionPayments
        ->map(fn ($row) => (float) ($row->bill?->balance_amount ?? 0))
        ->sum(), 2);
    $walletBalance = round((float) ($payment->customer?->wallet_balance ?? 0), 2);
    $customer = $payment->customer;
    $bill = $displayPayment->bill;
    $receiptNumbers = $collectionPayments->pluck('receipt_number')->filter()->unique()->values();
    $primaryReceiptNo = $displayPayment->receipt_number;
    $billPeriod = ($bill?->billing_period_from && $bill?->billing_period_to)
        ? $bill->billing_period_from->format('d M Y').' – '.$bill->billing_period_to->format('d M Y')
        : null;
    $customerAddress = trim((string) ($customer?->full_address ?? collect([
        $customer?->address,
        $customer?->city,
    ])->filter()->implode(', ')));
    $receiptSms = $payment->relationLoaded('receiptSms')
        ? $payment->receiptSms->first()
        : $payment->receiptSms()->first();
    $receiptSmsStatus = $receiptSms?->status;
    $canSmsPhone = $customer ? $customer->hasSmsPhone() : false;
    $smsAlreadySent = $receiptSmsStatus === 'sent';
    $smsButtonLabel = $smsAlreadySent ? 'Send SMS again' : ($receiptSmsStatus === 'failed' ? 'Resend SMS' : 'Send SMS to customer');
@endphp
@php
    $customerName = $payment->customer?->full_name ?: 'Customer';
    $accountNo = $payment->customer?->account_number ?: '—';
@endphp
<body class="{{ $format === 'thermal' ? 'thermal' : '' }}">
@unless($public)
<div class="toolbar">
    <div class="toolbar-panel">
        <div class="toolbar-top">
            <div class="toolbar-meta">
                <p class="toolbar-kicker">Payment receipt</p>
                <h2 class="toolbar-title">{{ $payment->receipt_number }}</h2>
                <p class="toolbar-sub">
                    {{ $customerName }} · {{ $accountNo }} · LKR {{ number_format($cashReceived, 2) }} · {{ $payment->paidOnDisplay() }}
                </p>
            </div>
            <div class="toolbar-nav">
                <a class="chip" href="{{ route('payments.index') }}">← Payments</a>
                @if($payment->bill)
                    <a class="chip" href="{{ route('bills.show', $payment->bill) }}">Open bill</a>
                @endif
            </div>
        </div>

        <div class="toolbar-section">
            <div class="toolbar-section-head">
                <h3 class="toolbar-section-title">1. Print &amp; SMS</h3>
                <p class="toolbar-section-help">One bilingual receipt on <strong>{{ strtoupper($format) }}</strong> — English with Tamil translation on the same page.</p>
            </div>
            <div class="chip-row">
                <a class="chip" href="{{ route('payments.receipt', ['payment' => $payment, 'format' => $format === 'thermal' ? 'a5' : 'thermal']) }}">
                    Switch to {{ $format === 'thermal' ? 'A5 paper' : 'thermal roll' }}
                </a>
                <button type="button" class="chip primary" onclick="window.print()">Print this preview</button>
            </div>

            @if($payment->isAutoWalletCredit())
                <div class="sms-status">
                    <p class="sms-status-title">Receipt SMS not used</p>
                    <p class="sms-status-detail">This is automatic wallet credit, not a cash collection — no receipt SMS is sent.</p>
                </div>
            @else
                <div id="sms-status-box" class="sms-status {{ $receiptSmsStatus ?: 'none' }}">
                    @if($smsAlreadySent)
                        <p class="sms-status-title">Already sent</p>
                        <p class="sms-status-detail">
                            Delivered to {{ $receiptSms->phone_number }}
                            @if($receiptSms->sent_at)
                                on {{ $receiptSms->sent_at->timezone(config('app.timezone'))->format('d M Y, h:i A') }}
                            @endif.
                            Sending again will be charged again.
                        </p>
                    @elseif($receiptSmsStatus === 'failed')
                        <p class="sms-status-title">Previous send failed</p>
                        <p class="sms-status-detail">{{ $receiptSms->failure_reason ?: $receiptSms->error_message ?: 'The last attempt did not go through.' }}</p>
                    @elseif($receiptSmsStatus === 'pending')
                        <p class="sms-status-title">Waiting to send</p>
                        <p class="sms-status-detail">A receipt SMS is already queued for {{ $receiptSms->phone_number ?: 'this customer' }}.</p>
                    @else
                        <p class="sms-status-title">Not sent yet</p>
                        <p class="sms-status-detail">
                            @if($canSmsPhone)
                                Ready to send to {{ $customer->formatted_phone ?: $customer->phone }}.
                            @else
                                No valid mobile number on this customer.
                            @endif
                        </p>
                    @endif

                    <div class="sms-status-actions">
                        @if(! $canSmsPhone && ! $smsAlreadySent)
                            @if($customer)
                                <a class="chip" href="{{ route('customers.edit', $customer) }}">Add mobile number</a>
                            @endif
                        @elseif($receiptSmsStatus !== 'pending')
                            <button
                                type="button"
                                class="chip {{ $smsAlreadySent ? '' : 'primary' }}"
                                id="send-sms-btn"
                                data-url="{{ route('payments.send-sms', $payment) }}"
                                data-already-sent="{{ $smsAlreadySent ? '1' : '0' }}"
                                data-phone="{{ $smsAlreadySent ? ($receiptSms->phone_number ?: '') : ($customer->formatted_phone ?: $customer->phone ?: '') }}"
                                data-sent-at="{{ $smsAlreadySent && $receiptSms->sent_at ? $receiptSms->sent_at->timezone(config('app.timezone'))->format('d M Y, h:i A') : '' }}"
                                title="Send this receipt to the customer's mobile number by SMS"
                            >{{ $smsButtonLabel }}</button>
                        @endif
                    </div>
                </div>
                <span id="send-sms-note" class="sms-note" role="status" aria-live="polite"></span>
            @endif
        </div>

        <div class="toolbar-section">
            <div class="toolbar-section-head">
                <h3 class="toolbar-section-title">2. Download PDF</h3>
                <p class="toolbar-section-help">One A5 landscape PDF with English and Tamil on the same receipt.</p>
            </div>
            <a class="pdf-card recommended" href="{{ route('payments.pdf', $payment) }}" title="Download bilingual A5 landscape receipt PDF">
                <div class="pdf-card-top">
                    <span class="pdf-card-lang">English + Tamil</span>
                    <span class="pdf-card-tag">A5 landscape</span>
                </div>
                <p class="pdf-card-desc">Professional A5 landscape receipt with authorized signature space.</p>
                <p class="pdf-card-file">receipt_…_en_ta.pdf</p>
            </a>
        </div>
    </div>
</div>
@endunless

@php
    $biLabel = function (string $key) use ($bi): string {
        [$e, $t] = $bi($key);

        return '<span class="bi-en">'.e($e).'</span><span class="bi-ta">'.e($t).'</span>';
    };
    $biInline = function (string $key) use ($bi): string {
        [$e, $t] = $bi($key);

        return '<span class="bi-en" style="display:inline">'.e($e).'</span>'
            .' <span class="bi-ta" style="display:inline">/ '.e($t).'</span>';
    };
@endphp
<div class="sheet">
@if($forPdf)
    {{-- Compact DomPDF table layout: one A5 landscape page --}}
    <table class="receipt" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #d7e4e8; border-collapse:collapse;">
        <tr>
            <td style="background:#f3f8f9; padding:5px 8px; border-bottom:2px solid #0e7490;">
                <table width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td width="62%" valign="top">
                            <div class="brand" style="margin:0 0 2px;">{!! $biInline('scheme') !!}</div>
                            <div class="title" style="font-size:13px; font-weight:700;">{!! $biInline('title') !!}</div>
                            <div class="subtitle" style="margin-top:2px; font-size:8px; color:#5a7179;">{{ $primaryReceiptNo }} · {{ $displayPayment->paidOnDisplay() }} · English / தமிழ்</div>
                        </td>
                        <td width="38%" valign="top" align="right">
                            <div class="amount-label" style="font-size:7px; text-transform:uppercase; color:#5a7179;">{!! $biInline('cash_received') !!}</div>
                            <div class="amount-value" style="font-size:16px; font-weight:700; color:#0e7490;">LKR {{ number_format($cashReceived, 2) }}</div>
                            <div class="badge" style="display:inline-block; margin-top:2px; padding:2px 6px; font-size:7px; background:#ecfeff; border:1px solid #a5f3fc; color:#155e75;">{!! $biInline('confirmed') !!}</div>
                        </td>
                    </tr>
                </table>
                <table width="100%" cellspacing="3" cellpadding="3" style="margin-top:4px;">
                    <tr>
                        <td width="33%" style="background:#fff; border:1px solid #d7e4e8;">
                            <div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('paid') !!}</div>
                            <div class="value" style="font-size:9px; font-weight:700;">LKR {{ number_format($appliedToBills, 2) }}</div>
                        </td>
                        <td width="34%" style="background:#fff; border:1px solid #d7e4e8;">
                            <div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('method') !!}</div>
                            <div class="value" style="font-size:9px; font-weight:700;"><span class="bi-en" style="display:inline">{{ $methodEn }}</span> <span class="bi-ta" style="display:inline">/ {{ $methodTa }}</span></div>
                        </td>
                        <td width="33%" style="background:#fff; border:1px solid #d7e4e8;">
                            <div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('balance') !!}</div>
                            <div class="value" style="font-size:9px; font-weight:700;">LKR {{ number_format($openBillBalance, 2) }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:5px 6px;">
                <table width="100%" cellspacing="4" cellpadding="0">
                    <tr>
                        <td width="50%" valign="top" style="border:1px solid #d7e4e8;">
                            <div class="section-title" style="background:#f3f8f9; padding:2px 5px; font-size:8px; font-weight:700; border-bottom:1px solid #d7e4e8;">{!! $biInline('section_customer') !!}</div>
                            <table width="100%" cellspacing="0" cellpadding="3" style="font-size:8px;">
                                <tr>
                                    <td width="50%"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('customer') !!}</div><div class="value" style="font-weight:700;">{{ $customer?->full_name ?: '—' }}</div></td>
                                    <td width="50%"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('account') !!}</div><div class="value" style="font-weight:700;">{{ $customer?->account_number ?: '—' }}</div></td>
                                </tr>
                                <tr>
                                    <td><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('phone') !!}</div><div class="value" style="font-weight:700;">{{ $customer?->formatted_phone ?: ($customer?->phone ?: '—') }}</div></td>
                                    <td><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('division') !!}</div><div class="value" style="font-weight:700;">{{ $customer?->division?->name ?: '—' }}</div></td>
                                </tr>
                                @if($customerAddress !== '')
                                <tr>
                                    <td colspan="2"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('address') !!}</div><div class="value" style="font-weight:700;">{{ $customerAddress }}</div></td>
                                </tr>
                                @endif
                            </table>
                            <div class="section-title" style="background:#f3f8f9; padding:2px 5px; font-size:8px; font-weight:700; border-top:1px solid #d7e4e8; border-bottom:1px solid #d7e4e8;">{!! $biInline('section_payment') !!}</div>
                            <table width="100%" cellspacing="0" cellpadding="3" style="font-size:8px;">
                                <tr>
                                    <td width="50%"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('receipt') !!}</div><div class="value" style="font-weight:700;">{{ $receiptNumbers->implode(', ') }}</div></td>
                                    <td width="50%"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('date') !!}</div><div class="value" style="font-weight:700;">{{ $displayPayment->paidOnDisplay() }}</div></td>
                                </tr>
                                <tr>
                                    <td><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('received') !!}</div><div class="value" style="font-weight:700;">{{ $displayPayment->receivedByLabel() }}</div></td>
                                    <td><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('method') !!}</div><div class="value" style="font-weight:700;"><span class="bi-en" style="display:inline">{{ $methodEn }}</span> <span class="bi-ta" style="display:inline">/ {{ $methodTa }}</span></div></td>
                                </tr>
                                @if($displayPayment->reference)
                                <tr><td colspan="2"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('reference') !!}</div><div class="value" style="font-weight:700;">{{ $displayPayment->reference }}</div></td></tr>
                                @endif
                                @if(filled($displayPayment->notes) && ! $displayPayment->isAutoWalletCredit())
                                <tr><td colspan="2"><div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('notes') !!}</div><div class="value" style="font-weight:700;">{{ $displayPayment->notes }}</div></td></tr>
                                @endif
                            </table>
                        </td>
                        <td width="50%" valign="top" style="border:1px solid #d7e4e8;">
                            <div class="section-title" style="background:#f3f8f9; padding:2px 5px; font-size:8px; font-weight:700; border-bottom:1px solid #d7e4e8;">{!! $biInline('section_bills') !!}</div>
                            <table width="100%" cellspacing="0" cellpadding="3" style="font-size:8px;">
                                @foreach($collectionPayments as $slice)
                                    @php
                                        $sliceBill = $slice->bill;
                                        [$appliedEn, $appliedTa] = $bi('bill_applied');
                                        [$remainEn, $remainTa] = $bi('bill_remaining');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="value" style="font-weight:700;">{{ $sliceBill?->bill_number ?? '—' }}</div>
                                            <div style="font-size:7.5px; color:#3f6670;">
                                                <span class="bi-en" style="display:inline">{{ $appliedEn }}: LKR {{ number_format((float) $slice->amount, 2) }} · {{ $remainEn }}: LKR {{ number_format((float) ($sliceBill?->balance_amount ?? 0), 2) }}</span>
                                                <span class="bi-ta" style="display:inline"> / {{ $appliedTa }}: LKR {{ number_format((float) $slice->amount, 2) }} · {{ $remainTa }}: LKR {{ number_format((float) ($sliceBill?->balance_amount ?? 0), 2) }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td style="border-top:1px solid #d7e4e8; padding-top:4px;">
                                        <div class="label" style="font-size:6.5px; color:#5a7179;">{!! $biInline('section_settlement') !!}</div>
                                        <div style="font-size:8px; font-weight:700; margin-top:2px;">
                                            {!! $biInline('cash_received') !!}: LKR {{ number_format($cashReceived, 2) }}
                                            · {!! $biInline('paid') !!}: LKR {{ number_format($appliedToBills, 2) }}
                                            @if($walletAdded > 0)· {!! $biInline('wallet_added') !!}: LKR {{ number_format($walletAdded, 2) }}@endif
                                            @if($walletUsed > 0)· {!! $biInline('wallet_used') !!}: LKR {{ number_format($walletUsed, 2) }}@endif
                                            · {!! $biInline('wallet_balance') !!}: LKR {{ number_format($walletBalance, 2) }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <table width="100%" cellspacing="10" cellpadding="0" style="margin-top:6px; border-top:1px solid #d7e4e8;">
                    <tr>
                        <td width="50%" valign="bottom" style="padding-top:10px;">
                            <div style="border-bottom:1px solid #94a3b8; height:16px; margin-bottom:2px;"></div>
                            <div class="signature-label" style="font-size:7px; text-transform:uppercase; color:#5a7179; font-weight:700;">{!! $biInline('received_signature') !!}</div>
                            <div class="signature-hint" style="font-size:7px; color:#6b828a;">{{ $displayPayment->receivedByLabel() }}</div>
                        </td>
                        <td width="50%" valign="bottom" style="padding-top:10px;">
                            <div style="border-bottom:1px solid #94a3b8; height:16px; margin-bottom:2px;"></div>
                            <div class="signature-label" style="font-size:7px; text-transform:uppercase; color:#5a7179; font-weight:700;">{!! $biInline('authorized_signature') !!}</div>
                            <div class="signature-hint" style="font-size:7px; color:#6b828a;">{!! $biInline('signature_name') !!} · {!! $biInline('signature_date') !!}</div>
                        </td>
                    </tr>
                </table>

                <table width="100%" cellspacing="0" cellpadding="0" style="margin-top:4px; border-top:1px solid #d7e4e8;">
                    <tr>
                        <td valign="top" style="padding-top:3px; font-size:7px;">
                            <div class="thanks" style="font-weight:700;">{!! $biInline('thanks') !!}</div>
                            <div>{!! $biInline('contact') !!}</div>
                        </td>
                        <td valign="top" align="right" style="padding-top:3px; font-size:7px; color:#6b828a;">
                            {!! $biInline('generated') !!}: {{ now()->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
@else
    <article class="receipt">
        <header class="receipt-head">
            <p class="brand">{!! $biLabel('scheme') !!}</p>
            <h1 class="title">{!! $biLabel('title') !!}</h1>
            <p class="subtitle">{{ $primaryReceiptNo }} · {{ $displayPayment->paidOnDisplay() }}</p>
            <div class="amount-block">
                <div>
                    <p class="amount-label">{!! $biLabel('cash_received') !!}</p>
                    <p class="amount-value">LKR {{ number_format($cashReceived, 2) }}</p>
                </div>
                <span class="badge">{!! $biLabel('confirmed') !!}</span>
            </div>
            <div class="summary-row">
                <div class="summary-box">
                    <span class="label">{!! $biLabel('paid') !!}</span>
                    <div class="value">LKR {{ number_format($appliedToBills, 2) }}</div>
                </div>
                <div class="summary-box">
                    <span class="label">{!! $biLabel('method') !!}</span>
                    <div class="value">
                        <span class="bi-en">{{ $methodEn }}</span>
                        <span class="bi-ta">{{ $methodTa }}</span>
                    </div>
                </div>
                <div class="summary-box">
                    <span class="label">{!! $biLabel('balance') !!}</span>
                    <div class="value">LKR {{ number_format($openBillBalance, 2) }}</div>
                </div>
            </div>
        </header>
        <div class="body">
            <span class="lang-pill">English · தமிழ்</span>

            <div class="body-columns">
                <div class="body-col">
                    <section class="section">
                        <h2 class="section-title">{!! $biLabel('section_customer') !!}</h2>
                        <div class="grid">
                            <div class="field full">
                                <span class="label">{!! $biLabel('customer') !!}</span>
                                <div class="value">{{ $customer?->full_name ?: '—' }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('account') !!}</span>
                                <div class="value">{{ $customer?->account_number ?: '—' }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('phone') !!}</span>
                                <div class="value">{{ $customer?->formatted_phone ?: ($customer?->phone ?: '—') }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('division') !!}</span>
                                <div class="value">{{ $customer?->division?->name ?: '—' }}</div>
                            </div>
                            @if($customerAddress !== '')
                            <div class="field full">
                                <span class="label">{!! $biLabel('address') !!}</span>
                                <div class="value">{{ $customerAddress }}</div>
                            </div>
                            @endif
                        </div>
                    </section>

                    <section class="section">
                        <h2 class="section-title">{!! $biLabel('section_payment') !!}</h2>
                        <div class="grid">
                            <div class="field">
                                <span class="label">{!! $biLabel('receipt') !!}</span>
                                <div class="value">{{ $receiptNumbers->implode(', ') }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('date') !!}</span>
                                <div class="value">{{ $displayPayment->paidOnDisplay() }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('received') !!}</span>
                                <div class="value">{{ $displayPayment->receivedByLabel() }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('method') !!}</span>
                                <div class="value">
                                    <span class="bi-en">{{ $methodEn }}</span>
                                    <span class="bi-ta">{{ $methodTa }}</span>
                                </div>
                            </div>
                            @if($displayPayment->reference)
                            <div class="field full">
                                <span class="label">{!! $biLabel('reference') !!}</span>
                                <div class="value">{{ $displayPayment->reference }}</div>
                            </div>
                            @endif
                            @if(filled($displayPayment->notes) && ! $displayPayment->isAutoWalletCredit())
                            <div class="field full">
                                <span class="label">{!! $biLabel('notes') !!}</span>
                                <div class="value">{{ $displayPayment->notes }}</div>
                            </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="body-col">
                    <section class="section">
                        <h2 class="section-title">{!! $biLabel('section_bills') !!}</h2>
                        <div class="grid">
                            @foreach($collectionPayments as $slice)
                                @php
                                    $sliceBill = $slice->bill;
                                    [$appliedEn, $appliedTa] = $bi('bill_applied');
                                    [$remainEn, $remainTa] = $bi('bill_remaining');
                                @endphp
                                <div class="field full">
                                    <span class="label">{{ $sliceBill?->bill_number ?? '—' }}</span>
                                    <div class="value">
                                        <span class="bi-en">{{ $appliedEn }}: LKR {{ number_format((float) $slice->amount, 2) }} · {{ $remainEn }}: LKR {{ number_format((float) ($sliceBill?->balance_amount ?? 0), 2) }}</span>
                                        <span class="bi-ta">{{ $appliedTa }}: LKR {{ number_format((float) $slice->amount, 2) }} · {{ $remainTa }}: LKR {{ number_format((float) ($sliceBill?->balance_amount ?? 0), 2) }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="section">
                        <h2 class="section-title">{!! $biLabel('section_settlement') !!}</h2>
                        <div class="grid">
                            <div class="field">
                                <span class="label">{!! $biLabel('cash_received') !!}</span>
                                <div class="value">LKR {{ number_format($cashReceived, 2) }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('paid') !!}</span>
                                <div class="value">LKR {{ number_format($appliedToBills, 2) }}</div>
                            </div>
                            @if($walletAdded > 0)
                            <div class="field">
                                <span class="label">{!! $biLabel('wallet_added') !!}</span>
                                <div class="value">LKR {{ number_format($walletAdded, 2) }}</div>
                            </div>
                            @endif
                            @if($walletUsed > 0)
                            <div class="field">
                                <span class="label">{!! $biLabel('wallet_used') !!}</span>
                                <div class="value">LKR {{ number_format($walletUsed, 2) }}</div>
                            </div>
                            @endif
                            <div class="field">
                                <span class="label">{!! $biLabel('wallet_balance') !!}</span>
                                <div class="value">LKR {{ number_format($walletBalance, 2) }}</div>
                            </div>
                            <div class="field">
                                <span class="label">{!! $biLabel('balance') !!}</span>
                                <div class="value">LKR {{ number_format($openBillBalance, 2) }}</div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <div class="signatures">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">{!! $biLabel('received_signature') !!}</div>
                    <div class="signature-hint">{{ $displayPayment->receivedByLabel() }}</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">{!! $biLabel('authorized_signature') !!}</div>
                    <div class="signature-hint">{!! $biLabel('signature_name') !!} · {!! $biLabel('signature_date') !!}</div>
                </div>
            </div>

            <div class="footer">
                <div>
                    <div class="thanks">{!! $biLabel('thanks') !!}</div>
                    <div>{!! $biLabel('contact') !!}</div>
                </div>
                <div class="footer-meta">{!! $biLabel('generated') !!}: {{ now()->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</div>
            </div>
        </div>
    </article>
@endif
</div>

@unless($public)
<script>
    // "Send SMS" asks first, then posts in the background so this page does not reload/print again.
    (function () {
        var button = document.getElementById('send-sms-btn');
        var note = document.getElementById('send-sms-note');
        var statusBox = document.getElementById('sms-status-box');
        if (!button) { return; }

        function markAlreadySent(phone, sentAt) {
            if (!statusBox) { return; }
            statusBox.className = 'sms-status sent';
            var when = sentAt ? (' on ' + sentAt) : '';
            var to = phone ? (' to ' + phone) : '';
            statusBox.querySelector('.sms-status-title').textContent = 'Already sent';
            statusBox.querySelector('.sms-status-detail').textContent =
                'Delivered' + to + when + '. Sending again will be charged again.';
            button.dataset.alreadySent = '1';
            if (phone) { button.dataset.phone = phone; }
            if (sentAt) { button.dataset.sentAt = sentAt; }
            button.textContent = 'Send SMS again';
            button.classList.remove('primary');
        }

        function confirmSend(again) {
            var phone = button.dataset.phone || 'the customer';
            if (again || button.dataset.alreadySent === '1') {
                var sentAt = button.dataset.sentAt ? (' on ' + button.dataset.sentAt) : '';
                return confirm(
                    'A receipt SMS was already sent to ' + phone + sentAt + '.\n\n' +
                    'Send it again? This will be charged again.'
                );
            }
            return confirm('Send the receipt SMS to ' + phone + ' now?');
        }

        async function send(again) {
            if (!confirmSend(again)) { return; }

            var label = button.textContent;
            button.disabled = true;
            button.textContent = 'Sending...';
            try {
                var response = await fetch(button.dataset.url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ again: again })
                });
                var data = await response.json();

                if (data.already_sent && !again) {
                    note.textContent = data.message || 'This receipt SMS was already sent.';
                    note.className = 'sms-note bad';
                    markAlreadySent(button.dataset.phone, button.dataset.sentAt);
                    if (confirm((data.message || 'Already sent.') + '\n\nSend it again? It is charged again.')) {
                        button.disabled = false;
                        button.textContent = label;
                        return send(true);
                    }
                } else {
                    note.textContent = data.message || (response.ok ? 'Done.' : 'Could not send the SMS.');
                    note.className = 'sms-note ' + (data.success ? 'ok' : 'bad');
                    if (data.success) {
                        var nowLabel = new Date().toLocaleString();
                        markAlreadySent(button.dataset.phone, nowLabel);
                    }
                }
            } catch (error) {
                note.textContent = 'Could not reach the server. Try again.';
                note.className = 'sms-note bad';
            }
            button.disabled = false;
            button.textContent = button.dataset.alreadySent === '1' ? 'Send SMS again' : label;
        }

        button.addEventListener('click', function () {
            send(button.dataset.alreadySent === '1');
        });
    })();

    // Only auto-print when a single language is chosen (office thermal / quick print).
    @if($format === 'thermal')
    window.addEventListener('load', function () { window.print(); });
    @endif
</script>
@endunless
</body>
</html>
