<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\PassportClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModel();

        $this->setupPassport();
    }

    public function setupPassport(): void
    {
        Passport::useClientModel(PassportClient::class);
        Passport::authorizationView(fn (array $parameters) => response()->noContent());
    }

    private function configureModel(): void
    {
        Model::shouldBestrict(! app()->isProduction());

        Model::unguard();
    }
}
