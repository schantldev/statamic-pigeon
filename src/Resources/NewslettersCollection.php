<?php

namespace SchantlDev\Pigeon\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;
use SchantlDev\Pigeon\Blueprints\NewsletterBlueprint;
use Statamic\Http\Resources\CP\Concerns\HasRequestedColumns;

class NewslettersCollection extends ResourceCollection
{
    use HasRequestedColumns;

    public $collects = NewsletterResource::class;

    protected string $columnPreferenceKey;

    protected $columns = [];

    public function columnPreferenceKey(string $key)
    {
        $this->columnPreferenceKey = $key;

        return $this;
    }

    private function setColumns()
    {
        $blueprint = NewsletterBlueprint::make();
        $columns = $blueprint->columns();

        if ($key = $this->columnPreferenceKey) {
            $columns->setPreferred($key);
        }

        $this->columns = $columns->rejectUnlisted()->values();
    }

    public function with($request)
    {
        $this->setColumns();

        return ['meta' => ['columns' => $this->visibleColumns()]];
    }
}
