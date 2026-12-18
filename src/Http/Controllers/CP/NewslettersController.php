<?php

namespace SchantlDev\Pigeon\Http\Controllers\CP;

use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use SchantlDev\Pigeon\Blueprints\NewsletterBlueprint;
use SchantlDev\Pigeon\Jobs\SendNewsletter;
use SchantlDev\Pigeon\Jobs\SendPreviewNewsletters;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Resources\NewslettersCollection;
use Statamic\Facades\CP\Toast;
use Statamic\Facades\Scope;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Http\Requests\FilteredRequest;

class NewslettersController extends CpController
{
    public string $defaultSortColumn = 'id';

    public string $defaultSortDirection = 'desc';

    public function index()
    {
        $this->authorize('view newsletters', Newsletter::class);

        $columns = NewsletterBlueprint::make()
            ->columns()
            ->setPreferred('pigeon.newsletters.columns')
            ->rejectUnlisted()
            ->values();

        return Inertia::render('pigeon::Newsletters/Index', [
            'endpoint' => cp_route('pigeon.newsletters_endpoint'),
            'actionUrl' => cp_route('pigeon.newsletter_actions'),
            'createUrl' => cp_route('newsletters.create'),
            'filters' => Scope::filters('newsletters'),
            'columns' => $columns,
            'sortColumn' => $this->defaultSortColumn,
            'sortDirection' => $this->defaultSortDirection,
        ]);
    }

    public function json(FilteredRequest $request)
    {
        $query = Newsletter::query();

        if ($search = $request->input('search')) {
            $query->where('subject', 'like', "%{$search}%");
        }

        $query->orderBy(
            $request->input('sort', $this->defaultSortColumn), // column
            $request->input('order', $this->defaultSortDirection) // direction
        );

        return new NewslettersCollection($query->paginate($request->input('perPage')))
            ->columnPreferenceKey('pigeon.subscribers.columns');
    }

    public function create()
    {
        $this->authorize('create/edit newsletter', Newsletter::class);

        $blueprint = NewsletterBlueprint::make();
        $fields = $blueprint->fields()->preProcess();

        return Inertia::render('pigeon::Newsletters/Publish', [
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'isCreating' => true,
            'submitUrl' => cp_route('newsletters.store'),
            'sendPreviewUrl' => null,
            'sendPreviewTestersUrl' => null,
            'recipientCountUrl' => cp_route('newsletter.recipients'),
            'sendoutUrl' => null,
            'listOptions' => [],
            'sent' => false,
        ]);
    }

    public function store()
    {
        $this->authorize('create/edit newsletter', Newsletter::class);

        $blueprint = NewsletterBlueprint::make();
        $fields = $blueprint->fields()->addValues(request()->all());
        $fields->validate();
        $values = $fields->process()->values()->toArray();

        try {
            Newsletter::create($values);
            Toast::success(__('Saved'));

            return [
                'redirect' => cp_route('newsletters.index'),
            ];
        } catch (\Exception $e) {
            return response([
                'message' => 'Something went wrong',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function edit(Newsletter $newsletter)
    {
        $this->authorize('create/edit newsletter', $newsletter);

        $values = $newsletter->toArray();

        $blueprint = NewsletterBlueprint::make();
        $fields = $blueprint->fields()->addValues($values)->preProcess();

        return Inertia::render('pigeon::Newsletters/Publish', [
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'submitUrl' => cp_route('newsletters.update', $newsletter),
            'sendPreviewUrl' => cp_route('newsletter.preview', $newsletter),
            'sendPreviewTestersUrl' => cp_route('newsletter.preview.testers', $newsletter),
            'recipientCountUrl' => cp_route('newsletter.recipients'),
            'sendoutUrl' => cp_route('newsletter.send', $newsletter),
            'listOptions' => NewsletterList::query()
                ->orderBy('name')
                ->get()
                ->map(fn (NewsletterList $list) => ['id' => (string) $list->id, 'name' => $list->name])
                ->all(),
            'sent' => ! is_null($newsletter->sendout_count),
        ]);
    }

    public function update(Newsletter $newsletter)
    {
        $this->authorize('create/edit newsletter', $newsletter);

        $blueprint = NewsletterBlueprint::make();
        $fields = $blueprint->fields()->addValues(request()->all());
        $fields->validate();
        $values = $fields->process()->values()->toArray();

        try {
            $newsletter->update($values);

            return response([
                'message' => __('Saved'),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response([
                'message' => __('Something went wrong'),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function sendPreview(Newsletter $newsletter)
    {
        request()->validate(['email' => 'required|email:dns']);
        $email = request('email');

        SendPreviewNewsletters::dispatch($newsletter, collect($email));
    }

    public function sendPreviewToTestSubscribers(Newsletter $newsletter)
    {
        SendPreviewNewsletters::dispatch($newsletter);
    }

    public function recipients()
    {
        request()->validate([
            'lists' => ['nullable', 'array'],
            'lists.*' => ['integer', 'exists:newsletter_lists,id'],
        ]);

        $lists = NewsletterList::findMany(request('lists', []));

        $count = $lists->isEmpty()
            ? Subscriber::whereActive()->count()
            : Subscriber::whereActive()->whereAttachedTo($lists, 'lists')->count();

        return ['count' => $count];
    }

    public function send(Newsletter $newsletter)
    {
        request()->validate([
            'lists' => ['nullable', 'array'],
            'lists.*' => ['integer', 'exists:newsletter_lists,id'],
            'sendout_time' => ['nullable', 'date'],
        ]);

        $sendoutTime = request('sendout_time') ? Carbon::parse(request('sendout_time')) : now();
        $sendoutTime->isPast() && $sendoutTime = now(); // don't allow a time in the past

        SendNewsletter::dispatch($newsletter, NewsletterList::findMany(request('lists')), $sendoutTime);
    }
}
