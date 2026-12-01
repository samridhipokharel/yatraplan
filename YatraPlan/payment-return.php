<?php
require_once __DIR__ . '/includes/payments.php';

try {
    $result = yatra_payment_process_return($_GET);
    $bookingId = (int) $result['booking_id'];
    $destinationSlug = (string) $result['destination_slug'];
    $_SESSION['booking_confirmation'] = $bookingId;

    if ($result['state'] === 'Paid') {
        $_SESSION['payment_notice'] = [
            'type' => 'success',
            'message' => 'Payment verified by the provider. Your reservation is still a request and will be reviewed by our team.',
        ];
    } elseif ($result['state'] === 'Refunded') {
        $_SESSION['payment_notice'] = [
            'type' => 'warning',
            'message' => 'The provider reports this payment as refunded. Contact us if the refund amount or timing needs review.',
        ];
    } elseif ($result['state'] === 'Failed') {
        $_SESSION['payment_notice'] = [
            'type' => 'danger',
            'message' => 'The provider did not complete this payment. Your reservation request is saved; contact us if you believe you were charged.',
        ];
    } else {
        $_SESSION['payment_notice'] = [
            'type' => 'warning',
            'message' => 'Payment is still pending provider verification. Do not submit another payment; contact us if the status does not update.',
        ];
    }

    header('Location: destination-details.php?slug=' . rawurlencode($destinationSlug) . '&booking=' . $bookingId . '#booking');
    exit;
} catch (RuntimeException $exception) {
    error_log('YatraPlan payment return could not be verified: ' . $exception->getMessage());
    $bookingId = isset($_SESSION['booking_confirmation']) ? (int) $_SESSION['booking_confirmation'] : 0;
    if ($bookingId > 0) {
        try {
            $statement = db()->prepare('SELECT destination_slug FROM bookings WHERE id = :id LIMIT 1');
            $statement->execute(['id' => $bookingId]);
            $destinationSlug = $statement->fetchColumn();
            if (is_string($destinationSlug) && $destinationSlug !== '') {
                $_SESSION['payment_notice'] = [
                    'type' => 'danger',
                    'message' => 'We could not verify this payment. Do not pay again; contact us with your reservation reference.',
                ];
                header('Location: destination-details.php?slug=' . rawurlencode($destinationSlug) . '&booking=' . $bookingId . '#booking');
                exit;
            }
        } catch (PDOException $databaseException) {
            error_log('YatraPlan payment return could not load its booking: ' . $databaseException->getMessage());
        }
    }

    http_response_code(400);
    $pageTitle = 'Payment verification';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section-space container">
        <div class="alert alert-danger" role="alert">We could not verify this payment. Do not pay again; contact YatraPlan support with your reservation reference.</div>
        <a class="btn btn-outline-dark rounded-pill" href="destinations.php">Return to destinations</a>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
}
