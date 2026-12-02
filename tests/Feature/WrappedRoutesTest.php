<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WrappedRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_landing_renders(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Landing'));
    }

    public function test_wrapped_requires_sign_in(): void
    {
        $this->get('/wrapped')->assertRedirect('/');
    }

    public function test_signed_in_user_sees_their_story_from_the_database(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->withSession(['wrapped_user' => ['id' => 1, 'name' => 'Zippybonzo']])
            ->get('/wrapped')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Story')
                ->where('wrapped.empty', false)
                ->where('wrapped.edits.total', 2847)
                ->where('wrapped.wikis.count', 23)
                ->where('wrapped.network.title', 'You helped 23 wikis.'));
    }

    public function test_unknown_user_gets_the_empty_state(): void
    {
        $this->withSession(['wrapped_user' => ['id' => 999, 'name' => 'Nobody']])
            ->get('/wrapped')
            ->assertInertia(fn (Assert $page) => $page->component('Story')->where('wrapped.empty', true));
    }

    public function test_demo_is_off_unless_enabled(): void
    {
        config(['wrapped.demo' => false]);
        $this->get('/demo')->assertNotFound();

        config(['wrapped.demo' => true]);
        $this->get('/demo')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Story'));
    }

    public function test_oauth_round_trip_signs_the_user_in(): void
    {
        config(['wrapped.oauth.base_url' => 'https://meta.example/w/rest.php', 'wrapped.oauth.client_id' => 'abc']);

        Http::fake([
            'meta.example/w/rest.php/oauth2/access_token' => Http::response(['access_token' => 'tok']),
            'meta.example/w/rest.php/oauth2/resource/profile' => Http::response(['sub' => '42', 'username' => 'Example']),
        ]);

        $redirect = $this->get('/auth/login');
        $redirect->assertRedirectContains('https://meta.example/w/rest.php/oauth2/authorize');
        parse_str(parse_url($redirect->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->get('/auth/callback?code=xyz&state='.$query['state'])
            ->assertRedirect('/wrapped')
            ->assertSessionHas('wrapped_user', ['id' => 42, 'name' => 'Example']);
    }

    public function test_oauth_callback_rejects_a_bad_state(): void
    {
        $this->withSession(['oauth_state' => 'expected'])
            ->get('/auth/callback?code=xyz&state=wrong')
            ->assertRedirect('/')
            ->assertSessionHas('error');
    }
}
