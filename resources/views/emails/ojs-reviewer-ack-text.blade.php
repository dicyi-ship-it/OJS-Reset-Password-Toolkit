{!! $review->journal_name !!}
{!! $institution !!}

Yth. Bapak/Ibu {!! $review->reviewer_name !!},

Terima kasih atas waktu, ketelitian, dan masukan konstruktif yang Bapak/Ibu berikan dalam meninjau naskah berikut. Kontribusi Bapak/Ibu membantu redaksi menjaga mutu publikasi kami.

Judul Naskah: {!! $review->submission_title !!}
@if (! empty($review->author_names))
Penulis: {!! implode('; ', $review->author_names) !!}
@endif
ID Naskah: #{{ $review->submission_id }}
Putaran Review: Round {{ $review->round }}
Tanggal Selesai Review: {!! $review->date_completed !!}

@if ($note)
{!! $note !!}

@endif
Kami menghargai kesediaan Bapak/Ibu untuk mendukung proses telaah sejawat.
@if ($journalUrl)
Portal jurnal: {!! $journalUrl !!}
@endif

Hormat kami,
{!! $institution !!}
{!! $sender !!}
