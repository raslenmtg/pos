<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEcommerceStorefrontBannersTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('ecommerce_storefront_banners')) {
            Schema::create('ecommerce_storefront_banners', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id');
                $table->string('type', 20);          // slide (carousel) | promo (offer tile)
                $table->string('image');             // file name inside uploads/storefront/banners
                $table->string('title')->nullable(); // alt text
                $table->string('link_type', 20)->default('none'); // none | product | category | url
                $table->unsignedInteger('product_id')->nullable();
                $table->unsignedInteger('category_id')->nullable();
                $table->string('url')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                // No foreign keys on purpose: deleting a product or category must
                // never fail (or cascade) because of a banner. The storefront simply
                // drops the link when its target is gone.
                $table->index(['business_id', 'type', 'is_active', 'sort_order'], 'ecom_banners_lookup');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('ecommerce_storefront_banners');
    }
}
