<?php

use Illuminate\Support\Str;
use SchantlDev\Pigeon\Mail\Newsletter as NewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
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

it('uses the selected list id and name when the sendout targets a single list', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
    ]);

    $list = NewsletterList::factory()->create(['name' => 'List A']);
    $newsletter = Newsletter::factory()->create([
        'sendout_settings' => [
            'lists' => [$list->list_id => 'List A'],
        ],
    ]);

    $mailable = new NewsletterMailable(
        $newsletter,
        Subscriber::factory()->create(['email' => 'jane@example.com']),
    );

    expect($mailable->headers()->text['List-Id'])
        ->toBe('List A <'.Str::lower($list->list_id).'.example.com>');
});

it('falls back to the default list id when the sendout targets multiple lists', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
        'default_list_id' => 'newsletter',
        'default_list_name' => 'Pigeon Post',
    ]);

    $listA = NewsletterList::factory()->create(['name' => 'List A']);
    $listB = NewsletterList::factory()->create(['name' => 'List B']);
    $newsletter = Newsletter::factory()->create([
        'sendout_settings' => [
            'lists' => [$listA->list_id => 'List A', $listB->list_id => 'List B'],
        ],
    ]);

    $mailable = new NewsletterMailable(
        $newsletter,
        Subscriber::factory()->create(['email' => 'jane@example.com']),
    );

    expect($mailable->headers()->text['List-Id'])->toBe('Pigeon Post <newsletter.example.com>');
});

it('falls back to the default list id for sendout settings without list ids', function () {
    fakeAddonSettings([
        'send_from_email' => 'post@example.com',
        'default_list_id' => 'newsletter',
    ]);

    $newsletter = Newsletter::factory()->create([
        'sendout_settings' => ['lists' => ['List A']],
    ]);

    $mailable = new NewsletterMailable(
        $newsletter,
        Subscriber::factory()->create(['email' => 'jane@example.com']),
    );

    expect($mailable->headers()->text['List-Id'])->toBe('<newsletter.example.com>');
});
