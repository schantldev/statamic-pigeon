<?php

use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Auth\User;

beforeEach(function () {
    $this->actingAs(
        User::make()
            ->id('user-'.uniqid())
            ->email('cp-admin@example.com')
            ->password('password')
            ->makeSuper()
    );
});

describe('index and listing', function () {
    it('renders the subscribers index', function () {
        $this->get(cp_route('subscribers.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pigeon::Subscribers/Index')
                ->where('endpoint', cp_route('pigeon.subscribers_endpoint'))
                ->where('actionUrl', cp_route('pigeon.subscriber_actions'))
                ->where('createUrl', cp_route('subscribers.create')));
    });

    it('paginates and sorts subscribers', function () {
        Subscriber::create(['email' => 'bravo@example.com', 'security_token' => 'token-1', 'active' => true]);
        Subscriber::create(['email' => 'alpha@example.com', 'security_token' => 'token-2', 'active' => true]);
        Subscriber::create(['email' => 'charlie@example.com', 'security_token' => 'token-3', 'active' => true]);

        $this->getJson(cp_route('pigeon.subscribers_endpoint', ['perPage' => 2, 'sort' => 'email', 'order' => 'desc']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('data.0.email', 'charlie@example.com')
            ->assertJsonPath('data.1.email', 'bravo@example.com');

        // default sort is email ascending
        $this->getJson(cp_route('pigeon.subscribers_endpoint', ['perPage' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.email', 'alpha@example.com')
            ->assertJsonPath('data.1.email', 'bravo@example.com');
    });
});

describe('storing and updating', function () {
    it('renders the create form', function () {
        $this->get(cp_route('subscribers.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pigeon::Subscribers/Publish')
                ->where('isCreating', true)
                ->where('submitUrl', cp_route('subscribers.store')));
    });

    it('validates and creates a subscriber', function () {
        // the controller delegates to the CreateSubscriber action
        $this->postJson(cp_route('subscribers.store'), [])->assertStatus(422);

        $list = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A', 'enforce_subscribe' => false]);

        $this->postJson(cp_route('subscribers.store'), [
            'email' => 'new-subscriber@example.com',
            'site_handle' => ['en'],
            'active' => true,
            'tester' => false,
            'newsletter_lists' => [$list->id],
        ])
            ->assertOk()
            ->assertJsonPath('redirect', cp_route('subscribers.index'));

        $subscriber = Subscriber::where('email', 'new-subscriber@example.com')->first();

        expect($subscriber)->not->toBeNull();
        expect($subscriber->security_token)->not->toBeNull()->not->toBe('');
        expect((bool) $subscriber->active)->toBeTrue();
        expect((bool) $subscriber->tester)->toBeFalse();
        expect($subscriber->lists->modelKeys())->toBe([$list->id]);
    });

    it('renders the edit form', function () {
        $list = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A', 'enforce_subscribe' => false]);
        $subscriber = Subscriber::create(['email' => 'existing@example.com', 'security_token' => 'token-1', 'active' => true]);
        $subscriber->lists()->attach($list->id);

        $this->get(cp_route('subscribers.edit', $subscriber))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pigeon::Subscribers/Publish')
                ->missing('isCreating')
                ->where('submitUrl', cp_route('subscribers.update', $subscriber->id))
                ->where('initialValues.email', 'existing@example.com')
                ->where('initialValues.newsletter_lists', [$list->id]));
    });

    it('validates and updates a subscriber', function () {
        // the controller delegates to the UpdateSubscriber action
        $subscriber = Subscriber::create(['email' => 'existing@example.com', 'security_token' => 'token-1', 'active' => false]);
        $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A', 'enforce_subscribe' => false]);
        $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B', 'enforce_subscribe' => false]);
        $subscriber->lists()->attach($listA->id);

        $this->putJson(cp_route('subscribers.update', $subscriber), [])->assertStatus(422);

        $this->putJson(cp_route('subscribers.update', $subscriber), [
            'email' => 'updated@example.com',
            'site_handle' => ['en'],
            'active' => true,
            'tester' => true,
            'newsletter_lists' => [$listB->id],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Saved');

        $subscriber->refresh();
        expect($subscriber->email)->toBe('updated@example.com');
        expect((bool) $subscriber->active)->toBeTrue();
        expect((bool) $subscriber->tester)->toBeTrue();
        expect($subscriber->lists->modelKeys())->toBe([$listB->id]);
    });
});
