<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function yatra_payment_env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return is_string($value) ? trim($value) : $default;
}

function yatra_payment_mode(): string
{
    $mode = strtolower(yatra_payment_env('YATRAPLAN_PAYMENT_MODE', 'sandbox'));
    if (!in_array($mode, ['sandbox', 'production'], true)) {
        throw new RuntimeException('Payment mode must be sandbox or production.');
    }

    return $mode;
}

function yatra_payment_base_url(): string
{
    $baseUrl = yatra_payment_env('YATRAPLAN_BASE_URL');
    if ($baseUrl === '' && yatra_payment_mode() === 'sandbox') {
        $baseUrl = 'http://localhost/YatraPlan';
    }

    $parts = parse_url($baseUrl);
    if ($baseUrl === '' || $parts === false || empty($parts['host'])
        || !isset($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        throw new RuntimeException('Configure YATRAPLAN_BASE_URL as the public website base URL.');
    }

    if (yatra_payment_mode() === 'production' && strtolower($parts['scheme']) !== 'https') {
        throw new RuntimeException('Production checkout requires a public HTTPS website URL.');
    }

    return rtrim($baseUrl, '/');
}

function yatra_payment_rate(): float
{
    $rawRate = yatra_payment_env('YATRAPLAN_PAYMENT_NPR_PER_USD', '500');
    if (!is_numeric($rawRate)) {
        throw new RuntimeException('Configure a valid NPR per USD payment rate.');
    }

    $rate = (float) $rawRate;
    if (!is_finite($rate) || $rate <= 0 || $rate > 10000) {
        throw new RuntimeException('Configure a valid NPR per USD payment rate.');
    }

    return $rate;
}

function yatra_payment_amount_paisa(float $amountUsd): int
{
    if (!is_finite($amountUsd) || $amountUsd <= 0) {
        throw new InvalidArgumentException('The booking estimate must be greater than zero.');
    }

    $amountNpr = round($amountUsd * yatra_payment_rate(), 2);
    $amountPaisa = (int) round($amountNpr * 100);
    if ($amountPaisa < 1000 || $amountPaisa > 2000000000) {
        throw new InvalidArgumentException('The converted booking amount is outside the supported payment range.');
    }

    return $amountPaisa;
}

function yatra_payment_unavailable_reason(string $provider): string
{
    if (!in_array($provider, ['esewa', 'khalti'], true)) {
        return 'This payment option is not available yet.';
    }

    try {
        $mode = yatra_payment_mode();
        yatra_payment_base_url();
        yatra_payment_rate();
    } catch (RuntimeException $exception) {
        return $exception->getMessage();
    }

    if ($mode === 'production' && yatra_payment_env('YATRAPLAN_LIVE_PRICES_CONFIRMED') !== '1') {
        return 'Live checkout is disabled until real booking prices are confirmed.';
    }

    if ($provider === 'esewa') {
        if (yatra_payment_env('YATRAPLAN_ESEWA_SECRET_KEY') === '') {
            return 'Configure the eSewa secret key in the server environment before enabling checkout.';
        }
        $productCode = yatra_payment_env('YATRAPLAN_ESEWA_PRODUCT_CODE', $mode === 'sandbox' ? 'EPAYTEST' : '');
        if ($productCode === '' || $mode === 'production' && $productCode === 'EPAYTEST') {
            return 'Configure the production eSewa product code before enabling live checkout.';
        }
    } elseif (yatra_payment_env('YATRAPLAN_KHALTI_SECRET_KEY') === '') {
        return 'Configure the Khalti secret key in the server environment before enabling checkout.';
    }

    return '';
}

function yatra_payment_amount_text(int $amountPaisa): string
{
    return number_format($amountPaisa / 100, 2, '.', '');
}

function yatra_payment_request_json(string $url, string $secretKey, array $payload): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL is required for payment checkout.');
    }

    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        throw new RuntimeException('Payment request could not be encoded.');
    }

    $handle = curl_init($url);
    if ($handle === false) {
        throw new RuntimeException('Payment request could not be started.');
    }

    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_HTTPHEADER => [
            'Authorization: key ' . $secretKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $curlError = curl_error($handle);
    unset($handle);

    if (!is_string($body) || $curlError !== '') {
        error_log('YatraPlan payment gateway request failed: ' . $curlError);
        throw new RuntimeException('The payment provider could not be reached. Your booking is saved with payment pending.');
    }

    $response = json_decode($body, true);
    if (!is_array($response) || $status < 200 || $status >= 300) {
        error_log('YatraPlan payment gateway returned HTTP ' . $status . '.');
        throw new RuntimeException('The payment provider did not accept the checkout request. Your booking is saved with payment pending.');
    }

    return $response;
}

