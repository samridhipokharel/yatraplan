# YatraPlan – Explore Nepal, Plan Your Journey

A responsive tourism and trekking project built with PHP, MySQL, Bootstrap 5, JavaScript, Leaflet, and OpenStreetMap. The destination catalogue is included as local PHP data; account registration, trip saving, and contact messages use MySQL.

## Run with XAMPP

1. Copy the project folder into `C:\xampp\htdocs\YatraPlan`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, choose **Import**, and import `database/database.sql`.
4. Visit `http://localhost/YatraPlan/`.
5. Create an account to save trip ideas. Contact form messages are stored in the `contact_messages` table; this demo does not send email.

The default database settings are `127.0.0.1`, database `yatraplan`, user `root`, and an empty password, which match a typical local XAMPP installation. Override them with `YATRAPLAN_DB_HOST`, `YATRAPLAN_DB_NAME`, `YATRAPLAN_DB_USER`, and `YATRAPLAN_DB_PASSWORD` environment variables when needed.

If you created the database before the contact-phone field was added, import `database/migrate_contact_phone.sql` once in phpMyAdmin.

Existing databases should also import `database/migrate_bookings.sql` and then `database/migrate_booking_options.sql` once. New databases created from `database/database.sql` already include these tables and columns.

Import `database/migrate_booking_payments.sql` once to enable gateway payment records on an existing database. New databases created from `database/database.sql` already include this table.

Existing databases must then import `database/migrate_admin_features.sql` once to enable account suspension, guide availability, vehicle inventory, and vehicle reservations. Preserve existing records; do not re-import the base schema into a database already in use.

Import `database/migrate_gear_shop.sql` once to enable the gear-request shop on an existing database. New databases created from `database/database.sql` already include this table.

## Included features

- Nepal destination browsing, search, experience and duration filters, destination detail pages, and an interactive all-destinations map.
- Simple trip recommendations, sign-up/login, and saved trip ideas.
- A protected admin dashboard for adding and editing destinations, editing guides and saved trips, managing guest bookings and payment records, searching/exporting bookings, viewing reservation analytics, editing user names/emails, suspending/reactivating accounts, permanently deleting accounts with their saved trips, and editing guide and vehicle availability.
- Guest reservation requests with optional local guide fees, Sumo/bus/bike/car preferences, and a complimentary first-aid kit for trekking trips. eSewa and Khalti use hosted sandbox checkout with server-side verification; Fonepay and Visa remain unavailable until their merchant checkout documentation and supported card processing are confirmed. No card data is collected or stored by YatraPlan.
- Trek gear suggestions for first-aid kits and clothing, with manual purchase requests that admins can track. Listings do not claim live sellers, prices, or stock; confirm these directly before purchase. No online payment is collected.
- Vehicle availability is checked when a reservation is requested and confirmed. Sample fleet sizes and seat capacities are illustrative; replace them with verified operating inventory before accepting bookings.
- A signed-in account page for changing a password after verifying the current password.
- Trip budget estimates and a Leaflet map with approximate destination connections.
- Contact form with server-side validation and CSRF protection.
- A responsive animated illustration of two trekking companions on the homepage.
- A USD/NPR budget display and editable-rate currency converter.
- Sample guide profiles with introduction-request forms.

The budget and route values are illustrative planning estimates, not live prices, turn-by-turn directions, or safety advice. Check current permits, conditions, and travel guidance before setting out. Photography and font assets load from Unsplash and Google Fonts; map tiles are provided by OpenStreetMap.

The USD-to-NPR reference rate and guide profiles are sample project data. Replace the rate with a current value and replace masked phone numbers and sample guide details with verified information and the guides’ permission before publishing.

## Payment checkout configuration

The payment form charges the full booking estimate when a reservation request is submitted. The configured sandbox rate defaults to **NPR 500 per USD** and is separate from the site's planning/reference rate. Destination and guide prices are illustrative, and vehicle costs are not included; live checkout is therefore blocked by default.

Configure payment settings as environment variables for the PHP/Apache process. Do not put merchant secrets in source code, commit them, or send them in chat:

- `YATRAPLAN_PAYMENT_MODE=sandbox`
- `YATRAPLAN_PAYMENT_NPR_PER_USD=500`
- `YATRAPLAN_BASE_URL=http://localhost/YatraPlan` (optional for local sandbox; required as the public HTTPS site URL in production)
- `YATRAPLAN_ESEWA_PRODUCT_CODE=EPAYTEST` and `YATRAPLAN_ESEWA_SECRET_KEY` (eSewa sandbox merchant settings)
- `YATRAPLAN_KHALTI_SECRET_KEY` (Khalti sandbox key)

The eSewa and Khalti options stay disabled until their server-side keys are configured. Production mode also requires a public HTTPS base URL, a non-test eSewa product code, and `YATRAPLAN_LIVE_PRICES_CONFIRMED=1`. Set that last flag only after replacing the illustrative booking prices and confirming any excluded transport charges. Keep production credentials and the mode in the server environment, not this repository.

Fonepay and Visa are shown as unavailable until the official Fonepay merchant checkout guide confirms the integration and whether the merchant account supports hosted Visa card checkout. Provide the guide to implement those methods; do not send credentials. See the [eSewa ePay documentation](https://developer.esewa.com.np/pages/Epay) and [Khalti ePayment documentation](https://docs.khalti.com/khalti-epayment/).

## Admin access

The admin dashboard is available at `admin.php` only to accounts with the administrator role. To grant access, first register the intended account, then run this command from the project directory using XAMPP PHP:

```powershell
C:\xampp\php\php.exe tools\grant-admin.php admin@example.com
```

Replace the example address with the registered account's email. Sign out and sign back in afterward. The command can only be run with PHP CLI; it does not create or expose a default password. Existing databases created before the admin panel must import `database/migrate_admin_role.sql` once. To use the editing controls, also import `database/migrate_admin_editing.sql` once. Both migrations are one-time operations.