<?php

namespace Tests\Feature;

use App\Models\OjsReviewerAckLog;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OjsReviewerAckTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/ojs-reviewers';

    private Connection $ojs;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.ojs_db' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => ['transport' => 'array', 'password' => 'test-placeholder'],
            'mail.from.address' => 'journal@example.test',
            'mail.from.name' => 'Journal staff',
            'services.ojs.ack_cc' => ['copy@example.test'],
            'services.ojs.ack_reply_to' => 'reply@example.test',
        ]);
        $this->ojs = DB::connection('ojs_db');
        foreach ([
            'users(user_id integer primary key, username text, email text)',
            'user_settings(user_id integer, locale text, setting_name text, setting_value text)',
            'submissions(submission_id integer primary key, context_id integer, current_publication_id integer, locale text)',
            'publications(publication_id integer primary key, submission_id integer, status integer)',
            'authors(author_id integer primary key, publication_id integer, seq real)',
            'author_settings(author_id integer, locale text, setting_name text, setting_value text)',
            'publication_settings(publication_id integer, locale text, setting_name text, setting_value text)',
            'journal_settings(journal_id integer, locale text, setting_name text, setting_value text)',
            'review_assignments(review_id integer primary key, submission_id integer, reviewer_id integer, round integer, date_assigned datetime, date_confirmed datetime, date_completed datetime, date_acknowledged datetime, declined integer, cancelled integer, review_method integer)',
        ] as $table) {
            $this->ojs->statement('create table '.$table);
        }

        $this->ojs->table('users')->insert(['user_id' => 10, 'username' => 'reviewer', 'email' => 'reviewer@example.test']);
        $this->ojs->table('user_settings')->insert([
            ['user_id' => 10, 'locale' => 'id', 'setting_name' => 'givenName', 'setting_value' => 'Dewi'],
            ['user_id' => 10, 'locale' => 'en', 'setting_name' => 'givenName', 'setting_value' => 'Dewi'],
            ['user_id' => 10, 'locale' => 'id', 'setting_name' => 'familyName', 'setting_value' => 'Rini'],
        ]);

        foreach ([1, 2, 3] as $id) {
            $this->ojs->table('submissions')->insert(['submission_id' => $id, 'context_id' => $id === 2 ? 9 : 5, 'current_publication_id' => $id, 'locale' => 'id']);
            $this->ojs->table('publications')->insert(['publication_id' => $id, 'submission_id' => $id, 'status' => 3]);
            $this->ojs->table('review_assignments')->insert([
                'review_id' => $id, 'reviewer_id' => 10, 'submission_id' => $id, 'round' => 2,
                'date_completed' => '2026-12-18 10:00:00', 'declined' => 0, 'cancelled' => (int) ($id === 3), 'review_method' => 2,
            ]);
        }
        $this->ojs->table('publication_settings')->insert([
            ['publication_id' => 1, 'locale' => 'id', 'setting_name' => 'title', 'setting_value' => '<b>Judul &amp; Kajian</b>'],
            ['publication_id' => 1, 'locale' => 'en', 'setting_name' => 'title', 'setting_value' => '&amp;lt;b&amp;gt;Judul &amp; Kajian&amp;lt;/b&amp;gt;'],
            ['publication_id' => 2, 'locale' => 'en', 'setting_name' => 'title', 'setting_value' => 'Jurnal luar scope'],
        ]);
        $this->ojs->table('journal_settings')->insert(['journal_id' => 5, 'setting_name' => 'name', 'setting_value' => 'Jurnal contoh']);
        $this->ojs->table('authors')->insert([
            ['author_id' => 1, 'publication_id' => 1, 'seq' => 1],
            ['author_id' => 2, 'publication_id' => 1, 'seq' => 0],
            ['author_id' => 3, 'publication_id' => 2, 'seq' => 0],
        ]);
        $this->ojs->table('author_settings')->insert([
            ['author_id' => 1, 'locale' => 'id', 'setting_name' => 'preferredPublicName', 'setting_value' => 'Penulis Kedua'],
            ['author_id' => 2, 'locale' => 'id', 'setting_name' => 'givenName', 'setting_value' => 'Sari'],
            ['author_id' => 2, 'locale' => 'id', 'setting_name' => 'familyName', 'setting_value' => 'Pratama'],
            ['author_id' => 2, 'locale' => 'en', 'setting_name' => 'givenName', 'setting_value' => 'Other locale'],
            ['author_id' => 3, 'locale' => 'id', 'setting_name' => 'givenName', 'setting_value' => 'Di luar jurnal'],
        ]);
    }

    private function login(): void
    {
        $this->actingAs(new GenericUser(['id' => 7, 'name' => 'operator', 'email' => 'operator@example.test', 'scope' => [5], 'is_admin' => true]));
    }

    public function test_scoped_listing_and_preview(): void
    {
        $this->assertSame('Perancangan Chatbot Edukasi Menstruasi',
            app(\App\Services\OjsReviewerDirectory::class)->plainMetadata('<b>Perancangan Chatbot Edukasi Menstruasi</b>'));
        $this->get(self::URL)->assertRedirect('/login');
        $this->login();

        $this->get(self::URL.'?q=Dewi+Rini')->assertOk()->assertSee('1 hasil')->assertSee('Judul & Kajian')
            ->assertDontSee('<b>Judul')
            ->assertDontSee('Jurnal luar scope');
        $preview = $this->postJson(self::URL.'/1/preview', ['custom_note' => 'Catatan <script>'])->assertOk();
        $preview->assertJsonPath('to', 'reviewer@example.test')->assertJsonPath('cc.0', 'copy@example.test')
            ->assertJsonPath('title', 'Judul & Kajian');
        $this->assertStringContainsString('Catatan &lt;script&gt;', $preview->json('html'));
        $this->assertStringContainsString('Sari Pratama; Penulis Kedua', $preview->json('html'));
        $this->assertStringContainsString('/logo-i-tech.png', $preview->json('html'));
        config(['services.ojs.email_logo_url' => 'https://journal.example.test/logo.png']);
        $this->assertStringContainsString('https://journal.example.test/logo.png',
            $this->getJson(self::URL.'/1/preview')->assertOk()->json('html'));
        $this->getJson(self::URL.'/2/preview')->assertNotFound();
        $this->postJson(self::URL.'/2/send', ['revision' => 0])->assertNotFound();
        $this->getJson(self::URL.'/3/preview')->assertNotFound();
        $this->ojs->table('publications')->where('publication_id', 1)->update(['status' => 1]);
        $this->getJson(self::URL.'/1/preview')->assertOk()->assertDontSee('Sari Pratama');
    }

    public function test_smtp_acceptance_updates_ojs_and_stale_previews_cannot_resend(): void
    {
        $this->login();
        $this->postJson(self::URL.'/1/send', ['revision' => 0, 'custom_note' => 'Catatan'])->assertOk();
        $timestamp = $this->ojs->table('review_assignments')->where('review_id', 1)->value('date_acknowledged');
        $this->assertNotNull($timestamp);
        $log = OjsReviewerAckLog::firstOrFail();
        $this->assertSame('sent', $log->status);
        $this->assertNotNull($log->synced_at);
        $this->assertNull($log->admin_user_id);
        $this->assertEquals(7, $log->ojs_operator_id);
        $this->get(self::URL.'?smtp=1')->assertOk()
            ->assertSee('Email terakhir yang dikirim lewat Toolkit')
            ->assertSee('Ucapan Terima Kasih atas Kontribusi Review Naskah - Jurnal contoh')
            ->assertSee('Catatan')
            ->assertSee('name="smtp_email" type="email" maxlength="254" value=""', false);
        $this->postJson(self::URL.'/1/send', ['revision' => 0, 'resend_confirm' => true])->assertConflict();
        $this->postJson(self::URL.'/1/send', ['revision' => $log->id, 'ack_date' => $timestamp])->assertUnprocessable();
        $this->postJson(self::URL.'/1/send', ['revision' => $log->id, 'ack_date' => $timestamp, 'resend_confirm' => true])->assertOk();
        $this->assertDatabaseCount('ojs_reviewer_ack_logs', 2);

        $mail = Mail::mailer('smtp')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('journal@example.test', $mail->getFrom()[0]->getAddress());
        $this->assertSame('reply@example.test', $mail->getReplyTo()[0]->getAddress());
        $this->assertSame('copy@example.test', $mail->getCc()[0]->getAddress());
        $this->assertStringContainsString('Judul & Kajian', $mail->getTextBody());
        $this->assertStringContainsString('Penulis: Sari Pratama; Penulis Kedua', $mail->getTextBody());
        $this->assertStringContainsString('Judul &amp; Kajian', $mail->getHtmlBody());
        $this->assertStringNotContainsString('&lt;b&gt;Judul', $mail->getHtmlBody());
    }

    public function test_smtp_error_leaves_ojs_untouched(): void
    {
        $this->login();
        Mail::shouldReceive('mailer')->with('smtp')->andThrow(new \RuntimeException('private SMTP response'));

        $this->postJson(self::URL.'/1/send', ['revision' => 0])->assertStatus(502)->assertDontSee('private SMTP response');
        $this->assertNull($this->ojs->table('review_assignments')->where('review_id', 1)->value('date_acknowledged'));
        $this->assertDatabaseHas('ojs_reviewer_ack_logs', ['status' => 'failed', 'sent_at' => null]);
    }

    public function test_accepted_mail_with_failed_sync_blocks_resending(): void
    {
        $this->login();
        $this->ojs->unprepared("CREATE TRIGGER fail_sync BEFORE UPDATE ON review_assignments BEGIN SELECT RAISE(ABORT, 'no update'); END");

        $this->postJson(self::URL.'/1/send', ['revision' => 0])->assertServiceUnavailable()->assertSee('SMTP menerima email');
        $this->assertNull($this->ojs->table('review_assignments')->where('review_id', 1)->value('date_acknowledged'));
        $log = OjsReviewerAckLog::firstOrFail();
        $this->assertSame('sent', $log->status);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->synced_at);
        $this->postJson(self::URL.'/1/send', ['revision' => $log->id])->assertConflict();
        $this->assertDatabaseCount('ojs_reviewer_ack_logs', 1);
    }

    public function test_smtp_test_sends_entered_body_to_entered_recipient(): void
    {
        $this->login();
        $this->postJson(self::URL.'/test-smtp', ['smtp_email' => 'invalid', 'smtp_message' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['smtp_email', 'smtp_message']);
        $this->from(self::URL.'?smtp=1')->post(self::URL.'/test-smtp', [
            'smtp_email' => 'other@example.test',
            'smtp_subject' => 'Contoh email apresiasi',
            'smtp_message' => 'Isi email uji yang ditulis admin.',
        ])->assertRedirect(self::URL.'?smtp=1');
        $this->get(self::URL.'?smtp=1')->assertOk()
            ->assertSee('SMTP menerima email uji ke other@example.test')
            ->assertDontSee('x-init="$nextTick(() => $refs.smtpDialog.showModal())"', false);
        $mail = Mail::mailer('smtp')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('other@example.test', $mail->getTo()[0]->getAddress());
        $this->assertSame('Contoh email apresiasi', $mail->getSubject());
        $this->assertSame('Isi email uji yang ditulis admin.', $mail->getTextBody());
        $this->assertStringContainsString('/logo-i-tech.png', $mail->getHtmlBody());
        $this->assertSame([], $mail->getCc());
        $this->assertDatabaseCount('ojs_reviewer_ack_logs', 0);
    }

    public function test_reviewer_can_send_with_ojs_as_default_database(): void
    {
        $this->login();
        $history = tempnam(sys_get_temp_dir(), 'reviewer-history');
        config(['database.default' => 'ojs_db', 'services.ojs.reviewer_history' => $history]);

        try {
            $this->get(self::URL)->assertOk()->assertSee('Preview & kirim');
            $this->getJson(self::URL.'/1/preview')->assertOk()->assertJsonPath('revision', 0);
            $this->postJson(self::URL.'/1/send', ['revision' => 0])->assertOk();
            $this->assertNotNull($this->ojs->table('review_assignments')->where('review_id', 1)->value('date_acknowledged'));
            $this->get(self::URL.'?tab=acknowledged')->assertOk()->assertSee('Kirim ulang');
            $preview = $this->getJson(self::URL.'/1/preview')->assertOk()->assertJsonPath('blocked', false);
            $this->postJson(self::URL.'/1/send', ['revision' => 0])->assertConflict();
            $this->postJson(self::URL.'/1/send', [
                'revision' => $preview->json('revision'), 'ack_date' => $preview->json('ack_date'), 'resend_confirm' => true,
            ])->assertOk();
            $this->assertCount(2, Mail::mailer('smtp')->getSymfonyTransport()->messages());
            $this->assertFalse($this->ojs->getSchemaBuilder()->hasTable('ojs_reviewer_ack_logs'));
        } finally {
            unlink($history);
        }
    }
}
