<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        /**
         * Tracks which subscriber received which newsletter, making a sendout unique: the unique index lets a
         * subscriber only ever be claimed for one newsletter once, so retries and duplicate dispatches can never
         * deliver it twice.
         **/
        Schema::create('newsletter_subscriber_sends', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('newsletter_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->string('status');
            $table->string('batch_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->foreign('newsletter_id')->references('id')->on('newsletters')->cascadeOnDelete();
            $table->foreign('subscriber_id')->references('id')->on('subscribers')->cascadeOnDelete();
            $table->unique(['newsletter_id', 'subscriber_id'], 'newsletter_subscriber_sends_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscriber_sends');
    }
};
