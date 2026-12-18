<?php

namespace SchantlDev\Pigeon;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use SchantlDev\Pigeon\Blueprints\SettingsBlueprint;
use SchantlDev\Pigeon\CpActions\Delete;
use SchantlDev\Pigeon\CpActions\Duplicate;
use SchantlDev\Pigeon\Http\Controllers\CP\NewsletterListsActionController;
use SchantlDev\Pigeon\Http\Controllers\CP\NewsletterListsController;
use SchantlDev\Pigeon\Http\Controllers\CP\NewslettersActionController;
use SchantlDev\Pigeon\Http\Controllers\CP\NewslettersController;
use SchantlDev\Pigeon\Http\Controllers\CP\SubscribersActionController;
use SchantlDev\Pigeon\Http\Controllers\CP\SubscribersController as SubscribersCPController;
use SchantlDev\Pigeon\Http\Filters\ActiveSubscribersFilter;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Policies\NewsletterListPolicy;
use SchantlDev\Pigeon\Policies\NewsletterPolicy;
use SchantlDev\Pigeon\Policies\SubscriberPolicy;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Statamic;
use Throwable;

class ServiceProvider extends AddonServiceProvider
{
    protected $viewNamespace = 'pigeon';

    protected $vite = [
        'input' => [
            'resources/js/cp.js',
        ],
        'publicDirectory' => 'resources/dist',
        'hotFile' => __DIR__.'/../resources/dist/hot',
    ];

    protected $policies = [
        Newsletter::class => NewsletterPolicy::class,
        Subscriber::class => SubscriberPolicy::class,
        NewsletterList::class => NewsletterListPolicy::class,
    ];

    protected $actions = [
        Delete::class,
        Duplicate::class,
    ];

    public function boot(): void
    {
        parent::boot();

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'pigeon');

        $this
            ->bootPermissions()
            ->bootCpRoutes()
            ->bootNavigation();

        ActiveSubscribersFilter::register();

        if ($this->app->runningInConsole()) {
            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'pigeon-migrations');

            $this->publishes([
                __DIR__.'/../lang' => resource_path('lang/vendor/pigeon'),
            ], 'pigeon-lang');

