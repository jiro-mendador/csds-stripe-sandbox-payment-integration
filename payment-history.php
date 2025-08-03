<?php
require_once('stripe-php-master/init.php');
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// ! Input the generated stripe test secret key here 
\Stripe\Stripe::setApiKey('');

// * THIS IS OPTIONAL, if you want to get the specific payment history of a tenant include it in the get request in payment-page.php 
$tenantIdFilter = $_GET['tenantId'] ?? null;

try {
  $payments = \Stripe\PaymentIntent::all(['limit' => 100]);

  $result = [];

  foreach ($payments->data as $payment) {
    $tenantId = $payment->metadata->tenantId ?? null;

    // * this is a checker that if tenantId filter is set, we will skip if the data not matched
    if ($tenantIdFilter && $tenantId !== $tenantIdFilter) {
      continue;
    }

    $result[] = [
      'tenantId' => $tenantId ?? 'N/A',
      'amount' => number_format($payment->amount / 100, 2),
      'currency' => strtoupper($payment->currency),
      'status' => $payment->status,
      'payment_method' => $payment->payment_method_types[0] ?? 'N/A',
      'created' => date('Y-m-d H:i:s', $payment->created),
    ];
  }

  echo json_encode([
    'success' => true,
    'count' => count($result),
    'payments' => $result
  ]);
} catch (Exception $e) {
  echo json_encode([
    'success' => false,
    'message' => 'Error fetching payments: ' . $e->getMessage()
  ]);
}