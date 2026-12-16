<?php

/** Field app server settings (ADR-0006). */
return [
    /**
     * PC-09: minimum PWA version. When set (for example "1.4.0") the field app sends it in `X-Client-Version`; an older
     * or missing value is refused with 426 `CLIENT_TOO_OLD` on `POST /auth/field-login` and every `/field/*` route.
     * Not set: no gate. Raise it only for a security-critical release.
     */
    'min_client_version' => env('FIELD_MIN_CLIENT_VERSION'),
];
