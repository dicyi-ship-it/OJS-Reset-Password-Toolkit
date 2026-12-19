<?php

namespace App\Services;

use App\Models\OjsReviewerAckLog;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OjsReviewerHistory
{
    public function last(string $reviewId): ?object
    {
        if (! $this->usesFile()) {
            return OjsReviewerAckLog::where('review_id', $reviewId)->latest('id')->first();
        }

        $last = null;
        foreach ($this->events() as $event) {
            if ((string) $event->review_id === $reviewId) {
                $last = $event;
            }
        }

        return $last;
    }

    public function summary(GenericUser $operator): array
    {
        if (! $this->usesFile()) {
            $audit = OjsReviewerAckLog::query()->when($operator->scope !== ['site'],
                fn ($query) => $query->whereIn('journal_id', $operator->scope));
            $day = today();
            $count = (clone $audit)->where('status', 'sent')
                ->where('sent_at', '>=', $day)->where('sent_at', '<', $day->copy()->addDay())->count();

            $lastSent = (clone $audit)->where('status', 'sent')->latest('id')->first();

            return [$count, $audit->latest('id')->limit(10)->get(), $lastSent];
        }

        $recent = [];
        $sent = 0;
        $lastSent = null;
        $day = today()->toDateString();
        foreach ($this->events() as $event) {
            if ($operator->scope !== ['site'] && ! in_array($event->journal_id, $operator->scope)) {
                continue;
            }
            if ($event->status === 'sent' && ($event->synced_at ?? null) === null) {
                $lastSent = $event;
                if (str_starts_with($event->sent_at, $day)) {
                    $sent++;
                }
            }
            unset($recent[$event->id]);
            $recent[$event->id] = $event;
            if (count($recent) > 10) {
                array_shift($recent);
            }
        }

        return [$sent, array_reverse($recent), $lastSent];
    }

    public function start(array $data): object
    {
        return $this->usesFile()
            ? (object) FileAudit::append($data + ['sent_at' => null, 'synced_at' => null], $this->path())
            : OjsReviewerAckLog::create($data);
    }

    public function record(object $attempt, array $data): object
    {
        if ($attempt instanceof OjsReviewerAckLog) {
            $attempt->update($data);

            return $attempt;
        }

        return (object) FileAudit::append(array_replace((array) $attempt, $data), $this->path());
    }

    private function usesFile(): bool
    {
        return DB::getDefaultConnection() === 'ojs_db';
    }

    private function path(): string
    {
        return config('services.ojs.reviewer_history', storage_path('app/private/reviewer-acknowledgments.jsonl'));
    }

    private function events(): iterable
    {
        if (! is_file($this->path())) {
            return;
        }
        $handle = fopen($this->path(), 'rb');
        if ($handle === false) {
            throw new RuntimeException('Reviewer history cannot be read');
        }
        try {
            if (! flock($handle, LOCK_SH)) {
                throw new RuntimeException('Reviewer history cannot be locked');
            }
            while (($line = fgets($handle)) !== false) {
                yield json_decode($line, false, 512, JSON_THROW_ON_ERROR);
            }
        } finally {
            fclose($handle);
        }
    }
}
