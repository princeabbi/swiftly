<?php
// Seed sample data. Run: php database/seed.php
require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/models/UserModel.php';
require_once __DIR__ . '/../backend/models/DriverModel.php';
require_once __DIR__ . '/../backend/models/WalletModel.php';
require_once __DIR__ . '/../backend/models/ReviewModel.php';

echo "Seeding Swiftly...\n";

// Wipe (development only)
foreach (['users','drivers','rides','wallets','transactions','reviews','coupons'] as $c) {
    Database::collection($c)->drop();
}

$admin = UserModel::create([
    'name' => 'Admin', 'email' => 'admin@swiftly.test',
    'password' => 'admin123', 'role' => 'admin', 'phone' => '+10000000000',
]);
echo "✓ Admin created: admin@swiftly.test / admin123\n";

for ($i = 1; $i <= 3; $i++) {
    $d = UserModel::create([
        'name' => "Driver $i", 'email' => "driver$i@swiftly.test",
        'password' => 'driver123', 'role' => 'driver', 'phone' => "+101000000$i",
    ]);
    DriverModel::createProfile((string)$d['_id'], ['cnic' => "CNIC-$i", 'licenseNo' => "LIC-$i"]);
    DriverModel::col()->updateOne(
        ['userId' => $d['_id']],
        ['$set' => ['approval' => 'approved', 'online' => true]]
    );
    WalletModel::ensure((string)$d['_id']);
    echo "✓ Driver $i created\n";
}

for ($i = 1; $i <= 5; $i++) {
    $u = UserModel::create([
        'name' => "User $i", 'email' => "user$i@swiftly.test",
        'password' => 'user123', 'role' => 'user', 'phone' => "+102000000$i",
    ]);
    $w = WalletModel::ensure((string)$u['_id']);
    WalletModel::adjust((string)$u['_id'], 50.0, 'topup', ['method' => 'seed']);
    echo "✓ User $i created (wallet: \$50)\n";
}

CouponModel::create(['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'maxDiscount' => 5, 'days' => 60]);
CouponModel::create(['code' => 'FLAT5',     'type' => 'flat',    'value' => 5,  'days' => 30]);
echo "✓ Coupons: WELCOME10, FLAT5\n";

echo "\nDone! Login at /frontend/pages/login.html\n";
