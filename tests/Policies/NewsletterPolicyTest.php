<?php

use Illuminate\Support\Facades\Gate;
use SchantlDev\Pigeon\Models\Newsletter;
use Statamic\Auth\User;
use Statamic\Testing\Concerns\FakesRoles;

uses(FakesRoles::class);

describe('view newsletters', function () {
    it('allows users with the permission', function () {
        $this->setTestRoles(['newsletter-viewer' => ['view newsletters']]);

        $user = User::make()->id('1')->email('pigeon-viewer@example.com')->assignRole('newsletter-viewer');

        expect(Gate::forUser($user)->allows('index', Newsletter::class))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['newsletter-manager' => ['create/edit newsletter', 'delete newsletter']]);

        $user = User::make()->id('2')->email('pigeon-manager@example.com')->assignRole('newsletter-manager');

        expect(Gate::forUser($user)->allows('index', Newsletter::class))->toBeFalse();
    });
});

describe('create/edit newsletter', function () {
    it('allows users with the permission for create, store, edit, update and duplicate', function () {
        $this->setTestRoles(['newsletter-editor' => ['create/edit newsletter']]);

        $user = User::make()->id('3')->email('pigeon-editor@example.com')->assignRole('newsletter-editor');
        $gate = Gate::forUser($user);
        $newsletter = new Newsletter;

        expect($gate->allows('create', Newsletter::class))->toBeTrue()
            ->and($gate->allows('store', Newsletter::class))->toBeTrue()
            ->and($gate->allows('edit', $newsletter))->toBeTrue()
            ->and($gate->allows('update', $newsletter))->toBeTrue()
            ->and($gate->allows('duplicate', $newsletter))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['newsletter-manager' => ['view newsletters', 'delete newsletter']]);

        $user = User::make()->id('4')->email('pigeon-manager@example.com')->assignRole('newsletter-manager');
        $gate = Gate::forUser($user);
        $newsletter = new Newsletter;

        expect($gate->allows('create', Newsletter::class))->toBeFalse()
            ->and($gate->allows('store', Newsletter::class))->toBeFalse()
            ->and($gate->allows('edit', $newsletter))->toBeFalse()
            ->and($gate->allows('update', $newsletter))->toBeFalse()
            ->and($gate->allows('duplicate', $newsletter))->toBeFalse();
    });
});

describe('delete newsletter', function () {
    it('allows users with the permission', function () {
        $this->setTestRoles(['newsletter-deleter' => ['delete newsletter']]);

        $user = User::make()->id('5')->email('pigeon-deleter@example.com')->assignRole('newsletter-deleter');

        expect(Gate::forUser($user)->allows('delete', new Newsletter))->toBeTrue();
    });

    it('denies users without the permission', function () {
        $this->setTestRoles(['newsletter-manager' => ['view newsletters', 'create/edit newsletter']]);

        $user = User::make()->id('6')->email('pigeon-manager@example.com')->assignRole('newsletter-manager');

        expect(Gate::forUser($user)->allows('delete', new Newsletter))->toBeFalse();
    });
});

it('allows super users everything', function () {
    $user = User::make()->id('7')->email('pigeon-super@example.com')->makeSuper();
    $newsletter = new Newsletter;

    // The super user has no explicit permissions, so this proves the isSuper() branch.
    expect($user->hasPermission('view newsletters'))->toBeFalse()
        ->and($user->hasPermission('create/edit newsletter'))->toBeFalse()
        ->and($user->hasPermission('delete newsletter'))->toBeFalse();

    $gate = Gate::forUser($user);

    expect($gate->allows('index', Newsletter::class))->toBeTrue()
        ->and($gate->allows('create', Newsletter::class))->toBeTrue()
        ->and($gate->allows('store', Newsletter::class))->toBeTrue()
        ->and($gate->allows('edit', $newsletter))->toBeTrue()
        ->and($gate->allows('update', $newsletter))->toBeTrue()
        ->and($gate->allows('duplicate', $newsletter))->toBeTrue()
        ->and($gate->allows('delete', $newsletter))->toBeTrue();
});
