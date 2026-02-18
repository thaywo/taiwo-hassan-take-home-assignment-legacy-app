<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\TransactionRepositoryInterface;
use App\Contracts\WalletRepositoryInterface;
use App\Repositories\TransactionRepository;
use App\Repositories\WalletRepository;
use App\Services\PaymentGateway;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind Payment Gateway Interface to Implementation
        $this->app->bind(PaymentGatewayInterface::class, PaymentGateway::class);

        // Bind Repository Interfaces
        $this->app->bind(TransactionRepositoryInterface::class, TransactionRepository::class);
        $this->app->bind(WalletRepositoryInterface::class, WalletRepository::class);

        // Register TransactionService as singleton
        $this->app->singleton(TransactionService::class, function ($app) {
            return new TransactionService(
                $app->make(PaymentGatewayInterface::class),
                $app->make(TransactionRepositoryInterface::class),
                $app->make(WalletRepositoryInterface::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fix for MySQL < 5.7.7 and utf8mb4
        Schema::defaultStringLength(191);
    }
}
