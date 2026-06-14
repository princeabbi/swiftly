<?php
// === Swiftly Config ===
// In production, load these from environment variables.

define('APP_NAME', 'Swiftly');
define('APP_ENV', getenv('APP_ENV') ?: 'development');

define('MONGO_URI', getenv('MONGO_URI') ?: 'mongodb://localhost:27017');
define('DB_NAME',   getenv('DB_NAME')   ?: 'swiftly');

define('JWT_SECRET', getenv('JWT_SECRET') ?: 'CHANGE_ME_TO_LONG_RANDOM_STRING_64_CHARS_MIN');
define('JWT_TTL',    60 * 60 * 24 * 7); // 7 days

define('STRIPE_SECRET', getenv('STRIPE_SECRET') ?: '');
define('STRIPE_PUBLIC', getenv('STRIPE_PUBLIC') ?: '');

// Pricing (per ride type)
$RIDE_PRICING = [
    'bike'     => ['base' => 1.0, 'perKm' => 0.5,  'perMin' => 0.10],
    'go'       => ['base' => 2.0, 'perKm' => 1.0,  'perMin' => 0.15],
    'shared'   => ['base' => 1.5, 'perKm' => 0.7,  'perMin' => 0.10],
    'premium'  => ['base' => 4.0, 'perKm' => 1.8,  'perMin' => 0.25],
    'suv'      => ['base' => 5.0, 'perKm' => 2.0,  'perMin' => 0.30],
    'intercity'=> ['base' => 8.0, 'perKm' => 1.2,  'perMin' => 0.10],
    'parcel'   => ['base' => 2.0, 'perKm' => 0.6,  'perMin' => 0.05],
];
define('RIDE_PRICING_JSON', json_encode($RIDE_PRICING));

date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');
