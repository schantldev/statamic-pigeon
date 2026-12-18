<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Validator;
use ReflectionClass;
use SchantlDev\Pigeon\Jobs\SendNewsletter;
use SchantlDev\Pigeon\Jobs\SendPreviewNewsletters;
use SchantlDev\Pigeon\Mail\NewsletterPreview;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Auth\User;

/**
 * Read a private/readonly property from a job or mailable instance.
 */
function newslettersTestProp(object $object, string $name): mixed
{
    return (new ReflectionClass($object))->getProperty($name)->getValue($object);
}

beforeEach(function () {
    $this->actingAs(
        User::make()
            ->id('user-'.uniqid())
            ->email('cp-admin@example.com')
            ->password('password')
            ->makeSuper()
    );
});

afterEach(function () {
    Validator::fakeDnsLookups(false);
    Carbon::setTestNow();
});

describe('index and listing', function () {
    it('renders the newsletters index', function () {
        $this->get(cp_route('newsletters.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pigeon::Newsletters/Index')
                ->where('endpoint', cp_route('pigeon.newsletters_endpoint'))
                ->where('actionUrl', cp_route('pigeon.newsletter_actions'))
                ->where('createUrl', cp_route('newsletters.create'))
                ->where('sortColumn', 'id')
                ->where('sortDirection', 'desc'));
    });

    it('paginates and sorts newsletters', function () {
        Newsletter::create(['subject' => 'Charlie']);
        Newsletter::create(['subject' => 'Alpha']);
        Newsletter::create(['subject' => 'Bravo']);

        $this->getJson(cp_route('pigeon.newsletters_endpoint', ['perPage' => 2, 'sort' => 'subject', 'order' => 'asc']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('data.0.subject', 'Alpha')
            ->assertJsonPath('data.1.subject', 'Bravo');

        $this->getJson(cp_route('pigeon.newsletters_endpoint', ['perPage' => 2, 'sort' => 'subject', 'order' => 'asc', 'page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', 'Charlie');
    });

    it('searches newsletters by subject', function () {
        Newsletter::create(['subject' => 'Summer launch']);
        Newsletter::create(['subject' => 'Autumn launch']);
        Newsletter::create(['subject' => 'Black Friday']);

        $this->getJson(cp_route('pigeon.newsletters_endpoint', ['search' => 'launch']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['subject' => 'Summer launch'])
            ->assertJsonFragment(['subject' => 'Autumn launch']);

        $this->getJson(cp_route('pigeon.newsletters_endpoint', ['search' => 'Black']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['subject' => 'Black Friday']);
    });
});

describe('storing and updating', function () {
    it('validates and creates a newsletter', function () {
        $this->postJson(cp_route('newsletters.store'), [])->assertStatus(422);

        $this->postJson(cp_route('newsletters.store'), [
            'subject' => 'My newsletter',
            'sendout_settings' => ['utm_source' => 'newsletter'],
        ]);

        $this->assertDatabaseHas('newsletters', ['subject' => 'My newsletter']);
    });

    it('redirects after storing', function () {
        $this->postJson(cp_route('newsletters.store'), [
            'subject' => 'My newsletter',
            'sendout_settings' => ['utm_source' => 'newsletter'],
        ])
            ->assertOk()
            ->assertJsonPath('redirect', cp_route('newsletters.index'));
    });

    it('saves changed values on update', function () {
        $newsletter = Newsletter::create([
            'subject' => 'Original',
            'sendout_settings' => ['utm_source' => 'newsletter'],
        ]);

        $this->putJson(cp_route('newsletters.update', $newsletter), [])->assertStatus(422);

        $this->putJson(cp_route('newsletters.update', $newsletter), [
            'subject' => 'Renamed',
            'sendout_settings' => ['utm_source' => 'renamed-source', 'use_tracking_links' => false],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Saved');

        $this->assertDatabaseHas('newsletters', ['subject' => 'Renamed']);
        expect($newsletter->fresh()->sendout_settings)->toBe([
            'utm_source' => 'renamed-source',
            'use_tracking_links' => false,
        ]);
    });

    it('does not persist non-column fields like send_utility', function () {
        // The send_utility fieldtype submits a value with the publish form,
        // but there is no such column on the newsletters table.
        $this->postJson(cp_route('newsletters.store'), [
            'subject' => 'With utility',
            'sendout_settings' => ['utm_source' => 'newsletter'],
            'send_utility' => ['data' => 'whatever the fieldtype submits'],
        ]);

        $newsletter = Newsletter::where('subject', 'With utility')->first();

        expect($newsletter)->not->toBeNull();
        expect(array_key_exists('send_utility', $newsletter->getAttributes()))->toBeFalse();
        expect($newsletter->getAttribute('send_utility'))->toBeNull();
    });
});

describe('previews', function () {
    it('validates the email address', function () {
        $newsletter = Newsletter::create(['subject' => 'Preview validation']);

        $this->postJson(cp_route('newsletter.preview', $newsletter), [])->assertStatus(422);
        $this->postJson(cp_route('newsletter.preview', $newsletter), ['email' => 'not-an-email'])->assertStatus(422);
    });

    it('dispatches a preview to the given address', function () {
        Validator::fakeDnsLookups(true);
        Queue::fake();

        $newsletter = Newsletter::create(['subject' => 'Preview']);

        $this->postJson(cp_route('newsletter.preview', $newsletter), ['email' => 'preview@example.com'])
            ->assertOk();

        Queue::assertPushed(SendPreviewNewsletters::class, function (SendPreviewNewsletters $job) use ($newsletter) {
            return newslettersTestProp($job, 'newsletter')->is($newsletter)
                && newslettersTestProp($job, 'subscriberEmails')->all() === ['preview@example.com'];
        });
    });

    it('dispatches previews to all test subscribers', function () {
        Mail::fake();

        $newsletter = Newsletter::create(['subject' => 'Tester preview', 'newsletter_builder' => ['sets' => []]]);
        Subscriber::create(['email' => 'tester@example.com', 'security_token' => 'token-1', 'active' => true, 'tester' => true]);
        Subscriber::create(['email' => 'inactive-tester@example.com', 'security_token' => 'token-2', 'active' => false, 'tester' => true]);
        Subscriber::create(['email' => 'plain-subscriber@example.com', 'security_token' => 'token-3', 'active' => true, 'tester' => false]);

        $this->postJson(cp_route('newsletter.preview.testers', $newsletter))->assertOk();

        Mail::assertQueued(NewsletterPreview::class, 1);
        expect(Mail::queued(NewsletterPreview::class)
            ->map(fn ($mailable) => newslettersTestProp($mailable, 'sendToEmail'))
            ->all())->toBe(['tester@example.com']);
    });
});

describe('recipient count', function () {
    it('counts all active subscribers when no lists are given', function () {
        Subscriber::create(['email' => 'active@example.com', 'security_token' => 'token-1', 'active' => true]);
        Subscriber::create(['email' => 'inactive@example.com', 'security_token' => 'token-2', 'active' => false]);
        Subscriber::create(['email' => 'active-2@example.com', 'security_token' => 'token-3', 'active' => true]);

        $this->getJson(cp_route('newsletter.recipients'))
            ->assertOk()
            ->assertJson(['count' => 2]);
    });

    it('counts active subscribers of the selected lists', function () {
        $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A', 'enforce_subscribe' => false]);
        $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B', 'enforce_subscribe' => false]);
        $listC = NewsletterList::create(['list_id' => 'list-c', 'name' => 'List C', 'enforce_subscribe' => false]);

        $inListA = Subscriber::create(['email' => 'in-a@example.com', 'security_token' => 'token-1', 'active' => true]);
        $inListA->lists()->attach($listA->id);

        $inListAAndB = Subscriber::create(['email' => 'in-ab@example.com', 'security_token' => 'token-2', 'active' => true]);
        $inListAAndB->lists()->attach([$listA->id, $listB->id]);

        $inactiveInListB = Subscriber::create(['email' => 'inactive-b@example.com', 'security_token' => 'token-3', 'active' => false]);
        $inactiveInListB->lists()->attach($listB->id);

        $activeInListC = Subscriber::create(['email' => 'in-c@example.com', 'security_token' => 'token-4', 'active' => true]);
        $activeInListC->lists()->attach($listC->id);

        $this->getJson(cp_route('newsletter.recipients', ['lists' => [$listA->id, $listB->id]]))
            ->assertOk()
            ->assertJson(['count' => 2]);
    });

    it('validates the given list ids', function () {
        $this->getJson(cp_route('newsletter.recipients', ['lists' => [999]]))->assertStatus(422);
        $this->getJson(cp_route('newsletter.recipients', ['lists' => ['not-an-id']]))->assertStatus(422);
    });
});

describe('sendout', function () {
    it('resolves the selected lists and dispatches the sendout job', function () {
        Queue::fake();

        $newsletter = Newsletter::create(['subject' => 'Sendout']);
        $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A', 'enforce_subscribe' => false]);
        $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B', 'enforce_subscribe' => false]);

        $this->postJson(cp_route('newsletter.send', $newsletter), ['lists' => [$listA->id, $listB->id]])
            ->assertOk();

        Queue::assertPushed(SendNewsletter::class, function (SendNewsletter $job) use ($newsletter, $listA, $listB) {
            return newslettersTestProp($job, 'newsletter')->is($newsletter)
                && newslettersTestProp($job, 'lists')->modelKeys() === [$listA->id, $listB->id];
        });
    });

    it('dispatches with a parsed sendout time when given', function () {
        Queue::fake();

        $newsletter = Newsletter::create(['subject' => 'Sendout']);
        $list = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A', 'enforce_subscribe' => false]);

        $this->postJson(cp_route('newsletter.send', $newsletter), [
            'lists' => [$list->id],
            'sendout_time' => '2030-05-05 12:00',
        ])->assertOk();

        Queue::assertPushed(SendNewsletter::class, function (SendNewsletter $job) {
            $sendoutTime = newslettersTestProp($job, 'sendoutTime');

            return $sendoutTime->toDateTimeString() === '2030-05-05 12:00:00';
        });
    });

    it('sends immediately when no sendout time is given', function () {
        Queue::fake();
        Carbon::setTestNow($now = Carbon::parse('2031-02-03 04:05:06'));

        $newsletter = Newsletter::create(['subject' => 'Sendout']);

        $this->postJson(cp_route('newsletter.send', $newsletter), ['lists' => []])->assertOk();

        Queue::assertPushed(SendNewsletter::class, function (SendNewsletter $job) {
            return newslettersTestProp($job, 'sendoutTime')->toDateTimeString() === '2031-02-03 04:05:06';
        });
    });

    it('rejects invalid list ids', function () {
        Queue::fake();

        $newsletter = Newsletter::create(['subject' => 'Sendout']);

        $this->postJson(cp_route('newsletter.send', $newsletter), ['lists' => [999]])->assertStatus(422);
        $this->postJson(cp_route('newsletter.send', $newsletter), ['lists' => ['not-an-id']])->assertStatus(422);

        Queue::assertNotPushed(SendNewsletter::class);
    });
});
