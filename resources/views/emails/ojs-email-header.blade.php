@php
    $customLogo = config('services.ojs.email_logo_url');
    $hasCustomLogo = filter_var($customLogo, FILTER_VALIDATE_URL) && parse_url($customLogo, PHP_URL_SCHEME) === 'https';
    $emailLogo = $hasCustomLogo ? $customLogo : asset('logo-i-tech.png');
    $logoWidth = $hasCustomLogo ? 48 : 168;
@endphp
<header style="padding:22px 24px;background:#163a8c;color:#fff">
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 12px">
        <tr><td style="padding:8px 10px;background:#fff;border-radius:7px">
            <img src="{{ $emailLogo }}" width="{{ $logoWidth }}" alt="{{ $hasCustomLogo ? '' : 'I-Tech' }}" style="display:block;border:0;max-width:100%;height:auto">
        </td></tr>
    </table>
    <h1 style="margin:0;color:#fff;font-size:22px">{{ $emailHeading }}</h1>
    <p style="margin:4px 0 0;color:#fff;font-size:14px">{{ $emailInstitution }}</p>
</header>
