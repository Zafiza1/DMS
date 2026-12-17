<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/** APR-0017: where the app holds no owner credentials, retention runs as its own job, not from the app scheduler. */
class RetentionScheduleTest extends TestCase
{
    private function retentionEvent(): Event
    {
        $events = array_filter(app(Schedule::class)->events(), fn (Event $e) => str_contains((string) $e->command, 'dms:retention-prune'));
        $this->assertCount(1, $events);

        return array_values($events)[0];
    }

    public function test_retention_runs_from_the_app_scheduler_by_default(): void
    {
        $this->assertTrue($this->retentionEvent()->filtersPass($this->app));
    }

    public function test_retention_can_be_moved_out_of_the_app_scheduler(): void
    {
        config(['retention.in_app_scheduler' => false]);

        $this->assertFalse($this->retentionEvent()->filtersPass($this->app));
        $tokens = array_filter(app(Schedule::class)->events(), fn (Event $e) => str_contains((string) $e->command, 'sanctum:prune-expired'));
        $this->assertTrue(array_values($tokens)[0]->filtersPass($this->app), 'token pruning stays in the app (dms_app may delete expired tokens)');
    }
}
