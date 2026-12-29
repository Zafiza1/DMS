<?php

/* Words for stored codes that appear inside server texts. The labels match `frontend/src/labels.js`. */

return [
    // Statuses of requests, plans, trips, shipments and vehicles
    'draft' => 'draf', 'submitted' => 'diajukan', 'in_review' => 'ditinjau', 'validated' => 'siap direncanakan', 'revision' => 'perlu revisi',
    'planned' => 'direncanakan', 'pending_approval' => 'menunggu persetujuan', 'approved' => 'disetujui', 'rejected' => 'ditolak',
    'active' => 'aktif', 'superseded' => 'digantikan', 'cancelled' => 'dibatalkan', 'closed' => 'ditutup', 'completed' => 'selesai',
    'pending' => 'menunggu', 'assigned' => 'ditugaskan', 'ready' => 'siap', 'loaded' => 'sudah dimuat', 'picked_up' => 'sudah diambil',
    'in_transit' => 'dalam perjalanan', 'in_progress' => 'sedang berjalan', 'delivered' => 'terkirim',
    'partially_completed' => 'selesai sebagian', 'returned' => 'sudah kembali', 'reconciliation' => 'rekonsiliasi', 'reconciled' => 'sudah direkonsiliasi',
    'last_live_trip' => 'perjalanan terakhir yang masih aktif',
    'available' => 'tersedia', 'maintenance' => 'dalam perawatan', 'downtime' => 'sedang rusak', 'retired' => 'tidak dipakai lagi',

    // Cargo classes and dimensions
    'general' => 'muatan umum', 'pressurized_gas' => 'gas bertekanan (tabung)', 'liquid_gas' => 'gas cair', 'hazardous' => 'muatan berbahaya / B3', 'fragile' => 'muatan mudah pecah',
    'weight' => 'berat', 'volume' => 'volume', 'area' => 'luas',

    // Kinds and sections of a plan change
    'qty' => 'jumlah', 'vehicle' => 'kendaraan', 'split' => 'pemecahan', 'schedule' => 'jadwal', 'crew' => 'kru', 'other' => 'lainnya',
    'shipments' => 'kiriman', 'new_shipments' => 'kiriman baru', 'trips' => 'perjalanan', 'new_trips' => 'perjalanan baru',
    'vehicle_id' => 'kendaraan', 'trip_date' => 'tanggal perjalanan', 'scheduled_depart_at' => 'jam berangkat', 'planned_arrival_at' => 'jam tiba',
    'planned_return_at' => 'jam kembali', 'stops' => 'titik', 'shipment_keys' => 'daftar kiriman', 'shift' => 'shift', 'notes' => 'catatan', 'cancel' => 'pembatalan',

    // Decisions and vehicle documents
    'confirm' => 'dikonfirmasi', 'confirmed' => 'dikonfirmasi', 'reject' => 'ditolak', 'discard' => 'dibuang', 'disputed' => 'dibantah',
    'stnk' => 'STNK', 'kir' => 'KIR', 'insurance' => 'asuransi', 'contract' => 'kontrak',
];
