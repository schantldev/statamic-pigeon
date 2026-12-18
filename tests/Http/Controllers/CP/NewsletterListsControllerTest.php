<?php

use SchantlDev\Pigeon\Models\NewsletterList;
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
    it('renders the lists index', function () {
        $this->get(cp_route('lists.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('pigeon::Lists/Index')
                ->where('endpoint', cp_route('pigeon.lists_endpoint'))
                ->where('actionUrl', cp_route('pigeon.list_actions'))
                ->where('createUrl', cp_route('lists.create'))
                ->where('sortColumn', 'name')
                ->where('sortDirection', 'asc'));
    });

    it('paginates and sorts lists', function () {
        NewsletterList::create(['list_id' => 'list-z', 'name' => 'Zebra', 'enforce_subscribe' => false]);
        NewsletterList::create(['list_id' => 'list-a', 'name' => 'Apple', 'enforce_subscribe' => false]);
        NewsletterList::create(['list_id' => 'list-m', 'name' => 'Mango', 'enforce_subscribe' => false]);

        // default sort is name ascending
        $this->getJson(cp_route('pigeon.lists_endpoint', ['perPage' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('data.0.name', 'Apple')
            ->assertJsonPath('data.1.name', 'Mango');

        $this->getJson(cp_route('pigeon.lists_endpoint', ['perPage' => 2, 'sort' => 'name', 'order' => 'desc']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Zebra')
            ->assertJsonPath('data.1.name', 'Mango');
    });
});

describe('storing and updating', function () {
    it('validates and creates a list', function () {
        $this->postJson(cp_route('lists.store'), ['enforce_subscribe' => false])->assertStatus(422);

        $this->postJson(cp_route('lists.store'), [
            'name' => 'My list',
            'enforce_subscribe' => true,
        ])
            ->assertOk()
            ->assertJsonPath('redirect', cp_route('lists.index'));

        $list = NewsletterList::where('name', 'My list')->first();

        expect($list)->not->toBeNull();
        expect($list->list_id)->toBeString()->toHaveLength(26); // ULID
        expect((bool) $list->enforce_subscribe)->toBeTrue();
    });

    it('validates and updates a list', function () {
        $list = NewsletterList::create(['list_id' => 'list-a', 'name' => 'Original', 'enforce_subscribe' => false]);

        $this->putJson(cp_route('lists.update', $list), [])->assertStatus(422);

        $this->putJson(cp_route('lists.update', $list), [
            'name' => 'Renamed',
            'enforce_subscribe' => true,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Saved');

        $this->assertDatabaseHas('newsletter_lists', [
            'name' => 'Renamed',
            'enforce_subscribe' => true,
        ]);
    });
});
