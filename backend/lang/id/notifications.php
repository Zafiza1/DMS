<?php

/*
 | Indonesian texts of in-app notifications (T-010). Keys are the `event` of the stored notification; `:code` is the
 | request, plan or role-change code. Events without a text here fall back to `fallback`.
 */

return [
    'fallback' => 'Ada pembaruan baru',
    'events' => [
        'request.submitted' => 'Permintaan :code menunggu validasi Anda',
        'request.validated' => 'Permintaan :code telah divalidasi',
        'request.rejected' => 'Permintaan :code ditolak',
        'request.revision' => 'Permintaan :code dikembalikan untuk diperbaiki',
        'plan.submitted' => 'Rencana :code menunggu persetujuan Anda',
        'plan.approved' => 'Rencana :code disetujui',
        'plan.rejected' => 'Rencana :code ditolak dan kembali ke draf',
        'plan_change.requested' => 'Perubahan rencana :code menunggu keputusan Anda',
        'plan_change.approved' => 'Perubahan rencana :code disetujui',
        'plan_change.rejected' => 'Perubahan rencana :code ditolak',
        'plan_change.cancelled' => 'Perubahan rencana :code dibatalkan',
        // T-084: `:code` carries the rule and its summary, or the weekly headline numbers.
        'security.alert' => 'Peringatan keamanan :code',
        'security.weekly_report' => 'Laporan akses mingguan :code',
    ],
];
