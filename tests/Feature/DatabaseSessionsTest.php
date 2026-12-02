<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Wave\WaveServiceProvider;

function checkSessionsTable(): string
{
    Cache::forget('wave_sessions_table_exists');
    config(['session.driver' => 'database']);

    (fn () => $this->useFileSessionsUntilMigrated())->call(app()->getProvider(WaveServiceProvider::class));

    return config('session.driver');
}

it('stores sessions in the database with the signed in user', function () {
    config(['session.driver' => 'database']);
    app()->forgetInstance('session');
    app()->forgetInstance('session.store');
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')->assertOk();

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);
});

it('keeps database sessions once the sessions table exists', function () {
    expect(checkSessionsTable())->toBe('database');
});

it('uses file sessions until the migrations created the sessions table', function () {
    // An empty database, like a fresh install before the installer ran
    config(['database.connections.wave_empty' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    config(['session.connection' => 'wave_empty']);

    expect(checkSessionsTable())->toBe('file')
        ->and(Cache::has('wave_sessions_table_exists'))->toBeFalse();
});
