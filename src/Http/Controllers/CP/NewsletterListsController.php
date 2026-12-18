<?php

namespace SchantlDev\Pigeon\Http\Controllers\CP;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use SchantlDev\Pigeon\Blueprints\ListBlueprint;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Resources\NewsletterListsCollection;
use Statamic\Facades\CP\Toast;
use Statamic\Facades\Scope;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Http\Requests\FilteredRequest;
use Statamic\Query\Scopes\Filters\Concerns\QueriesFilters;

class NewsletterListsController extends CpController
{
    use QueriesFilters;

    public string $defaultSortColumn = 'name';

    public string $defaultSortDirection = 'asc';

    public function index()
    {
        $this->authorize('view newsletter lists', NewsletterList::class);

        $columns = ListBlueprint::make()
            ->columns()
            ->setPreferred('pigeon.lists.columns')
            ->rejectUnlisted()
            ->values();

        return Inertia::render('pigeon::Lists/Index', [
            'endpoint' => cp_route('pigeon.lists_endpoint'),
            'actionUrl' => cp_route('pigeon.list_actions'),
            'createUrl' => cp_route('lists.create'),
            'filters' => Scope::filters('newsletter_lists'),
            'columns' => $columns,
            'sortColumn' => $this->defaultSortColumn,
            'sortDirection' => $this->defaultSortDirection,
        ]);
    }

    public function json(FilteredRequest $request)
    {
        $query = NewsletterList::query()
            ->withCount('subscribers');

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $query->orderBy(
            $request->input('sort', $this->defaultSortColumn), // column
            $request->input('order', $this->defaultSortDirection) // direction
        );

        return new NewsletterListsCollection($query->paginate($request->input('perPage')))
            ->columnPreferenceKey('pigeon.lists.columns');
    }

    public function create()
    {
        $this->authorize('create/edit newsletter list', NewsletterList::class);

        $blueprint = ListBlueprint::make();
        $fields = $blueprint->fields()->preProcess();

        return Inertia::render('pigeon::Lists/Publish', [
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'isCreating' => true,
            'submitUrl' => cp_route('lists.store'),
        ]);
    }

    public function store()
    {
        $this->authorize('create/edit newsletter list', NewsletterList::class);

        $blueprint = ListBlueprint::make();
        $fields = $blueprint->fields()->addValues(request()->except('subscribers_count'));
        $fields->validate();
        $values = $fields->process()->values()->toArray();

        try {
            NewsletterList::create([
                'list_id' => Str::ulid(),
                ...$values,
            ]);
            Toast::success(__('Saved'));

            return [
                'redirect' => cp_route('lists.index'),
            ];
        } catch (\Exception $e) {
            Log::error($e);

            return response([
                'message' => __('Something went wrong'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function edit(NewsletterList $list)
    {
        $this->authorize('create/edit newsletter list', $list);

        $values = $list->toArray();
        $values['subscribers_count'] = $list->subscribers()->count();

        $blueprint = ListBlueprint::make();
        $fields = $blueprint->fields()->addValues($values)->preProcess();

        return Inertia::render('pigeon::Lists/Publish', [
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'submitUrl' => cp_route('lists.update', $list->id),
        ]);
    }

    public function update(NewsletterList $list)
    {
        $this->authorize('create/edit newsletter list', $list);

        $blueprint = ListBlueprint::make();
        $fields = $blueprint->fields()->addValues(request()->except('subscribers_count'));
        $fields->validate();
        $values = $fields->process()->values()->toArray();

        try {
            $list->update($values);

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
