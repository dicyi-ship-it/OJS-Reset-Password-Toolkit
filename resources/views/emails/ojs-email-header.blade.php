@php
    $customLogo = config('services.ojs.email_logo_url');
    $emailLogo = filter_var($customLogo, FILTER_VALIDATE_URL) && parse_url($customLogo, PHP_URL_SCHEME) === 'https'
        ? $customLogo
        : asset('ojs-email-logo.png');
@endphp
<header style="padding:22px 24px;background:#163a8c;color:#fff">
    <table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
        <tr>
            <td style="padding-right:14px;vertical-align:middle">
                <img src="{{ $emailLogo }}" width="48" height="48" alt="" style="display:block;border:0;max-width:48px;object-fit:contain">
            </td>
            <td style="vertical-align:middle">
                <h1 style="margin:0;color:#fff;font-size:22px">{{ $emailHeading }}</h1>
                <p style="margin:4px 0 0;color:#fff;font-size:14px">{{ $emailInstitution }}</p>
            </td>
        </tr>
    </table>
</header>
