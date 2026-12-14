# Host setup (PHP 8 + MySQL + HTTPS host)
1. In your host's control panel create a **MySQL database + user**. Note: host name, database name, username, password.
2. Open the host's **phpMyAdmin**, select that database, **Import** `schema_host.sql`.
3. Edit `app/config.php` with the four values from step 1. Set TZ to your timezone.
4. Upload the **contents of the `app` folder** into `htdocs` / `public_html` (File Manager or FTP). Include the hidden `.htaccess`.
5. Make sure HTTPS is on (free SSL in the host panel). Open `https://YOUR-SITE/setup_admin.php`, create your admin (10+ char password). The file deletes itself; if it still exists, delete it.
6. Log in at `https://YOUR-SITE/login.php`, then: Settings (set check time) > Monitors (create accounts) > Students > Gadgets > print QR labels.
7. Monitors open `https://YOUR-SITE/login.php` on their phones > Scan Gadget.
8. Back up monthly: phpMyAdmin > Export.