function yatra_payment_update_provider_reference(int $paymentId, string $providerReference): void
{
    $statement = db()->prepare(
        'UPDATE booking_payments
         SET provider_reference = :provider_reference, status = :status
         WHERE id = :id AND status = :initiating_status'
    );
    $statement->execute([
        'provider_reference' => $providerReference,
        'status' => 'Pending',
        'id' => $paymentId,
        'initiating_status' => 'Initiating',
    ]);
}

function yatra_payment_start(int $paymentId): array
{
    $statement = db()->prepare(
        'SELECT p.id, p.provider, p.order_reference, p.amount_npr, p.amount_paisa,
                b.guest_name, b.guest_email, b.guest_phone
         FROM booking_payments p
         INNER JOIN bookings b ON b.id = p.booking_id
         WHERE p.id = :id LIMIT 1'
    );
    $statement->execute(['id' => $paymentId]);
    $payment = $statement->fetch();
    if (!$payment) {
        throw new RuntimeException('The payment record could not be found.');
    }

    $provider = (string) $payment['provider'];
    $unavailableReason = yatra_payment_unavailable_reason($provider);
    if ($unavailableReason !== '') {
        throw new RuntimeException($unavailableReason);
    }

    $mode = yatra_payment_mode();
    $baseUrl = yatra_payment_base_url();
    $amountPaisa = (int) $payment['amount_paisa'];
    $amountNpr = yatra_payment_amount_text($amountPaisa);
    $orderReference = (string) $payment['order_reference'];

    if ($provider === 'esewa') {
        $productCode = yatra_payment_env('YATRAPLAN_ESEWA_PRODUCT_CODE', $mode === 'sandbox' ? 'EPAYTEST' : '');
        $secretKey = yatra_payment_env('YATRAPLAN_ESEWA_SECRET_KEY');
        $signedFieldNames = 'total_amount,transaction_uuid,product_code';
        $signatureMessage = 'total_amount=' . $amountNpr
            . ',transaction_uuid=' . $orderReference
            . ',product_code=' . $productCode;
        $signature = base64_encode(hash_hmac('sha256', $signatureMessage, $secretKey, true));
        $returnBase = $baseUrl . '/payment-return.php?provider=esewa&order=' . rawurlencode($orderReference);
        $fields = [
            'amount' => $amountNpr,
            'tax_amount' => '0',
            'total_amount' => $amountNpr,
            'transaction_uuid' => $orderReference,
            'product_code' => $productCode,
            'product_service_charge' => '0',
            'product_delivery_charge' => '0',
            'success_url' => $returnBase . '&result=success',
            'failure_url' => $returnBase . '&result=failure',
            'signed_field_names' => $signedFieldNames,
            'signature' => $signature,
        ];
        $action = $mode === 'sandbox'
            ? 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
            : 'https://epay.esewa.com.np/api/epay/main/v2/form';

        yatra_payment_update_provider_reference($paymentId, $orderReference);
        return ['type' => 'post_form', 'url' => $action, 'fields' => $fields];
    }

    $apiBase = $mode === 'sandbox' ? 'https://dev.khalti.com/api/v2' : 'https://khalti.com/api/v2';
    $payload = [
        'return_url' => $baseUrl . '/payment-return.php?provider=khalti',
        'website_url' => $baseUrl,
        'amount' => $amountPaisa,
        'purchase_order_id' => $orderReference,
        'purchase_order_name' => 'YatraPlan booking ' . $orderReference,
        'customer_info' => [
            'name' => (string) $payment['guest_name'],
            'email' => (string) $payment['guest_email'],
        ],
    ];
    if (!empty($payment['guest_phone'])) {
        $payload['customer_info']['phone'] = (string) $payment['guest_phone'];
    }

    $response = yatra_payment_request_json(
        $apiBase . '/epayment/initiate/',
        yatra_payment_env('YATRAPLAN_KHALTI_SECRET_KEY'),
        $payload
    );
    $paymentUrl = isset($response['payment_url']) && is_string($response['payment_url'])
        ? $response['payment_url']
        : '';
    $pidx = isset($response['pidx']) && is_string($response['pidx']) ? $response['pidx'] : '';
    $urlParts = parse_url($paymentUrl);
    $expectedHost = $mode === 'sandbox' ? 'test-pay.khalti.com' : 'pay.khalti.com';
    if ($pidx === '' || $urlParts === false || strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
        || strtolower((string) ($urlParts['host'] ?? '')) !== $expectedHost) {
        error_log('YatraPlan Khalti initiation response did not contain a valid checkout URL.');
        throw new RuntimeException('Khalti did not return a valid checkout link. Your booking is saved with payment pending.');
    }

    yatra_payment_update_provider_reference($paymentId, $pidx);
    return ['type' => 'redirect', 'url' => $paymentUrl];
}

