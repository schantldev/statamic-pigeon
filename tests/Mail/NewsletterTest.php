<?php

use SchantlDev\Pigeon\Mail\Newsletter as NewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;

function makeHeaderTestMailable(): NewsletterMailable
{
    return new NewsletterMailable(
        Newsletter::factory()->create(),
        Subscriber::factory()->create(['email' => 'jane@example.com']),
    );
}

it('adds the List-Id header from the configured list id and from domain', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
        'default_list_id' => 'newsletter',
    ]);

    expect(makeHeaderTestMailable()->headers()->text['List-Id'])->toBe('<newsletter.example.com>');
});

it('prepends the list name as the List-Id description phrase', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
        'default_list_id' => 'newsletter',
        'default_list_name' => 'Pigeon Post',
    ]);

    expect(makeHeaderTestMailable()->headers()->text['List-Id'])->toBe('Pigeon Post <newsletter.example.com>');
});

it('quotes the list name when it contains special characters', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
        'default_list_id' => 'newsletter',
        'default_list_name' => 'Lena\'s "Joke" List',
    ]);

    expect(makeHeaderTestMailable()->headers()->text['List-Id'])
        ->toBe('"Lena\'s \"Joke\" List" <newsletter.example.com>');
});

it('normalizes the list id to a valid label', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
        'default_list_id' => 'My Newsletter!',
    ]);

    expect(makeHeaderTestMailable()->headers()->text['List-Id'])->toBe('<my-newsletter.example.com>');
});

it('falls back to the newsletter list id when the setting is not configured', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
    ]);

    expect(makeHeaderTestMailable()->headers()->text['List-Id'])->toBe('<newsletter.example.com>');
});

it('falls back to the localhost namespace when there is no from domain', function () {
    config(['mail.from.address' => null]);
    fakeAddonSettings([
        'send_from_email' => null,
        'default_list_id' => 'newsletter',
    ]);

    expect(makeHeaderTestMailable()->headers()->text['List-Id'])->toBe('<newsletter.localhost>');
});
