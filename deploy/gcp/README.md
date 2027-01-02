# DMS on Google Cloud (temporary go-live host, APR-0017)

Cloud Run service `dms` (one container: nginx, php-fpm, queue worker, scheduler) + Cloud SQL PostgreSQL 17 `dms-db`
+ private bucket `<project>-dms-files` mounted at `backend/storage/app` + Secret Manager. Region `asia-southeast2`.
Everything is run by a person in Cloud Shell; nothing here creates cloud resources on its own.

| Piece | Name | Identity / credentials |
|---|---|---|
| Service | `dms` | SA `dms-run`: secrets `dms-app-key`, `dms-db-app-password` (runs as **dms_app** only; `start.sh` refuses an owner password) |
| Job | `dms-migrate` (`deploy/gcp/migrate.sh`) | SA `dms-migrate`: also `dms-db-owner-password` (migrate, `grants.sql`, `DmsSeeder`, optional `dms:bootstrap-admins`) |
| Job | `dms-retention` (`deploy/gcp/retention.sh`) | SA `dms-migrate`; started nightly by Cloud Scheduler (`RETENTION_IN_APP_SCHEDULER=false` in the service) |
| Database | `dms-db` / database `dms` | roles from `deploy/db/roles.sql`, adapted for Cloud SQL (no `ALTER ROLE` attributes; `GRANT dms_owner TO postgres`) |

## Every release
1. Build: `gcloud builds submit --config deploy/gcp/cloudbuild.yaml --substitutions=_TAG=$(git rev-parse --short HEAD) .`
2. Migrate: `gcloud run jobs update dms-migrate --image=<image:tag>` then `gcloud run jobs execute dms-migrate --wait`.
3. Deploy: `gcloud run deploy dms --image=<image:tag>` (same flags as the first deploy are kept).
4. Check (deploy/README.md): `/up` is 200; `/api/v1/plans/not-a-uuid` returns a plain 404 envelope without `exception`,
   `file` or `trace`; a failed login audit row shows the real client IP.

## First admins (once)
`dms:bootstrap-admins` creates one Super Admin and one Manager (different people) only while neither role has an
active holder. Passwords come from two temporary secrets mounted as `DMS_BOOTSTRAP_SUPER_ADMIN_PASSWORD` and
`DMS_BOOTSTRAP_MANAGER_PASSWORD`; both must be changed at first login. Remove the bootstrap variables and delete the
temporary secrets right after the run.
APR-0018: that Super Admin becomes the **primary Super Admin** (every web permission, locked against other admins).
Users sign in with their **username**: the part of the e-mail before `@` (e.g. `admin.satu`). `DmsSeeder` seeds no user
in production unless `DMS_SUPERADMIN_PASSWORD` is set; without it, it skips with a warning and the job does not fail.

## Forgotten password (break-glass)
For a user nobody else may reset (the primary Super Admin) or when no admin can sign in. Put the temporary password
in a secret, run the migrate job once with an overridden command, then delete the secret. The user must change it at
the next login; all of the user's tokens are revoked; the audit log gets `user.password_reset_break_glass`.
```bash
# 1. note the job's command and args, to restore them in step 4
gcloud run jobs describe dms-migrate --region asia-southeast2   --format="value(spec.template.spec.template.spec.containers[0].command,spec.template.spec.template.spec.containers[0].args)"
# 2. temporary password as a secret the job's SA may read
printf '%s' '<temporary password>' | gcloud secrets create dms-reset-password --data-file=-
gcloud secrets add-iam-policy-binding dms-reset-password --role=roles/secretmanager.secretAccessor   --member=serviceAccount:dms-migrate@<project>.iam.gserviceaccount.com
# 3. point the job at the reset (execute cannot override the command), run it once
gcloud run jobs update dms-migrate --region asia-southeast2   --update-secrets=DMS_RESET_PASSWORD=dms-reset-password:latest   --command=php --args=artisan,dms:reset-password,<username>,--force,--reason=<why>
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait
# 4. restore the job (command/args from step 1) and delete the secret
gcloud run jobs update dms-migrate --region asia-southeast2 --remove-secrets=DMS_RESET_PASSWORD   --command=<command from step 1> --args=<args from step 1, or "">
gcloud secrets delete dms-reset-password
```

## Rename a login (operator)
Usernames are fixed in the admin screens; `dms:rename-user` changes one, audited as `user.username_changed`. Same
job pattern as the reset, without a secret:
```bash
gcloud run jobs update dms-migrate --region asia-southeast2   --command=php --args="/var/www/backend/artisan,dms:rename-user,<old>,<new>,--force,--reason=<why>"
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/migrate.sh --args=""
```

## Reset vehicles, crew, locations and requests (pre-operational only)
`dms:reset-operational-data` deletes them **with all plans, trips and field records** and enters a complete invented
sample set. Users, roles, settings, customers, employees and the audit log stay; uploaded files stay in the bucket.
Back up first. The first run only counts; `RESET_CONFIRM=dms` runs it, in one transaction.
```bash
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/reset-data.sh --args=""
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait --update-env-vars=RESET_CONFIRM=dms
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/migrate.sh --args=""
```

