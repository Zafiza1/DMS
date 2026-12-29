<?php

namespace App\Domain\Integrations\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** One step of one delivery as reported (or still to be reported) to the ERP. Written by the reporter only. */
class ErpDeliveryUpdate extends Model
{
    use HasUuids;

    public const PENDING = 'pending';

    public const SENT = 'sent';

    public const REFUSED = 'refused';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['happened_at' => 'datetime', 'next_attempt_at' => 'datetime', 'sent_at' => 'datetime', 'step' => 'integer', 'attempts' => 'integer', 'http_status' => 'integer'];
    }
}
