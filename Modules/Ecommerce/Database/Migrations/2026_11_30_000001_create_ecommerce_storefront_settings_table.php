<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEcommerceStorefrontSettingsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('ecommerce_storefront_settings')) {
            Schema::create('ecommerce_storefront_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->unique();
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('ecommerce_storefront_settings');
    }
}
