<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ucapan terima kasih reviewer</title>
</head>
<body style="margin:0;background:#f2f6fc;color:#172842;font:16px/1.55 Arial,sans-serif;padding:18px;overflow-wrap:anywhere">
    <main style="max-width:620px;margin:auto;background:#fff;border:1px solid #dce5f1">
        @include('emails.ojs-email-header', ['emailHeading' => $review->journal_name, 'emailInstitution' => $institution])
        <div style="padding:22px 24px">
            <p style="margin-top:0">Yth. Bapak/Ibu {{ $review->reviewer_name }},</p>
            <p>Terima kasih atas waktu, ketelitian, dan masukan konstruktif yang Bapak/Ibu berikan dalam meninjau naskah berikut. Kontribusi Bapak/Ibu membantu redaksi menjaga mutu publikasi kami.</p>
            <dl style="padding:16px;background:#f0f5ff">
                <dt style="font-weight:bold">Judul Naskah</dt>
                <dd style="margin:0 0 8px">{{ $review->submission_title }}</dd>
                @if (! empty($review->author_names))
                    <dt style="font-weight:bold">Penulis</dt>
                    <dd style="margin:0 0 8px">{{ implode('; ', $review->author_names) }}</dd>
                @endif
                <dt style="font-weight:bold">ID Naskah</dt>
                <dd style="margin:0 0 8px">#{{ $review->submission_id }}</dd>
                <dt style="font-weight:bold">Putaran Review</dt>
                <dd style="margin:0 0 8px">Round {{ $review->round }}</dd>
                <dt style="font-weight:bold">Tanggal Selesai Review</dt>
                <dd style="margin:0">{{ $review->date_completed }}</dd>
            </dl>
            @if ($note)
                <p style="white-space:pre-wrap">{{ $note }}</p>
            @endif
            <p>Kami menghargai kesediaan Bapak/Ibu untuk mendukung proses telaah sejawat.
                @if ($journalUrl)
                    Informasi jurnal tersedia di <a style="color:#1944b7" href="{{ $journalUrl }}">portal jurnal</a>.
                @endif
            </p>
            <p style="margin-bottom:0">Hormat kami,<br><strong>{{ $institution }}</strong><br>{{ $sender }}</p>
        </div>
    </main>
</body>
</html>
