# Delivery status for the ERP

Read-only API of the DMS for the STOCKWISE team: how far the delivery of each sales order is. The ERP calls the DMS.

Since 2026-12-29 the DMS also reports each step itself to `POST /delivery-updates` of STOCKWISE, so reading this API is optional. `delivery_number` is the DMS trip number.
Sent are `ASSIGNED`, `PICKED_UP` (all goods recorded as loaded, and the loading check passed where one is required), `ON_THE_WAY`, `ARRIVED`, `DELIVERED` (also a partial delivery, named in `status_label`), `FAILED` and `CANCELLED`, with driver name and plate number.

## Call

```
GET https://<dms-host>/api/v1/erp/delivery-status
Authorization: Bearer dms_...
Accept: application/json
```

A DMS Super Admin makes the key under ERP integration > Connection > "Status pengiriman untuk ERP". It is shown once. A new key replaces the old one at once.
Keep it on the server; never put it in a browser or in source code.

| Parameter | Meaning |
|---|---|
| `so_number` | One sales order, exactly as numbered in STOCKWISE |
| `updated_since` | Only orders that changed at or after this time (ISO 8601 with offset, URL-encoded) |
| `page`, `per_page` | From 1; 50 rows by default, at most 100 |

Only sales orders that the DMS took from the ERP are listed. An order that is missing was not taken (for example not "Delivery by us", or dated before go-live).

## Answer

```json
{
  "data": [
    {
      "soNumber": "SO/XII/26/008",
      "requestNumber": "DR-000019",
      "status": "in_transit",
      "statusLabel": "Dalam perjalanan",
      "neededBy": "2026-12-26T10:00:00+00:00",
      "updatedAt": "2026-12-26T02:15:00+00:00",
      "deliveries": [
        {
          "tripNumber": "TR-000012",
          "date": "2026-12-26",
          "status": "in_transit",
          "statusLabel": "Dalam perjalanan",
          "departedAt": "2026-12-26T02:15:00+00:00",
          "arrivedAt": null,
          "completedAt": null
        }
      ]
    }
  ],
  "meta": { "page": 1, "per_page": 50, "total": 1, "last_page": 1 }
}
```

Times are ISO 8601 with offset. `deliveries` has one entry per trip and is empty until the plan is approved.

| `status` | `statusLabel` | Meaning |
|---|---|---|
| `received` | Diterima DMS | The order is in the DMS, not approved yet |
| `approved` | Disetujui | Approved, not on an approved plan yet |
| `scheduled` | Dijadwalkan | On an approved trip |
| `in_transit` | Dalam perjalanan | The driver recorded the departure |
| `arrived` | Tiba di customer | The driver recorded the arrival |
| `unconfirmed` | Truk kembali, hasil belum dicatat | The truck is back, but no delivery result was recorded |
| `delivered` | Terkirim | Everything was delivered |
| `partially_delivered` | Terkirim sebagian | Part was delivered; the rest failed, is still planned or is not planned yet |
| `failed` | Gagal dikirim | Nothing was delivered |
| `rejected` | Ditolak | Rejected in the DMS |
| `cancelled` | Dibatalkan | Cancelled in the DMS |

Show an unknown `status` by its `statusLabel`: more may be added.

## Polling

Every 5 to 10 minutes, call with `updated_since` set to the start of the last successful run minus 10 minutes, read all pages, and store by `soNumber`.
A row can come back unchanged; that is harmless.

## Errors

| HTTP | Reason |
|---|---|
| 401 | Key missing, wrong, replaced or revoked |
| 422 | A parameter is not valid |
| 429 | More than 60 calls a minute; wait for `Retry-After` seconds |
