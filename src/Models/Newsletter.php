<?php

namespace SchantlDev\Pigeon\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use SchantlDev\Pigeon\Database\Factories\NewsletterFactory;

#[Fillable([
    'subject',
    'newsletter_builder',
    'sendout_settings',
    'sent_at',
    'sendout_count',
    'batch_id',
    'created_at',
    'updated_at',
    'deleted_at']
)]
#[UseFactory(NewsletterFactory::class)]
class Newsletter extends Model
{
    use HasFactory, SoftDeletes;

    public function casts(): array
    {
        return [
            'newsletter_builder' => 'array',
            'sendout_settings' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function sends(): HasMany
    {
        return $this->hasMany(NewsletterSubscriberSend::class);
    }
}
