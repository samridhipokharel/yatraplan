<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/guides.php';

if (empty($_SESSION['user'])) {
    $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Log in with an administrator account to open the dashboard.'];
    header('Location: admin-login.php');
    exit;
}

$pageTitle = 'Admin dashboard';
$activePage = 'admin';
$adminError = '';
$actionError = '';
$isAdmin = false;
$statuses = ['New', 'In progress', 'Resolved'];
$bookingStatuses = ['Requested', 'Confirmed', 'Cancelled'];
$paymentMethods = ['Unspecified', 'eSewa', 'Khalti', 'Fonepay', 'Visa', 'Cash', 'Bank transfer', 'Other'];
$paymentStatuses = ['Pending', 'Paid', 'Failed', 'Refunded'];
$gearStatuses = ['Requested', 'Contacted', 'Cancelled'];

function admin_input_string(array $input, string $name): string
{
    return isset($input[$name]) && is_string($input[$name]) ? trim($input[$name]) : '';
}

function admin_post_string(string $name): string
{
    return admin_input_string($_POST, $name);
}

function admin_post_integer(string $name)
{
    $value = admin_post_string($name);
    return $value === '' ? false : filter_var($value, FILTER_VALIDATE_INT);
}

function admin_post_float(string $name)
{
    $value = admin_post_string($name);
    return $value === '' ? false : filter_var($value, FILTER_VALIDATE_FLOAT);
}

function admin_csv_value($value): string
{
    $value = (string) $value;
    return preg_match('/^\s*[=+\-@]/', $value) ? "'" . $value : $value;
}

try {
    $roleStatement = db()->prepare('SELECT is_admin, is_active FROM users WHERE id = :id LIMIT 1');
    $roleStatement->execute(['id' => (int) $_SESSION['user']['id']]);
    $currentAccount = $roleStatement->fetch();
    $isAdmin = $currentAccount && (bool) $currentAccount['is_admin'];
    if (!$currentAccount || !(bool) $currentAccount['is_active']) {
        unset($_SESSION['user']);
        $_SESSION['flash'] = ['type' => 'warning', 'message' => 'This account is inactive. Contact an administrator for help.'];
        header('Location: admin-login.php');
        exit;
    }
} catch (PDOException $exception) {
    http_response_code(503);
    $adminError = 'Admin access could not be verified. Check the database connection and run database/migrate_admin_role.sql if this database predates the admin dashboard.';
}

