<?php

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function signInWithGoogleAs(string $email, string $id = 'google-owner-1')
{
    $socialUser = (new SocialiteUser)->map([
        'id' => $id, 'nickname' => 'owner', 'name' => 'Address Owner', 'email' => $email, 'avatar' => null,
    ])->setToken('fake-token');
    $provider = Mockery::mock();
    $provider->shouldReceive('user')->once()->andReturn($socialUser);
    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    return test()->get('/auth/google/callback');
}

it('removes the API keys of an unverified account claimed through social login', function () {
    $account = User::factory()->create(['email' => 'owner@example.test', 'password' => Hash::make('set-by-someone-else')]);
    $key = $account->createApiKey('created before the claim');

    signInWithGoogleAs('owner@example.test');

    $this->assertAuthenticatedAs($account);
    expect($account->apiKeys()->exists())->toBeFalse()
        ->and($account->fresh()->password)->toBeNull();
    Notification::assertNotified('Signed in with Google');
    $this->postJson('/api/token', ['key' => $key->key])->assertUnauthorized();
});

it('keeps the API keys of a verified account a provider is linked to', function () {
    $account = User::factory()->create(['email' => 'owner@example.test', 'email_verified_at' => now()]);
    $account->createApiKey('owned');

    signInWithGoogleAs('owner@example.test');

    $this->assertAuthenticatedAs($account);
    expect($account->apiKeys()->count())->toBe(1);
    Notification::assertNotNotified();
});

it('ends the database sessions of an unverified account claimed through social login', function () {
    $account = User::factory()->create(['email' => 'owner@example.test']);
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert([
        'id' => 'signed-in-before-the-claim', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    signInWithGoogleAs('owner@example.test');

    expect(DB::table('sessions')->where('id', 'signed-in-before-the-claim')->exists())->toBeFalse();
});
