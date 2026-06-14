<?php
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/DriverModel.php';
require_once __DIR__ . '/../models/RideModel.php';
require_once __DIR__ . '/../models/ReviewModel.php';
require_once __DIR__ . '/../utils/Response.php';

class AdminController {
    public static function stats(): void {
        Response::ok([
            'users' => UserModel::col()->countDocuments(['role' => 'user']),
            'drivers' => UserModel::col()->countDocuments(['role' => 'driver']),
            'activeDrivers' => DriverModel::col()->countDocuments(['online' => true]),
            'ongoing' => RideModel::count(['status' => ['$in' => ['accepted','ongoing']]]),
            'completed' => RideModel::count(['status' => 'completed']),
            'revenue' => RideModel::sumRevenue(),
        ]);
    }
    public static function users(): void {
        $users = UserModel::all(['role' => ['$ne' => 'admin']], 500);
        Response::ok(['users' => $users]);
    }
    public static function block(string $id): void {
        UserModel::update($id, ['status' => 'blocked']);
        Response::ok([], 'User blocked');
    }
    public static function unblock(string $id): void {
        UserModel::update($id, ['status' => 'active']);
        Response::ok([], 'User unblocked');
    }
    public static function deleteUser(string $id): void {
        UserModel::delete($id);
        Response::ok([], 'User deleted');
    }
    public static function drivers(): void {
        Response::ok(['drivers' => DriverModel::all()]);
    }
    public static function approveDriver(string $id): void {
        DriverModel::updateApproval($id, 'approved');
        Response::ok([], 'Driver approved');
    }
    public static function rejectDriver(string $id): void {
        DriverModel::updateApproval($id, 'rejected');
        Response::ok([], 'Driver rejected');
    }
    public static function rides(): void {
        Response::ok(['rides' => RideModel::all([], 200)]);
    }
    public static function createCoupon(array $body): void {
        if ($err = Validator::required($body, ['code','type','value'])) Response::error($err, 422);
        $c = CouponModel::create($body);
        Response::ok(['coupon' => $c], 'Coupon created');
    }
    public static function coupons(): void {
        Response::ok(['coupons' => CouponModel::all()]);
    }
}
