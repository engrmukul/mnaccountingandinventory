<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('marketing_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // sms | call | email
            $table->string('name');
            $table->string('subject')->nullable();
            $table->text('message')->nullable();
            $table->string('voice_file')->nullable();
            $table->string('contacts_file')->nullable();
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('invalid_count')->default(0);
            $table->string('status', 20)->default('queued');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->index(['created_by', 'type']);
        });

        Schema::create('marketing_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_id');
            $table->string('contact');
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->index('campaign_id');
            $table->foreign('campaign_id')->references('id')->on('marketing_campaigns')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('marketing_recipients');
        Schema::dropIfExists('marketing_campaigns');
    }
};
