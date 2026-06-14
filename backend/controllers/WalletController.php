<?php
require_once __DIR__ . '/../models/WalletModel.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class WalletController {
    public static function get(array $auth): void {
        Response::ok(['wallet' => WalletModel::ensure($auth['sub'])]);
    }
    public static function topup(array $auth, array $body): void {
        if ($err = Validator::required($body, ['amount'])) Response::error($err, 422);
        $amount = (float) $body['amount'];
        if ($amount <= 0 || $amount > 5000) Response::error('Amount out of range', 422);

        // STUB: integrate Stripe PaymentIntent here.
        // For now we trust the client (DO NOT do this in production).
        WalletModel::adjust($auth['sub'], $amount, 'topup', ['method' => $body['method'] ?? 'card']);
        Response::ok(['wallet' => WalletModel::get($auth['sub'])], 'Wallet topped up');
    }
    public static function transactions(array $auth): void {
        Response::ok(['transactions' => WalletModel::history($auth['sub'])]);
    }
}
