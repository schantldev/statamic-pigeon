<?php

namespace SchantlDev\Pigeon\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use SchantlDev\Pigeon\Database\Factories\NewsletterListFactory;

#[Fillable(['list_id', 'name', 'description', 'sites', 'enforce_subscribe'])]
#[UseFactory(NewsletterListFactory::class)]
class NewsletterList extends Model
{
    use HasFactory, SoftDeletes;

    public function casts(): array
    {
        return [
            'description' => 'array',
            'sites' => 'array',
        ];
    }

    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(Subscriber::class);
    }
}
