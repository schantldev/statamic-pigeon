<?php

use SchantlDev\Pigeon\Mail\Newsletter as SendNewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Facades\Fieldset;
use Statamic\Facades\GlobalSet;
use Statamic\Fields\Fieldset as FieldsetModel;
use Statamic\Fields\FieldsetRepository;
use Statamic\Globals\GlobalCollection;
use Statamic\Globals\GlobalSet as GlobalSetModel;

beforeEach(function () {
    fakeAddonSettings();
});

function makeNewsletterMailable(array $sendoutSettings = []): SendNewsletterMailable
{
    $newsletter = Newsletter::factory()->create(['sendout_settings' => $sendoutSettings ?: null]);
    $subscriber = Subscriber::factory()->create(['email' => 'jane@example.com']);

    return (new SendNewsletterMailable($newsletter, $subscriber))->build();
}

it('uses the configured from name and address', function () {
    fakeAddonSettings([
        'send_from_name' => 'Pigeon Post',
        'send_from_email' => 'post@pigeon.example',
    ]);

    $mailable = makeNewsletterMailable();

    expect($mailable->hasFrom('post@pigeon.example', 'Pigeon Post'))->toBeTrue();
});

it('adds tracking parameters when tracking links are enabled', function () {
    $mailable = makeNewsletterMailable([
        'use_tracking_links' => true,
        'utm_source' => 'newsletter',
        'utm_campaign' => 'december-edition',
    ]);

    expect($mailable->trackingParameters)->toBe([
        'utm_medium' => 'email',
        'utm_source' => 'newsletter',
        'utm_campaign' => 'december-edition',
    ]);
});

it('adds no tracking parameters when tracking links are disabled', function () {
    $mailable = makeNewsletterMailable([
        'use_tracking_links' => false,
        'utm_source' => 'newsletter',
        'utm_campaign' => 'december-edition',
    ]);

    expect($mailable->trackingParameters)->toBe([]);
});

it('provides the layout fields and globals as view data', function () {
    fakeAddonSettings([
        'layout' => ['layout_field' => 'custom layout value'],
    ]);

    // The addon ships an empty "pigeon::layout" fieldset, so we provide a real
    // fieldset with fields on it and resolve everything else through the real repository.
    $realRepository = app(FieldsetRepository::class);

    Fieldset::shouldReceive('find')->andReturnUsing(function (string $handle) use ($realRepository) {
        return $handle === 'pigeon::layout'
            ? (new FieldsetModel)->setHandle('layout')->setContents([
                'title' => 'Layout',
                'fields' => [
                    ['handle' => 'layout_field', 'field' => ['type' => 'text', 'display' => 'Layout Field']],
                ],
            ])
            : $realRepository->find($handle);
    });

    $globalSet = (new GlobalSetModel)->handle('footer');
    GlobalSet::shouldReceive('all')->andReturn(new GlobalCollection([$globalSet]));

    $mailable = makeNewsletterMailable();

    expect((string) $mailable->viewData['layout_field'])->toBe('custom layout value');
    expect($mailable->viewData)->toHaveKey('footer');
    expect($mailable->viewData)->toHaveKey('primaryColor'); // from the pigeon theme config
});

it('initializes the subscription links for the subscriber', function () {
    $mailable = makeNewsletterMailable();

    expect($mailable->activateSubscription)->toBe(
        Subscriber::where('email', 'jane@example.com')->first()->activateSubscriptionLink()
    );
    expect($mailable->cancelSubscription)->toBe(
        Subscriber::where('email', 'jane@example.com')->first()->cancelSubscriptionLink()
    );
    expect($mailable->cancelSubscriptionOneClick)->toBe(
        Subscriber::where('email', 'jane@example.com')->first()->cancelSubscriptionOneClickLink()
    );
    expect($mailable->manageSubscription)->toBe(
        Subscriber::where('email', 'jane@example.com')->first()->manageSubscriptionLink()
    );

    // The one-click unsubscribe link is a POST endpoint, it must not carry the email address.
    expect($mailable->cancelSubscriptionOneClick)
        ->toContain('/api/pigeon/subscription/deactivate-one-click')
        ->not->toContain('jane%40example.com');
});
