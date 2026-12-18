<?php

namespace Tests;

use Illuminate\Support\Facades\Schema;
use SchantlDev\Pigeon\ServiceProvider;
use Statamic\Testing\AddonTestCase;

abstract class TestCase extends AddonTestCase
{
    protected string $addonServiceProvider = ServiceProvider::class;

    protected function defineDatabaseMigrations(): void
    {
        $this->loadLaravelMigrations();

        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');

        // Laravel batches require the "job_batches" table. The addon points
        // users to the "queue:batches-table" command instead of shipping its
        // own migration, so the test suite creates the schema itself.
        if (! Schema::hasTable('job_batches')) {
            Schema::create('job_batches', function ($table) {
                $table->string('id')->primary();
                $table->string('name');
                $table->integer('total_jobs');
                $table->integer('pending_jobs');
                $table->integer('failed_jobs');
                $table->longText('failed_job_ids');
                $table->mediumText('options')->nullable();
                $table->integer('cancelled_at')->nullable();
                $table->integer('created_at');
                $table->integer('finished_at')->nullable();
            });
        }
    }
}
