<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#0b1120;color:#e2e8f0;font-family:Arial,Helvetica,sans-serif;">
    <div style="max-width:600px;margin:0 auto;background-color:#111827;border:1px solid #1e293b;border-radius:12px;padding:28px;">
        <div style="font-size:18px;font-weight:bold;color:#00e5ff;margin-bottom:16px;">
            {{ $brandName }}
        </div>
        <h1 style="font-size:20px;margin:0 0 16px;color:#f8fafc;">{{ $headline }}</h1>

        @foreach($lines as $line)
            <p style="margin:0 0 12px;line-height:1.55;color:#cbd5e1;">{{ $line }}</p>
        @endforeach

        @if(!empty($actionUrl) && !empty($actionLabel))
            <div style="margin:24px 0;">
                <a href="{{ $actionUrl }}"
                   style="display:inline-block;padding:12px 22px;background-color:#00e5ff;color:#070b14;font-weight:bold;text-decoration:none;border-radius:8px;">
                    {{ $actionLabel }}
                </a>
            </div>
        @endif

        <hr style="border:none;border-top:1px solid #1e293b;margin:24px 0 14px;">
        <p style="font-size:12px;color:#64748b;margin:0;">
            {{ $brandName }} — Independent Digital Goods Store. Digital codes are never sent in plain text inside emails; always access them via your secured order view or customer account.
        </p>
    </div>
</body>
</html>
