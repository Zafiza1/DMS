<?php

/** ERP pull settings (ADR-0005). Connection details (URL, secret) live in `erp_connections`, never here. */
return [
    'driver' => env('ERP_DRIVER', 'mock'),

    'system' => env('ERP_SYSTEM', 'ERP-A'),

    /**
     * Connection security (ADR-0005 D9). Set by devops in the server environment, never from the UI.
     * `ERP_ALLOWED_HOSTS`: comma separated `host` or `host:port`; EMPTY DENIES EVERYTHING. A bare host allows the
     * default port only (443; also 80 where plain http is permitted, i.e. the local environment).
     */
    'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('ERP_ALLOWED_HOSTS', ''))))),

    /** Pre-go-live demo only: lets the mock driver run when APP_ENV=production (otherwise ERP_MOCK_IN_PRODUCTION). */
    'allow_mock_in_production' => (bool) env('ERP_ALLOW_MOCK_IN_PRODUCTION', false),

    'http' => [
        'connect_timeout' => 10,
        'timeout' => 30,
        /** Hard cap on the bytes read from the wire and, separately, on the decompressed body. */
        'max_body_bytes' => 6 * 1024 * 1024,
        'max_json_depth' => 16,
    ],

    /** STOCKWISE orders dated from this day on (`YYYY-MM-DD`, the DMS go-live date) are taken. Not set or not a date: none. */
    'orders_from_date' => env('ERP_ORDERS_FROM_DATE'),

    /** Reports the delivery steps of sales orders to STOCKWISE (owner decision 2026-12-29). Needs the right `deliveries.update`. */
    'delivery_updates' => (bool) env('ERP_DELIVERY_UPDATES', true),

    /** ERP document type to DMS request type code (ADR-0005 D1). Any other type is skipped as UNMAPPED_DOC_TYPE. */
    'doc_types' => ['SO' => 'DLV', 'PO' => 'PUP', 'TRF' => 'MOV'],

    /**
     * Whether purchase orders to vendors are read. Off (owner decision 2026-12-28): the PO the DMS works with is the
     * customer's, which comes with the sales order.
     */
    'purchase_orders' => (bool) env('ERP_PURCHASE_ORDERS', false),

    /**
     * STOCKWISE transfer statuses (comma separated) whose goods still have to be moved. Empty: transfers are off and never
     * read (owner decision 2026-12-28: only Sales Delivery and Purchase Pickup are in use for now).
     */
    'transfer_statuses' => array_values(array_filter(array_map('trim', explode(',', (string) env('ERP_TRANSFER_STATUSES', ''))))),

    /**
     * An ERP document carries no department and no own site. Requests created from it use this department (code in
     * `departments`) and this location (code in `locations`) as the company's own stop. Not set: the request stays
     * a draft and `ERP_NEEDS_COMPLETION` names the missing field.
     */
    'default_department_code' => env('ERP_DEFAULT_DEPARTMENT_CODE'),
    'home_location_code' => env('ERP_HOME_LOCATION_CODE'),

    /**
     * ERP departments whose employees become crew in the master data pull (owner decision 2026-12-30). DRIVER DIREKTUR is
     * left out on purpose: no delivery driver.
     */
    'crew_departments' => ['driver' => ['DRIVER'], 'helper' => ['HELPER']],

    /** Shown as the requester of a request that came from the ERP. */
    'requester_name' => 'ERP',

    'mock_path' => storage_path('app/erp-mock'),

    'page_size' => 100,
    'max_pages' => 20,
    'max_documents' => 2000,
    'overlap_minutes' => 5,
    'future_tolerance_minutes' => 10,

    /**
     * PC-07 anomaly hints (a warning and a provenance flag, never a block): a request from the ERP whose total weight or
     * a line quantity is above these values, or whose partner is new or not in the location master, is listed for the Manager.
     */
    'anomaly' => [
        'max_total_weight_kg' => (float) env('ERP_ANOMALY_MAX_WEIGHT_KG', 30000),
        'max_line_qty' => (float) env('ERP_ANOMALY_MAX_LINE_QTY', 10000),
    ],

    /** A run with no heartbeat for this long is abandoned and may be taken over (ADR-0005 D3). */
    'stale_run_seconds' => 900,
];
