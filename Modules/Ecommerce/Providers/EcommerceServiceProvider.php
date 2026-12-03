<?php

namespace Modules\Ecommerce\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Ecommerce\Entities\StorefrontSetting;
use Modules\Ecommerce\Utils\StorefrontCatalog;

class EcommerceServiceProvider extends ServiceProvider
{
    public function boot()
    {
      //  $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->registerStorefrontData();
    }

    /**
     * Give every public storefront view what the shared layout needs, so no
     * controller method has to pass it:
     *  - $store            the business's customizer settings
     *  - $menu_categories  category menu (only when the menu is switched on)
     *  - $cart_count / $cart_total  shown in the header cart
     *
     * The composer also runs for the parent layout (which receives the child's
     * data), so every value is only computed when it is missing.
     */
    protected function registerStorefrontData()
    {
        View::composer('ecommerce::store.*', function ($view) {
            $data = $view->getData();

            if (empty($data['business'])) {
                return;
            }

            $business_id = $data['business']->id;

            $store = $data['store'] ?? StorefrontSetting::themeFor($business_id);
            if (! isset($data['store'])) {
                $view->with('store', $store);
            }

            if (! isset($data['menu_categories']) && $store['show_categories']) {
                $view->with('menu_categories', StorefrontCatalog::menu($business_id));
            }

            if (! isset($data['cart_total'])) {
                $cart = session(StorefrontCatalog::cartKey($business_id), []);
                $summary = StorefrontCatalog::cartSummary($business_id, is_array($cart) ? $cart : []);

                $view->with('cart_count', $summary['count']);
                $view->with('cart_total', $summary['total']);
            }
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
