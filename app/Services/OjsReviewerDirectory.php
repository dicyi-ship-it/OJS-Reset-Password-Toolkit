<?php

namespace App\Services;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OjsReviewerDirectory
{
    public function eligible(GenericUser $operator): Builder
    {
        // OJS grants: SELECT on the listed tables and UPDATE(date_acknowledged) on review_assignments.
        $query = DB::connection('ojs_db')->table('review_assignments as ra')
            ->join('submissions as s', 's.submission_id', '=', 'ra.submission_id')
            ->join('users as u', 'u.user_id', '=', 'ra.reviewer_id')
            ->whereNotNull('ra.date_completed')->where('ra.declined', 0)->where('ra.cancelled', 0);

        return $query->when($operator->scope !== ['site'], fn ($q) => $q->whereIn('s.context_id', $operator->scope));
    }

    public function details(GenericUser $operator, string $search = ''): Builder
    {
        $db = DB::connection('ojs_db');
        $names = $db->table('user_settings')->select('user_id')
            ->selectRaw("MAX(CASE WHEN setting_name = 'givenName' THEN NULLIF(TRIM(setting_value), '') END) as given_name")
            ->selectRaw("MAX(CASE WHEN setting_name = 'familyName' THEN NULLIF(TRIM(setting_value), '') END) as family_name")
            ->whereIn('setting_name', ['givenName', 'familyName'])->groupBy('user_id');
        $titles = $db->table('publication_settings')->select('publication_id')
            ->selectRaw("MAX(NULLIF(TRIM(setting_value), '')) as title")
            ->where('setting_name', 'title')->groupBy('publication_id');
        $journals = $db->table('journal_settings')->select('journal_id')
            ->selectRaw("MAX(NULLIF(TRIM(setting_value), '')) as name")
            ->where('setting_name', 'name')->groupBy('journal_id');

        $query = $this->eligible($operator)
            ->leftJoinSub($names, 'n', 'n.user_id', '=', 'u.user_id')
            ->leftJoin('publications as p', function ($join) {
                $join->on('p.publication_id', '=', 's.current_publication_id')->on('p.submission_id', '=', 's.submission_id');
            })
            ->leftJoinSub($titles, 't', 't.publication_id', '=', 'p.publication_id')
            ->leftJoinSub($journals, 'j', 'j.journal_id', '=', 's.context_id')
            ->select('ra.review_id', 'ra.submission_id', 'ra.reviewer_id', 'ra.date_assigned', 'ra.date_confirmed',
                'ra.date_completed', 'ra.date_acknowledged', 'ra.declined', 'ra.cancelled', 'ra.round',
                's.context_id as journal_id', 'u.username', 'u.email as reviewer_email',
                'n.given_name', 'n.family_name', 't.title as submission_title', 'j.name as journal_name');

        if ($search !== '') {
            $like = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($q) use ($like, $search) {
                foreach (['n.given_name', 'n.family_name', 'u.username', 'u.email', 't.title'] as $column) {
                    $q->orWhereRaw("$column LIKE ? ESCAPE '!'", [$like]);
                }

                $fullName = $q->getConnection()->getDriverName() === 'sqlite'
                    ? "COALESCE(n.given_name, '') || ' ' || COALESCE(n.family_name, '')"
                    : "CONCAT_WS(' ', n.given_name, n.family_name)";
                $q->orWhereRaw("($fullName) LIKE ? ESCAPE '!'", [$like]);

                $id = filter_var(ltrim($search, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    $q->orWhere('ra.submission_id', $id);
                }
            });
        }

        return $query;
    }

    public function present(object $review): object
    {
        $review->reviewer_name = trim($review->given_name.' '.$review->family_name) ?: $review->username;
        $title = $this->plainMetadata($review->submission_title);
        $review->submission_title = $title !== '' ? $title : 'Naskah #'.$review->submission_id;
        $journal = $this->plainMetadata($review->journal_name);
        $review->journal_name = $journal !== '' ? $journal : config('services.ojs.journal_name');

        return $review;
    }

    public function plainMetadata(?string $value): string
    {
        $decoded = $value ?? '';
        for ($pass = 0; $pass < 3; $pass++) {
            $next = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($next === $decoded) {
                break;
            }
            $decoded = $next;
        }
        $spaced = preg_replace('~<(?:br\b[^>]*|/(?:p|div|li)\s*)>~i', ' ', $decoded);

        return Str::squish(strip_tags($spaced));
    }
}
