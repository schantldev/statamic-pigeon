<?php

use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;

describe('scopes', function () {
    it('findActive finds an active subscriber by email', function () {
        $jane = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        Subscriber::create([
            'email' => 'john@example.com',
            'security_token' => 'token-john',
            'active' => true,
        ]);

        $found = Subscriber::findActive('jane@example.com')->first();

        expect($found)->not->toBeNull();
        expect($found->id)->toBe($jane->id);
    });

    it('findActive does not find inactive subscribers', function () {
        Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => false,
        ]);

        expect(Subscriber::findActive('jane@example.com')->first())->toBeNull();
    });

    it('findActive does not find other subscribers with the same email', function () {
        // Since email is unique, a "other subscriber with the same email" can only
        // be a soft-deleted one. findActive must not match trashed subscribers.
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        $subscriber->delete();

        expect(Subscriber::findActive('jane@example.com')->first())->toBeNull();
        expect(Subscriber::withTrashed()->findActive('jane@example.com')->exists())->toBeTrue();
    });

    it('whereActive only returns active subscribers', function () {
        Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        Subscriber::create([
            'email' => 'john@example.com',
            'security_token' => 'token-john',
            'active' => false,
        ]);

        $emails = Subscriber::whereActive()->pluck('email')->all();

        expect($emails)->toHaveCount(1);
        expect($emails)->toContain('jane@example.com');
    });
});

describe('subscription links', function () {
    it('builds an activation link containing email and token', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => false,
        ]);

        $link = $subscriber->activateSubscriptionLink();

        expect(parse_url($link, PHP_URL_PATH))->toBe('/api/pigeon/subscription/activate');

        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        expect($query['email'])->toBe('jane@example.com');
        expect($query['token'])->toBe('token-jane');
    });

    it('builds a cancellation link containing email and token', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        $link = $subscriber->cancelSubscriptionLink();

        expect(parse_url($link, PHP_URL_PATH))->toBe('/api/pigeon/subscription/deactivate');

        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        expect($query['email'])->toBe('jane@example.com');
        expect($query['token'])->toBe('token-jane');
    });

    it('builds a one-click cancellation link containing the token', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        $link = $subscriber->cancelSubscriptionOneClickLink();

        expect(parse_url($link, PHP_URL_PATH))->toBe('/api/pigeon/subscription/deactivate-one-click');

        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        expect($query['token'])->toBe('token-jane');
        expect($query)->not->toHaveKey('email');
        expect($link)->not->toContain('jane%40example.com');
    });

    it('builds a manage link containing email and token', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        $link = $subscriber->manageSubscriptionLink();

        expect(parse_url($link, PHP_URL_PATH))->toBe('/api/pigeon/subscription/manage');

        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        expect($query['email'])->toBe('jane@example.com');
        expect($query['token'])->toBe('token-jane');
    });
});

describe('relations', function () {
    it('can belong to newsletter lists', function () {
        $subscriber = Subscriber::create([
            'email' => 'jane@example.com',
            'security_token' => 'token-jane',
            'active' => true,
        ]);

        $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A']);
        $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B']);

        $subscriber->lists()->attach([$listA->id, $listB->id]);

        $lists = $subscriber->lists()->orderBy('name')->get();

        expect($lists)->toHaveCount(2);
        expect($lists->pluck('list_id')->all())->toBe(['list-a', 'list-b']);
        expect($subscriber->lists()->whereKey($listA->getKey())->exists())->toBeTrue();
    });
});
