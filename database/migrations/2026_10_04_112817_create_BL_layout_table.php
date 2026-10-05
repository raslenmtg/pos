<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('delivery_layout', function (Blueprint $table) {
            $table->id();
            $table->string('type', 191);
            $table->text('header_text')->nullable();
            $table->string('sub_heading_line1', 191)->nullable();
            $table->string('sub_heading_line2', 191)->nullable();
            $table->string('sub_heading_line3', 191)->nullable();
            $table->string('sub_heading_line4', 191)->nullable();
            $table->string('sub_heading_line5', 191)->nullable();
            $table->boolean('show_time')->default(true);
            $table->boolean('show_brand')->default(false);
            $table->boolean('show_prices')->default(false);
            $table->boolean('show_sku')->default(true);
            $table->boolean('show_cat_code')->default(false);
            $table->boolean('show_image')->default(false);
            $table->boolean('show_sale_description')->default(false);
            $table->boolean('show_sales_person')->default(false);
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_business_name')->default(false);
            $table->boolean('show_location_name')->default(true);
            $table->boolean('show_landmark')->default(false);
            $table->boolean('show_city')->default(true);
            $table->boolean('show_state')->default(false);
            $table->boolean('show_zip_code')->default(false);
            $table->boolean('show_mobile_number')->default(true);
            $table->boolean('show_alternate_number')->default(false);
            $table->boolean('show_email')->default(false);
            $table->boolean('show_barcode')->default(false);
            $table->boolean('show_payments')->default(false);
            $table->boolean('show_customer')->default(true);
            $table->boolean('show_commission_agent')->default(false);
            $table->boolean('show_reward_point')->default(false);
            $table->text('footer_text')->nullable();
            $table->text('common_settings')->nullable();
            $table->integer('business_id')->unsigned();
            $table->foreignId('business_id')
                ->constrained('business')
                ->onDelete('cascade');
            $table->boolean('show_previous_bal')->default(false);
            $table->boolean('show_total_due')->default(false);
            $table->boolean('show_total_payed')->default(false);
            $table->timestamps();
            $table->unique(['business_id', 'type'], 'delivery_layout_business_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('invoice_layouts');
    }
};
