<?php

namespace SchantlDev\Pigeon\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsletterResource extends JsonResource
{
    protected array $columns;

    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'newsletter_builder' => $this->newsletter_builder,
            'sent_at' => $this->sent_at,
            'sendout_count' => $this->sendout_count,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'edit_url' => cp_route('newsletters.edit', $this->id),
        ];
    }
}