function yatra_payment_http_get_json(string $url): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL is required to verify payments.');
    }

    $handle = curl_init($url);
    if ($handle === false) {
        throw new RuntimeException('Payment verification could not be started.');
    }

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $curlError = curl_error($handle);
    unset($handle);

    if (!is_string($body) || $curlError !== '' || $status < 200 || $status >= 300) {
        error_log('YatraPlan payment verification request failed with HTTP ' . $status . '.');
        throw new RuntimeException('The payment provider could not verify this transaction.');
    }

    $response = json_decode($body, true);
    if (!is_array($response)) {
        throw new RuntimeException('The payment provider returned an invalid verification response.');
    }

    return $response;
}

function yatra_payment_lookup_khalti(array $payment, string $pidx): array
{
    $mode = yatra_payment_mode();
    $apiBase = $mode === 'sandbox' ? 'https://dev.khalti.com/api/v2' : 'https://khalti.com/api/v2';
    $response = yatra_payment_request_json(
        $apiBase . '/epayment/lookup/',
        yatra_payment_env('YATRAPLAN_KHALTI_SECRET_KEY'),
        ['pidx' => $pidx]
    );

    if (($response['pidx'] ?? '') !== $pidx
        || (int) ($response['total_amount'] ?? -1) !== (int) $payment['amount_paisa']) {
        throw new RuntimeException('Khalti verification did not match the booking amount.');
    }

    $state = match ((string) ($response['status'] ?? '')) {
        'Completed' => 'Paid',
        'Refunded' => 'Refunded',
        'User canceled', 'Expired' => 'Failed',
        default => 'Pending',
    };

    return [
        'state' => $state,
        'gateway_transaction_id' => isset($response['transaction_id']) && is_string($response['transaction_id'])
            ? $response['transaction_id']
            : null,
    ];
}

function yatra_payment_verify_esewa_signature(array $response, string $secretKey): bool
{
    $signedNames = $response['signed_field_names'] ?? null;
    $signature = $response['signature'] ?? null;
    if (!is_string($signedNames) || $signedNames === '' || !is_string($signature) || $signature === '') {
        return false;
    }

    $names = explode(',', $signedNames);
    $parts = [];
    foreach ($names as $name) {
        if ($name === '' || !array_key_exists($name, $response) || !is_scalar($response[$name])) {
            return false;
        }
        $parts[] = $name . '=' . (string) $response[$name];
    }

    $expected = base64_encode(hash_hmac('sha256', implode(',', $parts), $secretKey, true));
    return hash_equals($expected, $signature);
}