## Remove locations that are not from the ERP
Run "Tarik semua data master" first, so that locations with the name of an ERP one are linked. Unused ones are deleted, ones with
only finished work are deactivated, ones still needed (home depot, `ERP_HOME_LOCATION_CODE`, open requests or trips) stay and are
listed with the reason. Back up first. The first run only lists; `REMOVE_CONFIRM=dms` runs it, in one transaction.
The job does not have the settings of the service: pass `ERP_HOME_LOCATION_CODE` along (`<code>` below), or that location is not protected.
`REMOVE_MOVE=GDG-1:GUDANG-1,GDG-2:GUDANG-2` first gives the vehicles, stops, trips and loading lines of a location to an ERP one, so that it
can go. The commas need another separator in gcloud: `--update-env-vars=^@^ERP_HOME_LOCATION_CODE=<code>@REMOVE_MOVE=<pairs>@REMOVE_CONFIRM=dms`.
```bash
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/remove-locations.sh --args=""
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait --update-env-vars=ERP_HOME_LOCATION_CODE=<code>
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait --update-env-vars=ERP_HOME_LOCATION_CODE=<code>,REMOVE_CONFIRM=dms
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/migrate.sh --args=""
```

## Remove the drivers and crew that are not from the ERP (once)
People never on a trip are deleted, ones on finished trips are deactivated, ones on an open trip stay; logins stay. Back up first.
`REMOVE_FROM_TRIPS=1` takes them off their trips first, so that they all go; those trips then need a driver from the ERP.
```bash
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/remove-manual-crew.sh --args=""
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait --update-env-vars=REMOVE_CONFIRM=dms
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/migrate.sh --args=""
```

## Remove the sample requests (once)
Deletes the made-up requests `CONTOH-REF-…` with their approval records (owner decision 2027-01-02); one that was planned, continued or got an attachment stays. Back up first.
```bash
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/remove-sample-requests.sh --args=""
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait
gcloud run jobs execute dms-migrate --region asia-southeast2 --wait --update-env-vars=REMOVE_CONFIRM=dms
gcloud run jobs update dms-migrate --region asia-southeast2 --command=/var/www/deploy/gcp/migrate.sh --args=""
```

## Connect STOCKWISE (once)
```bash
gcloud run services update dms --region asia-southeast2 \
  --update-env-vars=ERP_DRIVER=http,ERP_ALLOWED_HOSTS=stockwise-1031870546421.asia-southeast2.run.app
```
Then a Super Admin enters the base URL (`https://<host>/api/v1`), `bearer` and the API key under ERP integration > Connection.
Rights of the key: `warehouses.read`, `sales_orders.read`, `purchase_orders.read`, `stock.read`, `partners.read`, `items.read`, `masters.read` (unit conversion at loading), `organization.read` (sites and employees), `deliveries.update` (delivery steps, the only thing DMS writes; `ERP_DELIVERY_UPDATES=false` turns it off) and nothing else. Scheduled sync turns
CONFIRMED sales orders (`delivery_method` DELIVERY, not yet handed over) into requests when they are dated on or after
`ERP_ORDERS_FROM_DATE=YYYY-MM-DD` (DMS go-live). Without that date no order is read. `ERP_DEFAULT_DEPARTMENT_CODE` fills the department.
The warehouse comes from STOCKWISE: the ones that prepare the goods (`pickups`), and for other lines the `warehouse_code` of the line; link every warehouse.
Leave `ERP_HOME_LOCATION_CODE` unset (owner decision 2026-12-29): an order without a warehouse then waits as a draft for a person. Unknown customers and delivery
addresses of an order are copied into DMS; a vendor is matched by its STOCKWISE name in the ERP partner code of a location. The key never goes into an env variable, a file or a chat.

Purchase orders to vendors are **off**: STOCKWISE does not say which sales order they are for. `ERP_PURCHASE_ORDERS=true` turns every SENT one
into a pickup request; one that does not change after the switch is not read afterwards. Purchase pickups are entered by hand, or from a shortage at loading.

Warehouse transfers are built but **off** (only Sales Delivery and Purchase Pickup are in use). To switch them on: confirm which STOCKWISE
transfer statuses mean "goods still have to be moved", give the key `transfers.read`, set `ERP_TRANSFER_STATUSES=<status>[,<status>]`, and open `MOV` in
`frontend/src/pages/RequestModel.js`. Without `transfers.read` the whole sync fails. Transfers last changed before the switch are not read afterwards.

## Notes
- `max-instances=1`: one scheduler and one queue worker; the pilot load fits one instance. Raise only after moving
  the scheduler and worker out of the service.
- `min-instances=1` and `--no-cpu-throttling` (CPU always allocated) are **required**: the scheduler (`schedule:work`)
  runs the security alert engine every 5 minutes and the ERP pull; with request-only CPU or scale-to-zero they stop
  between requests (T-084 review T084-04). After an outage the engine looks back to its last run, at most 24 hours.
  Set both on the first deploy: `gcloud run services update dms --min-instances=1 --no-cpu-throttling`.
- `TRUSTED_PROXIES`: set to the address nginx sees as the peer of Cloud Run's front end, after checking a login
  failure audit row (`auth.login_failed`); never `*`.
- Backups: Cloud SQL daily backups plus an encrypted `pg_dump` kept outside GCP (the trial ends after 90 days).
  `APP_KEY` is kept apart from the backups (password manager).
