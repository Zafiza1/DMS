<?php

/* Words for stored codes that appear inside server texts. The labels match `frontend/src/labels.js`. */

return [
    // Statuses of requests, plans, trips, shipments and vehicles
    'draft' => 'draft', 'submitted' => 'submitted', 'in_review' => 'in review', 'validated' => 'ready to plan', 'revision' => 'sent back for revision',
    'planned' => 'planned', 'pending_approval' => 'awaiting approval', 'approved' => 'approved', 'rejected' => 'rejected',
    'active' => 'active', 'superseded' => 'superseded', 'cancelled' => 'cancelled', 'closed' => 'closed', 'completed' => 'completed',
    'pending' => 'pending', 'assigned' => 'assigned', 'ready' => 'ready', 'loaded' => 'loaded', 'picked_up' => 'picked up',
    'in_transit' => 'on the road', 'in_progress' => 'in progress', 'delivered' => 'delivered',
    'partially_completed' => 'partially completed', 'returned' => 'returned', 'reconciliation' => 'reconciliation', 'reconciled' => 'reconciled',
    'last_live_trip' => 'the last live trip',
    'available' => 'available', 'maintenance' => 'under maintenance', 'downtime' => 'in downtime', 'retired' => 'retired',

    // Cargo classes and dimensions
    'general' => 'general cargo', 'pressurized_gas' => 'pressurized gas (cylinders)', 'liquid_gas' => 'liquid gas', 'hazardous' => 'hazardous cargo', 'fragile' => 'fragile cargo',
    'weight' => 'weight', 'volume' => 'volume', 'area' => 'area',

    // Kinds and sections of a plan change
    'qty' => 'quantity', 'vehicle' => 'vehicle', 'split' => 'split', 'schedule' => 'schedule', 'crew' => 'crew', 'other' => 'other',
    'shipments' => 'shipments', 'new_shipments' => 'new shipments', 'trips' => 'trips', 'new_trips' => 'new trips',
    'vehicle_id' => 'vehicle', 'trip_date' => 'trip date', 'scheduled_depart_at' => 'departure time', 'planned_arrival_at' => 'arrival time',
    'planned_return_at' => 'return time', 'stops' => 'stops', 'shipment_keys' => 'shipment list', 'shift' => 'shift', 'notes' => 'notes', 'cancel' => 'cancellation',

    // Decisions and vehicle documents
    'confirm' => 'confirmed', 'confirmed' => 'confirmed', 'reject' => 'rejected', 'discard' => 'discarded', 'disputed' => 'disputed',
    'stnk' => 'STNK', 'kir' => 'KIR', 'insurance' => 'insurance', 'contract' => 'contract',
];
