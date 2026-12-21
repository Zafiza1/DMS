<?php

namespace App\Domain\Security\Alerts;

use App\Domain\Notifications\Services\Notifier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * T-084 (PC-06, SECURITY-PLAN §8.3): evaluates every rule, stores each new finding in `security_alerts` and tells its
 * recipients in-app (event `security.alert`) plus the `security` log. De-duplication is the unique key
 * (rule, dedupe_key, window_start): an INSERT that hits it is ignored and nobody is told twice.
 * One failing rule is logged and skipped; the others still run.
 */
class AlertEngine
{
    public function __construct(private readonly AlertRules $rules, private readonly Notifier $notifier) {}

    /** @return array{evaluated: int, stored: int, notified: int, failedRules: list<string>} */
    public function run(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $stored = 0;
        $notified = 0;
        $failed = [];
        $evaluated = 0;
        $this->rules->useLookback($this->minutesSinceLastRun($now));

        foreach ($this->rules->all() as $rule => $evaluate) {
            try {
                foreach ($evaluate($now) as $finding) {
                    $evaluated++;
                    [$isNew, $count] = $this->store($finding);
                    if ($isNew) {
                        $stored++;
                        $notified += $count;
                    }
                }
            } catch (Throwable $e) {
                $failed[] = $rule;
                Log::channel('security')->error('security.alert_rule_failed', ['rule' => $rule, 'error' => class_basename($e)]);
            }
        }

        try {
            Cache::forever(AlertRules::LAST_RUN_KEY, $now->utc()->toIso8601String());
        } catch (Throwable) {
            // Without the mark the next run falls back to the default lookback.
        }

        return ['evaluated' => $evaluated, 'stored' => $stored, 'notified' => $notified, 'failedRules' => $failed];
    }

    /** Minutes since the last completed run (+5 overlap); the default lookback when unknown (review T084-04). */
    private function minutesSinceLastRun(CarbonImmutable $now): int
    {
        try {
            $last = Cache::get(AlertRules::LAST_RUN_KEY);
        } catch (Throwable) {
            $last = null;
        }
        if (! is_string($last) || $last === '') {
            return AlertRules::LOOKBACK_MINUTES;
        }

        return (int) ceil(CarbonImmutable::parse($last)->diffInMinutes($now, true)) + 5;
    }

    /** @return array{0: bool, 1: int} whether the finding was new, and how many users were notified */
    private function store(Finding $f): array
    {
        $recipients = $f->notify ? $this->recipientCount($f->recipients) : 0;
        $id = (string) Str::uuid7();
        $inserted = DB::table('security_alerts')->insertOrIgnore([
            'id' => $id, 'rule' => $f->rule, 'severity' => $f->severity, 'dedupe_key' => mb_substr($f->dedupeKey, 0, 190),
            'window_start' => $f->window->utc()->toDateTimeString(), 'subject_type' => $f->subjectType, 'subject_id' => $f->subjectId,
            'summary' => mb_substr($f->summary, 0, 255), 'details' => json_encode($f->details), 'recipients' => json_encode($f->notify ? $f->recipients : []),
            'notified' => $f->notify, 'notified_count' => $recipients, 'created_at' => now()->utc()->toDateTimeString(),
        ]);
        if ($inserted === 0) {
            return [false, 0];
        }

        Log::channel('security')->warning('security.alert', [
            'event' => 'security.alert', 'rule' => $f->rule, 'severity' => $f->severity, 'alert_id' => $id, 'key' => $f->dedupeKey, 'notified' => $f->notify,
        ]);
        if ($f->notify && $recipients > 0) {
            $this->notifier->toRoles('security.alert', [
                'entity_type' => 'security_alert', 'entity_id' => $id, 'code' => "{$f->rule}: {$f->summary}",
                'rule' => $f->rule, 'severity' => $f->severity,
            ], $f->recipients);
        }

        return [true, $recipients];
    }

    /** @param list<string> $roles  Same recipients as Notifier::toRoles (active users, roles not retired). */
    private function recipientCount(array $roles): int
    {
        return User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('code', $roles)->whereNull('roles.retired_at'))->count();
    }
}
