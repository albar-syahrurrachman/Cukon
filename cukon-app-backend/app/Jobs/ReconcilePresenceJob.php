<?php

namespace App\Jobs;

use App\Models\BarberProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class ReconcilePresenceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 15;

    public int $tries = 1;

    public function handle(): void
    {
        $mysqlBarberIds = BarberProfile::where('availability_status', 'online')
            ->pluck('user_id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $redisBarberIds = collect(Redis::smembers('barbers:online'))
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $toAdd = array_diff($mysqlBarberIds, $redisBarberIds);
        $toRemove = array_diff($redisBarberIds, $mysqlBarberIds);

        if (! empty($toAdd)) {
            Redis::sadd('barbers:online', $toAdd);
            Log::info('ReconcilePresence: added to Redis: '.implode(',', $toAdd));
        }

        if (! empty($toRemove)) {
            Redis::srem('barbers:online', $toRemove);
            Log::info('ReconcilePresence: removed from Redis: '.implode(',', $toRemove));
        }
    }
}
