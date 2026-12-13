<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Telegram notifications:
     *  - telegram_links: one Telegram chat linked to one user (created by the /start <token> deep link)
     *  - telegram_link_tokens: one-time, hashed, short-lived tokens behind the "Connect Telegram" button
     *  - telegram_notification_settings: per user, per event type on/off (+ optional threshold)
     *  - telegram_stock_states: last alerted stock state per variation/location (avoids repeated alerts)
     *
     * No foreign keys on purpose: the legacy UltimatePOS tables use mixed integer types.
     */
    public function up()
    {
        if (! Schema::hasTable('telegram_links')) {
            Schema::create('telegram_links', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('user_id')->unique();
                $table->string('chat_id', 32)->index();
                $table->string('tg_username')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('telegram_link_tokens')) {
            Schema::create('telegram_link_tokens', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id');
                $table->unsignedInteger('user_id')->index();
                $table->char('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('telegram_notification_settings')) {
            Schema::create('telegram_notification_settings', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('user_id');
                $table->string('event_key', 50);
                $table->boolean('enabled')->default(true);
                $table->decimal('threshold', 22, 4)->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'event_key']);
            });
        }

        if (! Schema::hasTable('telegram_stock_states')) {
            Schema::create('telegram_stock_states', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('variation_id');
                $table->unsignedInteger('location_id');
                $table->string('state', 8); // low | out
                $table->timestamps();

                $table->unique(['variation_id', 'location_id']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('telegram_stock_states');
        Schema::dropIfExists('telegram_notification_settings');
        Schema::dropIfExists('telegram_link_tokens');
        Schema::dropIfExists('telegram_links');
    }
};
