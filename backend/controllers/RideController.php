<?php
require_once __DIR__ . '/../models/RideModel.php';
require_once __DIR__ . '/../models/DriverModel.php';
require_once __DIR__ . '/../models/WalletModel.php';
require_once __DIR__ . '/../models/ReviewModel.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class RideController {
    private static function pricing(): array {
        return json_decode(RIDE_PRICING_JSON, true);
    }

    private static function calcFare(string $type, float $km, float $min, ?string $coupon = null): array {
        $p = self::pricing()[$type] ?? self::pricing()['go'];
        $fare = $p['base'] + ($p['perKm'] * $km) + ($p['perMin'] * $min);
        $discount = 0;
        if ($coupon) {
            $c = CouponModel::findActive($coupon);
            if ($c) {
                $discount = $c['type'] === 'percent'
                    ? min($c['maxDiscount'] ?: PHP_FLOAT_MAX, $fare * $c['value'] / 100)
                    : (float)$c['value'];
            }
        }
        $total = max(1, $fare - $discount);
        return ['fare' => round($total, 2), 'discount' => round($discount, 2), 'subtotal' => round($fare, 2)];
    }

    public static function estimate(array $auth, array $body): void {
        if ($err = Validator::required($body, ['pickup','dropoff','rideType'])) Response::error($err, 422);
        // simple haversine
        $km = self::haversine($body['pickup']['lat'], $body['pickup']['lng'],
                              $body['dropoff']['lat'], $body['dropoff']['lng']);
        $min = max(2, $km * 2.5);
        $price = self::calcFare($body['rideType'], $km, $min, $body['couponCode'] ?? null);
        Response::ok([
            'distanceKm' => round($km, 2),
            'durationMin' => round($min),
            'fare' => $price['fare'],
            'discount' => $price['discount'],
            'currency' => 'USD',
        ]);
    }

    public static function book(array $auth, array $body): void {
        if ($err = Validator::required($body, ['pickup','dropoff','rideType','paymentMethod']))
            Response::error($err, 422);
        $km = self::haversine($body['pickup']['lat'], $body['pickup']['lng'],
                              $body['dropoff']['lat'], $body['dropoff']['lng']);
        $min = max(2, $km * 2.5);
        $price = self::calcFare($body['rideType'], $km, $min, $body['couponCode'] ?? null);

        if ($body['paymentMethod'] === 'wallet') {
            $w = WalletModel::ensure($auth['sub']);
            if ($w['balance'] < $price['fare']) Response::error('Insufficient wallet balance', 400);
        }

        $ride = RideModel::create([
            'userId' => $auth['sub'],
            'rideType' => $body['rideType'],
            'pickup' => $body['pickup'],
            'dropoff' => $body['dropoff'],
            'distanceKm' => $km,
            'durationMin' => $min,
            'fare' => $price['fare'],
            'paymentMethod' => $body['paymentMethod'],
            'couponCode' => $body['couponCode'] ?? null,
        ]);
        Response::ok(['ride' => $ride], 'Ride requested');
    }

    public static function myRides(array $auth): void {
        Response::ok(['rides' => RideModel::byUser($auth['sub'])]);
    }

    public static function show(array $auth, string $id): void {
        $ride = RideModel::findById($id);
        if (!$ride) Response::error('Not found', 404);
        Response::ok(['ride' => $ride]);
    }

    public static function cancel(array $auth, string $id): void {
        $ride = RideModel::findById($id);
        if (!$ride) Response::error('Not found', 404);
        if (in_array($ride['status'], ['completed','cancelled'])) Response::error('Cannot cancel', 400);
        RideModel::setStatus($id, 'cancelled', ['cancelledAt' => new MongoDB\BSON\UTCDateTime()]);
        Response::ok([], 'Ride cancelled');
    }

    public static function rate(array $auth, string $id, array $body): void {
        if ($err = Validator::required($body, ['rating'])) Response::error($err, 422);
        $ride = RideModel::findById($id);
        if (!$ride) Response::error('Not found', 404);
        if ($ride['status'] !== 'completed') Response::error('Ride not completed yet', 400);
        ReviewModel::create([
            'rideId' => $id,
            'userId' => $auth['sub'],
            'driverId' => isset($ride['driverId']) ? (string)$ride['driverId'] : null,
            'rating' => (int)$body['rating'],
            'comment' => $body['comment'] ?? '',
        ]);
        Response::ok([], 'Thanks for the feedback!');
    }

    private static function haversine($lat1, $lng1, $lat2, $lng2): float {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2)**2 + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)**2;
        return $R * 2 * atan2(sqrt($a), sqrt(1-$a));
    }
}
