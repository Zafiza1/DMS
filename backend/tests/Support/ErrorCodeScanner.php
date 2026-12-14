<?php

namespace Tests\Support;

/**
 * Static scan of PHP source with the tokenizer (T-058, ErrorCatalogueTest). No regex over source text, so comments,
 * line breaks, quote style and named arguments cannot hide a code.
 *
 * Emitting side (`app/`): the code argument of `X::of(...)`, `ErrorCatalogue::message(...)` and `new self|static|*Problem(status, code, ...)`
 * must be one string literal; anything else (constant, variable, concatenation, interpolation) is reported as an
 * offender so a code cannot hide from the catalogue check.
 *
 * Asserting side (`tests/`): a code counts as raised by a test only when it appears, outside comments, in a statement
 * that is an assertion on a response (see `assertedCodes`).
 */
final class ErrorCodeScanner
{
    private const CODE = '/^[A-Z][A-Z0-9_]+$/';

    /** Calls that name a code: callee => [argument name, position]. */
    private const EMITTERS = ['of' => ['code', 0], 'message' => ['code', 0], 'new' => ['errorCode', 1]];

    /** Response-path words: the usual keys of the standard envelope. */
    private const RESPONSE_KEYS = ['error', 'details', 'issue', 'code', 'violations', 'warnings', 'errors'];

    /** Names of the constraint engine's output (the `violations[]` / `warnings[]` of a response) as methods, properties or variables. */
    private const OUTPUT_NAMES = ['violations', 'warnings', 'errors', 'codes', 'issues'];

    /**
     * @return array{codes: list<string>, offenders: list<string>}
     */
    public static function emitted(string $source): array
    {
        $t = self::tokens($source);
        $codes = [];
        $offenders = [];
        $n = count($t);
        $problemClass = self::declaresProblemSubclass($t);

        for ($i = 0; $i < $n; $i++) {
            $kind = null;
            $open = null;
            if (self::is($t[$i], T_NEW)) {
                $j = self::next($t, $i);
                $name = $j !== null ? self::nameOf($t[$j]) : null;
                $paren = $j !== null ? self::next($t, $j) : null;
                if ($name !== null && (($problemClass && ($name === 'self' || $name === 'static')) || str_ends_with($name, 'Problem')) && $paren !== null && $t[$paren] === '(') {
                    $kind = 'new';
                    $open = $paren;
                }
            } elseif (self::is($t[$i], T_DOUBLE_COLON)) {
                $j = self::next($t, $i);
                $paren = $j !== null ? self::next($t, $j) : null;
                $before = self::prev($t, $i);
                $class = $before !== null ? self::nameOf($t[$before]) : null;
                $method = $j !== null ? self::nameOf($t[$j]) : null;
                if ($paren !== null && $t[$paren] === '(' && $class !== null) {
                    if ($method === 'of' && ((($class === 'self' || $class === 'static') && $problemClass) || str_ends_with($class, 'Problem'))) {
                        $kind = 'of';
                        $open = $paren;
                    } elseif ($method === 'message' && $class === 'ErrorCatalogue') {
                        $kind = 'message';
                        $open = $paren;
                    }
                }
            }
            if ($kind === null) {
                continue;
            }

            [$name, $position] = self::EMITTERS[$kind];
            $arg = self::argument($t, $open, $name, $position);
            $line = self::lineOf($t, $open);
            if ($arg === null) {
                $offenders[] = "{$kind}(...) at line {$line}: code argument missing";

                continue;
            }
            $literal = self::literal($arg);
            if ($literal === null || preg_match(self::CODE, $literal) !== 1) {
                $offenders[] = "{$kind}(...) at line {$line}: code is not a single string literal (".trim(self::text($arg)).')';

                continue;
            }
            $codes[] = $literal;
        }

        return ['codes' => array_values(array_unique($codes)), 'offenders' => $offenders];
    }

    /**
     * Codes asserted on a response: a code literal, or a `ViolationCode::NAME` / `SelectableLocation::NAME` constant
     * reference, that sits (comments ignored) in a statement which calls an assertion and either reads the envelope
     * (`error`, `details`, `issue`, `code`, `violations`, `warnings` keys or `error.*` paths) or uses a JSON assertion.
     * Negative assertions (`...Not...`, `...Missing...`) and fixtures (no assertion in the statement) do not count.
     *
     * @param  array<string, string>  $constants  `Class::NAME` => code, resolved by the caller from the real classes
     * @return list<string>
     */
    public static function assertedCodes(string $source, array $constants = []): array
    {
        $t = self::tokens($source);
        $found = [];
        $statement = [];
        $flush = function () use (&$statement, &$found, $constants): void {
            if (self::isResponseAssertion($statement)) {
                $count = count($statement);
                for ($k = 0; $k < $count; $k++) {
                    $tok = $statement[$k];
                    if (self::is($tok, T_CONSTANT_ENCAPSED_STRING)) {
                        $value = self::unquote($tok[1]);
                        if (preg_match(self::CODE, $value) === 1) {
                            $found[] = $value;
                        }
                    } elseif (self::is($tok, T_DOUBLE_COLON) && $k >= 1 && $k + 1 < $count) {
                        $key = self::nameOf($statement[$k - 1]).'::'.self::nameOf($statement[$k + 1]);
                        if (isset($constants[$key])) {
                            $found[] = $constants[$key];
                        }
                    }
                }
            }
            $statement = [];
        };

        foreach ($t as $tok) {
            if ($tok === ';' || $tok === '{' || $tok === '}') {
                $flush();

                continue;
            }
            $statement[] = $tok;
        }
        $flush();

        return array_values(array_unique($found));
    }

