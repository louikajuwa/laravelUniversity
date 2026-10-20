<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a2341; margin: 0; }
        .frame { border: 14px solid #1a2341; margin: 18px; padding: 36px 48px; height: 480px; position: relative; }
        .accent { height: 6px; background: #29abe2; margin-bottom: 28px; }
        .brand { color: #2563eb; font-size: 26px; font-weight: bold; letter-spacing: 2px; }
        .title { font-size: 40px; font-weight: bold; margin: 18px 0 6px; }
        .track { display: inline-block; margin-top: 6px; padding: 6px 18px; border-radius: 999px; color: #fff; font-size: 14px; font-weight: bold; }
        .track-basic { background: #2563eb; }
        .track-advanced { background: #7c3aed; }
        .muted { color: #64748b; font-size: 14px; }
        .name { font-size: 34px; font-weight: bold; margin: 22px 0 4px; color: #0f172a; }
        .company { font-size: 16px; color: #475569; }
        .scorebar { margin-top: 26px; font-size: 16px; }
        .score { font-size: 22px; font-weight: bold; color: #16a34a; }
        .footer { position: absolute; bottom: 28px; left: 48px; right: 48px; font-size: 12px; color: #475569; }
        .footer td { font-size: 12px; color: #475569; }
        .code { font-family: DejaVu Sans Mono, monospace; font-weight: bold; color: #1a2341; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="accent"></div>
        <div class="brand">NORTHWIND UNIVERSITY</div>
        <div class="title">Certificate of Achievement</div>
        <span class="track track-{{ $certificate->track }}">{{ strtoupper($certificate->track) }} TRACK</span>

        <div class="muted" style="margin-top:24px;">This is proudly presented to</div>
        <div class="name">{{ $certificate->holderName() }}</div>
        @if ($certificate->holderCompany())
            <div class="company">{{ $certificate->holderCompany() }}</div>
        @endif

        <div class="scorebar">
            for successfully passing the {{ ucfirst($certificate->track) }} assessment with a score of
            <span class="score">{{ rtrim(rtrim(number_format($certificate->score_pct, 2), '0'), '.') }}%</span>
            ({{ $certificate->correct_count }} correct).
        </div>

        <div class="footer">
            <table width="100%">
                <tr>
                    <td>Certificate Code: <span class="code">{{ $certificate->cert_code }}</span></td>
                    <td align="center">Validation No: <span class="code">{{ $validation_number }}</span></td>
                    <td align="right">Issued: {{ optional($certificate->issued_date)->format('d M Y') }}</td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
