<?php

namespace App\Support\Encryption;

use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEncryptedCollection;
use Illuminate\Database\Eloquent\Model;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * T-048 (SR-31, SR-72, ST-31): the list of encrypted database columns, DERIVED from the casts of every Eloquent
 * model under app/ (SECURITY-PLAN 6.3: the list is never hard-coded). A column counts when its cast is `encrypted`,
 * `encrypted:array|object|collection|json`, or Laravel's AsEncryptedArrayObject / AsEncryptedCollection or a
 * subclass of them. Every one of these casts stores `Crypt::encryptString(<string form>)`, so re-encrypting the
 * raw string is correct for all of them.
 *
 * A column written by `Crypt::encrypt()` outside a cast is invisible here; ReencryptCoverageTest fails the build
 * when such a call appears in the source.
 */
class EncryptedColumns
{
    /**
     * @return list<array{model: class-string<Model>, table: string, key: string, column: string, cast: string}>
     *                                                                                                           sorted by table then column
     */
    public static function discover(?string $root = null): array
    {
        $found = [];
        foreach (self::modelClasses($root ?? app_path()) as $class) {
            array_push($found, ...self::columnsOf(new $class));
        }
        usort($found, fn ($a, $b) => [$a['table'], $a['column']] <=> [$b['table'], $b['column']]);

        return $found;
    }

    /**
     * The encrypted columns of one model. A model with its own `$connection` is refused: the command reads and
     * writes through the default connection, so such a column would be skipped or written to the wrong database.
     *
     * @return list<array{model: class-string<Model>, table: string, key: string, column: string, cast: string}>
     */
    public static function columnsOf(Model $model): array
    {
        $found = [];
        foreach ($model->getCasts() as $column => $cast) {
            if (is_string($cast) && self::isEncryptedCast($cast)) {
                if ($model->getConnectionName() !== null) {
                    throw new ReencryptRefused($model::class.' sets its own database connection; dms:reencrypt only rewrites the default connection. Extend the command before adding an encrypted cast to it.');
                }
                $found[] = ['model' => $model::class, 'table' => $model->getTable(), 'key' => $model->getKeyName(), 'column' => (string) $column, 'cast' => $cast];
            }
        }

        return $found;
    }

    public static function isEncryptedCast(string $cast): bool
    {
        $name = explode(':', $cast, 2)[0];
        if (strtolower($name) === 'encrypted') {
            return true;
        }
        $name = ltrim($name, '\\');

        return class_exists($name) && (is_a($name, AsEncryptedArrayObject::class, true) || is_a($name, AsEncryptedCollection::class, true));
    }

    /** @return list<class-string<Model>> */
    private static function modelClasses(string $root): array
    {
        $classes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = str_replace(['/', '\\'], '\\', substr($file->getPathname(), strlen(rtrim($root, '/\\')) + 1));
            $class = 'App\\'.substr($relative, 0, -4);
            if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $classes[] = $class;
            }
        }
        sort($classes);

        return $classes;
    }
}
