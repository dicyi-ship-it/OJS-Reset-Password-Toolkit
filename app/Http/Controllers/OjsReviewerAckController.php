<?php

namespace App\Http\Controllers;

use App\Mail\OjsReviewerAckMail;
use App\Services\OjsReviewerAcknowledgment;
use App\Services\OjsReviewerDirectory;
use App\Services\OjsReviewerHistory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class OjsReviewerAckController extends Controller
{
    public function __construct(
        private OjsReviewerDirectory $directory,
        private OjsReviewerAcknowledgment $acknowledgment,
        private OjsReviewerHistory $history,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['pending', 'acknowledged'])],
            'q' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);
        $tab = $filters['tab'] ?? 'pending';
        $q = $filters['q'] ?? '';
        $perPage = $filters['per_page'] ?? 20;
        $operator = $request->user();

        try {
            $eligible = $this->directory->eligible($operator);
            $counts = [
                'pending' => (clone $eligible)->whereNull('ra.date_acknowledged')->count(),
                'acknowledged' => (clone $eligible)->whereNotNull('ra.date_acknowledged')->count(),
            ];
            [$counts['sent_today'], $logs, $lastSent] = $this->history->summary($operator);
            $smtpSample = $this->smtpSample($request, $lastSent);
            foreach ($logs as $log) {
                $title = $this->directory->plainMetadata($log->submission_title);
                $log->submission_title = $title !== '' ? $title : 'Naskah #'.$log->submission_id;
            }

            $rows = $this->directory->details($operator, $q)
                ->when($tab === 'pending', fn ($query) => $query->whereNull('ra.date_acknowledged'),
                    fn ($query) => $query->whereNotNull('ra.date_acknowledged'))
                ->orderByDesc('ra.date_completed')->orderByDesc('ra.review_id')
                ->paginate($perPage)->appends(['tab' => $tab, 'q' => $q, 'per_page' => $perPage]);
            $rows->through(fn ($row) => $this->directory->present($row));

            return view('admin.ojs-reviewers.index', compact('rows', 'logs', 'counts', 'tab', 'q', 'perPage', 'smtpSample'));
        } catch (QueryException) {
            $this->databaseUnavailable();
        }
    }

    public function preview(Request $request, string $reviewId)
    {
        $input = $request->validate(['custom_note' => ['nullable', 'string', 'max:1000']]);

        try {
            $row = $this->directory->details($request->user())->where('ra.review_id', $reviewId)->first();
            abort_unless($row, 404, 'Review tidak ditemukan atau tidak lagi memenuhi syarat.');
            $review = $this->directory->forEmail($row);
            $mail = new OjsReviewerAckMail($review, $input['custom_note'] ?? null);
            $last = $this->history->last($reviewId);

            return response()->json([
                'to' => $review->reviewer_email,
                'from' => config('mail.from.address'),
                'cc' => config('services.ojs.ack_cc'),
                'reply_to' => config('services.ojs.ack_reply_to'),
                'subject' => $mail->envelope()->subject,
                'title' => $review->submission_title,
                'ack_date' => $review->date_acknowledged,
                'revision' => $last?->id ?? 0,
                'blocked' => $last && ($last->status === 'sending' || ($last->status === 'sent' && ! $last->synced_at)),
                'valid_email' => (bool) filter_var($review->reviewer_email, FILTER_VALIDATE_EMAIL),
                'smtp_ready' => $this->acknowledgment->smtpReady(),
                'html' => $mail->render(),
            ]);
        } catch (QueryException) {
            $this->databaseUnavailable();
        }
    }

    public function send(Request $request, string $reviewId)
    {
        $input = $request->validate([
            'custom_note' => ['nullable', 'string', 'max:1000'],
            'resend_confirm' => ['nullable', 'boolean'],
            'revision' => ['required', 'regex:/\A(?:[0-9]{1,19}|[a-f0-9-]{36})\z/i'],
            'ack_date' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ]);
        [$message, $status] = $this->acknowledgment->send($request, $reviewId, $input);

        return response()->json(['message' => $message], $status);
    }

    public function testSmtp(Request $request)
    {
        $input = $request->validate([
            'smtp_email' => ['required', 'email:rfc', 'max:254'],
            'smtp_subject' => ['nullable', 'string', 'max:180', 'not_regex:/[\x00-\x1f\x7f]/'],
            'smtp_message' => ['required', 'string', 'max:4000'],
        ]);
        $email = $input['smtp_email'];
        if (! $this->acknowledgment->smtpReady()) {
            return back()->withInput()->withErrors(['smtp' => 'SMTP belum siap. Periksa konfigurasi pengirim dan kredensial.']);
        }

        try {
            $subject = $input['smtp_subject'] ?? 'Uji SMTP OJS Toolkit';
            $sent = Mail::mailer('smtp')->send(
                ['html' => 'emails.ojs-smtp-test', 'raw' => $input['smtp_message']],
                ['testSubject' => $subject, 'testBody' => $input['smtp_message']],
                function ($message) use ($email, $subject) {
                    $message->to($email)->subject($subject);
                },
            );
            if (! $sent) {
                throw new \RuntimeException('SMTP did not return a sent message');
            }

            return back()->with('smtp_status', 'SMTP menerima email uji ke '.$email.'. Periksa Inbox atau Spam.');
        } catch (Throwable $e) {
            // Classify locally because SMTP exception messages may include credentials or addresses.
            $detail = strtolower($e->getMessage());
            [$category, $message] = match (true) {
                str_contains($detail, '535'), str_contains($detail, '5.7.8'), str_contains($detail, '5.7.9') =>
                    ['authentication', 'Server SMTP menolak login. Periksa MAIL_USERNAME dan password untuk mailbox pada server pengirim.'],
                str_contains($detail, 'certificate'), str_contains($detail, 'starttls'), str_contains($detail, 'ssl operation') =>
                    ['tls', 'Koneksi terenkripsi SMTP gagal. Periksa pengaturan TLS dan sertifikat CA di hosting.'],
                str_contains($detail, 'timed out'), str_contains($detail, 'connection refused'), str_contains($detail, 'could not be established'), str_contains($detail, 'permission denied'), str_contains($detail, 'network is unreachable') =>
                    ['connection', sprintf('Hosting tidak berhasil terhubung ke %s port %s.', config('mail.mailers.smtp.host'), config('mail.mailers.smtp.port'))],
                default => ['unconfirmed', 'SMTP tidak mengonfirmasi email uji. Periksa pengaturan SMTP atau minta penyedia hosting menelusuri percobaan pengiriman.'],
            };
            Log::error('Reviewer acknowledgment SMTP test failed', [
                'operator_id' => $request->user()->id, 'exception' => $e::class, 'category' => $category,
            ]);

            return back()->withInput()->withErrors(['smtp' => $message]);
        }
    }

    private function smtpSample(Request $request, ?object $lastSent): ?array
    {
        $query = $this->directory->details($request->user());
        $row = $lastSent ? (clone $query)->where('ra.review_id', $lastSent->review_id)->first() : null;
        $fromHistory = $row !== null;
        $row ??= $query->whereNotNull('ra.date_acknowledged')
            ->orderByDesc('ra.date_acknowledged')->orderByDesc('ra.review_id')->first();

        if (! $row) {
            return null;
        }

        if ($fromHistory) {
            $row->submission_title = $lastSent->submission_title;
            $row->journal_name = $lastSent->journal_name;
        }
        $review = $this->directory->forEmail($row, publishedOnly: true);
        if ($fromHistory) {
            $review->reviewer_name = $lastSent->reviewer_name;
        }
        $note = $fromHistory ? $lastSent->custom_note : null;
        $mail = new OjsReviewerAckMail($review, $note);
        $content = $mail->content();

        return [
            'source' => $fromHistory ? 'Email terakhir yang dikirim lewat Toolkit' : 'Contoh dari review terakhir yang sudah diapresiasi di OJS',
            'subject' => mb_substr($mail->envelope()->subject, 0, 180),
            'body' => mb_substr(trim(view($content->text, $content->with + compact('review', 'note'))->render()), 0, 4000),
        ];
    }

    private function databaseUnavailable(): never
    {
        abort(503, 'Data reviewer belum tersedia. Periksa koneksi OJS dan konfigurasi riwayat pengiriman.');
    }
}
