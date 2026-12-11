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

function counts(string $file): array
{
    $xml = @simplexml_load_file($file);
    if ($xml === false) {
        fwrite(STDERR, "cannot read junit file: {$file}\n");
        exit(2);
    }
    $total = $skipped = $failed = 0;
    foreach ($xml->xpath('//testcase') as $case) {
        $total++;
        if (isset($case->skipped)) {
            $skipped++;
        } elseif (isset($case->failure) || isset($case->error)) {
            $failed++;
        }
    }

    return ['total' => $total, 'skipped' => $skipped, 'failed' => $failed, 'run' => $total - $skipped];
}

$pg = counts($argv[1] ?? '');
$full = isset($argv[2]) && $argv[2] !== '-' ? counts($argv[2]) : null;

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
