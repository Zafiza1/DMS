<?php

namespace Tests\Support;

/**
 * Migration 021 (T-046) protects tables that earlier migrations create. A test that exercises one of those
 * migrations as it was written (its own FK actions, its down() guard, which empties tables with raw DELETEs) first
 * takes 021 off, exactly as a real rollback would (021 down() runs before 016..019 down()). DDL is transactional
 * on both engines, so the surrounding test transaction puts the hardening back at the end of the test.
 */
trait SuspendsHardening
{
    protected function suspendHardening(): void
    {
        (require database_path('migrations/2026_12_05_210000_021_harden_attribution_and_append_only.php'))->down();
    }
}
