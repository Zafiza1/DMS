<?php

// PG-only report for the CI job summary (T-037).
// Usage: php ci/pg-report.php <junit-of-group-pgsql.xml> <junit-of-full-suite.xml|->
// Prints Markdown: PostgreSQL-only tests run, and tests skipped by design in the full run
// (the repo has no other skip reasons; PgRequirement::skipOnPostgres() marks SQLite-only tests).

if (($argv[1] ?? '') === '--sqlite') {
    // SQLite job: skipped-by-design count only (the PG-only tests skip there).
    $c = counts($argv[2] ?? '');
    echo "### SQLite test report

| Metric | Count |
|---|---|
";
    echo "| Tests run | {$c['run']} |
| Tests skipped by design (PostgreSQL-only) | {$c['skipped']} |
| Tests failed | {$c['failed']} |

";
    exit(0);
}

function counts(string|array $file, bool $pgOnly = false): array
{
    $total = $skipped = $failed = 0;
    // $file may be an array: ci/pg.sh reports the dms_app pass and the dms_owner pass together.
    foreach ((array) $file as $one) {
        $xml = @simplexml_load_file($one);
        if ($xml === false) {
            fwrite(STDERR, "cannot read junit file: {$one}\n");
            exit(2);
        }
        foreach ($xml->xpath('//testcase') as $case) {
            // The owner pass also runs owner-only tests outside tests/Feature/Pg (schema, migration, cutover); they
            // belong to the full suite, not to the `pgsql` group metrics.
            if ($pgOnly && ! str_contains(strtr((string) $case['file'], chr(92), '/'), '/Feature/Pg/')) {
                continue;
            }
            $total++;
            if (isset($case->skipped)) {
                $skipped++;
            } elseif (isset($case->failure) || isset($case->error)) {
                $failed++;
            }
        }
    }

    return ['total' => $total, 'skipped' => $skipped, 'failed' => $failed, 'run' => $total - $skipped];
}

// argv[3...]: extra junit files (the owner-only pass): their tests/Feature/Pg cases count for the pgsql group, all of
// them for the full suite.
$extra = array_slice($argv, 3);
$pgExtra = $extra === [] ? ['total' => 0, 'skipped' => 0, 'failed' => 0, 'run' => 0] : counts($extra, pgOnly: true);
$pgMain = counts($argv[1] ?? '');
$pg = array_map(fn ($a, $b) => $a + $b, $pgMain, $pgExtra);
$pg = array_combine(array_keys($pgMain), $pg);
$full = isset($argv[2]) && $argv[2] !== '-' ? counts(array_merge([$argv[2]], $extra)) : null;

echo "### PostgreSQL-only test report\n\n";
echo "| Metric | Count |\n|---|---|\n";
echo "| PG-only tests (group `pgsql`) run | {$pg['run']} |\n";
echo "| PG-only tests failed | {$pg['failed']} |\n";
echo "| PG-only tests skipped (must be 0 in CI) | {$pg['skipped']} |\n";
if ($full !== null) {
    echo "| Full suite tests run | {$full['run']} |\n";
    echo "| Tests skipped by design (SQLite-only on PostgreSQL) | {$full['skipped']} |\n";
    echo "| Full suite tests failed | {$full['failed']} |\n";
}
echo "\n";

exit($pg['run'] === 0 || $pg['skipped'] > 0 ? 1 : 0);
