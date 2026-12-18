<?php

namespace SchantlDev\Pigeon\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SchantlDev\Pigeon\Database\Factories\NewsletterSubscriberSendFactory;

#[Fillable(['newsletter_id', 'subscriber_id', 'status', 'batch_id', 'claimed_at', 'sent_at'])]
#[UseFactory(NewsletterSubscriberSendFactory::class)]
class NewsletterSubscriberSend extends Model
{
    use HasFactory;

    public const STATUS_CLAIMED = 'claimed';

    public const STATUS_SENT = 'sent';

    /**
     * The table only tracks claim and send timestamps, no Eloquent timestamps.
     */
    public $timestamps = false;

    public function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }
}
