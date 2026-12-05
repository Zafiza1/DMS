<?php

namespace App\Domain\Planning\Changes;

use RuntimeException;

/** A proposed change refers to something that is not (or no longer) part of the plan in a changeable state. */
class ChangeNotApplicable extends RuntimeException
{
    /** @param  array<string, list<string>>  $problems  field path => messages */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(collect($problems)->flatten()->implode(' '));
    }
}
