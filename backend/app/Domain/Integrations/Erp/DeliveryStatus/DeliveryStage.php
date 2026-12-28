<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

/** How far the delivery of a sales order is, in the words the ERP sees. */
enum DeliveryStage: string
{
    case Received = 'received';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case InTransit = 'in_transit';
    case Arrived = 'arrived';
    case Unconfirmed = 'unconfirmed';
    case Delivered = 'delivered';
    case PartiallyDelivered = 'partially_delivered';
    case Failed = 'failed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Diterima DMS',
            self::Approved => 'Disetujui',
            self::Scheduled => 'Dijadwalkan',
            self::InTransit => 'Dalam perjalanan',
            self::Arrived => 'Tiba di customer',
            self::Unconfirmed => 'Truk kembali, hasil belum dicatat',
            self::Delivered => 'Terkirim',
            self::PartiallyDelivered => 'Terkirim sebagian',
            self::Failed => 'Gagal dikirim',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * One stage for an order that travels in several trips: what is on the road comes first, then what is still to go.
     *
     * @param  list<self>  $trips  not empty
     * @param  bool  $everythingPlanned  false while some goods are not on any trip
     */
    public static function ofTrips(array $trips, bool $everythingPlanned): self
    {
        foreach ([self::Arrived, self::InTransit, self::Unconfirmed] as $stage) {
            if (in_array($stage, $trips, true)) {
                return $stage;
            }
        }
        $left = array_filter($trips, fn (self $s) => in_array($s, [self::Delivered, self::PartiallyDelivered], true));

        return match (true) {
            $left === [] => in_array(self::Scheduled, $trips, true) ? self::Scheduled : self::Failed,
            $everythingPlanned && array_filter($trips, fn (self $s) => $s !== self::Delivered) === [] => self::Delivered,
            default => self::PartiallyDelivered,
        };
    }
}
