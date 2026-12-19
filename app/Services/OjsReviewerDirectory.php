<?php

namespace App\Services;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OjsReviewerDirectory
{
    private const REVIEW_METHOD_DISCLOSED_AUTHOR = [1, 3];
    private const PUBLICATION_STATUS_PUBLISHED = 3;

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
                's.context_id as journal_id', 's.locale as submission_locale', 'ra.review_method',
                'p.publication_id', 'p.status as publication_status', 'u.username', 'u.email as reviewer_email',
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

    public function forEmail(object $review, bool $publishedOnly = false): object
    {
        $review = $this->present($review);
        $review->author_names = [];
        $published = (int) $review->publication_status === self::PUBLICATION_STATUS_PUBLISHED;
        $disclosed = in_array((int) $review->review_method, self::REVIEW_METHOD_DISCLOSED_AUTHOR, true);
        if (! $review->publication_id || (! $published && ($publishedOnly || ! $disclosed))) {
            return $review;
        }

        $settings = DB::connection('ojs_db')->table('authors as a')
            ->join('author_settings as settings', 'settings.author_id', '=', 'a.author_id')
            ->where('a.publication_id', $review->publication_id)
            ->whereIn('settings.setting_name', ['givenName', 'familyName', 'preferredPublicName'])
            ->orderBy('a.seq')->orderBy('a.author_id')->orderBy('settings.locale')
            ->get(['a.author_id', 'settings.locale', 'settings.setting_name', 'settings.setting_value']);

        foreach ($settings->groupBy('author_id') as $author) {
            $locales = $author->groupBy('locale');
            $preferred = $locales->pull($review->submission_locale ?? '');
            if ($preferred) {
                $locales->prepend($preferred);
            }
            foreach ($locales as $locale) {
                $names = $locale->pluck('setting_value', 'setting_name');
                $publicName = $this->plainMetadata($names->get('preferredPublicName'));
                $name = $publicName !== '' ? $publicName
                    : $this->plainMetadata($names->get('givenName').' '.$names->get('familyName'));
                if ($name !== '') {
                    $review->author_names[] = $name;
                    break;
                }
            }
        }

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
