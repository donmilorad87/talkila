<?php

namespace App\Gdpr;

use Illuminate\Database\Eloquent\Model;

/**
 * Billing addresses, wallet, payments, payouts and affiliate earnings: accounting records, kept without personal
 * details (deactivate() anonymises the billing addresses). Saved payment methods (cards, payout accounts) are deleted.
 */
class PaymentsSource extends TableSource
{
    public function key(): string
    {
        return 'payments';
    }

    public function label(): string
    {
        return 'Payments and payouts';
    }

    protected function tables(Model $user): array
    {
        $anonymous = 'gdpr_'.$user->getKey();

        return [
            ['table' => 'billing_addresses', 'match' => ['user_id'], 'export' => ['email', 'company_name', 'street', 'zipcode', 'city', 'tax_number', 'tel_number', 'created_at'], 'erase' => 'keep'],
            ['table' => 'wallets', 'match' => ['user_id'], 'export' => ['raw_balance', 'available_balance', 'updated_at'], 'erase' => 'keep'],
            ['table' => 'wallet_ledgers', 'match' => ['user_id'], 'export' => ['booking_id', 'transaction_type', 'amount', 'status', 'source', 'created_at'], 'erase' => ['card_details' => null]],
            ['table' => 'paypal_transactions', 'match' => ['user_id'], 'export' => ['transaction_id', 'amount', 'transaction_type', 'status', 'created_at'], 'erase' => ['response' => '']],
            ['table' => 'payouts', 'match' => ['user_id'], 'export' => ['payout_date', 'price', 'invoice_number', 'reference', 'transferred_date'], 'erase' => 'keep'],
            ['table' => 'payout_requests', 'match' => ['user_id'], 'export' => ['amount_cents', 'currency', 'status', 'destination_masked', 'processed_at', 'created_at'], 'erase' => ['destination_masked' => null]],
            ['table' => 'payout_ledger', 'match' => ['user_id'], 'export' => ['event', 'amount_cents', 'balance_after_cents', 'reason', 'created_at'], 'erase' => 'keep'],
            // value is encrypted at rest (an export would only show cipher text); the masked form is in payout_requests
            ['table' => 'payouts_methods', 'match' => ['user_id'], 'export' => ['method', 'created_at'], 'erase' => 'delete'],
            ['table' => 'credit_card', 'match' => ['user_id'], 'export' => ['card_brand', 'card_last_four_digit', 'card_month_expire', 'card_year_expire'], 'erase' => 'delete'],
            ['table' => 'subscriptions', 'match' => ['user_id'], 'export' => ['name', 'stripe_status', 'trial_ends_at', 'ends_at', 'created_at'], 'erase' => 'keep'],
            ['table' => 'affiliates', 'match' => ['user_id'], 'export' => ['paypal_address', 'state', 'created_at'], 'erase' => ['paypal_address' => null]],
            ['table' => 'affiliates_revenue', 'match' => ['user_id'], 'export' => ['revenue', 'created_at'], 'erase' => 'keep'],
            ['table' => 'affiliates_sub', 'match' => ['email' => 'email'], 'export' => ['name', 'email', 'created_at'], 'erase' => ['name' => $anonymous, 'email' => $anonymous]],
        ];
    }
}