if (!$adminError && !$isAdmin) {
    http_response_code(403);
    require __DIR__ . '/header.php';
    ?>
    <section class="section-space">
        <div class="container">
            <div class="alert alert-danger" role="alert">This account does not have administrator access.</div>
            <a class="btn btn-outline-dark rounded-pill px-4" href="trip-planner.php">Back to trip planner</a>
        </div>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

$destinations = get_destinations();
$guides = get_guides();
$bookingSearch = substr(admin_input_string($_GET, 'booking_search'), 0, 120);
$bookingStatusFilter = admin_input_string($_GET, 'booking_status');
if (!in_array($bookingStatusFilter, $bookingStatuses, true)) {
    $bookingStatusFilter = '';
}
$bookingConditions = [];
$bookingParams = [];
if ($bookingStatusFilter !== '') {
    $bookingConditions[] = 'status = :booking_status';
    $bookingParams['booking_status'] = $bookingStatusFilter;
}
if ($bookingSearch !== '') {
    $bookingConditions[] = 'CONCAT(guest_name, " ", guest_email, " ", destination_slug, " ", id) LIKE :booking_search';
    $bookingParams['booking_search'] = '%' . $bookingSearch . '%';
}
$bookingWhere = $bookingConditions ? ' WHERE ' . implode(' AND ', $bookingConditions) : '';
$exportBookings = admin_input_string($_GET, 'export_bookings') === 'csv';
if ($exportBookings) {
    try {
        $export = db()->prepare(
            'SELECT id, destination_slug, guest_name, guest_email, guest_phone, start_date, days, travelers,
                    guide_name, guide_daily_rate, guide_total, vehicle_type, vehicle_units_reserved,
                    first_aid_kit, estimated_total, status, payment_method, payment_status, created_at
             FROM bookings' . $bookingWhere . ' ORDER BY created_at DESC'
        );
        $export->execute($bookingParams);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="yatraplan-bookings.csv"');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('Could not open CSV output stream.');
        }
        fputcsv($output, ['Booking ID', 'Destination slug', 'Guest name', 'Email', 'Phone', 'Start date', 'Days', 'Travelers', 'Guide', 'Guide daily rate USD', 'Guide total USD', 'Vehicle', 'Reserved vehicle units', 'First-aid kit', 'Estimate USD', 'Booking status', 'Payment method', 'Payment status', 'Created at']);
        foreach ($export->fetchAll(PDO::FETCH_NUM) as $row) {
            fputcsv($output, array_map('admin_csv_value', $row));
        }
        fclose($output);
        exit;
    } catch (PDOException $exception) {
        http_response_code(503);
        exit('Booking export failed. Check the database connection and migration.');
    } catch (RuntimeException $exception) {
        http_response_code(500);
        exit('Booking export failed because the CSV stream could not be opened.');
    }
}
$editDestinationSlug = admin_input_string($_GET, 'edit_destination') ?: admin_post_string('destination_slug');
$editGuideSlug = admin_input_string($_GET, 'edit_guide') ?: admin_post_string('guide_slug');
$editTripId = filter_var(admin_input_string($_GET, 'edit_trip') ?: admin_post_string('trip_id'), FILTER_VALIDATE_INT) ?: 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $actionError = 'Your form session expired. Refresh the dashboard and try again.';
    } else {
        $action = admin_post_string('action');
        if ($action === 'create_destination') {
            $slug = strtolower(admin_post_string('slug'));
            $name = admin_post_string('name');
            $region = admin_post_string('region');
            $category = admin_post_string('category');
            $difficulty = admin_post_string('difficulty');
            $days = admin_post_integer('days');
            $price = admin_post_integer('price');
            $rating = admin_post_float('rating');
            $latitude = admin_post_float('latitude');
            $longitude = admin_post_float('longitude');
            $altitude = admin_post_string('altitude');
            $bestTime = admin_post_string('best_time');
            $image = admin_post_string('image');
            $imageScheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
            $intro = admin_post_string('intro');
            $description = admin_post_string('description');
            $tags = array_values(array_filter(array_map('trim', explode(',', admin_post_string('tags'))), static function (string $tag): bool {
                return $tag !== '';
            }));
            $tagsWithinLimits = count($tags) >= 1
                && count($tags) <= 10
                && max(array_map('strlen', $tags)) <= 60;

            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 80 || isset($destinations[$slug])) {
                $actionError = 'Choose a unique URL slug using lowercase letters, numbers, and hyphens.';
            } elseif ($name === '' || strlen($name) > 100 || $region === '' || strlen($region) > 150) {
                $actionError = 'Place name and region are required and must fit their field limits.';
            } elseif (!in_array($category, ['Trekking', 'Culture', 'Wildlife', 'City & Nature', 'Nature'], true)) {
                $actionError = 'Choose a valid place category.';
            } elseif (!in_array($difficulty, ['Easy', 'Moderate', 'Challenging'], true)) {
                $actionError = 'Choose a valid difficulty level.';
            } elseif ($days === false || $days < 1 || $days > 30 || $price === false || $price < 0 || $price > 100000 || $rating === false || $rating < 0 || $rating > 5) {
                $actionError = 'Days must be 1–30, price 0–100,000 USD, and rating 0–5.';
            } elseif ($latitude === false || $latitude < -90 || $latitude > 90 || $longitude === false || $longitude < -180 || $longitude > 180) {
                $actionError = 'Enter valid latitude and longitude coordinates.';
            } elseif (!filter_var($image, FILTER_VALIDATE_URL) || !in_array($imageScheme, ['http', 'https'], true) || strlen($image) > 500) {
                $actionError = 'Enter an HTTP or HTTPS image URL up to 500 characters.';
            } elseif ($intro === '' || strlen($intro) > 600 || $description === '' || strlen($description) > 5000) {
                $actionError = 'A place introduction and description are required and must fit their field limits.';
            } elseif (!$tagsWithinLimits || strlen($bestTime) > 100 || strlen($altitude) > 50) {
                $actionError = 'Add 1–10 tags and keep the best-time and altitude fields within their limits.';
            } else {
                try {
                    save_content_override('destination', $slug, [
                        'name' => $name,
                        'region' => $region,
                        'category' => $category,
                        'days' => $days,
                        'difficulty' => $difficulty,
                        'price' => $price,
                        'altitude' => $altitude,
                        'rating' => $rating,
                        'image' => $image,
                        'intro' => $intro,
                        'description' => $description,
                        'best_time' => $bestTime,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'tags' => $tags,
                    ]);
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'New place added to the destination catalogue.'];
                    header('Location: admin.php?edit_destination=' . rawurlencode($slug) . '#destinations');
                    exit;
                } catch (PDOException $exception) {
                    $actionError = 'The new place could not be saved. Check the content_overrides table and database connection.';
                } catch (JsonException $exception) {
                    $actionError = 'Place details could not be encoded. Check the submitted characters and try again.';
                }
            }
        } elseif ($action === 'update_destination') {
            $slug = admin_post_string('destination_slug');
            if (!isset($destinations[$slug])) {
                $actionError = 'Choose a destination from the catalogue.';
            } else {
                $updated = $destinations[$slug];
                $name = admin_post_string('name');
                $region = admin_post_string('region');
                $category = admin_post_string('category');
                $difficulty = admin_post_string('difficulty');
                $days = admin_post_integer('days');
                $price = admin_post_integer('price');
                $latitude = admin_post_float('latitude');
                $longitude = admin_post_float('longitude');
                $image = admin_post_string('image');
                $imageScheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
                $tags = array_values(array_filter(array_map('trim', explode(',', admin_post_string('tags'))), static function (string $tag): bool {
                    return $tag !== '';
                }));
                $tagsWithinLimits = count($tags) >= 1
                    && count($tags) <= 10
                    && max(array_map('strlen', $tags)) <= 60;

                if ($name === '' || strlen($name) > 100 || $region === '' || strlen($region) > 150) {
                    $actionError = 'Destination name and region are required and must fit their field limits.';
                } elseif (!in_array($category, ['Trekking', 'Culture', 'Wildlife', 'City & Nature', 'Nature'], true)) {
                    $actionError = 'Choose a valid destination category.';
                } elseif (!in_array($difficulty, ['Easy', 'Moderate', 'Challenging'], true)) {
                    $actionError = 'Choose a valid difficulty level.';
                } elseif ($days === false || $days < 1 || $days > 30 || $price === false || $price < 0 || $price > 100000) {
                    $actionError = 'Days must be 1–30 and the estimated price must be between 0 and 100,000 USD.';
                } elseif ($latitude === false || $latitude < -90 || $latitude > 90 || $longitude === false || $longitude < -180 || $longitude > 180) {
                    $actionError = 'Enter valid latitude and longitude coordinates.';
                } elseif (!filter_var($image, FILTER_VALIDATE_URL) || !in_array($imageScheme, ['http', 'https'], true) || strlen($image) > 500) {
                    $actionError = 'Enter an HTTP or HTTPS image URL up to 500 characters.';
                } elseif (strlen(admin_post_string('intro')) > 600 || admin_post_string('intro') === '' || strlen(admin_post_string('description')) > 5000 || admin_post_string('description') === '') {
                    $actionError = 'A destination intro and description are required and must fit their field limits.';
                } elseif (!$tagsWithinLimits || strlen(admin_post_string('best_time')) > 100 || strlen(admin_post_string('altitude')) > 50) {
                    $actionError = 'Add 1–10 tags and keep the best-time and altitude fields within their limits.';
                } else {
                    $updated['name'] = $name;
                    $updated['region'] = $region;
                    $updated['category'] = $category;
                    $updated['difficulty'] = $difficulty;
                    $updated['days'] = $days;
                    $updated['price'] = $price;
                    $updated['latitude'] = $latitude;
                    $updated['longitude'] = $longitude;
                    $updated['image'] = $image;
                    $updated['intro'] = admin_post_string('intro');
                    $updated['description'] = admin_post_string('description');
                    $updated['best_time'] = admin_post_string('best_time');
                    $updated['altitude'] = admin_post_string('altitude');
                    $updated['tags'] = $tags;
                    try {
                        save_content_override('destination', $slug, $updated);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Destination details updated.'];
                        header('Location: admin.php?edit_destination=' . rawurlencode($slug) . '#destinations');
                        exit;
                    } catch (PDOException $exception) {
                        $actionError = 'Destination changes could not be saved. Check the database migration and connection.';
                    } catch (JsonException $exception) {
                        $actionError = 'Destination text could not be encoded. Check the submitted characters and try again.';
                    }
                }
            }
        } elseif ($action === 'update_guide') {
            $slug = admin_post_string('guide_slug');
            if (!isset($guides[$slug])) {
                $actionError = 'Choose a guide from the sample profile list.';
            } else {
                $updated = $guides[$slug];
                $name = admin_post_string('name');
                $home = admin_post_string('home');
                $experience = admin_post_integer('experience');
                $dailyRate = admin_post_integer('daily_rate');
                $image = admin_post_string('image');
                $imageScheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
                $languages = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', admin_post_string('languages')) ?: []), static function (string $item): bool {
                    return $item !== '';
                }));
                $specialties = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', admin_post_string('specialties')) ?: []), static function (string $item): bool {
                    return $item !== '';
                }));
                $selectedDestinations = $_POST['destinations'] ?? [];
                if (!is_array($selectedDestinations)) {
                    $selectedDestinations = [];
                }
                $contactNumber = admin_post_string('contact_number');
                $contactDigits = preg_replace('/\D+/', '', $contactNumber);
                $isMaskedNumber = stripos($contactNumber, 'x') !== false
                    && preg_match('/^[+0-9Xx\s().-]{7,30}$/', $contactNumber);
                $phoneIsValid = $contactNumber === '' || $isMaskedNumber || (
                    preg_match('/^\+?[0-9][0-9\s().-]{6,24}$/', $contactNumber)
                    && strlen($contactDigits) >= 7
                    && strlen($contactDigits) <= 15
                );

                if ($name === '' || strlen($name) > 100 || $home === '' || strlen($home) > 150) {
                    $actionError = 'Guide name and home location are required and must fit their field limits.';
                } elseif ($experience === false || $experience < 0 || $experience > 80 || $dailyRate === false || $dailyRate < 0 || $dailyRate > 100000) {
                    $actionError = 'Enter valid years of experience and a daily rate between 0 and 100,000 USD.';
                } elseif (!$languages || count($languages) > 10 || !$specialties || count($specialties) > 12) {
                    $actionError = 'Add 1–10 languages and 1–12 specialties.';
                } elseif (strlen(admin_post_string('bio')) < 10 || strlen(admin_post_string('bio')) > 1200 || strlen(admin_post_string('quote')) > 300) {
                    $actionError = 'Guide bio must be 10–1,200 characters and the quote no longer than 300 characters.';
                } elseif (!$phoneIsValid || strlen($contactNumber) > 30) {
                    $actionError = 'Enter a valid guide phone number, a masked placeholder, or leave it blank.';
                } elseif (!filter_var($image, FILTER_VALIDATE_URL) || !in_array($imageScheme, ['http', 'https'], true) || strlen($image) > 500) {
                    $actionError = 'Enter an HTTP or HTTPS image URL up to 500 characters.';
                } elseif (count(array_filter($selectedDestinations, static function ($selectedDestination) use ($destinations): bool {
                    return !is_string($selectedDestination) || !isset($destinations[$selectedDestination]);
                })) > 0) {
                    $actionError = 'Choose only destinations in the catalogue.';
                } else {
                    $updated['name'] = $name;
                    $updated['home'] = $home;
                    $updated['experience'] = $experience;
                    $updated['daily_rate'] = $dailyRate;
                    $updated['languages'] = $languages;
                    $updated['specialties'] = $specialties;
                    $updated['destinations'] = array_values(array_unique($selectedDestinations));
                    $updated['bio'] = admin_post_string('bio');
                    $updated['quote'] = admin_post_string('quote');
                    $updated['contact_number'] = $contactNumber;
                    $updated['image'] = $image;
                    try {
                        save_content_override('guide', $slug, $updated);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Guide profile updated.'];
                        header('Location: admin.php?edit_guide=' . rawurlencode($slug) . '#guides');
                        exit;
                    } catch (PDOException $exception) {
                        $actionError = 'Guide changes could not be saved. Check the database migration and connection.';
                    } catch (JsonException $exception) {
                        $actionError = 'Guide text could not be encoded. Check the submitted characters and try again.';
                    }
                }
            }
        } elseif ($action === 'update_trip') {
            $tripId = admin_post_integer('trip_id');
            $slug = admin_post_string('destination_slug');
            $tripName = admin_post_string('trip_name');
            $days = admin_post_integer('days');
            $travelers = admin_post_integer('travelers');
            $startDate = admin_post_string('start_date');
            $validDate = $startDate === '' || (
                preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
                && checkdate((int) substr($startDate, 5, 2), (int) substr($startDate, 8, 2), (int) substr($startDate, 0, 4))
            );
            if ($tripId === false || $tripId < 1 || !isset($destinations[$slug]) || $tripName === '' || strlen($tripName) > 150 || $days === false || $days < 1 || $days > 30 || $travelers === false || $travelers < 1 || $travelers > 12 || !$validDate) {
                $actionError = 'Enter a valid trip name, destination, date, trip length (1–30 days), and group size (1–12).';
            } else {
                try {
                    $exists = db()->prepare('SELECT id FROM trips WHERE id = :id LIMIT 1');
                    $exists->execute(['id' => $tripId]);
                    if ($exists->fetchColumn() === false) {
                        $actionError = 'That saved trip was not found.';
                    } else {
                        $statement = db()->prepare(
                            'UPDATE trips SET destination_slug = :destination_slug, trip_name = :trip_name, start_date = :start_date, days = :days, travelers = :travelers WHERE id = :id'
                        );
                        $statement->execute([
                            'destination_slug' => $slug,
                            'trip_name' => $tripName,
                            'start_date' => $startDate !== '' ? $startDate : null,
                            'days' => $days,
                            'travelers' => $travelers,
                            'id' => $tripId,
                        ]);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Saved trip details updated.'];
                        header('Location: admin.php#trips');
                        exit;
                    }
                } catch (PDOException $exception) {
                    $actionError = 'Trip changes could not be saved. Check the database connection and try again.';
                }
            }
        } elseif ($action === 'update_gear_request_status') {
            $requestId = admin_post_integer('gear_request_id');
            $status = admin_post_string('status');
            if ($requestId === false || $requestId < 1 || !in_array($status, $gearStatuses, true)) {
                $actionError = 'Choose a valid gear request and status.';
            } else {
                try {
                    $exists = db()->prepare('SELECT id FROM gear_requests WHERE id = :id LIMIT 1');
                    $exists->execute(['id' => $requestId]);
                    if ($exists->fetchColumn() === false) {
                        $actionError = 'That gear request was not found.';
                    } else {
                        $statement = db()->prepare('UPDATE gear_requests SET status = :status WHERE id = :id');
                        $statement->execute(['status' => $status, 'id' => $requestId]);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Gear request status updated.'];
                        header('Location: admin.php#gear-requests');
                        exit;
                    }
                } catch (PDOException $exception) {
                    $actionError = 'Gear request status could not be saved. Apply database/migrate_gear_shop.sql.';
                }
            }
        } elseif ($action === 'update_message_status') {
            $messageId = admin_post_integer('message_id');
            $status = admin_post_string('status');
            if ($messageId === false || $messageId < 1 || !in_array($status, $statuses, true)) {
                $actionError = 'Choose a valid contact request and status.';
            } else {
                try {
                    $exists = db()->prepare('SELECT id FROM contact_messages WHERE id = :id LIMIT 1');
                    $exists->execute(['id' => $messageId]);
                    if ($exists->fetchColumn() === false) {
                        $actionError = 'That contact request was not found.';
                    } else {
                        $statement = db()->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
                        $statement->execute(['status' => $status, 'id' => $messageId]);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Contact request status updated.'];
                        header('Location: admin.php#messages');
                        exit;
                    }
                } catch (PDOException $exception) {
                    $actionError = 'Contact request status could not be saved. Check the database migration and connection.';
                }
            }
        } elseif ($action === 'update_user_details') {
            $userId = admin_post_integer('user_id');
            $name = admin_post_string('name');
            $email = admin_post_string('email');
            if ($userId === false || $userId < 1 || $name === '' || strlen($name) > 100
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $actionError = 'Enter a valid user name and email address.';
            } else {
                $connection = db();
                try {
                    $connection->beginTransaction();
                    $targetStatement = $connection->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
                    $targetStatement->execute(['id' => $userId]);
                    if ($targetStatement->fetchColumn() === false) {
                        $actionError = 'That account was not found.';
                        $connection->rollBack();
                    } else {
                        $update = $connection->prepare('UPDATE users SET name = :name, email = :email WHERE id = :id');
                        $update->execute(['name' => $name, 'email' => $email, 'id' => $userId]);
                        $connection->commit();
                        if ($userId === (int) $_SESSION['user']['id']) {
                            $_SESSION['user']['name'] = $name;
                            $_SESSION['user']['email'] = $email;
                        }
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Account details updated.'];
                        header('Location: admin.php#users');
                        exit;
                    }
                } catch (PDOException $exception) {
                    if ($connection->inTransaction()) {
                        $connection->rollBack();
                    }
                    $actionError = $exception->getCode() === '23000'
                        ? 'An account already uses that email address.'
                        : 'Account details could not be updated. Check the database connection.';
                }
            }
        } elseif ($action === 'delete_user') {
            $userId = admin_post_integer('user_id');
            if ($userId === false || $userId < 1) {
                $actionError = 'Choose a valid user account.';
            } elseif ($userId === (int) $_SESSION['user']['id']) {
                $actionError = 'You cannot delete the account you are currently using.';
            } else {
                $connection = db();
                try {
                    $connection->beginTransaction();
                    $targetStatement = $connection->prepare('SELECT is_admin, is_active FROM users WHERE id = :id FOR UPDATE');
                    $targetStatement->execute(['id' => $userId]);
                    $targetAccount = $targetStatement->fetch();
                    if (!$targetAccount) {
                        $actionError = 'That account was not found.';
                    } elseif ((bool) $targetAccount['is_admin'] && (bool) $targetAccount['is_active']) {
                        $activeAdmins = $connection->query(
                            'SELECT id FROM users WHERE is_admin = 1 AND is_active = 1 FOR UPDATE'
                        )->fetchAll(PDO::FETCH_COLUMN);
                        if (count($activeAdmins) <= 1) {
                            $actionError = 'The last active administrator cannot be deleted.';
                        }
                    }

                    if ($actionError === '') {
                        $deleteTrips = $connection->prepare('DELETE FROM trips WHERE user_id = :user_id');
                        $deleteTrips->execute(['user_id' => $userId]);
                        $deleteUser = $connection->prepare('DELETE FROM users WHERE id = :id');
                        $deleteUser->execute(['id' => $userId]);
                        $connection->commit();
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Account and saved trips permanently deleted.'];
                        header('Location: admin.php#users');
                        exit;
                    }
                    $connection->rollBack();
                } catch (PDOException $exception) {
                    if ($connection->inTransaction()) {
                        $connection->rollBack();
                    }
                    $actionError = 'Account could not be deleted. Check the database connection and try again.';
                }
            }
        } elseif ($action === 'update_user_status') {
            $userId = admin_post_integer('user_id');
            $isActive = admin_post_integer('is_active');
            if ($userId === false || $userId < 1 || !in_array($isActive, [0, 1], true)) {
                $actionError = 'Choose a valid user account status.';
            } elseif ($userId === (int) $_SESSION['user']['id'] && $isActive === 0) {
                $actionError = 'You cannot suspend the account you are currently using.';
            } else {
                $connection = db();
                try {
                    $connection->beginTransaction();
                    $targetStatement = $connection->prepare('SELECT is_admin FROM users WHERE id = :id FOR UPDATE');
                    $targetStatement->execute(['id' => $userId]);
                    $targetIsAdmin = $targetStatement->fetchColumn();
                    if ($targetIsAdmin === false) {
                        $actionError = 'That account was not found.';
                    } elseif ((bool) $targetIsAdmin && $isActive === 0) {
                        $activeAdmins = $connection->query('SELECT id FROM users WHERE is_admin = 1 AND is_active = 1 FOR UPDATE')->fetchAll();
                        if (count($activeAdmins) <= 1) {
                            $actionError = 'The last active administrator cannot be suspended.';
                        }
                    }
                    if ($actionError === '') {
                        $update = $connection->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
                        $update->execute(['is_active' => $isActive, 'id' => $userId]);
                        $connection->commit();
                        $_SESSION['flash'] = ['type' => 'success', 'message' => $isActive ? 'Account reactivated.' : 'Account suspended.'];
                        header('Location: admin.php#users');
                        exit;
                    }
                    $connection->rollBack();
                } catch (PDOException $exception) {
                    if ($connection->inTransaction()) {
                        $connection->rollBack();
                    }
                    $actionError = 'Account status could not be changed. Apply database/migrate_admin_features.sql.';
                }
            }
        } elseif ($action === 'update_guide_availability') {
            $guideSlug = admin_post_string('guide_slug');
            $isAvailable = admin_post_integer('is_available');
            if (!isset($guides[$guideSlug]) || !in_array($isAvailable, [0, 1], true)) {
                $actionError = 'Choose a valid guide and availability setting.';
            } else {
                try {
                    $statement = db()->prepare(
                        'INSERT INTO guide_inventory (guide_slug, is_available) VALUES (:guide_slug, :is_available)
                         ON DUPLICATE KEY UPDATE is_available = VALUES(is_available), updated_at = CURRENT_TIMESTAMP'
                    );
                    $statement->execute(['guide_slug' => $guideSlug, 'is_available' => $isAvailable]);
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Guide availability updated.'];
                    header('Location: admin.php#inventory');
                    exit;
                } catch (PDOException $exception) {
                    $actionError = 'Guide availability could not be saved. Apply database/migrate_admin_features.sql.';
                }
            }
        } elseif ($action === 'update_vehicle_inventory') {
            $vehicleType = admin_post_string('vehicle_type');
            $capacity = admin_post_integer('seat_capacity');
            $totalUnits = admin_post_integer('total_units');
            $isActive = admin_post_integer('is_active');
            if (!in_array($vehicleType, ['Sumo', 'Bus', 'Bike', 'Car'], true)
                || $capacity === false || $capacity < 1 || $capacity > 70
                || $totalUnits === false || $totalUnits < 0 || $totalUnits > 1000
                || !in_array($isActive, [0, 1], true)) {
                $actionError = 'Enter a valid vehicle capacity, fleet size, and availability.';
            } else {
                try {
                    $reserved = db()->prepare('SELECT COALESCE(SUM(vehicle_units_reserved), 0) FROM bookings WHERE vehicle_type = :vehicle_type AND status = :status');
                    $reserved->execute(['vehicle_type' => $vehicleType, 'status' => 'Confirmed']);
                    $reservationCapacity = db()->prepare(
                        'SELECT COUNT(*) FROM bookings
                         WHERE vehicle_type = :vehicle_type AND status = :status
                           AND CEILING(travelers / :seat_capacity) > vehicle_units_reserved'
                    );
                    $reservationCapacity->execute([
                        'vehicle_type' => $vehicleType,
                        'status' => 'Confirmed',
                        'seat_capacity' => $capacity,
                    ]);
                    if ((int) $reservationCapacity->fetchColumn() > 0) {
                        $actionError = 'That seat capacity would leave a confirmed booking without enough seats.';
                    } elseif ($totalUnits < (int) $reserved->fetchColumn()) {
                        $actionError = 'Fleet size cannot be less than the number of vehicles already reserved.';
                    } else {
                        $statement = db()->prepare(
                            'UPDATE vehicle_inventory SET seat_capacity = :seat_capacity, total_units = :total_units, is_active = :is_active
                             WHERE vehicle_type = :vehicle_type'
                        );
                        $statement->execute([
                            'seat_capacity' => $capacity,
                            'total_units' => $totalUnits,
                            'is_active' => $isActive,
                            'vehicle_type' => $vehicleType,
                        ]);
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Vehicle inventory updated.'];
                        header('Location: admin.php#inventory');
                        exit;
                    }
                } catch (PDOException $exception) {
                    $actionError = 'Vehicle inventory could not be saved. Apply database/migrate_admin_features.sql.';
                }
            }
        } elseif ($action === 'update_booking') {
            $bookingId = admin_post_integer('booking_id');
            $status = admin_post_string('status');
            $paymentMethod = admin_post_string('payment_method');
            $paymentStatus = admin_post_string('payment_status');
            if ($bookingId === false || $bookingId < 1 || !in_array($status, $bookingStatuses, true)
                || !in_array($paymentMethod, $paymentMethods, true) || !in_array($paymentStatus, $paymentStatuses, true)) {
                $actionError = 'Choose a valid booking status and payment record.';
            } else {
                $connection = db();
                try {
                    $connection->beginTransaction();
                    $currentStatement = $connection->prepare(
                        'SELECT status, vehicle_type, vehicle_units_reserved, travelers, guide_slug
                         FROM bookings WHERE id = :id FOR UPDATE'
                    );
                    $currentStatement->execute(['id' => $bookingId]);
                    $currentBooking = $currentStatement->fetch();
                    if (!$currentBooking) {
                        $actionError = 'That booking was not found.';
                    }

                    $reservedUnits = $currentBooking ? (int) $currentBooking['vehicle_units_reserved'] : 0;
                    if ($actionError === '' && $status === 'Confirmed'
                        && $currentBooking['guide_slug'] !== null && $currentBooking['guide_slug'] !== '') {
                        $guideStatus = $connection->prepare('SELECT is_available FROM guide_inventory WHERE guide_slug = :guide_slug LIMIT 1');
                        $guideStatus->execute(['guide_slug' => $currentBooking['guide_slug']]);
                        if (!(bool) $guideStatus->fetchColumn()) {
                            $actionError = 'This guide is unavailable. Reassign or remove the guide before confirming.';
                        }
                    }
                    if ($actionError === '' && $status === 'Confirmed' && $currentBooking['vehicle_type']
                        && $reservedUnits === 0) {
                        $vehicle = $connection->prepare(
                            'SELECT seat_capacity, total_units, is_active FROM vehicle_inventory
                             WHERE vehicle_type = :vehicle_type FOR UPDATE'
                        );
                        $vehicle->execute(['vehicle_type' => $currentBooking['vehicle_type']]);
                        $vehicleData = $vehicle->fetch();
                        if (!$vehicleData || !(bool) $vehicleData['is_active']) {
                            $actionError = 'The selected vehicle is unavailable. Update inventory before confirming.';
                        } else {
                            $reserved = $connection->prepare(
                                'SELECT COALESCE(SUM(vehicle_units_reserved), 0) FROM bookings
                                 WHERE vehicle_type = :vehicle_type AND status = :confirmed_status'
                            );
                            $reserved->execute([
                                'vehicle_type' => $currentBooking['vehicle_type'],
                                'confirmed_status' => 'Confirmed',
                            ]);
                            $unitsNeeded = (int) ceil((int) $currentBooking['travelers'] / (int) $vehicleData['seat_capacity']);
                            $unitsAvailable = (int) $vehicleData['total_units'] - (int) $reserved->fetchColumn();
                            if ($unitsNeeded > $unitsAvailable) {
                                $actionError = 'Not enough vehicles are available to confirm this booking.';
                            } else {
                                $reservedUnits = $unitsNeeded;
                            }
                        }
                    } elseif ($status !== 'Confirmed') {
                        $reservedUnits = 0;
                    }

                    if ($actionError === '') {
                        $statement = $connection->prepare(
                            'UPDATE bookings SET status = :status, payment_method = :payment_method,
                             payment_status = :payment_status, vehicle_units_reserved = :vehicle_units_reserved
                             WHERE id = :id'
                        );
                        $statement->execute([
                            'status' => $status,
                            'payment_method' => $paymentMethod === 'Unspecified' ? null : $paymentMethod,
                            'payment_status' => $paymentStatus,
                            'vehicle_units_reserved' => $reservedUnits,
                            'id' => $bookingId,
                        ]);
                        $connection->commit();
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Booking and payment record updated.'];
                        header('Location: admin.php#bookings');
                        exit;
                    }
                    $connection->rollBack();
                } catch (PDOException $exception) {
                    if ($connection->inTransaction()) {
                        $connection->rollBack();
                    }
                    $actionError = 'Booking could not be updated. Check that the booking and payment database migrations have been applied.';
                }
            }
        } else {
            $actionError = 'That admin action is not available.';
        }
    }
}

