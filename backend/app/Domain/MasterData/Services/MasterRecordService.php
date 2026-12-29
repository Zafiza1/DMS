<?php

namespace App\Domain\MasterData\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Models\User;
use App\Support\Language\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Create and edit of the simple masters (customers, employees). Each write is audited in the same transaction;
 * personal data (contact, phone, e-mail, address, notes) is only named as changed, never copied into the log.
 */
class MasterRecordService
{
    /** Columns whose values may appear in the audit trail. */
    private const AUDITED = ['code', 'employee_no', 'name', 'department_id', 'position', 'site_code', 'city', 'region', 'erp_partner_code', 'is_active'];

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $data  validated input
     */
    public function create(string $model, string $event, array $data, User $actor): Model
    {
        return $this->guardUnique(fn () => DB::transaction(function () use ($model, $event, $data, $actor) {
            $record = new $model($data);
            $record->forceFill(['is_active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id])->save();
            AuditLogger::record("{$event}.created", $record, null, $this->audited($record->getAttributes()));

            return $record->fresh();
        }));
    }

    /** @param  array<string, mixed>  $data  validated partial input */
    public function update(Model $record, string $event, array $data, User $actor): Model
    {
        return $this->guardUnique(fn () => DB::transaction(function () use ($record, $event, $data, $actor) {
            $locked = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            $before = $locked->getAttributes();
            $locked->fill($data);
            $changed = array_keys($locked->getDirty());
            if ($changed === []) {
                return $locked;
            }
            $locked->forceFill(['updated_by' => $actor->id])->save();
            $only = array_flip($changed);
            AuditLogger::record("{$event}.updated", $locked,
                $this->audited(array_intersect_key($before, $only)),
                $this->audited(array_intersect_key($locked->getAttributes(), $only)) + ['fields' => $changed]);

            return $locked->fresh();
        }));
    }

    /**
     * Case-insensitive search on both engines; `!` escapes the LIKE wildcards so "100%" is a literal search.
     *
     * @param  list<string>  $columns  fixed column names, never input
     */
    public function search(Builder $query, ?string $term, array $columns): void
    {
        $term = mb_strtolower(trim((string) $term));
        if ($term === '') {
            return;
        }
        $like = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $query->where(function (Builder $where) use ($columns, $like) {
            foreach ($columns as $column) {
                $where->orWhereRaw("lower({$column}) like ? escape '!'", [$like]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function audited(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip(self::AUDITED));
    }

    /** Two people saving the same code at once: the unique index decides and the loser gets a field error, not a 500. */
    private function guardUnique(\Closure $write): Model
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException $e) {
            $field = collect(['erp_partner_code', 'employee_no'])->first(fn (string $f) => str_contains($e->getMessage(), $f), 'code');
            throw ValidationException::withMessages([$field => Language::pick('Kode ini sudah dipakai.', 'This code is already in use.')]);
        }
    }
}