            if (! $this->app->environment('testing')) {
                $this->bootJobBatchesMigration();
            }
        }

        Statamic::booted(function () {
            $this->bootFieldsets();
        });
    }

    /**
     * The newsletter sendout relies on Laravel's job batches, which require
     * the "job_batches" table. Instead of shipping a duplicate of Laravel's
     * own migration, Laravel's "queue:batches-table" command is executed, so
     * the generated migration always matches the framework version. It is
     * picked up by the next "php artisan migrate".
     */
    private function bootJobBatchesMigration(): void
    {
        $table = config('queue.batching.table', 'job_batches');

        try {
            if (Schema::hasTable($table)) {
                return;
            }

            Artisan::call('queue:batches-table');
        } catch (Throwable) {
            // Don't let a missing or unusable database connection (e.g.
            // build steps that run artisan without a database) break the
            // command at hand.
        }
    }

    private function bootPermissions(): static
    {
        $this->app->booted(function () {
            Permission::group('pigeon_general', __('pigeon::addon.general'), function () {
                Permission::register('view newsletters', function ($permission) {
                    $permission
                        ->label(__('pigeon::addon.permission_view_newsletters'))
                        ->children([
                            Permission::make('create/edit newsletter')
                                ->label(__('pigeon::addon.permission_create_edit_newsletter')),
                            Permission::make('delete newsletter')
                                ->label(__('pigeon::addon.permission_delete_newsletter')),
                        ]);
                });

                Permission::register('view subscribers', function ($permission) {
                    $permission
                        ->label(__('pigeon::addon.permission_view_subscribers'))
                        ->children([
                            Permission::make('create subscriber')
                                ->label(__('pigeon::addon.permission_create_subscriber')),
                            Permission::make('edit subscriber')
                                ->label(__('pigeon::addon.permission_edit_subscriber')),
                            Permission::make('delete subscriber')
                                ->label(__('pigeon::addon.permission_delete_subscriber')),
                        ]);
                });

                Permission::register('view newsletter lists', function ($permission) {
                    $permission
                        ->label(__('pigeon::addon.permission_view_lists'))
                        ->children([
                            Permission::make('create/edit newsletter list')
                                ->label(__('pigeon::addon.permission_create_edit_list')),
                            Permission::make('delete newsletter list')
                                ->label(__('pigeon::addon.permission_delete_list')),
                        ]);
                });
            });
        });

        return $this;
    }

    private function bootCpRoutes(): static
    {
        Statamic::pushCpRoutes(function () {
            Route::get('pigeon/subscribers/json', [SubscribersCPController::class, 'json'])->name('pigeon.subscribers_endpoint');
            Route::post('pigeon/subscribers/actions', [SubscribersActionController::class, 'run'])->name('pigeon.subscriber_actions');
            Route::post('pigeon/subscribers/actions/list', [SubscribersActionController::class, 'bulkActions']);
            Route::resource('pigeon/subscribers', SubscribersCPController::class)->except('show', 'destroy');

            Route::get('pigeon/newsletters/json', [NewslettersController::class, 'json'])->name('pigeon.newsletters_endpoint');
            Route::post('pigeon/newsletters/actions', [NewslettersActionController::class, 'run'])->name('pigeon.newsletter_actions');
            Route::post('pigeon/newsletters/actions/list', [NewslettersActionController::class, 'bulkActions']);
            Route::resource('/pigeon/newsletters', NewslettersController::class)->except('show', 'destroy');

            Route::get('pigeon/lists/json', [NewsletterListsController::class, 'json'])->name('pigeon.lists_endpoint');
            Route::post('pigeon/lists/actions', [NewsletterListsActionController::class, 'run'])->name('pigeon.list_actions');
            Route::post('pigeon/lists/actions/list', [NewsletterListsActionController::class, 'bulkActions']);
            Route::resource('pigeon/lists', NewsletterListsController::class)->except('show', 'destroy');

            Route::post('api/pigeon/preview/{newsletter}', [NewslettersController::class, 'sendPreview'])->name('newsletter.preview');
            Route::post('api/pigeon/preview/{newsletter}/testers', [NewslettersController::class, 'sendPreviewToTestSubscribers'])->name('newsletter.preview.testers');
            Route::get('api/pigeon/recipients', [NewslettersController::class, 'recipients'])->name('newsletter.recipients');
            Route::post('api/pigeon/send/{newsletter}', [NewslettersController::class, 'send'])->name('newsletter.send');
        });

        return $this;
    }

    public function bootAddon(): void
    {
        $this->registerSettingsBlueprint(SettingsBlueprint::make()->contents());
    }

    private function bootNavigation(): static
    {
        Nav::extend(function (\Statamic\CP\Navigation\Nav $nav) {
            $navItem = $nav->item(__('pigeon::newsletter.general'));
            $navItem->section('Tools');
            $navItem->route('newsletters.index');
            $navItem->icon('mail-inbox-content');
            $navItem->can('view newsletters');
            $navItem->children([
                $nav->item(__('pigeon::newsletter.model_name_plural'))
                    ->route('newsletters.index')
                    ->can('view newsletters'),
                $nav->item(__('pigeon::subscriber.model_name_plural'))
                    ->route('subscribers.index')
                    ->can('view subscribers'),
                $nav->item(__('pigeon::list.model_name_plural'))
                    ->route('lists.index')
                    ->can('view newsletter lists'),
                $nav->item(__('Settings'))
                    ->route('addons.settings.edit', $this->getAddon()->slug())
                    ->can('edit schantldev/statamic-pigeon settings'),
            ]);
        });

        return $this;
    }
}