$counts = ['users' => 0, 'trips' => 0, 'messages' => 0, 'bookings' => 0, 'gear_requests' => 0];
$users = [];
$trips = [];
$messages = [];
$bookings = [];
$gearRequests = [];
$editingTrip = null;
$guideAvailability = [];
$vehicleInventory = [];
$bookingAnalytics = ['requested' => 0, 'confirmed' => 0, 'cancelled' => 0, 'paid_total' => 0];
$monthlyBookings = [];

if (!$adminError) {
    try {
        $counts['users'] = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $counts['trips'] = (int) db()->query('SELECT COUNT(*) FROM trips')->fetchColumn();
        $counts['messages'] = (int) db()->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
        $counts['bookings'] = (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
        $counts['gear_requests'] = (int) db()->query('SELECT COUNT(*) FROM gear_requests')->fetchColumn();
        $bookingAnalytics = db()->query(
            "SELECT
                SUM(CASE WHEN status = 'Requested' THEN 1 ELSE 0 END) AS requested,
                SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled,
                COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN estimated_total ELSE 0 END), 0) AS paid_total
             FROM bookings"
        )->fetch() ?: $bookingAnalytics;
        $monthlyBookings = db()->query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS booking_count
             FROM bookings
             WHERE created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 5 MONTH), '%Y-%m-01')
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month DESC"
        )->fetchAll();
        $users = db()->query(
            'SELECT u.id, u.name, u.email, u.is_admin, u.is_active, u.created_at, COALESCE(t.trip_count, 0) AS trip_count
             FROM users u
             LEFT JOIN (
                 SELECT user_id, COUNT(*) AS trip_count
                 FROM trips
                 GROUP BY user_id
             ) t ON t.user_id = u.id
             ORDER BY u.created_at DESC
             LIMIT 50'
        )->fetchAll();
        foreach (db()->query('SELECT guide_slug, is_available FROM guide_inventory')->fetchAll() as $guideState) {
            $guideAvailability[$guideState['guide_slug']] = (bool) $guideState['is_available'];
        }
        $vehicleInventory = db()->query(
            "SELECT v.vehicle_type, v.seat_capacity, v.total_units, v.is_active,
                    COALESCE(r.reserved_units, 0) AS reserved_units
             FROM vehicle_inventory v
             LEFT JOIN (
                 SELECT vehicle_type, SUM(vehicle_units_reserved) AS reserved_units
                 FROM bookings
                 WHERE status = 'Confirmed'
                 GROUP BY vehicle_type
             ) r ON r.vehicle_type = v.vehicle_type
             ORDER BY v.vehicle_type"
        )->fetchAll();
        $trips = db()->query(
            'SELECT t.id, t.trip_name, t.destination_slug, t.start_date, t.days, t.travelers, t.created_at,
                    u.name AS user_name, u.email AS user_email
             FROM trips t
             INNER JOIN users u ON u.id = t.user_id
             ORDER BY t.created_at DESC
             LIMIT 10'
        )->fetchAll();
        $messages = db()->query(
            'SELECT id, name, email, phone, message, status, created_at
             FROM contact_messages
             ORDER BY created_at DESC
             LIMIT 10'
        )->fetchAll();
        $gearRequests = db()->query(
            'SELECT id, item_slug, item_name, customer_name, customer_email, customer_phone, quantity, message, status, created_at
             FROM gear_requests
             ORDER BY created_at DESC
             LIMIT 30'
        )->fetchAll();
        $bookingStatement = db()->prepare(
            'SELECT id, destination_slug, guide_name, guide_daily_rate, guide_total, vehicle_type, first_aid_kit,
                    vehicle_units_reserved, guest_name, guest_email, guest_phone, start_date, days, travelers, estimated_total, message,
                    status, payment_method, payment_status, created_at,
                    (SELECT amount_npr FROM booking_payments p WHERE p.booking_id = bookings.id ORDER BY p.created_at DESC, p.id DESC LIMIT 1) AS payment_amount_npr,
                    (SELECT status FROM booking_payments p WHERE p.booking_id = bookings.id ORDER BY p.created_at DESC, p.id DESC LIMIT 1) AS gateway_payment_status,
                    (SELECT gateway_transaction_id FROM booking_payments p WHERE p.booking_id = bookings.id ORDER BY p.created_at DESC, p.id DESC LIMIT 1) AS gateway_transaction_id
             FROM bookings' . $bookingWhere . '
             ORDER BY created_at DESC
             LIMIT 100'
        );
        $bookingStatement->execute($bookingParams);
        $bookings = $bookingStatement->fetchAll();
        if ($editTripId > 0) {
            $tripStatement = db()->prepare('SELECT id, destination_slug, trip_name, start_date, days, travelers FROM trips WHERE id = :id LIMIT 1');
            $tripStatement->execute(['id' => $editTripId]);
            $editingTrip = $tripStatement->fetch() ?: null;
        }
    } catch (PDOException $exception) {
        http_response_code(503);
        $adminError = 'Dashboard data could not be loaded. Check the database connection and apply the required booking and payment database migrations.';
    }
}

