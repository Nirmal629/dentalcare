<?php

return [
    'clinics' => json_decode(env('RAZORPAY_TEST_CLINICS', '{}'), true, 16, JSON_THROW_ON_ERROR),
];