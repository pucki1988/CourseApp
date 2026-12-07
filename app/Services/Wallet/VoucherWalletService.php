<?php

namespace App\Services\Wallet;

use App\Models\Accounting\Account;
use BeyondCode\Vouchers\Facades\Vouchers;
use BeyondCode\Vouchers\Models\Voucher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use BeyondCode\Vouchers\Exceptions\VoucherAlreadyRedeemed;
use BeyondCode\Vouchers\Exceptions\VoucherExpired;
use BeyondCode\Vouchers\Exceptions\VoucherIsInvalid;
use InvalidArgumentException;
use RuntimeException;

class VoucherWalletService
{
    public function issueVoucher(Account $issuer, int $amountInCents, ?Carbon $expiresAt = null, array $meta = []): Voucher
    {
        if ($amountInCents <= 0) {
            throw new InvalidArgumentException('Voucher amount must be greater than zero.');
        }

        return $issuer->createVoucher(array_merge([
            'amount' => $amountInCents,
            'currency' => 'EUR',
        ], $meta), $expiresAt);
    }

    /**
     * Expires vouchers immediately; already redeemed vouchers are left untouched.
     */
    public function expireUnredeemedVouchers(array $voucherIds): void
    {
        if ($voucherIds === []) {
            return;
        }

        Voucher::query()->whereIn('id', $voucherIds)->each(function (Voucher $voucher): void {
            if ($voucher->users()->exists() || $voucher->isExpired()) {
                return;
            }

            $voucher->update(['expires_at' => now()]);
        });
    }

    public function redeemVoucher(Account $account, string $code): Voucher
    {
        return DB::transaction(function () use ($account, $code): Voucher {
            if (! $account->users()->exists()) {
                throw new RuntimeException('Das Einlösen ist nur mit einem Account möglich.');
            }


            try {
            $voucher = Vouchers::check($code);

            } catch (VoucherIsInvalid $exception) {
               throw new RuntimeException("Dieser Gutscheincode ist ungültig.");
            } catch (VoucherExpired $exception) {
               throw new RuntimeException('Dieser Gutschein ist abgelaufen.');
            } catch (VoucherAlreadyRedeemed $exception) {
                throw new RuntimeException("Dieser Gutschein wurde bereits eingelöst.");
            }

            if (! $voucher) {
                throw new RuntimeException('Dieser Gutschein existiert nicht.');
            }
            if ($voucher->isExpired()) {
                throw new RuntimeException('Dieser Gutschein ist abgelaufen.');
            }
            
            if ($voucher->users()->whereKey($account->getKey())->exists()) {
                throw new RuntimeException('Dieser Gutschein wurde bereits von diesem Account eingelöst.');
            }

            // Gutschein ist absichtlich genau einmal global einlösbar.
            if ($voucher->users()->exists()) {
                throw new RuntimeException('Dieser Gutschein wurde bereits eingelöst.');
            }

            $amountInCents = (int) ($voucher->data->get('amount', 0));
            $walletSlug = (string) ($voucher->data->get('wallet_slug') ?? '');

            if ($walletSlug === '' && $voucher->data->get('product_type') === 'sports_voucher') {
                $walletSlug = Account::WALLET_SPORTS_VOUCHER;
            }

            if ($walletSlug !== Account::WALLET_SPORTS_VOUCHER) {
                throw new RuntimeException('Dieser Gutschein darf nur für Sport Kurse verwendet werden.');
            }

            if ($amountInCents <= 0) {
                throw new RuntimeException('Ungültiger Gutscheinbetrag.');
            }

            $account->redeemedVouchers()->attach($voucher->getKey(), [
                'redeemed_at' => now(),
            ]);

            $wallet = $account->walletBySlug($walletSlug);

            $wallet->deposit($amountInCents, [
                'type' => 'voucher_redemption',
                'voucher_code' => $voucher->code,
                'wallet_slug' => $walletSlug,
            ]);

            

            return $voucher;
        });
    }
}