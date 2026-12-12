<?php

namespace App\Support;

/**
 * Who is running a console procedure. get_current_user() is the owner of the PHP script, not the person at the
 * keyboard, so prefer the login environment (sudo first), then the effective OS user, then the script owner.
 * T-042 security review F2. T-041's rollback command can adopt this in a follow-up.
 */
class OperatorIdentity
{
    public static function name(): string
    {
        foreach (['SUDO_USER', 'LOGNAME', 'USER', 'USERNAME'] as $key) {
            $value = getenv($key);
            if (is_string($value) && trim($value) !== '') {
                return mb_substr(trim($value), 0, 100);
            }
        }
        if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
            $info = posix_getpwuid(posix_geteuid());
            if (is_array($info) && ($info['name'] ?? '') !== '') {
                return $info['name'];
            }
        }

        return get_current_user() ?: 'unknown';
    }
}
