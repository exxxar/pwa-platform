<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_taplink_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('event', 20)->index();
            $table->string('link_key', 120)->nullable();
            $table->string('label')->nullable();
            $table->string('destination', 1000)->nullable();
            $table->string('source', 120)->nullable();
            $table->string('referrer_host')->nullable();
            $table->char('visitor_hash', 64)->index();
            $table->string('device', 20)->default('desktop');
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['tenant_id', 'event', 'created_at'], 'taplink_event_period_idx');
            $table->index(['tenant_id', 'link_key', 'created_at'], 'taplink_link_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_taplink_events');
    }
};