    /** @param  list<mixed>  $statement */
    private static function isResponseAssertion(array $statement): bool
    {
        $assertion = false;
        $jsonAssertion = false;
        $envelope = false;
        foreach ($statement as $tok) {
            if (self::is($tok, T_STRING)) {
                $name = $tok[1];
                if (str_starts_with($name, 'assert')) {
                    if (str_contains($name, 'Not') || str_contains($name, 'Missing')) {
                        return false;
                    }
                    $assertion = true;
                    if (str_starts_with($name, 'assertJson') || $name === 'assertExactJson') {
                        $jsonAssertion = true;
                    }
                }
                if (in_array($name, self::OUTPUT_NAMES, true)) {
                    $envelope = true;
                }
            } elseif (self::is($tok, T_VARIABLE)) {
                if (in_array(substr($tok[1], 1), self::OUTPUT_NAMES, true)) {
                    $envelope = true;
                }
            } elseif (self::is($tok, T_CONSTANT_ENCAPSED_STRING)) {
                $value = self::unquote($tok[1]);
                if (in_array($value, self::RESPONSE_KEYS, true) || preg_match('/^(error|details|violations|warnings)\b[.\[]/', $value) === 1) {
                    $envelope = true;
                }
            }
        }

        return $assertion && ($jsonAssertion || $envelope);
    }

    /** `self` and `static` name an ApiProblem only inside a class that extends one (`new self` elsewhere is another class's constructor). */
    private static function declaresProblemSubclass(array $t): bool
    {
        foreach ($t as $i => $tok) {
            if (self::is($tok, T_EXTENDS) && isset($t[$i + 1])) {
                $name = self::nameOf($t[$i + 1]);
                if ($name !== null && (str_ends_with($name, 'Problem'))) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<mixed> tokens without whitespace and comments; single characters stay strings */
    private static function tokens(string $source): array
    {
        $out = [];
        foreach (token_get_all($source) as $token) {
            if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $out[] = $token;
        }

        return $out;
    }

    /**
     * Tokens of one argument of the call whose `(` is at `$open`: the argument named `$name`, else the one at `$position`.
     *
     * @param  list<mixed>  $t
     * @return list<mixed>|null
     */
    private static function argument(array $t, int $open, string $name, int $position): ?array
    {
        $args = [];
        $current = [];
        $depth = 0;
        $n = count($t);
        for ($i = $open + 1; $i < $n; $i++) {
            $tok = $t[$i];
            if ($tok === '(' || $tok === '[' || $tok === '{' || (self::is($tok, T_CURLY_OPEN)) || self::is($tok, T_DOLLAR_OPEN_CURLY_BRACES)) {
                $depth++;
            } elseif ($tok === ')' || $tok === ']' || $tok === '}') {
                if ($depth === 0) {
                    break;
                }
                $depth--;
            }
            if ($tok === ',' && $depth === 0) {
                $args[] = $current;
                $current = [];

                continue;
            }
            $current[] = $tok;
        }
        if ($current !== []) {
            $args[] = $current;
        }

        $named = false;
        foreach ($args as $arg) {
            if (isset($arg[0], $arg[1]) && self::is($arg[0], T_STRING) && $arg[1] === ':') {
                $named = true;
                if ($arg[0][1] === $name) {
                    return array_slice($arg, 2);
                }
            }
        }
        if ($named && $position === 0) {
            // Named arguments given, but not ours: the code is missing from this call.
            $first = $args[0] ?? [];
            if (isset($first[0], $first[1]) && self::is($first[0], T_STRING) && $first[1] === ':') {
                return null;
            }
        }

        $arg = $args[$position] ?? null;
        if ($arg !== null && isset($arg[0], $arg[1]) && self::is($arg[0], T_STRING) && $arg[1] === ':') {
            return null; // the positional slot is taken by another named argument
        }

        return $arg;
    }

    /** @param  list<mixed>  $arg */
    private static function literal(array $arg): ?string
    {
        if (count($arg) === 1 && self::is($arg[0], T_CONSTANT_ENCAPSED_STRING)) {
            return self::unquote($arg[0][1]);
        }

        return null;
    }

    private static function unquote(string $quoted): string
    {
        return substr($quoted, 1, -1);
    }

    /** @param  list<mixed>  $arg */
    private static function text(array $arg): string
    {
        return implode('', array_map(fn ($tok) => is_array($tok) ? $tok[1] : $tok, $arg));
    }

    private static function is(mixed $token, int $id): bool
    {
        return is_array($token) && $token[0] === $id;
    }

    private static function nameOf(mixed $token): ?string
    {
        if (is_array($token) && in_array($token[0], [T_STRING, T_STATIC, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true)) {
            $parts = explode('\\', $token[1]);

            return end($parts);
        }

        return null;
    }

    /** @param  list<mixed>  $t */
    private static function next(array $t, int $i): ?int
    {
        return isset($t[$i + 1]) ? $i + 1 : null;
    }

    /** @param  list<mixed>  $t */
    private static function prev(array $t, int $i): ?int
    {
        return $i > 0 ? $i - 1 : null;
    }

    /** @param  list<mixed>  $t */
    private static function lineOf(array $t, int $at): int
    {
        for ($i = $at; $i >= 0; $i--) {
            if (is_array($t[$i])) {
                return $t[$i][2];
            }
        }

        return 0;
    }
}
