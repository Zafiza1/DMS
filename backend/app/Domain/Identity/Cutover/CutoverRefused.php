<?php

namespace App\Domain\Identity\Cutover;

use RuntimeException;

/** A precondition of the role cutover or its rollback is not met; nothing was changed. The message is safe to print. */
class CutoverRefused extends RuntimeException {}
