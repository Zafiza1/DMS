<?php

/** ERP pull settings (ADR-0005). Connection details (URL, secret) live in `erp_connections`, never here. */
return [
    'driver' => env('ERP_DRIVER', 'mock'),

    'system' => env('ERP_SYSTEM', 'ERP-A'),

    /** ERP document type to DMS request type code (ADR-0005 D1). Any other type is skipped as UNMAPPED_DOC_TYPE. */
    'doc_types' => ['SO' => 'DLV', 'PO' => 'PUP'],

    /**
     * An ERP document carries no department and no own site. Requests created from it use this department (code in
     * `departments`) and this location (code in `locations`) as the company's own stop. Not set: the request stays
     * a draft and `ERP_NEEDS_COMPLETION` names the missing field.
     */
    'default_department_code' => env('ERP_DEFAULT_DEPARTMENT_CODE'),
    'home_location_code' => env('ERP_HOME_LOCATION_CODE'),

    /** Shown as the requester of a request that came from the ERP. */
    'requester_name' => 'ERP',

    'mock_path' => storage_path('app/erp-mock'),

    'page_size' => 100,
    'max_pages' => 20,
    'max_documents' => 2000,
    'overlap_minutes' => 5,
    'future_tolerance_minutes' => 10,

    /** A run with no heartbeat for this long is abandoned and may be taken over (ADR-0005 D3). */
    'stale_run_seconds' => 900,
];
