# FOR STRIPE API KEY (this is on my account) = CAN BE FOUND ON ENV

# to create yours follow the ff steps:

# STEP 1:
- sign in or sign up in https://stripe.com/
# STEP 2:
- go to https://dashboard.stripe.com/test/dashboard 
- right middle side > click secret key to copy secret key api 
- paste this on payment-page.php, process-payment.php, and payment-history.php

# STEP 3:
- go to payment-page.php and try to make a payment

# STEP 4:
- go to https://dashboard.stripe.com/test/payments to view the recorder payments in stripe

# FOR CARD SIMULATION USE: https://docs.stripe.com/testing

# OPTIONAL (THIS IS ALREADY INCLUDED IN THE FOLDER): FOR Stripe SDK: Download as ZIP https://github.com/stripe/stripe-php then extract on the main folder the payment-page.php is in

# NOTE: you don't have to modify payment-history.php and process-payment.php (except for the secret key) as those files are just calling the stripe api