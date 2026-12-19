<?php

namespace App\Services;

use App\Mail\OjsReviewerAckMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class OjsReviewerAcknowledgment
{
    public function __construct(private OjsReviewerDirectory $directory, private OjsReviewerHistory $history) {}

    public function smtpReady(): bool
    {
        $addresses = config('services.ojs.ack_cc');
        $addresses[] = config('mail.from.address');
        if ($reply = config('services.ojs.ack_reply_to')) {
            $addresses[] = $reply;
        }

        return config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.password'))
            && ! array_filter($addresses, fn ($address) => ! filter_var($address, FILTER_VALIDATE_EMAIL));
    }

    public function send(Request $request, string $reviewId, array $input): array
    {
        if (! $this->smtpReady()) {
            return ['SMTP belum siap. Periksa konfigurasi pengirim dan kredensial.', 503];
        }

        $db = DB::connection('ojs_db');
        $attempt = null;
        $accepted = false;

        try {
            $result = $db->transaction(function () use ($request, $reviewId, $input, $db, &$attempt, &$accepted) {
                // Serializes submissions for this review across web workers and locks the OJS row through synchronization.
                $locked = $db->table('review_assignments')->where('review_id', $reviewId)->lockForUpdate()->first(['review_id']);
                $row = $locked ? $this->directory->details($request->user())->where('ra.review_id', $reviewId)->first() : null;
                if (! $row) {
                    return ['Review tidak ditemukan atau tidak lagi memenuhi syarat.', 404];
                }

                $review = $this->directory->forEmail($row);
                if (! filter_var($review->reviewer_email, FILTER_VALIDATE_EMAIL)) {
                    return ['Alamat email reviewer tidak valid.', 422];
                }

                $last = $this->history->last($reviewId);
                if ($last && ($last->status === 'sending' || ($last->status === 'sent' && ! $last->synced_at))) {
                    return ['Pengiriman sebelumnya belum terkonfirmasi sepenuhnya. Periksa audit sebelum mencoba lagi.', 409];
                }
                if ((string) ($last?->id ?? 0) !== (string) $input['revision'] || $review->date_acknowledged !== ($input['ack_date'] ?? null)) {
                    return ['Status review berubah. Buka preview terbaru sebelum mengirim.', 409];
                }
                if ($review->date_acknowledged !== null && ! $request->boolean('resend_confirm')) {
                    return ['Apresiasi sudah dicatat. Konfirmasi kirim ulang terlebih dahulu.', 422];
                }

                $operator = $request->user();
                $note = $input['custom_note'] ?? null;
                $attempt = $this->history->start([
                    'ojs_operator_id' => $operator->id,
                    'operator' => $operator->name,
                    'journal_id' => $review->journal_id,
                    'review_id' => $review->review_id,
                    'submission_id' => $review->submission_id,
                    'reviewer_id' => $review->reviewer_id,
                    'reviewer_name' => Str::limit($review->reviewer_name, 255, ''),
                    'reviewer_email' => $review->reviewer_email,
                    'submission_title' => $review->submission_title,
                    'journal_name' => $review->journal_name,
                    'custom_note' => $note,
                    'mail_from' => config('mail.from.address'),
                    'status' => 'sending',
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

                try {
                    $message = Mail::mailer('smtp')->to($review->reviewer_email)->send(new OjsReviewerAckMail($review, $note));
                    if (! $message) {
                        throw new \RuntimeException('SMTP did not return a sent message');
                    }
                } catch (Throwable $e) {
                    // Transport exceptions can contain SMTP credentials, addresses or server responses.
                    $attempt = $this->history->record($attempt, ['status' => 'failed', 'error_message' => 'SMTP tidak mengonfirmasi penerimaan pesan.']);
                    Log::error('Reviewer acknowledgment SMTP failed', ['attempt_id' => $attempt->id, 'exception' => $e::class]);

                    return ['SMTP tidak mengonfirmasi pengiriman. Periksa hasil pengiriman sebelum mencoba lagi.', 502];
                }

                $accepted = true;
                $attempt = $this->history->record($attempt, ['status' => 'sent', 'sent_at' => now()->toDateTimeString()]);
                $db->table('review_assignments')->where('review_id', $reviewId)
                    ->update(['date_acknowledged' => $db->raw('CURRENT_TIMESTAMP')]);

                return ['Email diterima SMTP dan status OJS diperbarui.', 200];
            });

            if ($accepted) {
                $this->history->record($attempt, ['synced_at' => now()->toDateTimeString()]);
            }

            return $result;
        } catch (Throwable $e) {
            Log::error('Reviewer acknowledgment could not be finalized', [
                'review_id' => $reviewId, 'attempt_id' => $attempt?->id, 'smtp_accepted' => $accepted, 'exception' => $e::class,
            ]);

            return [$accepted
                ? 'SMTP menerima email, tetapi sinkronisasi belum terkonfirmasi. Periksa OJS dan audit sebelum mencoba lagi.'
                : 'Pengiriman belum terkonfirmasi. Periksa koneksi dan audit sebelum mencoba lagi.', 503];
        }
    }
}
