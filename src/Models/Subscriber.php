<?php

namespace SchantlDev\Pigeon\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use SchantlDev\Pigeon\Database\Factories\SubscriberFactory;

#[Fillable(['email', 'security_token', 'site_handle', 'tester', 'active', 'merge'])]
#[UseFactory(SubscriberFactory::class)]
class Subscriber extends Model
{
    use HasFactory, SoftDeletes;

    #[Override]
    protected function casts(): array
    {
        return [
            'active' => 'bool',
            'tester' => 'bool',
        ];
    }

    public function lists(): BelongsToMany
    {
        return $this->belongsToMany(NewsletterList::class);
    }

    #[Scope]
    protected function findActive(Builder $query, string $email): void
    {
        $query->where('active', true)->where('email', $email);
    }

    #[Scope]
    protected function whereActive(Builder $query): void
    {
        $query->where('active', true);
    }

    #[Scope]
    protected function whereInactive(Builder $query): void
    {
        $query->where('active', false);
    }

    public function activateSubscriptionLink()
    {
        return route('pigeon.subscription.activate', [
            'email' => $this->email,
            'token' => $this->security_token,
        ]);
    }

    public function cancelSubscriptionLink()
    {
        return route('pigeon.subscription.cancel', [
            'email' => $this->email,
            'token' => $this->security_token,
        ]);
    }

    public function cancelSubscriptionOneClickLink()
    {
        return route('pigeon.subscription.cancel-one-click', [
            'token' => $this->security_token,
        ]);
    }

    public function manageSubscriptionLink()
    {
        return route('pigeon.subscription.manage', [
            'email' => $this->email,
            'token' => $this->security_token,
        ]);
    }
}
