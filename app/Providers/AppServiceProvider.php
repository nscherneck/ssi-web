<?php

namespace App\Providers;

use App\WorkOrder;
use App\Observers\WorkOrderObserver;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 'hash:<hashed value>' rule: the input must match the given password hash.
        Validator::extend('hash', function ($attribute, $value, $parameters) {
            return isset($parameters[0]) && Hash::check($value, $parameters[0]);
        });

        WorkOrder::observe(WorkOrderObserver::class);
    }
}