$editingDestination = $destinations[$editDestinationSlug] ?? null;
$editingGuide = $guides[$editGuideSlug] ?? null;
?>
<?php require __DIR__ . '/header.php'; ?>
<section class="page-hero"><div class="container"><span class="section-kicker">YatraPlan management</span><h1>Admin <em>dashboard.</em></h1><p>Manage places, guides, reservations, gear requests, saved trip details, and contact requests.</p></div></section>
<section class="section-space">
    <div class="container">
        <?php if ($actionError): ?><div class="alert alert-danger" role="alert"><?= e($actionError) ?></div><?php endif; ?>
        <?php if ($adminError): ?>
            <div class="alert alert-danger" role="alert"><?= e($adminError) ?></div>
        <?php else: ?>
            <div class="row g-3 mb-5">
                <?php foreach (['users' => 'Registered users', 'trips' => 'Saved trips', 'messages' => 'Contact requests', 'bookings' => 'Reservations', 'gear_requests' => 'Gear requests'] as $key => $label): ?>
                    <div class="col-md-3"><div class="admin-summary-card"><span><?= e($label) ?></span><strong><?= $counts[$key] ?></strong></div></div>
                <?php endforeach; ?>
            </div>
            <section class="admin-table-card mb-4" aria-labelledby="booking-analytics-title">
                <div class="mb-3"><span class="section-kicker">Overview</span><h2 class="h-section mb-0" id="booking-analytics-title">Reservation analytics</h2></div>
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3"><div class="admin-summary-card"><span>Requested</span><strong><?= (int) $bookingAnalytics['requested'] ?></strong></div></div>
                    <div class="col-sm-6 col-lg-3"><div class="admin-summary-card"><span>Confirmed</span><strong><?= (int) $bookingAnalytics['confirmed'] ?></strong></div></div>
                    <div class="col-sm-6 col-lg-3"><div class="admin-summary-card"><span>Cancelled</span><strong><?= (int) $bookingAnalytics['cancelled'] ?></strong></div></div>
                    <div class="col-sm-6 col-lg-3"><div class="admin-summary-card"><span>Marked paid (estimate)</span><strong>$<?= number_format((float) $bookingAnalytics['paid_total'], 2) ?></strong></div></div>
                </div>
                <div class="mt-4"><h3 class="h5">Monthly reservation requests</h3>
                    <?php if (!$monthlyBookings): ?><p class="text-muted mb-0">No reservation activity yet.</p>
                    <?php else: ?><div class="d-flex flex-wrap gap-3"><?php foreach ($monthlyBookings as $month): ?><span class="saved-count"><?= e(date('M Y', strtotime($month['month'] . '-01'))) ?> · <?= (int) $month['booking_count'] ?></span><?php endforeach; ?></div><?php endif; ?>
                </div>
            </section>

            <section id="destinations" class="admin-table-card mb-4" aria-labelledby="admin-destinations-title">
                <div class="mb-3"><span class="section-kicker">Content</span><h2 class="h-section mb-0" id="admin-destinations-title">Manage destinations</h2></div>
                <details class="mb-4">
                    <summary class="btn btn-outline-dark rounded-pill">Add a new place</summary>
                    <form method="post" class="admin-editor-form mt-3">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_destination">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="new-place-name">Name</label><input class="form-control" id="new-place-name" name="name" maxlength="100" required></div>
                            <div class="col-md-6"><label class="form-label" for="new-place-slug">URL slug</label><input class="form-control" id="new-place-slug" name="slug" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="place-name" required></div>
                            <div class="col-md-6"><label class="form-label" for="new-place-region">Region</label><input class="form-control" id="new-place-region" name="region" maxlength="150" required></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="new-place-category">Category</label><select class="form-select" id="new-place-category" name="category"><?php foreach (['Trekking', 'Culture', 'Wildlife', 'City & Nature', 'Nature'] as $category): ?><option value="<?= e($category) ?>"><?= e($category) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="new-place-difficulty">Difficulty</label><select class="form-select" id="new-place-difficulty" name="difficulty"><?php foreach (['Easy', 'Moderate', 'Challenging'] as $difficulty): ?><option value="<?= e($difficulty) ?>"><?= e($difficulty) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="new-place-days">Suggested days</label><input class="form-control" type="number" id="new-place-days" name="days" min="1" max="30" value="3" required></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="new-place-price">Estimate (USD)</label><input class="form-control" type="number" id="new-place-price" name="price" min="0" max="100000" required></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="new-place-rating">Rating (0–5)</label><input class="form-control" type="number" step="0.1" id="new-place-rating" name="rating" min="0" max="5" value="4.8" required></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="new-place-altitude">Altitude</label><input class="form-control" id="new-place-altitude" name="altitude" maxlength="50"></div>
                            <div class="col-sm-6"><label class="form-label" for="new-place-best-time">Best time to visit</label><input class="form-control" id="new-place-best-time" name="best_time" maxlength="100"></div>
                            <div class="col-sm-6"><label class="form-label" for="new-place-latitude">Latitude</label><input class="form-control" type="number" step="any" id="new-place-latitude" name="latitude" min="-90" max="90" required></div>
                            <div class="col-sm-6"><label class="form-label" for="new-place-longitude">Longitude</label><input class="form-control" type="number" step="any" id="new-place-longitude" name="longitude" min="-180" max="180" required></div>
                            <div class="col-12"><label class="form-label" for="new-place-image">Image URL</label><input class="form-control" type="url" id="new-place-image" name="image" maxlength="500" required></div>
                            <div class="col-12"><label class="form-label" for="new-place-intro">Short introduction</label><textarea class="form-control" id="new-place-intro" name="intro" rows="2" maxlength="600" required></textarea></div>
                            <div class="col-12"><label class="form-label" for="new-place-description">Description</label><textarea class="form-control" id="new-place-description" name="description" rows="4" maxlength="5000" required></textarea></div>
                            <div class="col-12"><label class="form-label" for="new-place-tags">Tags (comma-separated)</label><input class="form-control" id="new-place-tags" name="tags" maxlength="600" required></div>
                            <div class="col-12"><button class="btn btn-primary rounded-pill px-4" type="submit">Add place</button></div>
                        </div>
                    </form>
                </details>
                <form method="get" class="row g-2 align-items-end mb-4">
                    <div class="col-md-8"><label class="form-label" for="edit-destination">Choose a destination</label><select class="form-select" id="edit-destination" name="edit_destination" required><?php foreach ($destinations as $slug => $place): ?><option value="<?= e($slug) ?>" <?= $slug === $editDestinationSlug ? 'selected' : '' ?>><?= e($place['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><button class="btn btn-outline-dark rounded-pill w-100" type="submit">Open destination editor</button></div>
                </form>
                <?php if ($editingDestination): ?>
                    <form method="post" class="admin-editor-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_destination"><input type="hidden" name="destination_slug" value="<?= e($editDestinationSlug) ?>">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="destination-name">Name</label><input class="form-control" id="destination-name" name="name" maxlength="100" value="<?= e($editingDestination['name']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="destination-region">Region</label><input class="form-control" id="destination-region" name="region" maxlength="150" value="<?= e($editingDestination['region']) ?>" required></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="destination-category">Category</label><select class="form-select" id="destination-category" name="category"><?php foreach (['Trekking', 'Culture', 'Wildlife', 'City & Nature', 'Nature'] as $category): ?><option value="<?= e($category) ?>" <?= $editingDestination['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="destination-difficulty">Difficulty</label><select class="form-select" id="destination-difficulty" name="difficulty"><?php foreach (['Easy', 'Moderate', 'Challenging'] as $difficulty): ?><option value="<?= e($difficulty) ?>" <?= $editingDestination['difficulty'] === $difficulty ? 'selected' : '' ?>><?= e($difficulty) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="destination-days">Suggested days</label><input class="form-control" type="number" id="destination-days" name="days" min="1" max="30" value="<?= (int) $editingDestination['days'] ?>" required></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="destination-price">Estimate (USD)</label><input class="form-control" type="number" id="destination-price" name="price" min="0" max="100000" value="<?= (int) $editingDestination['price'] ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="destination-altitude">Altitude</label><input class="form-control" id="destination-altitude" name="altitude" maxlength="50" value="<?= e($editingDestination['altitude']) ?>"></div>
                            <div class="col-md-6"><label class="form-label" for="destination-best-time">Best time to visit</label><input class="form-control" id="destination-best-time" name="best_time" maxlength="100" value="<?= e($editingDestination['best_time']) ?>"></div>
                            <div class="col-md-6"><label class="form-label" for="destination-latitude">Latitude</label><input class="form-control" type="number" step="any" id="destination-latitude" name="latitude" min="-90" max="90" value="<?= e((string) $editingDestination['latitude']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="destination-longitude">Longitude</label><input class="form-control" type="number" step="any" id="destination-longitude" name="longitude" min="-180" max="180" value="<?= e((string) $editingDestination['longitude']) ?>" required></div>
                            <div class="col-12"><label class="form-label" for="destination-image">Image URL</label><input class="form-control" type="url" id="destination-image" name="image" maxlength="500" value="<?= e($editingDestination['image']) ?>" required></div>
                            <div class="col-12"><label class="form-label" for="destination-intro">Short introduction</label><textarea class="form-control" id="destination-intro" name="intro" rows="2" maxlength="600" required><?= e($editingDestination['intro']) ?></textarea></div>
                            <div class="col-12"><label class="form-label" for="destination-description">Description</label><textarea class="form-control" id="destination-description" name="description" rows="4" maxlength="5000" required><?= e($editingDestination['description']) ?></textarea></div>
                            <div class="col-12"><label class="form-label" for="destination-tags">Tags (comma-separated)</label><input class="form-control" id="destination-tags" name="tags" maxlength="600" value="<?= e(implode(', ', $editingDestination['tags'])) ?>" required></div>
                            <div class="col-12"><button class="btn btn-primary rounded-pill px-4" type="submit">Save destination</button></div>
                        </div>
                    </form>
                <?php endif; ?>
            </section>

            <section id="guides" class="admin-table-card mb-4" aria-labelledby="admin-guides-title">
                <div class="mb-3"><span class="section-kicker">People</span><h2 class="h-section mb-0" id="admin-guides-title">Edit guide profiles</h2></div>
                <form method="get" class="row g-2 align-items-end mb-4">
                    <div class="col-md-8"><label class="form-label" for="edit-guide">Choose a guide</label><select class="form-select" id="edit-guide" name="edit_guide" required><?php foreach ($guides as $slug => $guide): ?><option value="<?= e($slug) ?>" <?= $slug === $editGuideSlug ? 'selected' : '' ?>><?= e($guide['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><button class="btn btn-outline-dark rounded-pill w-100" type="submit">Open guide editor</button></div>
                </form>
                <?php if ($editingGuide): ?>
                    <form method="post" class="admin-editor-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_guide"><input type="hidden" name="guide_slug" value="<?= e($editGuideSlug) ?>">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="guide-name">Name</label><input class="form-control" id="guide-name" name="name" maxlength="100" value="<?= e($editingGuide['name']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="guide-home">Home location</label><input class="form-control" id="guide-home" name="home" maxlength="150" value="<?= e($editingGuide['home']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="guide-experience">Years of experience</label><input class="form-control" type="number" id="guide-experience" name="experience" min="0" max="80" value="<?= (int) $editingGuide['experience'] ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="guide-rate">Daily rate (USD)</label><input class="form-control" type="number" id="guide-rate" name="daily_rate" min="0" max="100000" value="<?= (int) $editingGuide['daily_rate'] ?>" required></div>
                            <div class="col-12"><label class="form-label" for="guide-image">Image URL</label><input class="form-control" type="url" id="guide-image" name="image" maxlength="500" value="<?= e($editingGuide['image']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="guide-languages">Languages (one per line or comma-separated)</label><textarea class="form-control" id="guide-languages" name="languages" rows="3" required><?= e(implode("\n", $editingGuide['languages'])) ?></textarea></div>
                            <div class="col-md-6"><label class="form-label" for="guide-specialties">Specialties (one per line or comma-separated)</label><textarea class="form-control" id="guide-specialties" name="specialties" rows="3" required><?= e(implode("\n", $editingGuide['specialties'])) ?></textarea></div>
                            <div class="col-md-6"><label class="form-label" for="guide-contact">Contact number</label><input class="form-control" id="guide-contact" name="contact_number" maxlength="30" value="<?= e($editingGuide['contact_number']) ?>" placeholder="+977 98XXXXXXXX"><small class="text-muted">Use a verified number, keep the masked sample, or leave blank.</small></div>
                            <div class="col-12"><label class="form-label" for="guide-bio">Biography</label><textarea class="form-control" id="guide-bio" name="bio" rows="3" minlength="10" maxlength="1200" required><?= e($editingGuide['bio']) ?></textarea></div>
                            <div class="col-12"><label class="form-label" for="guide-quote">Quote</label><input class="form-control" id="guide-quote" name="quote" maxlength="300" value="<?= e($editingGuide['quote']) ?>"></div>
                            <div class="col-12"><label class="form-label" for="guide-destinations">Places this guide knows</label><select class="form-select" id="guide-destinations" name="destinations[]" multiple size="6"><?php foreach ($destinations as $slug => $place): ?><option value="<?= e($slug) ?>" <?= in_array($slug, $editingGuide['destinations'], true) ? 'selected' : '' ?>><?= e($place['name']) ?></option><?php endforeach; ?></select><small class="text-muted">Use Ctrl or Command to select more than one place.</small></div>
                            <div class="col-12"><button class="btn btn-primary rounded-pill px-4" type="submit">Save guide profile</button></div>
                        </div>
                    </form>
                <?php endif; ?>
            </section>

            <section id="users" class="admin-table-card mb-4" aria-labelledby="admin-users-title">
                <div class="d-flex justify-content-between align-items-end mb-3"><div><span class="section-kicker">Accounts</span><h2 class="h-section mb-0" id="admin-users-title">Recent users</h2></div><span class="saved-count"><?= $counts['users'] ?> total</span></div>
                <p class="text-muted">Edit account names and emails here. Suspending blocks sign-in but keeps saved trips; deleting permanently removes the account and its saved trips. The last active administrator cannot be suspended or deleted.</p>
                <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Saved trips</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead><tbody>
                    <?php if (!$users): ?><tr><td colspan="7" class="text-muted">No accounts yet.</td></tr><?php endif; ?>
                    <?php foreach ($users as $user): ?><tr>
                        <td><?= e($user['name']) ?></td><td><?= e($user['email']) ?></td><td><?= (int) $user['trip_count'] ?></td>
                        <td><?= (int) $user['is_admin'] === 1 ? 'Admin' : 'Member' ?></td>
                        <td><?= (int) $user['is_active'] === 1 ? 'Active' : 'Suspended' ?></td>
                        <td><?= e(date('M j, Y', strtotime($user['created_at']))) ?></td>
                        <td>
                            <div class="d-flex flex-column align-items-start gap-2">
                                <details>
                                    <summary class="btn btn-sm btn-outline-dark rounded-pill">Edit</summary>
                                    <form method="post" class="admin-editor-form mt-2">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_user_details">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <div class="mb-2">
                                            <label class="form-label small" for="user-name-<?= (int) $user['id'] ?>">Name</label>
                                            <input class="form-control form-control-sm" id="user-name-<?= (int) $user['id'] ?>" name="name" maxlength="100" value="<?= e($user['name']) ?>" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small" for="user-email-<?= (int) $user['id'] ?>">Email</label>
                                            <input class="form-control form-control-sm" type="email" id="user-email-<?= (int) $user['id'] ?>" name="email" maxlength="190" value="<?= e($user['email']) ?>" required>
                                        </div>
                                        <button class="btn btn-sm btn-primary rounded-pill" type="submit">Save changes</button>
                                    </form>
                                </details>
                                <?php if ((int) $user['id'] === (int) $_SESSION['user']['id']): ?>
                                    <span class="text-muted small">Current account cannot be deleted</span>
                                <?php else: ?>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_user_status">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= (int) $user['is_active'] === 1 ? 0 : 1 ?>">
                                    <button class="btn btn-sm <?= (int) $user['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?> rounded-pill" type="submit"><?= (int) $user['is_active'] === 1 ? 'Suspend' : 'Reactivate' ?></button>
                                </form>
                                <form method="post" onsubmit="return confirm('Permanently delete this account and its saved trips? This cannot be undone.');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger rounded-pill" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr><?php endforeach; ?>
                </tbody></table></div>
            </section>

            <section id="inventory" class="admin-table-card mb-4" aria-labelledby="admin-inventory-title">
                <div class="mb-3"><span class="section-kicker">Operations</span><h2 class="h-section mb-0" id="admin-inventory-title">Guide and vehicle availability</h2></div>
                <h3 class="h5">Guide availability</h3>
                <div class="row g-3 mb-4">
                    <?php foreach ($guides as $guideSlug => $guide): $guideIsAvailable = $guideAvailability[$guideSlug] ?? true; ?>
                        <div class="col-md-6"><form method="post" class="admin-editor-form d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_guide_availability">
                            <input type="hidden" name="guide_slug" value="<?= e($guideSlug) ?>">
                            <div><strong><?= e($guide['name']) ?></strong><span class="d-block small text-muted"><?= $guideIsAvailable ? 'Available for new reservations' : 'Unavailable for new reservations' ?></span></div>
                            <input type="hidden" name="is_available" value="<?= $guideIsAvailable ? 0 : 1 ?>">
                            <button class="btn btn-sm <?= $guideIsAvailable ? 'btn-outline-danger' : 'btn-outline-success' ?> rounded-pill" type="submit"><?= $guideIsAvailable ? 'Mark unavailable' : 'Mark available' ?></button>
                        </form></div>
                    <?php endforeach; ?>
                </div>
                <h3 class="h5">Vehicle fleet</h3>
                <div class="row g-3">
                    <?php foreach ($vehicleInventory as $vehicle): ?>
                        <div class="col-md-6"><form method="post" class="admin-editor-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_vehicle_inventory">
                            <input type="hidden" name="vehicle_type" value="<?= e($vehicle['vehicle_type']) ?>">
                            <div class="d-flex justify-content-between gap-2 mb-3"><strong><?= e($vehicle['vehicle_type']) ?></strong><span class="small text-muted"><?= max(0, (int) $vehicle['total_units'] - (int) $vehicle['reserved_units']) ?> available · <?= (int) $vehicle['reserved_units'] ?> reserved</span></div>
                            <div class="row g-2 align-items-end">
                                <div class="col-4"><label class="form-label small" for="vehicle-capacity-<?= e(strtolower($vehicle['vehicle_type'])) ?>">Seats / vehicle</label><input class="form-control form-control-sm" type="number" id="vehicle-capacity-<?= e(strtolower($vehicle['vehicle_type'])) ?>" name="seat_capacity" min="1" max="70" value="<?= (int) $vehicle['seat_capacity'] ?>" required></div>
                                <div class="col-4"><label class="form-label small" for="vehicle-units-<?= e(strtolower($vehicle['vehicle_type'])) ?>">Fleet units</label><input class="form-control form-control-sm" type="number" id="vehicle-units-<?= e(strtolower($vehicle['vehicle_type'])) ?>" name="total_units" min="<?= (int) $vehicle['reserved_units'] ?>" max="1000" value="<?= (int) $vehicle['total_units'] ?>" required></div>
                                <div class="col-4"><label class="form-label small" for="vehicle-active-<?= e(strtolower($vehicle['vehicle_type'])) ?>">Status</label><select class="form-select form-select-sm" id="vehicle-active-<?= e(strtolower($vehicle['vehicle_type'])) ?>" name="is_active"><option value="1" <?= (int) $vehicle['is_active'] === 1 ? 'selected' : '' ?>>Available</option><option value="0" <?= (int) $vehicle['is_active'] === 0 ? 'selected' : '' ?>>Unavailable</option></select></div>
                                <div class="col-12"><button class="btn btn-sm btn-outline-dark rounded-pill" type="submit">Save inventory</button></div>
                            </div>
                        </form></div>
                    <?php endforeach; ?>
                </div>
                <p class="small text-muted mt-3 mb-0">Fleet figures are sample inventory. Confirm real capacities and availability before accepting reservations.</p>
            </section>

            <section id="trips" class="admin-table-card mb-4" aria-labelledby="admin-trips-title">
                <div class="d-flex justify-content-between align-items-end mb-3"><div><span class="section-kicker">Planning activity</span><h2 class="h-section mb-0" id="admin-trips-title">Recent saved trips</h2></div><span class="saved-count"><?= $counts['trips'] ?> total</span></div>
                <?php if ($editTripId > 0 && !$editingTrip): ?><div class="alert alert-warning" role="alert">That saved trip was not found.</div><?php endif; ?>
                <?php if ($editingTrip): ?>
                    <form method="post" class="admin-editor-form mb-4">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_trip"><input type="hidden" name="trip_id" value="<?= (int) $editingTrip['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="trip-name">Trip name</label><input class="form-control" id="trip-name" name="trip_name" maxlength="150" value="<?= e($editingTrip['trip_name']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="trip-destination">Destination</label><select class="form-select" id="trip-destination" name="destination_slug"><?php foreach ($destinations as $slug => $place): ?><option value="<?= e($slug) ?>" <?= $slug === $editingTrip['destination_slug'] ? 'selected' : '' ?>><?= e($place['name']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-4"><label class="form-label" for="trip-date">Start date</label><input class="form-control" type="date" id="trip-date" name="start_date" value="<?= e((string) ($editingTrip['start_date'] ?? '')) ?>"></div>
                            <div class="col-sm-4"><label class="form-label" for="trip-days">Days</label><input class="form-control" type="number" id="trip-days" name="days" min="1" max="30" value="<?= (int) $editingTrip['days'] ?>" required></div>
                            <div class="col-sm-4"><label class="form-label" for="trip-travelers">Travelers</label><input class="form-control" type="number" id="trip-travelers" name="travelers" min="1" max="12" value="<?= (int) $editingTrip['travelers'] ?>" required></div>
                            <div class="col-12"><button class="btn btn-primary rounded-pill px-4" type="submit">Save trip details</button></div>
                        </div>
                    </form>
                <?php endif; ?>
                <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Trip</th><th>Account</th><th>Schedule</th><th>Travelers</th><th>Saved</th><th>Edit</th></tr></thead><tbody>
                    <?php if (!$trips): ?><tr><td colspan="6" class="text-muted">No saved trips yet.</td></tr><?php endif; ?>
                    <?php foreach ($trips as $trip): ?><tr><td><?= e($trip['trip_name']) ?><small class="d-block text-muted"><?= e($destinations[$trip['destination_slug']]['name'] ?? $trip['destination_slug']) ?></small></td><td><?= e($trip['user_name']) ?><small class="d-block text-muted"><?= e($trip['user_email']) ?></small></td><td><?= $trip['start_date'] ? e(date('M j, Y', strtotime($trip['start_date']))) : 'Date not set' ?> · <?= (int) $trip['days'] ?> days</td><td><?= (int) $trip['travelers'] ?></td><td><?= e(date('M j, Y', strtotime($trip['created_at']))) ?></td><td><a class="btn btn-sm btn-outline-dark rounded-pill" href="admin.php?edit_trip=<?= (int) $trip['id'] ?>#trips">Edit</a></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </section>

            <section id="bookings" class="admin-table-card mb-4" aria-labelledby="admin-bookings-title">
                <div class="d-flex justify-content-between align-items-end mb-3"><div><span class="section-kicker">Reservations</span><h2 class="h-section mb-0" id="admin-bookings-title">Manage bookings</h2></div><span class="saved-count"><?= $counts['bookings'] ?> total</span></div>
                <p class="text-muted">Reservation requests are not confirmed until you update their status. Payment details are recorded manually; no card information is collected.</p>
                <form method="get" class="row g-2 align-items-end mb-4">
                    <div class="col-md-5"><label class="form-label" for="booking-search">Search bookings</label><input class="form-control" id="booking-search" name="booking_search" value="<?= e($bookingSearch) ?>" maxlength="120" placeholder="Guest, email, destination, or ID"></div>
                    <div class="col-md-3"><label class="form-label" for="booking-filter-status">Status</label><select class="form-select" id="booking-filter-status" name="booking_status"><option value="">All statuses</option><?php foreach ($bookingStatuses as $status): ?><option value="<?= e($status) ?>" <?= $bookingStatusFilter === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-2"><button class="btn btn-outline-dark rounded-pill w-100" type="submit">Filter</button></div>
                    <div class="col-md-2"><button class="btn btn-outline-primary rounded-pill w-100" type="submit" name="export_bookings" value="csv">Export CSV</button></div>
                </form>
                <?php if (!$bookings): ?><p class="saved-empty"><?= $bookingSearch !== '' || $bookingStatusFilter !== '' ? 'No bookings match these filters.' : 'No reservation requests yet.' ?></p><?php endif; ?>
                <?php foreach ($bookings as $booking): ?>
                    <article class="admin-message">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <strong>#<?= (int) $booking['id'] ?> · <?= e($booking['guest_name']) ?> · <?= e($destinations[$booking['destination_slug']]['name'] ?? $booking['destination_slug']) ?></strong>
                            <time class="text-muted small" datetime="<?= e(date('c', strtotime($booking['created_at']))) ?>"><?= e(date('M j, Y · g:i a', strtotime($booking['created_at']))) ?></time>
                        </div>
                        <div class="small">
                            <a href="mailto:<?= e($booking['guest_email']) ?>"><?= e($booking['guest_email']) ?></a><?= $booking['guest_phone'] ? ' · ' . e($booking['guest_phone']) : '' ?>
                        </div>
                        <p class="mb-2 mt-2">
                            <?= e(date('M j, Y', strtotime($booking['start_date']))) ?> · <?= (int) $booking['days'] ?> days · <?= (int) $booking['travelers'] ?> traveler<?= (int) $booking['travelers'] === 1 ? '' : 's' ?>
                            · Estimate $<?= number_format((float) $booking['estimated_total'], 2) ?>
                        </p>
                        <p class="small mb-2">
                            Guide: <?= $booking['guide_name'] ? e($booking['guide_name']) . ' · $' . number_format((float) $booking['guide_daily_rate'], 2) . '/day · $' . number_format((float) $booking['guide_total'], 2) . ' total' : 'Not selected' ?>
                            · Vehicle: <?= e($booking['vehicle_type'] ?: 'Not needed') ?><?= (int) $booking['vehicle_units_reserved'] > 0 ? ' · ' . (int) $booking['vehicle_units_reserved'] . ' unit(s) reserved' : '' ?>
                            · First-aid kit: <?= (int) $booking['first_aid_kit'] === 1 ? 'Included' : 'Not included' ?>
                        </p>
                        <?php if ($booking['payment_amount_npr'] !== null): ?>
                            <p class="small mb-2">Gateway amount: NPR <?= number_format((float) $booking['payment_amount_npr'], 2) ?> · Gateway status: <?= e((string) $booking['gateway_payment_status']) ?><?= $booking['gateway_transaction_id'] ? ' · Transaction: ' . e((string) $booking['gateway_transaction_id']) : '' ?></p>
                        <?php endif; ?>
                        <?php if ($booking['message']): ?><p class="mb-3"><?= nl2br(e($booking['message'])) ?></p><?php endif; ?>
                        <form method="post" class="row g-2 align-items-end">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_booking"><input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                            <div class="col-sm-4"><label class="form-label mb-1" for="booking-status-<?= (int) $booking['id'] ?>">Reservation status</label><select class="form-select form-select-sm" id="booking-status-<?= (int) $booking['id'] ?>" name="status"><?php foreach ($bookingStatuses as $status): ?><option value="<?= e($status) ?>" <?= $booking['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-3"><label class="form-label mb-1" for="booking-method-<?= (int) $booking['id'] ?>">Payment method</label><select class="form-select form-select-sm" id="booking-method-<?= (int) $booking['id'] ?>" name="payment_method"><?php foreach ($paymentMethods as $method): ?><option value="<?= e($method) ?>" <?= ($booking['payment_method'] ?? 'Unspecified') === $method ? 'selected' : '' ?>><?= e($method) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-3"><label class="form-label mb-1" for="booking-payment-<?= (int) $booking['id'] ?>">Payment status</label><select class="form-select form-select-sm" id="booking-payment-<?= (int) $booking['id'] ?>" name="payment_status"><?php foreach ($paymentStatuses as $paymentStatus): ?><option value="<?= e($paymentStatus) ?>" <?= $booking['payment_status'] === $paymentStatus ? 'selected' : '' ?>><?= e($paymentStatus) ?></option><?php endforeach; ?></select></div>
                            <div class="col-sm-2"><button class="btn btn-sm btn-outline-dark rounded-pill w-100" type="submit">Update</button></div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>

            <section id="gear-requests" class="admin-table-card mb-4" aria-labelledby="admin-gear-requests-title">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div><span class="section-kicker">Gear shop</span><h2 class="h-section mb-0" id="admin-gear-requests-title">Purchase requests</h2></div>
                    <span class="saved-count"><?= $counts['gear_requests'] ?> total</span>
                </div>
                <p class="text-muted">These are requests for manual follow-up, not completed sales. Confirm the item, seller, price, and availability with the customer.</p>
                <?php if (!$gearRequests): ?><p class="saved-empty">No gear requests yet.</p><?php endif; ?>
                <?php foreach ($gearRequests as $request): ?>
                    <article class="admin-message">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <strong>#<?= (int) $request['id'] ?> · <?= e($request['item_name']) ?> · Quantity <?= (int) $request['quantity'] ?></strong>
                            <time class="text-muted small" datetime="<?= e(date('c', strtotime($request['created_at']))) ?>"><?= e(date('M j, Y · g:i a', strtotime($request['created_at']))) ?></time>
                        </div>
                        <div class="small"><a href="mailto:<?= e($request['customer_email']) ?>"><?= e($request['customer_email']) ?></a><?= $request['customer_phone'] ? ' · ' . e($request['customer_phone']) : '' ?></div>
                        <?php if ($request['message']): ?><p class="mb-2 mt-2"><?= nl2br(e($request['message'])) ?></p><?php endif; ?>
                        <form method="post" class="d-flex flex-wrap align-items-center gap-2 mt-2">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_gear_request_status">
                            <input type="hidden" name="gear_request_id" value="<?= (int) $request['id'] ?>">
                            <label class="form-label mb-0" for="gear-request-status-<?= (int) $request['id'] ?>">Status</label>
                            <select class="form-select form-select-sm admin-status-select" id="gear-request-status-<?= (int) $request['id'] ?>" name="status">
                                <?php foreach ($gearStatuses as $status): ?><option value="<?= e($status) ?>" <?= $request['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-dark rounded-pill" type="submit">Update status</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>

            <section id="messages" class="admin-table-card" aria-labelledby="admin-messages-title">
                <div class="d-flex justify-content-between align-items-end mb-3"><div><span class="section-kicker">Inbox</span><h2 class="h-section mb-0" id="admin-messages-title">Recent contact requests</h2></div><span class="saved-count"><?= $counts['messages'] ?> total</span></div>
                <?php if (!$messages): ?><p class="saved-empty">No contact requests yet.</p><?php endif; ?>
                <?php foreach ($messages as $message): ?>
                    <article class="admin-message">
                        <div class="d-flex flex-wrap justify-content-between gap-2"><strong><?= e($message['name']) ?></strong><time class="text-muted small" datetime="<?= e(date('c', strtotime($message['created_at']))) ?>"><?= e(date('M j, Y · g:i a', strtotime($message['created_at']))) ?></time></div>
                        <div class="small"><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a><?= $message['phone'] ? ' · ' . e($message['phone']) : '' ?></div>
                        <p class="mb-2 mt-2"><?= nl2br(e($message['message'])) ?></p>
                        <form method="post" class="d-flex flex-wrap align-items-center gap-2">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_message_status"><input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                            <label class="form-label mb-0" for="message-status-<?= (int) $message['id'] ?>">Status</label>
                            <select class="form-select form-select-sm admin-status-select" id="message-status-<?= (int) $message['id'] ?>" name="status"><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $message['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select>
                            <button class="btn btn-sm btn-outline-dark rounded-pill" type="submit">Update status</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
