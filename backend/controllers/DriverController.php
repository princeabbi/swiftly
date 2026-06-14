<?php
require_once __DIR__ . '/../models/RideModel.php';
require_once __DIR__ . '/../models/DriverModel.php';
require_once __DIR__ . '/../models/WalletModel.php';
require_once __DIR__ . '/../utils/Response.php';

class DriverController {
    public static function setOnline(array $auth, bool $online): void {
        DriverModel::setOnline($auth['sub'], $online);
        Response::ok(['online' => $online]);
    }
    public static function requests(array $auth): void {
        Response::ok(['requests' => RideModel::pendingRequests()]);
    }
    public static function accept(array $auth, string $id): void {
        $ride = RideModel::findById($id);
        if (!$ride || $ride['status'] !== 'requested') Response::error('Ride not available', 400);
        RideModel::assignDriver($id, $auth['sub']);
        Response::ok([], 'Ride accepted');
    }
    public static function reject(array $auth, string $id): void {
        // simple stub: nothing to record per-driver
        Response::ok([], 'Rejected');
    }
    public static function complete(array $auth, string $id): void {
        $ride = RideModel::findById($id);
        if (!$ride) Response::error('Not found', 404);
        RideModel::setStatus($id, 'completed', [
            'completedAt' => new MongoDB\BSON\UTCDateTime(),
            'paymentStatus' => 'paid',
        ]);
        // credit driver wallet (80% of fare)
        $earn = round($ride['fare'] * 0.8, 2);
        DriverModel::addEarnings($auth['sub'], $earn);
        WalletModel::adjust($auth['sub'], $earn, 'ride', ['rideId' => (string)$ride['_id']]);
        // debit passenger if wallet
        if (($ride['paymentMethod'] ?? '') === 'wallet') {
            WalletModel::adjust((string)$ride['userId'], -$ride['fare'], 'ride', ['rideId' => (string)$ride['_id']]);
        }
        Response::ok([], 'Ride completed');
    }
    public static function earnings(array $auth): void {
        $d = DriverModel::findByUserId($auth['sub']);
        $rides = RideModel::byDriver($auth['sub'], 200);
        $today = 0; $week = 0; $month = 0;
        $now = time();
        foreach ($rides as $r) {
            if (($r['status'] ?? '') !== 'completed') continue;
            $t = $r['createdAt']->toDateTime()->getTimestamp();
            $earn = $r['fare'] * 0.8;
            if ($t > $now - 86400) $today += $earn;
            if ($t > $now - 604800) $week += $earn;
            if ($t > $now - 2592000) $month += $earn;
        }
        Response::ok([
            'today' => round($today, 2),
            'week'  => round($week, 2),
            'month' => round($month, 2),
            'total' => $d['totalEarnings'] ?? 0,
            'rides' => count($rides),
        ]);
    }
}
