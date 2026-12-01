<?php

namespace Modules\Ecommerce\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Ecommerce\Entities\StorefrontSetting;

class EcommerceServiceProvider extends ServiceProvider
{
    public function boot()
    {
      //  $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->registerStorefrontTheme();
    }

    /**
     * Give every public storefront view its business's customizer settings as
     * $store, so no controller method has to pass them.
     */
    protected function registerStorefrontTheme()
    {
        View::composer('ecommerce::store.*', function ($view) {
            $data = $view->getData();

            if (isset($data['store']) || empty($data['business'])) {
                return;
            }

            $view->with('store', StorefrontSetting::themeFor($data['business']->id));
        });
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('ecommerce.php'),
        ], 'config');
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'ecommerce');
    }

    protected function registerViews()
    {
        $sourcePath = __DIR__.'/../Resources/views';

        $this->loadViewsFrom($sourcePath, 'ecommerce');
    }

    public function provides()
    {
        return [];
    }
}
