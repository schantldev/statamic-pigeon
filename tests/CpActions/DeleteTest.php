<?php

use Illuminate\Foundation\Auth\User as BaseUser;
use SchantlDev\Pigeon\CpActions\Delete;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;

it('is visible to newsletters', function () {
    expect((new Delete())->visibleTo(Newsletter::make()))->toBeTrue();
});

it('is visible to subscribers', function () {
    expect((new Delete())->visibleTo(Subscriber::make()))->toBeTrue();
});

it('is visible to newsletter lists', function () {
    expect((new Delete())->visibleTo(NewsletterList::make()))->toBeTrue();
});

it('is not visible to other models', function () {
    expect((new Delete())->visibleTo(new BaseUser))->toBeFalse();
});
