<?php
require_once('stripe-php-master/init.php');

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// ! Input the generated stripe test secret key here
\Stripe\Stripe::setApiKey('');

// * this will read and decode incoming JSON from the post request we sent in the payment-page.php
$input = json_decode(file_get_contents('php://input'), true);

// * checker for null values
if (!is_array($input) || !isset($input['tenantId']) || !isset($input['amount'])) {
  echo json_encode([
    'success' => false,
    'message' => 'Missing or invalid tenantId or amount.'
  ]);
  exit;
}

// * storing the input on tenantId and amount variable
$tenantId = $input['tenantId'];
$amount = $input['amount'];

// ! BASE URL, modify this on your own domain url
$BASE_URL = 'http://localhost/PHP-PROJECTS/FREELANCE/CSDS/payment-page.php';

try {
  $session = \Stripe\Checkout\Session::create([
    'payment_method_types' => ['card'],
    'line_items' => [
      [
        'price_data' => [
          'currency' => 'php',
          'product_data' => [
            'name' => 'Tenant Payment',
          ],
          'unit_amount' => $amount * 100,
        ],
        'quantity' => 1,
      ]
    ],
    'mode' => 'payment',
    'payment_intent_data' => [
      'metadata' => [
        'tenantId' => $tenantId,
      ],
    ],
    'success_url' => $BASE_URL . '?success=true&session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $BASE_URL . '?success=false',
  ]);

  // * returns the session URL in JSON
  echo json_encode([
    'success' => true,
    'url' => $session->url,
  ]);
} catch (Exception $e) {
  echo json_encode([
    'success' => false,
    'message' => 'Stripe error: ' . $e->getMessage(),
  ]);
}