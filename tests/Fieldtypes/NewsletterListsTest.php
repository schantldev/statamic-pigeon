<?php

use ReflectionMethod;
use SchantlDev\Pigeon\Fieldtypes\NewsletterLists;
use SchantlDev\Pigeon\Models\NewsletterList;

it('maps newsletter lists to checkbox options ordered by name', function () {
    // Created out of alphabetical order on purpose to verify the ordering.
    $zeta = NewsletterList::create(['list_id' => 'zeta', 'name' => 'Zeta']);
    $alpha = NewsletterList::create(['list_id' => 'alpha', 'name' => 'Alpha']);
    $middle = NewsletterList::create(['list_id' => 'middle', 'name' => 'Middle']);

    $fieldtype = new NewsletterLists();

    expect($fieldtype->preload())->toBe([
        'options' => [
            ['key' => $alpha->id, 'value' => 'Alpha'],
            ['key' => $middle->id, 'value' => 'Middle'],
            ['key' => $zeta->id, 'value' => 'Zeta'],
        ],
    ]);
});

it('is not selectable in the blueprint builder', function () {
    $fieldtype = new NewsletterLists();

    expect($fieldtype->selectable())->toBeFalse();
});

it('filters the renderable options to the current site', function () {
    $defaultSiteList = NewsletterList::create([
        'list_id' => 'default-site-list',
        'name' => 'Default Site List',
        'description' => 'Available on the default site',
        'sites' => ['default'],
    ]);

    $otherSiteList = NewsletterList::create([
        'list_id' => 'other-site-list',
        'name' => 'Other Site List',
        'description' => 'Available on another site',
        'sites' => ['en'],
    ]);

    $fieldtype = new NewsletterLists();

    expect($fieldtype->extraRenderableFieldData())->toBe([
        'options' => [
            $defaultSiteList->id => [
                'name' => 'Default Site List',
                'description' => 'Available on the default site',
            ],
        ],
    ]);
});
