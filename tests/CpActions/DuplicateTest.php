<?php

use Illuminate\Support\Carbon;
use SchantlDev\Pigeon\CpActions\Duplicate;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Auth\User;

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * A super user (authorized for everything) and a user without any permissions.
 */
function duplicateTestUser(bool $super = true): Statamic\Auth\File\User
{
    $user = User::make()
        ->id('user-'.uniqid())
        ->email(($super ? 'super' : 'plain').'-'.uniqid().'@example.com')
        ->password('password');

    return $super ? $user->makeSuper() : $user;
}

it('replicates a newsletter without sendout data', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Original',
        'newsletter_builder' => ['sets' => []],
        'sendout_settings' => ['utm_source' => 'newsletter'],
        'sendout_count' => 42,
        'sent_at' => Carbon::parse('2026-01-01 10:00:00'),
        'created_at' => Carbon::parse('2020-01-01 08:00:00'),
    ]);

    (new Duplicate())->run(collect([$newsletter]), []);

    expect(Newsletter::count())->toBe(2);

    $duplicate = Newsletter::where('id', '!=', $newsletter->id)->first();

    expect($duplicate)->not->toBeNull();
    expect($duplicate->subject)->toBe('Original');
    expect($duplicate->sendout_count)->toBeNull();
    expect($duplicate->sent_at)->toBeNull();
    expect($duplicate->created_at->equalTo(Carbon::parse('2020-01-01 08:00:00')))->toBeFalse();
});

it('keeps the utm_source in the duplicated sendout settings', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Original',
        'sendout_settings' => [
            'utm_source' => 'custom-source',
            'utm_campaign' => 'original-campaign',
            'use_tracking_links' => false,
        ],
    ]);

    (new Duplicate())->run(collect([$newsletter]), []);

    $duplicate = Newsletter::where('id', '!=', $newsletter->id)->first();

    expect($duplicate->sendout_settings)->toBe(['utm_source' => 'custom-source']);
});

it('drops the utm_campaign and tracking toggle from the duplicate', function () {
    $newsletter = Newsletter::create([
        'subject' => 'Original',
        'sendout_settings' => [
            'utm_campaign' => 'original-campaign',
            'use_tracking_links' => true,
        ],
    ]);

    (new Duplicate())->run(collect([$newsletter]), []);

    $duplicate = Newsletter::where('id', '!=', $newsletter->id)->first();

    expect($duplicate->sendout_settings)->toBe(['utm_source' => null]);
});

it('only authorizes users who can create newsletters', function () {
    $newsletter = Newsletter::make();

    expect((new Duplicate())->authorize(duplicateTestUser(), $newsletter))->toBeTrue();
    expect((new Duplicate())->authorize(duplicateTestUser(super: false), $newsletter))->toBeFalse();
});

it('is never authorized for bulk operations', function () {
    expect((new Duplicate())->authorizeBulk(duplicateTestUser(), collect([Newsletter::make()])))->toBeFalse();
});

it('is visible to newsletters', function () {
    expect((new Duplicate())->visibleTo(Newsletter::make()))->toBeTrue();
    expect((new Duplicate())->visibleTo(Subscriber::make()))->toBeFalse();
});
