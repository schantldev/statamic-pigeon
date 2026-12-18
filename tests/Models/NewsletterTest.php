<?php

use Illuminate\Support\Carbon;
use SchantlDev\Pigeon\Models\Newsletter;

it('casts newsletter_builder to an array', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Test newsletter',
        'newsletter_builder' => ['blocks' => ['heading', 'text']],
    ]);

    $fresh = Newsletter::query()->find($newsletter->id);

    expect($fresh->newsletter_builder)->toBe(['blocks' => ['heading', 'text']]);
});

it('casts sendout_settings to an array', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Test newsletter',
        'sendout_settings' => ['use_tracking_links' => true, 'utm_campaign' => 'launch'],
    ]);

    $fresh = Newsletter::query()->find($newsletter->id);

    expect($fresh->sendout_settings)->toBe(['use_tracking_links' => true, 'utm_campaign' => 'launch']);
});

it('casts sent_at to a datetime', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Test newsletter',
        'sent_at' => '2026-12-09 10:30:00',
    ]);

    $fresh = Newsletter::query()->find($newsletter->id);

    expect($fresh->sent_at)->toBeInstanceOf(Carbon::class);
    expect($fresh->sent_at->format('Y-m-d H:i'))->toBe('2026-12-09 10:30');
});

it('does not allow mass assignment of unknown columns like send_utility', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Test newsletter',
        'send_utility' => 'preview',
    ]);

    expect(array_key_exists('send_utility', $newsletter->getAttributes()))->toBeFalse();
    expect($newsletter->send_utility)->toBeNull();
    expect($newsletter->subject)->toBe('Test newsletter');

    $fresh = Newsletter::query()->find($newsletter->id);

    expect($fresh->subject)->toBe('Test newsletter');
    expect(array_key_exists('send_utility', $fresh->getAttributes()))->toBeFalse();
});
