<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your approximate quote — {{ $brandName }}</title>
    <style>
        @media only screen and (max-width: 640px) {
            .email-container { width: 100% !important; border-radius: 0 !important; }
            .mobile-pad { padding-left: 22px !important; padding-right: 22px !important; }
        }
    </style>
</head>
@php
    $navy = '#13284d'; $gold = '#e0a82e'; $ink = '#17233b'; $muted = '#5b6475';
    $border = '#e5e9f0'; $pageBg = '#eef1f7'; $soft = '#f7f9fc';
@endphp
<body style="margin:0; padding:0; background:{{ $pageBg }}; font-family:'Segoe UI',Arial,Helvetica,sans-serif; color:{{ $ink }};">

<table width="100%" cellpadding="0" cellspacing="0" style="background:{{ $pageBg }}; padding:34px 14px;">
<tr><td align="center">

<table class="email-container" width="640" cellpadding="0" cellspacing="0" style="width:640px; max-width:640px; background:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 10px 36px rgba(19,40,77,0.14);">

    <!-- Header -->
    <tr>
        <td style="background:{{ $navy }}; padding:26px 40px;" class="mobile-pad">
            <div style="font-size:20px; font-weight:900; color:#ffffff; letter-spacing:0.3px;">{{ $brandName }}</div>
            <div style="margin-top:4px; font-size:12px; color:#c9d4e6;">Your approximate quote &middot; Quote # {{ $ticket->ticket_number }}</div>
        </td>
    </tr>

    <!-- Greeting -->
    <tr>
        <td class="mobile-pad" style="padding:30px 40px 0;">
            <p style="margin:0 0 14px; font-size:19px; font-weight:800; color:{{ $navy }};">Hi {{ $clientName }},</p>
            <p style="margin:0 0 22px; font-size:14px; line-height:1.8; color:{{ $muted }};">
                Thanks again for chatting with us. As promised, here is the <strong style="color:{{ $ink }};">approximate quote</strong> we discussed &mdash; the full breakdown is attached as a PDF.
                It's an estimate: I'll confirm the exact price with our production team and get back to you shortly.
            </p>
        </td>
    </tr>

    <!-- Price card -->
    <tr>
        <td class="mobile-pad" style="padding:0 40px 8px;">
            <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid {{ $border }}; border-radius:14px; overflow:hidden;">
                <tr>
                    <td style="background:{{ $soft }}; padding:18px 22px; border-bottom:1px solid {{ $border }};">
                        <div style="font-size:12px; letter-spacing:1px; text-transform:uppercase; color:{{ $muted }}; font-weight:700;">Approximate price</div>
                        <div style="margin-top:6px; font-size:28px; font-weight:900; color:{{ $navy }};">${{ number_format($quoteUnit, 2) }} <span style="font-size:14px; font-weight:600; color:{{ $muted }};">per box</span></div>
                        <div style="margin-top:2px; font-size:14px; color:{{ $ink }};">about <strong>${{ number_format($quoteTotal, 2) }}</strong> for {{ number_format($quoteQty) }} boxes (USD)</div>
                    </td>
                </tr>
                @foreach($specs as $label => $value)
                <tr>
                    <td style="padding:10px 22px; border-bottom:1px solid {{ $border }}; font-size:13px;">
                        <span style="display:inline-block; min-width:110px; color:{{ $muted }};">{{ $label }}</span>
                        <strong style="color:{{ $ink }};">{{ $value }}</strong>
                    </td>
                </tr>
                @endforeach
            </table>
        </td>
    </tr>

    <!-- Next step -->
    <tr>
        <td class="mobile-pad" style="padding:18px 40px 8px;">
            <p style="margin:0 0 10px; font-size:14px; line-height:1.8; color:{{ $muted }};">
                Just reply to this email with any change to the size, quantity, material or finish and I'll re-quote it right away. Artwork or a reference photo is welcome too.
            </p>
        </td>
    </tr>

    <!-- Signature -->
    <tr>
        <td class="mobile-pad" style="padding:14px 40px 30px;">
            <div style="border-top:1px solid {{ $border }}; padding-top:18px;">
                <div style="font-size:16px; font-weight:900; color:{{ $navy }};">{{ $agentName }}</div>
                <div style="font-size:13px; color:{{ $muted }};">{{ $brandName }} &middot; <a href="mailto:{{ $agentEmail }}" style="color:{{ $navy }}; text-decoration:none;">{{ $agentEmail }}</a></div>
            </div>
        </td>
    </tr>

    <!-- Footer -->
    <tr>
        <td style="background:{{ $navy }}; padding:18px 40px;" class="mobile-pad">
            <p style="margin:0; font-size:12px; color:#c9d4e6; line-height:1.7;">
                Prices are approximate and subject to final artwork and production review. &copy; {{ date('Y') }} {{ $brandName }} &middot; {{ $website }}
            </p>
        </td>
    </tr>

</table>

</td></tr>
</table>
</body>
</html>
