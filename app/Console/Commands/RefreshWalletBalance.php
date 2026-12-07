<?php

namespace App\Console\Commands;

use App\Models\Accounting\Account;
use Bavix\Wallet\Models\Wallet as WalletModel;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class RefreshWalletBalance extends Command
{
    protected $signature = 'wallet:refresh-balance {accountId?} {walletSlug?} {--all : Refresh all wallets}';
    protected $description = 'Recalculates a wallet balance from its transactions';

    public function handle(): int
    {
        if ($this->option('all')) {
            if ($this->argument('accountId') !== null || $this->argument('walletSlug') !== null) {
                $this->error('Do not pass accountId or walletSlug together with --all.');

                return self::FAILURE;
            }

            return $this->refreshAllWallets();
        }

        $accountId = $this->argument('accountId');
        $walletSlug = $this->argument('walletSlug');

        if ($accountId === null || $walletSlug === null) {
            $this->error('Pass accountId and walletSlug, or use --all.');

            return self::FAILURE;
        }

        $account = Account::findOrFail($accountId);
        $wallet = $account->walletBySlug($walletSlug);
        $this->info('Balance before: ' . $wallet->balanceInt);
        $this->info('Transaction sum: ' . $wallet->walletTransactions()->where('confirmed', true)->sum('amount'));
        if (! $this->confirm('Wallet balance neu berechnen?')) {
            return self::SUCCESS;
        }
        $wallet->refreshBalance();
        $wallet->refresh();
        $this->info('Balance after: ' . $wallet->balanceInt);
        return self::SUCCESS;
    }

    private function refreshAllWallets(): int
    {
        $processed = 0;
        $failed = 0;

        /** @param Collection<int, WalletModel> $wallets */
        WalletModel::query()->chunkById(100, function (Collection $wallets) use (&$processed, &$failed): void {
            foreach ($wallets as $wallet) {
                /** @var WalletModel $wallet */
                try {
                    $wallet->refreshBalance();
                    $processed++;
                } catch (Throwable $exception) {
                    $failed++;
                    $this->error("Wallet {$wallet->id} could not be refreshed: {$exception->getMessage()}");
                }
            }
        });

        $this->info("Wallets refreshed: {$processed}; failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
