<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SchantlDev\Pigeon\Actions\CreateSubscriber;
use SchantlDev\Pigeon\Exceptions\SubscriberAlreadyExists;
use SchantlDev\Pigeon\Mail\DoubleOptIn;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Pigeon;
use Statamic\Facades\Site;

function setDoubleOptIn(bool $enabled): void
{
    Pigeon::settings()->set('double_opt_in', $enabled)->save();
}

// The addon settings are persisted to a yaml file in the test app's resource path,
// so remove it after every test to keep the suite independent.
afterEach(function () {
    File::delete(resource_path('addons/pigeon.yaml'));
});

describe('creating a new subscriber', function () {
    it('trims the email address', function () {
        $subscriber = (new CreateSubscriber)(['email' => '  jane.doe@example.com  '], null);

        expect($subscriber->refresh()->email)->toBe('jane.doe@example.com');
        expect(Subscriber::where('email', 'jane.doe@example.com')->exists())->toBeTrue();
        expect(Subscriber::where('email', '  jane.doe@example.com  ')->doesntExist())->toBeTrue();
    });

    it('generates a security token (ULID)', function () {
        $subscriber = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        expect($subscriber->security_token)->toBeString()->toHaveLength(26);
        expect(Str::isUlid($subscriber->security_token))->toBeTrue();
    });

    it('defaults the site handle to the current site', function () {
        $subscriber = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        expect($subscriber->refresh()->site_handle)->toBe(Site::current()->handle());
    });

    it('activates the subscriber directly when double opt-in is disabled', function () {
        setDoubleOptIn(false);

        $subscriber = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        expect($subscriber->refresh()->active)->toBeTrue();
    });

    it('leaves the subscriber inactive and sends the double opt-in mail when double opt-in is enabled', function () {
        setDoubleOptIn(true);
        Mail::fake();

        $subscriber = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        expect($subscriber->refresh()->active)->toBeFalse();

        Mail::assertSent(DoubleOptIn::class, fn (DoubleOptIn $mail) => $mail->build()->hasTo('jane@example.com'));
    });

    it('uses the provided active value when created manually', function () {
        $subscriber = (new CreateSubscriber)(['email' => 'jane@example.com', 'active' => false], null, true);

        expect($subscriber->refresh()->active)->toBeFalse();
    });

    it('does not send the double opt-in mail for manual creation', function () {
        setDoubleOptIn(true);
        Mail::fake();

        (new CreateSubscriber)(['email' => 'jane@example.com', 'active' => true], null, true);

        Mail::assertNothingSent();
    });

    it('syncs the given newsletter lists', function () {
        $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A']);
        $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B']);

        $subscriber = (new CreateSubscriber)(['email' => 'jane@example.com'], [$listA->id, $listB->id]);

        expect($subscriber->lists()->pluck('newsletter_lists.id')->all())->toBe([$listA->id, $listB->id]);
    });
});

describe('when the email already exists', function () {
    it('throws a SubscriberAlreadyExists exception when trying to manually create an already existing subscriber', function () {
        $existing = Subscriber::create(['email' => 'jane@example.com', 'security_token' => Str::ulid()->toString(), 'active' => true]);

        $result = (new CreateSubscriber)(['email' => 'jane@example.com'], null, manualCreation: true);

        expect(Subscriber::count())->toBe(1);
    })->throws(SubscriberAlreadyExists::class);

    it('reactivates an inactive subscriber when double opt-in is disabled', function () {
        setDoubleOptIn(false);

        $existing = Subscriber::create(['email' => 'jane@example.com', 'security_token' => Str::ulid()->toString(), 'active' => false]);

        $result = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        expect($result?->id)->toBe($existing->id);
        expect($existing->refresh()->active)->toBeTrue();
    });

    it('re-sends the double opt-in mail for an inactive subscriber when double opt-in is enabled', function () {
        setDoubleOptIn(true);
        Mail::fake();

        $existing = Subscriber::create(['email' => 'jane@example.com', 'security_token' => Str::ulid()->toString(), 'active' => false]);

        $result = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        Mail::assertSent(DoubleOptIn::class, fn (DoubleOptIn $mail) => $mail->build()->hasTo('jane@example.com'));
        expect($result?->id)->toBe($existing->id);
        expect($existing->refresh()->active)->toBeFalse();
    });

    it('does not reactivate an active subscriber or send any mail', function () {
        Mail::fake();

        $existing = Subscriber::create(['email' => 'jane@example.com', 'security_token' => Str::ulid()->toString(), 'active' => true]);

        $result = (new CreateSubscriber)(['email' => 'jane@example.com'], null);

        expect(Subscriber::count())->toBe(1);
        Mail::assertNothingSent();
        expect($existing->refresh()->active)->toBeTrue();
    });
});

describe('database errors', function () {
    it('throws SubscriberAlreadyExists on a duplicate key error (1062)', function () {
        $previous = new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'jane@example.com' for key 'subscribers.email'", 23000);
        $previous->errorInfo = ['23000', 1062, "Duplicate entry 'jane@example.com' for key 'subscribers.email'"];

        $queryException = new QueryException(
            'testing',
            'insert into "subscribers" ("email") values (?)',
            ['jane@example.com'],
            $previous,
        );

        Subscriber::creating(fn () => throw $queryException);

        expect(fn () => (new CreateSubscriber)(['email' => 'jane@example.com'], null))
            ->toThrow(SubscriberAlreadyExists::class);
    });

    it('returns null for any other query exception', function () {
        // mock a QueryException with a different error code (1064 = MySQL syntax error)
        $previous = new PDOException('SQLSTATE[42000]: Syntax error or access violation', 42000);
        $previous->errorInfo = ['42000', 1064, 'You have an error in your SQL syntax'];

        $queryException = new QueryException(
            'testing',
            'insert into "subscribers" ("email") values (?)',
            ['jane@example.com'],
            $previous,
        );

        Subscriber::creating(fn () => throw $queryException);

        expect((new CreateSubscriber)(['email' => 'jane@example.com'], null))->toBeNull();
    });
});
