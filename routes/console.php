<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// visitor statistics are kept for 90 days
Schedule::call(fn () => DB::table('page_views')->where('created_at', '<', now()->subDays(90))->delete())
    ->daily()->name('prune-page-views');

// queued jobs (wishlist alerts) are worked off in the scheduler container, so no extra container is needed;
// a restart in the middle of a run leaves the lock behind, so it expires after 10 minutes instead of a day
Schedule::command('queue:work', ['--stop-when-empty'])
    ->everyMinute()->withoutOverlapping(10)->runInBackground();

Schedule::command('demo:reset', ['--force'])
    ->dailyAt(config('demo.reset.time'))
    ->timezone(config('demo.reset.timezone'))
    ->when(fn () => config('demo.reset.enabled'))
    ->appendOutputTo(storage_path('logs/demo-reset.log'));
