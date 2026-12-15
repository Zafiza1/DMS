<?php

namespace App\Support\Encryption;

use RuntimeException;

/** T-048: a refusal of `dms:reencrypt` whose message is written by us and is safe to print (ids, names, counts only). */
class ReencryptRefused extends RuntimeException {}
