<?php

use Illuminate\Support\Facades\Gate;
use SchantlDev\Pigeon\Models\NewsletterList;
use Statamic\Auth\User;
use Statamic\Testing\Concerns\FakesRoles;

uses(FakesRoles::class);

describe('view newsletter lists', function () {
    it('allows users with the permission', function () {
        $this->setTestRoles(['list-viewer' => ['view newsletter lists']]);

        $user = User::make()->id('1')->email('pigeon-viewer@example.com')->assignRole('list-viewer');

        expect(Gate::forUser($user)->allows('index', NewsletterList::class))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['list-manager' => ['create/edit newsletter list', 'delete newsletter list']]);

        $user = User::make()->id('2')->email('pigeon-manager@example.com')->assignRole('list-manager');

        expect(Gate::forUser($user)->allows('index', NewsletterList::class))->toBeFalse();
    });
});

describe('create/edit newsletter list', function () {
    it('allows users with the permission for create, store, edit and update', function () {
        $this->setTestRoles(['list-editor' => ['create/edit newsletter list']]);

        $user = User::make()->id('3')->email('pigeon-editor@example.com')->assignRole('list-editor');
        $gate = Gate::forUser($user);
        $list = new NewsletterList;

        expect($gate->allows('create', NewsletterList::class))->toBeTrue()
            ->and($gate->allows('store', NewsletterList::class))->toBeTrue()
            ->and($gate->allows('edit', $list))->toBeTrue()
            ->and($gate->allows('update', $list))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['list-manager' => ['view newsletter lists', 'delete newsletter list']]);

        $user = User::make()->id('4')->email('pigeon-manager@example.com')->assignRole('list-manager');
        $gate = Gate::forUser($user);
        $list = new NewsletterList;

        expect($gate->allows('create', NewsletterList::class))->toBeFalse()
            ->and($gate->allows('store', NewsletterList::class))->toBeFalse()
            ->and($gate->allows('edit', $list))->toBeFalse()
            ->and($gate->allows('update', $list))->toBeFalse();
    });
});

describe('delete newsletter list', function () {
    it('allows users with the permission', function () {
        $this->setTestRoles(['list-deleter' => ['delete newsletter list']]);

        $user = User::make()->id('5')->email('pigeon-deleter@example.com')->assignRole('list-deleter');

        expect(Gate::forUser($user)->allows('delete', new NewsletterList))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['list-manager' => ['view newsletter lists', 'create/edit newsletter list']]);

        $user = User::make()->id('6')->email('pigeon-manager@example.com')->assignRole('list-manager');

        expect(Gate::forUser($user)->allows('delete', new NewsletterList))->toBeFalse();
    });
});

it('allows super users everything', function () {
    $user = User::make()->id('7')->email('pigeon-super@example.com')->makeSuper();
    $list = new NewsletterList;

    // The super user has no explicit permissions, so this proves the isSuper() branch.
    expect($user->hasPermission('view newsletter lists'))->toBeFalse()
        ->and($user->hasPermission('create/edit newsletter list'))->toBeFalse()
        ->and($user->hasPermission('delete newsletter list'))->toBeFalse();

    $gate = Gate::forUser($user);

    expect($gate->allows('index', NewsletterList::class))->toBeTrue()
        ->and($gate->allows('create', NewsletterList::class))->toBeTrue()
        ->and($gate->allows('store', NewsletterList::class))->toBeTrue()
        ->and($gate->allows('edit', $list))->toBeTrue()
        ->and($gate->allows('update', $list))->toBeTrue()
        ->and($gate->allows('delete', $list))->toBeTrue();
});
