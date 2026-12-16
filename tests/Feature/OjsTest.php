<?php

namespace Tests\Feature;

use App\Services\FileAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OjsTest extends TestCase
{
    private $db;

    private $path = '/admin/ojs-users';

    private $data = ['username' => 'sample', 'email' => 'test@example.org', 'disabled' => 0, 'reason' => 'Ticket 123'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.ojs_db' => ['driver' => 'sqlite', 'database' => ':memory:'], 'services.ojs.login_url' => 'https://example.org/login']);
        config(['services.ojs.audit' => tempnam(sys_get_temp_dir(), 'audit')]);
        $this->db = DB::connection('ojs_db');
        $this->db->statement('create table users(user_id integer primary key,username text,email text,disabled integer,password text,must_change_password integer,date_last_login text,auth_id integer)');
        $this->db->table('users')->insert(collect($this->data)->except('reason')->all() + ['user_id' => 1]);
    }

    private function login($role = 1)
    {
        $this->db->statement('create table user_user_groups(user_id integer,user_group_id integer,date_start datetime,date_end datetime)');
        $this->db->statement('create table user_groups(user_group_id integer,role_id integer,context_id integer)');
        $this->db->table('users')->insert(['user_id' => 2, 'username' => 'boss', 'password' => Hash::make('TestAdmin45'), 'disabled' => 0]);
        $this->db->table('user_groups')->insert(['user_group_id' => 1, 'role_id' => $role, 'context_id' => $role === 1 ? null : 5]);
        $this->db->table('user_user_groups')->insert(['user_id' => 2, 'user_group_id' => 1]);

        return $this->post('/login', ['username' => 'boss', 'password' => 'TestAdmin45']);
    }

    public function test_manager()
    {
        config(['services.ojs.managers' => ['boss'], 'services.ojs.groups' => [1]]);
        $this->login(16)->assertRedirect($this->path);
        $this->get($this->path.'?q=sam')->assertOk()->assertDontSee('test@example.org');
        $this->postJson($this->path.'/1/status', $this->data)->assertStatus(503);
        $this->db->table('user_groups')->insert(['user_group_id' => 2, 'role_id' => 65536, 'context_id' => 5]);
        $this->db->table('user_user_groups')->insert(['user_id' => 1, 'user_group_id' => 2]);
        $this->postJson($this->path.'/1/status', $this->data)->assertOk();
    }

    public function test_login_page()
    {
        $this->get('/login')->assertOk()->assertSee('Pengelola Jurnal')->assertDontSee('Admin IT');
    }

    public function test_access()
    {
        $this->get($this->path)->assertRedirect('/login');
        $this->login(65536)->assertSessionHasErrors();
    }

    public function test_author_list()
    {
        $this->login();
        $this->db->statement('create table user_group_settings(user_group_id integer,setting_name text,setting_value text)');
        $this->db->table('user_groups')->insert(['user_group_id' => 14, 'role_id' => 65536, 'context_id' => 1]);
        $this->db->table('user_group_settings')->insert(['user_group_id' => 14, 'setting_name' => 'nameLocaleKey', 'setting_value' => 'default.groups.name.author']);
        foreach (range(3, 18) as $id) {
            $this->db->table('users')->insert(['user_id' => $id, 'username' => 'author-'.$id, 'disabled' => 0]);
            $this->db->table('user_user_groups')->insert(['user_id' => $id, 'user_group_id' => 14]);
        }
        $this->get($this->path)->assertOk()->assertSee('author-18')->assertSee('Berikutnya')->assertDontSee('author-3')->assertDontSee('test@example.org');
        $this->get($this->path.'?page=2')->assertOk()->assertSee('author-3');
    }

    public function test_web()
    {
        $this->login()->assertRedirect($this->path);
        $this->get($this->path.'?q=sam')->assertOk()->assertSee('sample');
        $this->db->statement('create table user_settings(user_id integer,locale text,setting_name text,setting_value text)');
        $this->db->table('user_settings')->insert(['user_id' => 1, 'locale' => 'id', 'setting_name' => 'givenName', 'setting_value' => 'Dewi']);
        $this->get($this->path.'?q=Dewi')->assertOk()->assertSee('sample');
        $url = $this->path.'/1/reset';
        $this->postJson($url, $this->data + ['force' => true, 'password' => 'short'])->assertUnprocessable();
        $this->postJson($url, $this->data + ['force' => false, 'password' => 'NewPass345'])->assertOk()->assertJsonPath('verified', true)->assertJsonPath('confirmation', 'Password berhasil direset')->assertSee('NewPass345')->assertSee('Anda tidak perlu membuat password baru')->assertDontSee('Silakan ganti password')->assertHeader('Cache-Control', 'no-store, private');
        $row = $this->db->table('users')->first();
        $this->assertTrue(Hash::check('NewPass345', $row->password));
        $this->assertEquals(0, $row->must_change_password);
        $this->postJson($this->path.'/1/status', $this->data)->assertOk()->assertJsonPath('confirmation', 'Akun berhasil dinonaktifkan');
        $this->assertEquals(1, $this->db->table('users')->value('disabled'));
        $this->postJson($this->path.'/1/status', $this->data)->assertStatus(503);
        $this->assertCount(2, FileAudit::recent());
        $this->assertSame('success', FileAudit::recent()->first()->outcome);
    }

    public function test_optional_login_url()
    {
        $this->login();
        foreach ([null, '', 'http://example.org/login', 'https://example.org/login'] as $url) {
            config(['services.ojs.login_url' => $url]);
            $response = $this->postJson($this->path.'/1/reset', $this->data + ['force' => true, 'password' => 'ExamplePass94'])->assertOk()->assertJsonPath('verified', true);
            $response->assertSee('Anda wajib mengganti password')->assertDontSee('Anda tidak perlu');
            $this->assertEquals(1, $this->db->table('users')->where('user_id',1)->value('must_change_password'));
            $this->assertTrue(Hash::check('ExamplePass94', $this->db->table('users')->where('user_id', 1)->value('password')));
            if ($url === 'https://example.org/login') {
                $this->assertStringContainsString($url, $response->json('message'));
            } else {
                $this->assertStringContainsString('halaman login jurnal', $response->json('message'));
                $this->assertStringNotContainsString('example.org/login', $response->json('message'));
            }
        }
    }

    public function test_cli()
    {
        $this->artisan('ojs:reset sample')->expectsConfirmation('Reset password akun ini?', 'no')->assertSuccessful();
        $this->assertCount(0, FileAudit::recent());
        $this->artisan('ojs:reset test@example.org')->expectsConfirmation('Reset password akun ini?', 'yes')->expectsQuestion('Alasan reset', 'Ticket 345')->assertSuccessful();
        $this->assertSame('success', FileAudit::recent()->first()->outcome);
        $this->assertEquals(1, $this->db->table('users')->value('must_change_password'));
    }
}