function yatra_payment_lookup_esewa(array $payment, string $orderReference): array
{
    $mode = yatra_payment_mode();
    $productCode = yatra_payment_env('YATRAPLAN_ESEWA_PRODUCT_CODE', $mode === 'sandbox' ? 'EPAYTEST' : '');
    $baseUrl = $mode === 'sandbox'
        ? 'https://rc.esewa.com.np/api/epay/transaction/status/'
        : 'https://esewa.com.np/api/epay/transaction/status/';
    $query = http_build_query([
        'product_code' => $productCode,
        'total_amount' => yatra_payment_amount_text((int) $payment['amount_paisa']),
        'transaction_uuid' => $orderReference,
    ]);
    $response = yatra_payment_http_get_json($baseUrl . '?' . $query);

    if (($response['transaction_uuid'] ?? '') !== $orderReference
        || ($response['product_code'] ?? '') !== $productCode
        || (int) round((float) ($response['total_amount'] ?? -1) * 100) !== (int) $payment['amount_paisa']) {
        throw new RuntimeException('eSewa verification did not match the booking amount.');
    }

    $state = match ((string) ($response['status'] ?? '')) {
        'COMPLETE' => 'Paid',
        'FULL_REFUND', 'PARTIAL_REFUND' => 'Refunded',
        'NOT_FOUND', 'CANCELED' => 'Failed',
        default => 'Pending',
    };

    return [
        'state' => $state,
        'gateway_transaction_id' => isset($response['ref_id']) && is_string($response['ref_id'])
            ? $response['ref_id']
            : null,
    ];
}

function yatra_payment_find_return_record(string $provider, string $reference): ?array
{
    if ($provider === 'khalti') {
        $statement = db()->prepare(
            'SELECT p.id, p.booking_id, p.provider, p.order_reference, p.provider_reference,
                    p.amount_paisa, b.destination_slug
             FROM booking_payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             WHERE p.provider = :provider
               AND (p.provider_reference = :provider_reference OR p.order_reference = :order_reference)
             ORDER BY p.id DESC LIMIT 1'
        );
        $statement->execute([
            'provider' => $provider,
            'provider_reference' => $reference,
            'order_reference' => $reference,
        ]);
    } else {
        $statement = db()->prepare(
            'SELECT p.id, p.booking_id, p.provider, p.order_reference, p.provider_reference,
                    p.amount_paisa, b.destination_slug
             FROM booking_payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             WHERE p.provider = :provider AND p.order_reference = :order_reference
             LIMIT 1'
        );
        $statement->execute(['provider' => $provider, 'order_reference' => $reference]);
    }

    $payment = $statement->fetch();
    return $payment ?: null;
}

