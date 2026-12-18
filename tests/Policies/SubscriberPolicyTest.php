<?php

use Illuminate\Support\Facades\Gate;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Policies\SubscriberPolicy;
use Statamic\Auth\User;
use Statamic\Testing\Concerns\FakesRoles;

uses(FakesRoles::class);

describe('view subscribers', function () {
    it('allows users with the permission', function () {
        $this->setTestRoles(['subscriber-viewer' => ['view subscribers']]);

        $user = User::make()->id('1')->email('pigeon-viewer@example.com')->assignRole('subscriber-viewer');

        expect(Gate::forUser($user)->allows('index', Subscriber::class))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['subscriber-manager' => ['create subscriber', 'edit subscriber', 'delete subscriber']]);

        $user = User::make()->id('2')->email('pigeon-manager@example.com')->assignRole('subscriber-manager');

        expect(Gate::forUser($user)->allows('index', Subscriber::class))->toBeFalse();
    });
});

describe('create subscriber', function () {
    it('allows users with the permission for create and store', function () {
        $this->setTestRoles(['subscriber-creator' => ['create subscriber']]);

        $user = User::make()->id('3')->email('pigeon-creator@example.com')->assignRole('subscriber-creator');
        $gate = Gate::forUser($user);

        expect($gate->allows('create', Subscriber::class))->toBeTrue()
            ->and($gate->allows('store', Subscriber::class))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['subscriber-viewer' => ['view subscribers', 'edit subscriber']]);

        $user = User::make()->id('4')->email('pigeon-viewer@example.com')->assignRole('subscriber-viewer');
        $gate = Gate::forUser($user);

        expect($gate->allows('create', Subscriber::class))->toBeFalse()
            ->and($gate->allows('store', Subscriber::class))->toBeFalse();
    });
});

describe('edit subscriber', function () {
    it('allows users with the permission for edit and update', function () {
        $this->setTestRoles(['subscriber-editor' => ['edit subscriber']]);

        $user = User::make()->id('5')->email('pigeon-editor@example.com')->assignRole('subscriber-editor');
        $gate = Gate::forUser($user);
        $subscriber = new Subscriber;

        expect($gate->allows('edit', $subscriber))->toBeTrue()
            ->and($gate->allows('update', $subscriber))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['subscriber-viewer' => ['view subscribers', 'create subscriber']]);

        $user = User::make()->id('6')->email('pigeon-viewer@example.com')->assignRole('subscriber-viewer');
        $gate = Gate::forUser($user);
        $subscriber = new Subscriber;

        expect($gate->allows('edit', $subscriber))->toBeFalse()
            ->and($gate->allows('update', $subscriber))->toBeFalse();
    });
});

describe('delete subscriber', function () {
    it('allows users with the permission', function () {
        $this->setTestRoles(['subscriber-deleter' => ['delete subscriber']]);

        $user = User::make()->id('7')->email('pigeon-deleter@example.com')->assignRole('subscriber-deleter');

        expect(Gate::forUser($user)->allows('delete', new Subscriber))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['subscriber-manager' => ['view subscribers', 'create subscriber', 'edit subscriber']]);

        $user = User::make()->id('8')->email('pigeon-manager@example.com')->assignRole('subscriber-manager');

        expect(Gate::forUser($user)->allows('delete', new Subscriber))->toBeFalse();
    });
});

it('allows super users everything', function () {
    $user = User::make()->id('9')->email('pigeon-super@example.com')->makeSuper();
    $subscriber = new Subscriber;

    // The super user has no explicit permissions, so this proves the isSuper() branch.
    expect($user->hasPermission('view subscribers'))->toBeFalse()
        ->and($user->hasPermission('create subscriber'))->toBeFalse()
        ->and($user->hasPermission('edit subscriber'))->toBeFalse()
        ->and($user->hasPermission('delete subscriber'))->toBeFalse();

    $policy = new SubscriberPolicy;

    expect($policy->index($user))->toBeTrue()
        ->and($policy->create($user))->toBeTrue()
        ->and($policy->store($user))->toBeTrue()
        ->and($policy->edit($user, $subscriber))->toBeTrue()
        ->and($policy->update($user, $subscriber))->toBeTrue()
        ->and($policy->delete($user, $subscriber))->toBeTrue();
});
