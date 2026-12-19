<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $testSubject }}</title>
</head>
<body style="margin:0;background:#f2f6fc;color:#172842;font:16px/1.55 Arial,sans-serif;padding:18px;overflow-wrap:anywhere">
    <main style="max-width:620px;margin:auto;background:#fff;border:1px solid #dce5f1">
        @include('emails.ojs-email-header', ['emailHeading' => config('services.ojs.journal_name'), 'emailInstitution' => config('mail.from.name')])
        <div style="padding:22px 24px">{!! nl2br(e($testBody)) !!}</div>
    </main>
</body>
</html>
