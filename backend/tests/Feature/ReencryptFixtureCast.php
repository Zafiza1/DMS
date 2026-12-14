<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;

/** T-048 F6 fixture: a project subclass of a Laravel encrypted cast must still count as an encrypted column. */
class ReencryptFixtureCast extends AsEncryptedArrayObject {}
