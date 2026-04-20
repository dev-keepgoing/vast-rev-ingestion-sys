<?php

namespace App\Providers;

use App\Repositories\Contracts\ExpectedTotalRepositoryInterface;
use App\Repositories\Contracts\ImportBatchRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\RevenueRecordRepositoryInterface;
use App\Repositories\ExpectedTotalRepository;
use App\Repositories\ImportBatchRepository;
use App\Repositories\LocationRepository;
use App\Repositories\RevenueRecordRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LocationRepositoryInterface::class, LocationRepository::class);
        $this->app->bind(ImportBatchRepositoryInterface::class, ImportBatchRepository::class);
        $this->app->bind(RevenueRecordRepositoryInterface::class, RevenueRecordRepository::class);
        $this->app->bind(ExpectedTotalRepositoryInterface::class, ExpectedTotalRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
