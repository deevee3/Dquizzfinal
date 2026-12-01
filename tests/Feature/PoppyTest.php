<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * D'Quizz Poppy (2026-12-01): host-gated discovery, tasks,
 * OpenAPI, feedback, Session-presence logging, and issuer wiring
 * (auth in poppy.json + RFC 9728 protected resource metadata).
 */
class PoppyTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://dquizz.glenride.com';

    public function test_poppy_json_on_company_host(): void
    {
        $res = $this->getJson(self::BASE.'/.well-known/poppy.json');

        $res->assertOk()
            ->assertJsonPath('protocol_version', '1.0')
            ->assertJsonPath('organization.domain', 'dquizz.glenride.com')
            ->assertJsonPath('tasks.endpoint', self::BASE.'/poppy/tasks')
            ->assertJsonPath('auth.issuer', 'https://auth.glenride.com/dquizz')
            ->assertJsonPath('auth.scopes.quizzes:read', 'Read your quizzes and their questions')
            ->assertJsonPath('auth.scope_hints.leads:read.personal_data', true);
    }

    public function test_poppy_json_404_on_other_host(): void
    {
        $this->getJson('https://app.dvaughnhouse.com/.well-known/poppy.json')
            ->assertNotFound();
    }

    public function test_protected_resource_on_company_host(): void
    {
        $this->getJson(self::BASE.'/.well-known/oauth-protected-resource')
            ->assertOk()
            ->assertJsonPath('resource', self::BASE)
            ->assertJsonPath('authorization_servers.0', 'https://auth.glenride.com/dquizz')
            ->assertJsonPath('scopes_supported', ['quizzes:read', 'leads:read']);
    }

    public function test_protected_resource_404_on_other_host(): void
    {
        $this->getJson('https://app.dvaughnhouse.com/.well-known/oauth-protected-resource')
            ->assertNotFound();
    }

    public function test_tasks_lists_excluded_tasks_and_feedback(): void
    {
        $res = $this->getJson(self::BASE.'/poppy/tasks');

        $res->assertOk()
            ->assertJsonPath('feedback.endpoint', self::BASE.'/poppy/feedback');
        $this->assertCount(6, $res->json('excluded_tasks'));
    }

    public function test_openapi_describes_public_reads(): void
    {
        $res = $this->getJson(self::BASE.'/poppy/openapi.json');

        $res->assertOk()->assertJsonPath('openapi', '3.1.0');
        $paths = array_keys($res->json('paths'));
        $this->assertContains('/api/md/_catalog', $paths);
        $this->assertContains('/q/{slug}.md', $paths);
    }

    public function test_feedback_accepts_valid_report(): void
    {
        $this->postJson(self::BASE.'/poppy/feedback', [
            'task' => 'test: stage 1 wiring check',
            'description' => 'Automated test row from PoppyTest; safe to delete.',
        ])->assertStatus(202);

        $this->assertDatabaseCount('poppy_feedback', 1);
    }

    public function test_feedback_rejects_invalid_report(): void
    {
        $this->postJson(self::BASE.'/poppy/feedback', [
            'task' => '',
            'description' => 'missing task',
        ])->assertStatus(400);

        $this->postJson(self::BASE.'/poppy/feedback', [
            'task' => str_repeat('x', 201),
            'description' => 'task too long',
        ])->assertStatus(400);

        $this->assertDatabaseCount('poppy_feedback', 0);
    }

    public function test_feedback_get_is_405(): void
    {
        $this->getJson(self::BASE.'/poppy/feedback')->assertStatus(405);
    }

    public function test_session_presence_is_logged_hashed(): void
    {
        $header = rtrim(strtr(base64_encode('{"typ":"poppy-session+jwt","alg":"ES256"}'), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode('{"sid":"test-sid-123"}'), '+/', '-_'), '=');
        $jwt = $header.'.'.$payload.'.sig';

        $this->withHeaders([
            'Poppy-Session' => $jwt,
            'Poppy-Version' => '1.0',
        ])->getJson(self::BASE.'/poppy/tasks')->assertOk();

        $row = DB::table('poppy_sessions')->first();
        $this->assertNotNull($row);
        $this->assertSame(hash('sha256', 'test-sid-123'), $row->sid_hash);
        $this->assertSame('1.0', $row->poppy_version);
    }
}
