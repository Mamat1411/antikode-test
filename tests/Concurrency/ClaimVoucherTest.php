<?php

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Sends one claim per member at the same instant, each from its own process and
 * database connection, and returns the responses.
 *
 * @param  array<int, User>  $members
 * @return array<int, array{status: int, code: ?string}>
 */
function claimSimultaneously(array $members, Outlet $outlet): array
{
    $directory = sys_get_temp_dir().'/claims-'.bin2hex(random_bytes(8));
    mkdir($directory);

    // A forked process must not share the parent's database socket.
    DB::purge();
    $startAt = microtime(true) + 1;
    $processes = [];

    foreach ($members as $index => $member) {
        $processId = pcntl_fork();

        if ($processId === -1) {
            throw new RuntimeException('Could not fork.');
        }

        if ($processId === 0) {
            try {
                DB::connection()->getPdo();
                Sanctum::actingAs($member);
                time_sleep_until($startAt);

                $response = test()->postJson('/api/vouchers/claim', ['outlet_id' => $outlet->id]);

                file_put_contents("{$directory}/{$index}", json_encode([
                    'status' => $response->getStatusCode(),
                    'code' => $response->json('data.code'),
                ]));
            } finally {
                // Exit without letting the child carry on with the test run.
                posix_kill(getmypid(), SIGKILL);
            }
        }

        $processes[] = $processId;
    }

    foreach ($processes as $processId) {
        pcntl_waitpid($processId, $status);
    }

    $responses = [];

    foreach (glob("{$directory}/*") as $file) {
        $responses[] = json_decode(file_get_contents($file), true);
        unlink($file);
    }

    rmdir($directory);

    return $responses;
}

beforeEach(function () {
    // Row locks only exist on a real server, and the data has to be committed
    // for the other processes to see it, so this cannot use RefreshDatabase.
    if (config('database.default') !== 'pgsql' || ! str_ends_with(DB::connection()->getDatabaseName(), '_testing')) {
        $this->markTestSkipped('Needs its own PostgreSQL database: run "composer test:concurrency".');
    }

    // "migrate" creates the database on first use, "migrate:fresh" cannot.
    Artisan::call('migrate', ['--force' => true]);
    Artisan::call('migrate:fresh', ['--force' => true]);

    $this->travelTo(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));
});

it('sells each voucher once when a crowd claims at the same time', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    Voucher::factory()->for($brand)->count(3)->create();
    $members = User::factory()->count(20)->create(['points' => 500]);

    $responses = collect(claimSimultaneously($members->all(), $outlet));

    expect($responses->countBy('status')->sortKeys()->all())->toBe([200 => 3, 409 => 17])
        ->and($responses->pluck('code')->filter()->unique())->toHaveCount(3)
        ->and(Voucher::query()->whereNotNull('claimed_by')->distinct()->count('claimed_by'))->toBe(3)
        ->and(User::query()->where('points', 400)->count())->toBe(3)
        ->and(User::query()->where('points', 500)->count())->toBe(17)
        ->and(PointTransaction::query()->count())->toBe(3);
});

it('spends the same points only once when one member sends many claims together', function () {
    $brand = Brand::factory()->create();
    $outlet = Outlet::factory()->for($brand)->create();
    // Enough vouchers for every request, so only the points can stop them.
    Voucher::factory()->for($brand)->count(10)->create();
    $member = User::factory()->create(['points' => 100]);

    $responses = collect(claimSimultaneously(array_fill(0, 10, $member), $outlet));

    expect($responses->countBy('status')->sortKeys()->all())->toBe([200 => 1, 422 => 9])
        ->and($member->refresh()->points)->toBe(0)
        ->and(Voucher::query()->whereNotNull('claimed_by')->count())->toBe(1)
        ->and(PointTransaction::query()->count())->toBe(1);
});
