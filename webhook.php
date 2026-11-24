<?php
require_once __DIR__ . '/config/stripe.php';
include __DIR__ . '/config/db_connect.php';

$payload   = @file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $STRIPE_WEBHOOK_SECRET);
} catch (\UnexpectedValueException $e) {
    http_response_code(400); exit('Invalid payload');
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    http_response_code(400); exit('Invalid signature');
}

if ($event->type === 'checkout.session.completed') {
    $session   = $event->data->object;
    $bookingID = intval($session->metadata->booking_id ?? 0);

    if ($bookingID > 0 && $session->payment_status === 'paid') {
        $sess_id = $conn->real_escape_string($session->id);
        $pi_id   = $conn->real_escape_string($session->payment_intent ?? '');

        $conn->query("UPDATE bookings
                      SET Payment_Status = 'Paid', Booking_Status = 'Confirmed'
                      WHERE BookingID = $bookingID AND Payment_Status <> 'Paid'");

        $conn->query("UPDATE payments
                      SET Payment_Status = 'Paid', Stripe_Payment_Intent = '$pi_id'
                      WHERE BookingID = $bookingID AND Stripe_Session_ID = '$sess_id'");
    }
}

http_response_code(200);