<?php
require_once __DIR__ . '/../vendor/autoload.php';
$STRIPE_SECRET_KEY     = 'sk_test_YOUR_KEY_HERE';
$STRIPE_WEBHOOK_SECRET = 'whsec_YOUR_SECRET_HERE';
$stripe = new \Stripe\StripeClient($STRIPE_SECRET_KEY);