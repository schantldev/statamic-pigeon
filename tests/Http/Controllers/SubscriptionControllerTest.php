<?php

use Illuminate\Support\Facades\File;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Pigeon;
use Statamic\Facades\Addon;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

uses(PreventsSavingStacheItemsToDisk::class);

/**
 * Creates a page entry with the given slug in a collection routed to /{slug}
 * and returns the entry id.
 */
function subscriptionTestPage(string $slug): string
{
    Collection::make('pages')
        ->routes('/{slug}')
        ->save();

    $entry = Entry::make()
        ->id($slug)
        ->collection('pages')
        ->slug($slug)
        ->data([]);

    $entry->save();

    return $entry->id();
}

/**
 * Persists the given addon settings, so the SubscriptionController can read them.
 */
function subscriptionTestSettings(array $values): void
{
    Addon::get(Pigeon::PACKAGE)->settings()->set($values)->save();
}

afterEach(function () {
    // The addon settings are stored as a yaml file. Delete it to keep tests isolated.
    $settingsFile = resource_path('addons/'.Addon::get(Pigeon::PACKAGE)->slug().'.yaml');

    if (File::exists($settingsFile)) {
        File::delete($settingsFile);
    }
});

describe('activate', function () {
    it('activates a subscriber with a matching email and token', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'activate-token',
            'active' => false,
        ]);

        $response = $this->get('/api/pigeon/subscription/activate?email=jane@example.com&token=activate-token');

        $response->assertRedirect('/');
        expect((bool) $subscriber->fresh()->active)->toBeTrue();
    });

    it('redirects to the configured success page', function () {
        $entryId = subscriptionTestPage('subscribe-success');
        subscriptionTestSettings(['subscribe_success_page' => $entryId]);

        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'activate-token',
            'active' => false,
        ]);

        $response = $this->get('/api/pigeon/subscription/activate?email=jane@example.com&token=activate-token');

        $response->assertRedirect('/subscribe-success');
    });

    it('falls back to the default site url when no success page is configured', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'activate-token',
            'active' => false,
        ]);

        $response = $this->get('/api/pigeon/subscription/activate?email=jane@example.com&token=activate-token');

        $response->assertRedirect(Site::default()->url());
    });

    it('returns 428 when the subscriber cannot be found', function () {
        Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'activate-token',
            'active' => false,
        ]);

        $response = $this->get('/api/pigeon/subscription/activate?email=jane@example.com&token=wrong-token');

        $response->assertStatus(428);
        expect($response->getContent())->toBe('Subscriber not found');
        expect((bool) Subscriber::where('email', 'jane@example.com')->first()->active)->toBeFalse();
    });
});

describe('cancel', function () {
    it('deactivates an active subscriber with a matching email and token', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'cancel-token',
            'active' => true,
        ]);

        $response = $this->get('/api/pigeon/subscription/deactivate?email=jane@example.com&token=cancel-token');

        $response->assertRedirect('/');
        expect((bool) $subscriber->fresh()->active)->toBeFalse();
    });

    it('redirects to the configured unsubscribe success page', function () {
        $entryId = subscriptionTestPage('unsubscribe-success');
        subscriptionTestSettings(['unsubscribe_success_page' => $entryId]);

        Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'cancel-token',
            'active' => true,
        ]);

        $response = $this->get('/api/pigeon/subscription/deactivate?email=jane@example.com&token=cancel-token');

        $response->assertRedirect('/unsubscribe-success');
    });

    it('returns 428 when the subscriber cannot be found', function () {
        Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'cancel-token',
            'active' => true,
        ]);

        $response = $this->get('/api/pigeon/subscription/deactivate?email=jane@example.com&token=wrong-token');

        $response->assertStatus(428);
        expect($response->getContent())->toBe('Subscriber not found');
        expect((bool) Subscriber::where('email', 'jane@example.com')->first()->active)->toBeTrue();
    });
});

describe('cancelOneClick', function () {
    it('unsubscribes by security token only', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'one-click-token',
            'active' => true,
        ]);

        // The email must not be part of the url, only the token is sent.
        $response = $this->post('/api/pigeon/subscription/deactivate-one-click', ['token' => 'one-click-token']);

        $response->assertStatus(200);
        expect((bool) $subscriber->fresh()->active)->toBeFalse();
    });

    it('always responds with 200, even for unknown tokens', function () {
        $response = $this->post('/api/pigeon/subscription/deactivate-one-click', ['token' => 'unknown-token']);

        $response->assertStatus(200);
        expect(Subscriber::count())->toBe(0);
    });
});

describe('manage', function () {
    it('redirects to the manage page with the email, token and lists as input', function () {
        $entryId = subscriptionTestPage('manage');
        subscriptionTestSettings(['manage_page' => $entryId]);

        $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A']);
        $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B']);

        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'manage-token',
            'active' => true,
        ]);
        $subscriber->lists()->sync([$listA->id, $listB->id]);

        $response = $this->get('/api/pigeon/subscription/manage?email=jane@example.com&token=manage-token');

        $response->assertRedirect('/manage');
        expect(session('_old_input.email'))->toBe('jane@example.com');
        expect(session('_old_input.token'))->toBe('manage-token');
        expect(session('_old_input.newsletter_lists'))->toEqual(collect([$listA->id, $listB->id]));
    });

    it('falls back to the default site url when no manage page is configured', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'manage-token',
            'active' => true,
        ]);

        $response = $this->get('/api/pigeon/subscription/manage?email=jane@example.com&token=manage-token');

        $response->assertRedirect(Site::default()->url());
    });

    it('returns 428 when no active subscriber matches', function () {
        // The subscriber exists but is inactive. Inactive subscribers must not
        // be able to manage their subscription.
        Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'manage-token',
            'active' => false,
        ]);

        $response = $this->get('/api/pigeon/subscription/manage?email=jane@example.com&token=manage-token');

        $response->assertStatus(428);
        expect($response->getContent())->toBe('Subscriber not found');
    });
});
