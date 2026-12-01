Shipment Subsystem (basic implementation)

Files added:
- db/schema_shipments.sql        -- SQL to create necessary tables
- db/migrate_add_event_notified.sql -- notification flag migration note
- api/config.php                -- PDO helper; configure DB credentials via env or edit file
- api/shipments.php             -- Basic REST-like API: create_shipment, add_event, upload_pod, add_pickup_point, update_status, get/list
- api/notify.php                -- simple notification sender (email + optional in-app insert)
- api/serve_pod.php             -- secure POD file serving endpoint
- api/WEBHOOKS.md               -- webhook integration documentation
- public/shipments_ui.php       -- Buyer-facing shipment viewer
- public/seller_shipments.php   -- Seller UI to add logistics events
- public/admin_pickup_points.php -- Admin UI to manage pickup points
- public/admin_shipment_edit.php -- Admin shipment status updater
- public/delivery_confirm.php   -- Delivery confirmation with signature capture
- scripts/notify_worker.php     -- example worker to poll events and send notifications
- scripts/smoke_test.ps1        -- PowerShell smoke test script

Quick start (on Windows/XAMPP):
1. Import schema into MySQL (phpMyAdmin or CLI):

```sql
SOURCE "c:/xampp1/htdocs/online auction system/db/schema_shipments.sql";
```

2. Configure DB credentials: set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` as environment variables or edit `api/config.php`.

3. Example API calls:

Create shipment (curl):
```bash
curl -X POST "http://localhost/online%20auction%20system/api/shipments.php?action=create_shipment" \
  -H "Content-Type: application/json" \
  -d '{"order_id":123,"seller_id":2,"buyer_id":5,"delivery_address":"Mtaa 123, Dar","shipping_option":"seller_arranged","cost":1500}'
```

Add event (curl):
```bash
curl -X POST "http://localhost/online%20auction%20system/api/shipments.php?action=add_event" \
  -H "Content-Type: application/json" \
  -d '{"shipment_id":1,"status":"IN_TRANSIT","note":"Left depot","actor_type":"seller","actor_id":2}'
```

Get shipment:
```bash
http://localhost/online%20auction%20system/api/shipments.php?id=1
```

Notes & next steps:
- Add authentication/authorization to API endpoints.
- Implement background job worker for notifications.
- Add file upload handling for proof-of-delivery and store files safely.
- Integrate UI into your site's templates and style.
- Provide webhook endpoint and API keys for future carrier integrations.

Additional components added:
- `api/notify.php` -- simple notification sender (email + optional in-app insert)
- `scripts/notify_worker.php` -- example worker to poll events and call notify
- `public/admin_pickup_points.php` -- admin UI to manage pickup points
- `api/shipments.php?action=upload_pod` -- multipart endpoint to upload proof-of-delivery
- `public/admin_pickup_points.php` -- manage pickup points
- `public/admin_shipment_edit.php` -- manually update shipment status
- `public/delivery_confirm.php` -- delivery confirmation with signature capture
- `api/serve_pod.php` -- secure POD file serving endpoint

See `api/WEBHOOKS.md` for integration/webhook contracts.

Running the notify worker (cron or scheduled task):

```bash
php "c:/xampp1/htdocs/online auction system/scripts/notify_worker.php"
```

Uploading POD (example using curl):

```bash
curl -X POST "http://localhost/online%20auction%20system/api/shipments.php?action=upload_pod" \
  -F "shipment_id=1" \
  -F "actor_id=2" \
  -F "actor_type=driver" \
  -F "pod_file=@/path/to/photo.jpg"
```

Notes:
- `scripts/notify_worker.php` tries to find buyer email in a `users` table or `shipments.meta.buyer_email`. Adjust as needed.
- Notification SMTP: to use PHPMailer install Composer and run `composer require phpmailer/phpmailer`, then set env vars `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_FROM`.
- API authentication: set `API_KEYS` (comma-separated) or `API_KEY` environment variable. API write endpoints require `X-API-KEY` header or `api_key` param.
- Secure uploads: uploaded POD files are stored in `uploads/pod/` and protected with `.htaccess`; use `api/serve_pod.php?id={pod_id}` with an API key to serve files.
- Secure all admin and API endpoints before deploying.

Smoke test (PowerShell):
```powershell
# from project root
powershell -ExecutionPolicy Bypass -File scripts/smoke_test.ps1
```

Delivery confirmation (mobile): open `public/delivery_confirm.php` in browser; the form will prompt for API key to upload POD.
