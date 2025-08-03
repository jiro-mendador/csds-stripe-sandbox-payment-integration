<?php
require_once('stripe-php-master/init.php');

// ! Input the generated stripe test secret key here
\Stripe\Stripe::setApiKey('');
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Stripe Payment Demo</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f0f8ff;
    }

    .payment-box {
      max-width: 500px;
      margin: auto;
      padding: 2rem;
      background-color: #ffffff;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0, 123, 255, 0.2);
    }

    .payment-status {
      padding: 1rem;
      color: white;
      text-align: center;
      font-size: 1.5rem;
      font-weight: bold;
      border-radius: 0.5rem;
      margin: 1rem auto;
      max-width: 500px;
    }

    #paymentHistory {
      margin-top: 20px;
    }

    .payment-card {
      border: 1px solid #ccc;
      border-radius: 5px;
      padding: 10px;
      margin-bottom: 10px;
    }
  </style>
</head>

<body>

  <!-- ! PUT THE LOGIC INSIDE HERE FOR SUCCESSFUL OR FAILED PAYMENTS -->
  <?php if (isset($_GET["success"])): ?>
    <div class="payment-status <?= $_GET["success"] === "true" ? 'bg-success' : 'bg-danger' ?>" id="payment-status">

      <!-- * FOR GETTING THE TRANSACTION NUMBER -->
      <?php
      if ($_GET["success"] === "true") {
        $session = \Stripe\Checkout\Session::retrieve($_GET['session_id']);
        
        // * getting reference number
        $paymentIntentId = $session->payment_intent;
        
        // * getting tenant id and amount used on the stripe checkout 
        $paymentIntent = \Stripe\PaymentIntent::retrieve($paymentIntentId);
        // * getting the tenant id
        $tenantId = $paymentIntent->metadata->tenantId ?? 'unknown';
        
        // * getting the amount paid
        $amountInCents = $paymentIntent->amount;
        $amount = $amountInCents / 100;

        // * THE REFERENCE NUMBER:
        // htmlspecialchars($paymentIntentId)

        // * TENANT ID
        // htmlspecialchars($tenantId)

        // * AMOUNT PAID:
        // number_format($amount, 2)

        // * YOUR LOGIC FOR SUCCESSFUL PAYMENT...
      } else {
        // * YOUR LOGIC FOR FAILED PAYMENT...
      }
      ?>

      <?= $_GET["success"] === "true" ? "PAYMENT SUCCESS" : "PAYMENT FAILED" ?>
      <?= $_GET["success"] === "true" ? "REF NUM: " . htmlspecialchars($paymentIntentId) : "" ?>
    </div>
  <?php endif; ?>

  <div class="container mt-5">
    <div class="payment-box">
      <h3 class="text-center text-primary">Make a Payment</h3>
      <form id="payment-form">
        <div class="mb-3">
          <label class="form-label">Tenant ID</label>
          <input type="text" class="form-control" name="tenantId" id="tenantId" required />
        </div>
        <div class="mb-3">
          <label class="form-label">Amount (PHP)</label>
          <input type="number" class="form-control" name="amount" id="amount" required />
        </div>
        <button type="submit" class="btn btn-primary w-100">Pay Now</button>
      </form>
      <div id="payment-result" class="mt-3 text-center fw-bold"></div>
    </div>
  </div>

  <!-- ! THIS IS OPTIONAL, if you want to also get directly from stripe the history for all tenants or specific tenants -->
  <div class="container mt-5">
    <div class="payment-box">
      <h1>Tenant Payment History</h1>
      <input type="text" id="tenantIdInput" placeholder="Enter Tenant ID (optional)" />
      <button id="get-payments-btn">Get Payments</button>

      <div id="paymentHistory"></div>
    </div>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const form = document.getElementById("payment-form");
      const resultDiv = document.getElementById("payment-result");

      // * event for the form element to detect form submission
      form.addEventListener("submit", async (e) => {
        // * preventing it to reload
        e.preventDefault();

        const tenantId = document.getElementById("tenantId").value;
        const amount = document.getElementById("amount").value;

        try {
          // * sending the post request (amount, tenantId) to stripe api
          const response = await fetch("process-payment.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify({ tenantId, amount })
          });

          // * if successful, this will return a link for stripe checkout (NOT JSON DATA)
          const data = await response.json();

          if (data.url) {
            // * stripe url checkout
            window.location.href = data.url;
          } else {
            // * IT RETURNS JSON DATA IF UNSUCCESSFUL
            resultDiv.innerText = data.message || "Something went wrong.";
            resultDiv.className = data.success ? "text-success" : "text-danger";
          }
        } catch (error) {
          resultDiv.innerText = "Failed to initiate payment.";
          resultDiv.className = "text-danger";
        }
      });

      // * this will auto-hide success/error message
      const statusDiv = document.getElementById("payment-status");
      if (statusDiv) {
        setTimeout(() => {
          statusDiv.style.display = "none";

          const url = new URL(window.location.href);
          url.searchParams.delete("success");
          window.history.replaceState({}, document.title, url.pathname);
        }, 3000);
      }

      // * OPTIONAL, this is for retrieving payment history on stripe (all or specific)
      async function fetchPayments() {
        const tenantId = document.getElementById("tenantIdInput").value.trim();
        const url = tenantId
          ? `payment-history.php?tenantId=${encodeURIComponent(tenantId)}`
          : 'payment-history.php';

        try {
          const response = await fetch(url);
          const data = await response.json();

          const historyDiv = document.getElementById("paymentHistory");
          historyDiv.innerHTML = "";

          if (!data.success) {
            historyDiv.innerHTML = `<p style="color: red;">Error: ${data.message}</p>`;
            return;
          }

          if (data.count === 0) {
            historyDiv.innerHTML = "<p>No payments found.</p>";
            return;
          }

          data.payments.forEach(payment => {
            const div = document.createElement("div");
            div.className = "payment-card";
            div.innerHTML = `
            <strong>Tenant ID:</strong> ${payment.tenantId}<br>
            <strong>Amount:</strong> ₱${payment.amount}<br>
            <strong>Currency:</strong> ${payment.currency}<br>
            <strong>Status:</strong> ${payment.status}<br>
            <strong>Payment Method:</strong> ${payment.payment_method}<br>
            <strong>Date:</strong> ${payment.created}
          `;
            historyDiv.appendChild(div);
          });
        } catch (error) {
          console.error("Fetch error:", error);
          document.getElementById("paymentHistory").innerHTML = `<p style="color:red;">Error fetching payment history.</p>`;
        }
      }

      // * just calling the fetch payment history function here on button click
      const getPaymentHistoryButton = document.getElementById("get-payments-btn");
      getPaymentHistoryButton.addEventListener("click", fetchPayments);

    });
  </script>
</body>

</html>