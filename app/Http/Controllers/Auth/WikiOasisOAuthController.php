<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Continue with WikiOasis": OAuth 2.0 against Extension:OAuth on the
 * central wiki. We only ask for identity, so all we keep is the user's
 * central id and name in the session. Nothing is stored server-side.
 */
class WikiOasisOAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('oauth_state', $state);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('wrapped.oauth.client_id'),
            'redirect_uri' => route('auth.callback'),
            'state' => $state,
        ]);

        return redirect()->away(config('wrapped.oauth.base_url').'/oauth2/authorize?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = $request->session()->pull('oauth_state');

        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return $this->fail('That sign-in link expired. Give it another go.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->fail('Sign-in was cancelled.');
        }

        $base = config('wrapped.oauth.base_url');

        $token = Http::asForm()->acceptJson()->post("$base/oauth2/access_token", [
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
            'client_id' => config('wrapped.oauth.client_id'),
            'client_secret' => config('wrapped.oauth.client_secret'),
            'redirect_uri' => route('auth.callback'),
        ]);

        if (! $token->successful() || ! $token->json('access_token')) {
            Log::warning('WikiOasis OAuth token exchange failed', ['status' => $token->status()]);

            return $this->fail('We couldn’t reach WikiOasis to sign you in. Try again in a minute.');
        }

        $profile = Http::withToken($token->json('access_token'))
            ->acceptJson()
            ->get("$base/oauth2/resource/profile");

        if (! $profile->successful() || ! $profile->json('username')) {
            Log::warning('WikiOasis OAuth profile lookup failed', ['status' => $profile->status()]);

            return $this->fail('We couldn’t read your WikiOasis profile. Try again in a minute.');
        }

        $request->session()->regenerate();
        $request->session()->put('wrapped_user', [
            // Extension:OAuth returns the central (CentralAuth) user id as "sub".
            'id' => (int) $profile->json('sub'),
            'name' => (string) $profile->json('username'),
        ]);

        return redirect()->route('wrapped');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('home')->with('error', $message);
    }
}