function yatra_payment_set_state(array $payment, string $state, ?string $gatewayTransactionId): void
{
    if (!in_array($state, ['Pending', 'Paid', 'Failed', 'Refunded'], true)) {
        throw new InvalidArgumentException('Invalid payment state.');
    }

    $connection = db();
    $connection->beginTransaction();
    try {
        $currentStatement = $connection->prepare(
            'SELECT p.status, b.payment_status
             FROM booking_payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             WHERE p.id = :id FOR UPDATE'
        );
        $currentStatement->execute(['id' => (int) $payment['id']]);
        $currentRecord = $currentStatement->fetch();
        if (!$currentRecord) {
            throw new RuntimeException('The payment record could not be found.');
        }

        $currentStatus = (string) $currentRecord['status'];
        $currentBookingStatus = (string) $currentRecord['payment_status'];
        $canUpdatePayment = !in_array($currentStatus, ['Paid', 'Refunded'], true)
            || $currentStatus === 'Paid' && $state === 'Refunded';
        if ($currentStatus === 'Failed' && $state === 'Pending') {
            $canUpdatePayment = false;
        }

        if ($canUpdatePayment) {
            $updatePayment = $connection->prepare(
                'UPDATE booking_payments
                 SET status = :status, gateway_transaction_id = COALESCE(:gateway_transaction_id, gateway_transaction_id)
                 WHERE id = :id'
            );
            $updatePayment->execute([
                'status' => $state,
                'gateway_transaction_id' => $gatewayTransactionId,
                'id' => (int) $payment['id'],
            ]);
        }

        $canUpdateBooking = !in_array($currentBookingStatus, ['Paid', 'Refunded'], true)
            || $currentBookingStatus === 'Paid' && $state === 'Refunded';
        if ($currentStatus === 'Failed' && $state === 'Pending') {
            $canUpdateBooking = false;
        }
        if ($canUpdateBooking) {
            $updateBooking = $connection->prepare('UPDATE bookings SET payment_status = :payment_status WHERE id = :id');
            $updateBooking->execute([
                'payment_status' => $state,
                'id' => (int) $payment['booking_id'],
            ]);
        }

        $connection->commit();
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function yatra_payment_process_return(array $query): array
{
    $provider = isset($query['provider']) && is_string($query['provider']) ? $query['provider'] : '';
    if (!in_array($provider, ['esewa', 'khalti'], true)) {
        throw new RuntimeException('Unknown payment provider.');
    }

    if ($provider === 'khalti') {
        $pidx = isset($query['pidx']) && is_string($query['pidx']) ? trim($query['pidx']) : '';
        $orderReference = isset($query['purchase_order_id']) && is_string($query['purchase_order_id'])
            ? trim($query['purchase_order_id'])
            : '';
        $reference = $pidx !== '' ? $pidx : $orderReference;
        if ($reference === '') {
            throw new RuntimeException('Khalti did not return a payment reference.');
        }
        $payment = yatra_payment_find_return_record($provider, $reference);
        if (!$payment || $pidx === '' || ($payment['provider_reference'] ?? '') !== $pidx) {
            throw new RuntimeException('Khalti returned an unknown payment reference.');
        }
        if ($orderReference !== '' && $orderReference !== $payment['order_reference']) {
            throw new RuntimeException('Khalti returned a payment reference that did not match the booking.');
        }

        $verification = yatra_payment_lookup_khalti($payment, $pidx);
    } else {
        $orderReference = isset($query['order']) && is_string($query['order']) ? trim($query['order']) : '';
        $encodedData = isset($query['data']) && is_string($query['data']) ? $query['data'] : '';
        $response = [];
        if ($encodedData !== '') {
            $encodedData = str_replace(' ', '+', $encodedData);
            $decoded = base64_decode($encodedData, true);
            if (!is_string($decoded)) {
                throw new RuntimeException('eSewa returned an invalid payment response.');
            }
            $response = json_decode($decoded, true);
            if (!is_array($response)
                || !yatra_payment_verify_esewa_signature($response, yatra_payment_env('YATRAPLAN_ESEWA_SECRET_KEY'))) {
                throw new RuntimeException('eSewa returned a payment response that could not be verified.');
            }
            $signedOrderReference = isset($response['transaction_uuid']) && is_string($response['transaction_uuid'])
                ? $response['transaction_uuid']
                : '';
            if ($signedOrderReference === '' || $orderReference !== '' && $signedOrderReference !== $orderReference) {
                throw new RuntimeException('eSewa returned a transaction that did not match the booking.');
            }
            $orderReference = $signedOrderReference;
        }

        if ($orderReference === '') {
            throw new RuntimeException('eSewa did not return a payment reference.');
        }
        $payment = yatra_payment_find_return_record($provider, $orderReference);
        if (!$payment) {
            throw new RuntimeException('eSewa returned an unknown payment reference.');
        }
        $verification = yatra_payment_lookup_esewa($payment, $orderReference);
    }

    yatra_payment_set_state($payment, $verification['state'], $verification['gateway_transaction_id']);
    return [
        'booking_id' => (int) $payment['booking_id'],
        'destination_slug' => (string) $payment['destination_slug'],
        'state' => (string) $verification['state'],
    ];
}
