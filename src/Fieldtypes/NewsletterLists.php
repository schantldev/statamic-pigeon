<?php

namespace SchantlDev\Pigeon\Fieldtypes;

use Override;
use SchantlDev\Pigeon\Models\NewsletterList;
use Statamic\Facades\Site;
use Statamic\Fieldtypes\Checkboxes;

class NewsletterLists extends Checkboxes
{
    protected $icon = 'fieldtype-list';

    protected $selectable = false;

    protected $selectableInForms = true;

    #[Override]
    protected function getOptions(): array
    {
        return NewsletterList::query()
            ->orderBy('name')
            ->get()
            ->map(fn (NewsletterList $list) => [
                'key' => $list->id,
                'value' => $list->name,
            ])
            ->all();
    }

    #[Override]
    protected function configFieldItems(): array
    {
        return [];
    }

    #[Override]
    public function extraRenderableFieldData(): array
    {
        return [
            'options' => collect($this->getOptions())
                ->filter(fn (array $option) => collect(NewsletterList::find($option['key'])->sites)->contains(Site::current()->handle()))
                ->mapWithKeys(fn (array $option) => [$option['key'] => [
                    ...NewsletterList::find($option['key'])->only(['name', 'description']),
                ]])
                ->all(),
        ];
    }
}
