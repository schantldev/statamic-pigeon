<?php

namespace SchantlDev\Pigeon\Http\Controllers\CP;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use SchantlDev\Pigeon\Actions\CreateSubscriber;
use SchantlDev\Pigeon\Actions\UpdateSubscriber;
use SchantlDev\Pigeon\Blueprints\SubscriberBlueprint;
use SchantlDev\Pigeon\Exceptions\SubscriberAlreadyExists;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Resources\SubscribersCollection;
use Statamic\Facades\CP\Toast;
use Statamic\Facades\Scope;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Http\Requests\FilteredRequest;
use Statamic\Query\Scopes\Filters\Concerns\QueriesFilters;

class SubscribersController extends CpController
{
    use QueriesFilters;

    public function index()
    {
        $this->authorize('index', Subscriber::class);

        $columns = SubscriberBlueprint::make()
            ->columns()
            ->setPreferred('pigeon.subscribers.columns')
            ->rejectUnlisted()
            ->values();

        return Inertia::render('pigeon::Subscribers/Index', [
            'endpoint' => cp_route('pigeon.subscribers_endpoint'),
            'actionUrl' => cp_route('pigeon.subscriber_actions'),
            'createUrl' => cp_route('subscribers.create'),
            'filters' => Scope::filters('subscribers'),
            'columns' => $columns,
        ]);
    }

    public function json(FilteredRequest $request)
    {
        $query = Subscriber::query();
        $activeFilterBadges = $this->queryFilters($query, $request->filters);

        if ($search = $request->input('search')) {
            $query->where('email', 'like', "%{$search}%");
        }

        $query->orderBy(
            $request->input('sort', 'email'), // column
            $request->input('order', 'asc') // direction
        );

        return new SubscribersCollection($query->paginate($request->input('perPage')))
            ->columnPreferenceKey('pigeon.subscribers.columns')
            ->additional(['meta' => [
                'activeFilterBadges' => $activeFilterBadges,
            ]]);
    }

    public function create()
    {
        $this->authorize('create', Subscriber::class);

        $blueprint = SubscriberBlueprint::make();
        $fields = $blueprint->fields()->preProcess();

        return Inertia::render('pigeon::Subscribers/Publish', [
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'isCreating' => true,
            'submitUrl' => cp_route('subscribers.store'),
        ]);
    }

    public function store()
    {
        $this->authorize('store', Subscriber::class);

        $blueprint = SubscriberBlueprint::make();
        $fields = $blueprint->fields()->addValues(request()->all());
        $fields->validate();
        $values = $fields->process()->values()->except('newsletter_lists')->toArray();

        $newsletterLists = request('newsletter_lists');

        try {
            $createSubscriber = new CreateSubscriber;
            $createSubscriber($values, $newsletterLists, manualCreation: true);
            Toast::success(__('Saved'));

            return [
                'redirect' => cp_route('subscribers.index'),
            ];
        } catch (SubscriberAlreadyExists $e) {
            return response([
                'message' => 'Subscriber already exists',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function edit(Subscriber $subscriber)
    {
        $this->authorize('edit', $subscriber);

        $values = [
            ...$subscriber->toArray(),
            'newsletter_lists' => $subscriber->lists->pluck('id'),
        ];

        $blueprint = SubscriberBlueprint::make();
        $fields = $blueprint->fields()->addValues($values)->preProcess();

        return Inertia::render('pigeon::Subscribers/Publish', [
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'submitUrl' => cp_route('subscribers.update', $subscriber->id),
        ]);
    }

    public function update(Subscriber $subscriber)
    {
        $this->authorize('update', $subscriber);

        $blueprint = SubscriberBlueprint::make();
        $fields = $blueprint->fields()->addValues(request()->all());
        $fields->validate();
        $values = $fields->process()->values()->except('newsletter_lists')->toArray();

        $newsletterLists = request('newsletter_lists');

        try {
            $updateSubscriber = new UpdateSubscriber;
            $updateSubscriber($subscriber, $values, $newsletterLists);

            return response([
                'message' => __('Saved'),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            Log::error($e);

            return response([
                'message' => __('Something went wrong'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
