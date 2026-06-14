<?php
require_once __DIR__ . '/middleware/cors.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/RideController.php';
require_once __DIR__ . '/controllers/DriverController.php';
require_once __DIR__ . '/controllers/WalletController.php';
require_once __DIR__ . '/controllers/AdminController.php';

// Parse request
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = preg_replace('#^.*?/api/#', '/', $uri); // normalise prefix
$uri = '/' . trim($uri, '/');

$body = [];
if (in_array($method, ['POST','PUT','PATCH'])) {
    $raw = file_get_contents('php://input');
    $body = $raw ? (json_decode($raw, true) ?: []) : ($_POST ?: []);
}

// Health
if ($uri === '/' || $uri === '/health') {
    Response::ok(['service' => 'Swiftly API', 'time' => date('c')]);
}

// === Auth ===
if ($method === 'POST' && $uri === '/auth/register') AuthController::register($body);
if ($method === 'POST' && $uri === '/auth/login')    AuthController::login($body);
if ($method === 'POST' && $uri === '/auth/forgot')   AuthController::forgot($body);
if ($method === 'GET'  && $uri === '/auth/me')       AuthController::me(authUser());

// === Rides ===
if ($method === 'POST' && $uri === '/rides/estimate') RideController::estimate(authUser(), $body);
if ($method === 'POST' && $uri === '/rides/book')     RideController::book(authUser(), $body);
if ($method === 'GET'  && $uri === '/rides/my')       RideController::myRides(authUser());
if ($method === 'GET'  && preg_match('#^/rides/([a-f0-9]{24})$#', $uri, $m))
    RideController::show(authUser(), $m[1]);
if ($method === 'POST' && preg_match('#^/rides/([a-f0-9]{24})/cancel$#', $uri, $m))
    RideController::cancel(authUser(), $m[1]);
if ($method === 'POST' && preg_match('#^/rides/([a-f0-9]{24})/rate$#', $uri, $m))
    RideController::rate(authUser(), $m[1], $body);

// === Driver ===
if ($method === 'POST' && $uri === '/driver/online')  DriverController::setOnline(requireRole('driver'), true);
if ($method === 'POST' && $uri === '/driver/offline') DriverController::setOnline(requireRole('driver'), false);
if ($method === 'GET'  && $uri === '/driver/requests') DriverController::requests(requireRole('driver'));
if ($method === 'GET'  && $uri === '/driver/earnings') DriverController::earnings(requireRole('driver'));
if ($method === 'POST' && preg_match('#^/driver/accept/([a-f0-9]{24})$#', $uri, $m))
    DriverController::accept(requireRole('driver'), $m[1]);
if ($method === 'POST' && preg_match('#^/driver/reject/([a-f0-9]{24})$#', $uri, $m))
    DriverController::reject(requireRole('driver'), $m[1]);
if ($method === 'POST' && preg_match('#^/driver/complete/([a-f0-9]{24})$#', $uri, $m))
    DriverController::complete(requireRole('driver'), $m[1]);

// === Wallet ===
if ($method === 'GET'  && $uri === '/wallet')             WalletController::get(authUser());
if ($method === 'POST' && $uri === '/wallet/topup')       WalletController::topup(authUser(), $body);
if ($method === 'GET'  && $uri === '/wallet/transactions') WalletController::transactions(authUser());

// === Admin ===
if ($method === 'GET'  && $uri === '/admin/stats')   { requireRole('admin'); AdminController::stats(); }
if ($method === 'GET'  && $uri === '/admin/users')   { requireRole('admin'); AdminController::users(); }
if ($method === 'POST' && preg_match('#^/admin/users/([a-f0-9]{24})/block$#', $uri, $m))
    { requireRole('admin'); AdminController::block($m[1]); }
if ($method === 'POST' && preg_match('#^/admin/users/([a-f0-9]{24})/unblock$#', $uri, $m))
    { requireRole('admin'); AdminController::unblock($m[1]); }
if ($method === 'DELETE' && preg_match('#^/admin/users/([a-f0-9]{24})$#', $uri, $m))
    { requireRole('admin'); AdminController::deleteUser($m[1]); }
if ($method === 'GET'  && $uri === '/admin/drivers') { requireRole('admin'); AdminController::drivers(); }
if ($method === 'POST' && preg_match('#^/admin/drivers/([a-f0-9]{24})/approve$#', $uri, $m))
    { requireRole('admin'); AdminController::approveDriver($m[1]); }
if ($method === 'POST' && preg_match('#^/admin/drivers/([a-f0-9]{24})/reject$#', $uri, $m))
    { requireRole('admin'); AdminController::rejectDriver($m[1]); }
if ($method === 'GET'  && $uri === '/admin/rides')   { requireRole('admin'); AdminController::rides(); }
if ($method === 'POST' && $uri === '/admin/coupons') { requireRole('admin'); AdminController::createCoupon($body); }
if ($method === 'GET'  && $uri === '/admin/coupons') { requireRole('admin'); AdminController::coupons(); }

Response::error('Route not found: ' . $method . ' ' . $uri, 404);
