<?php

namespace App\Domain\Fleet\Crew\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewAttendance;
use App\Domain\Fleet\Models\CrewMember;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who is at work today (owner decision 2026-12-31): a crew member who used the field app today, or whom the office
 * marked as present. The office's word wins, so somebody who opened the app at home can be marked absent.
 */
class CrewPresence
{
    /** The operation's day. */
    private const ZONE = 'Asia/Jakarta';

    public static function today(): Carbon
    {
        return now(self::ZONE)->startOfDay();
    }

    /**
     * Active crew with their presence today, by name.
     *
     * @return Collection<int, array{member: CrewMember, present: bool, source: ?string, at: ?Carbon, by: ?string}>
     */
    public function board(): Collection
    {
        $members = CrewMember::query()->where('is_active', true)->orderBy('name')->orderBy('id')->get();
        $marks = CrewAttendance::query()->with('marker:id,name')->where('work_date', self::today()->toDateString())->get()->keyBy('crew_member_id');
        $seen = FieldDevice::query()->whereIn('user_id', $members->pluck('user_id')->filter())
            ->where('last_seen_at', '>=', self::today()->utc())->get(['user_id', 'last_seen_at'])
            ->groupBy('user_id')->map(fn (Collection $devices) => $devices->max('last_seen_at'));

        return $members->map(function (CrewMember $member) use ($marks, $seen): array {
            $mark = $marks->get($member->id);
            $app = $member->user_id === null ? null : $seen->get($member->user_id);

            return [
                'member' => $member,
                'present' => $mark !== null ? $mark->is_present : $app !== null,
                'source' => $mark !== null ? 'office' : ($app !== null ? 'app' : null),
                'at' => $mark !== null ? $mark->updated_at : $app,
                'by' => $mark?->marker?->name,
            ];
        });
    }

    /** @return Collection<int, CrewMember> */
    public function present(): Collection
    {
        return $this->board()->where('present', true)->pluck('member')->values();
    }

    public function mark(CrewMember $member, bool $present, User $actor): void
    {
        $day = self::today()->toDateString();
        CrewAttendance::query()->updateOrCreate(['crew_member_id' => $member->id, 'work_date' => $day], ['is_present' => $present, 'marked_by' => $actor->id]);
        AuditLogger::record('crew.attendance_marked', $member, null, ['date' => $day, 'present' => $present]);
    }
}
