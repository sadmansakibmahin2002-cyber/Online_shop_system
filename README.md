# FreshCart grocery shop

Responsive grocery storefront backed by PHP and MySQL. Shoppers can browse category aisles, search products, see out-of-stock items, add or remove basket items, and place guest orders with cash on delivery or SSLCommerz sandbox payment. The server recalculates totals and validates inventory during checkout.

## Run locally

1. Install PHP 8+ with PDO MySQL and cURL, plus MySQL 8+ (XAMPP/WAMP works).
2. Start Apache and MySQL.
3. Import `database.sql` in phpMyAdmin or MySQL.
4. Put this folder in the web document root and open it through the local server.
5. Defaults: database `freshcart`, user `root`, blank password. Configure `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` as server environment variables if needed.

## Admin dashboard

Open admin.php. The demo credentials admin / admin123 work only from localhost. Configure ADMIN_USERNAME and ADMIN_PASSWORD in the server environment for any other host.

The dashboard provides sales trends, low-stock monitoring, searchable orders and products, CSV order export, product and category create/edit tools, inventory updates, archiving, order details, fulfillment status updates, and COD payment tracking.

## SSLCommerz sandbox

Set `SSLCOMMERZ_STORE_ID` and `SSLCOMMERZ_STORE_PASSWORD` to sandbox credentials. The sample `testbox` / `qwerty` values are local demo defaults. Set `APP_BASE_URL` to the public application URL without a trailing slash. Hosted checkout callbacks need a publicly reachable HTTPS URL, so localhost alone cannot receive them. COD works locally. Never use sandbox credentials for live payments.

Delivery costs BDT 60 and becomes free at BDT 1,500. Products, prices, and inventory are managed from the admin dashboard or the `products` table.
