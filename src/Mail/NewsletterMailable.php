<?php

namespace SchantlDev\Pigeon\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use SchantlDev\Pigeon\Blueprints\SettingsBlueprint;
use SchantlDev\Pigeon\Models\Newsletter as NewsletterModel;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Pigeon;
use Statamic\Contracts\Addons\Settings;
use Statamic\Facades\Fieldset;
use Statamic\Facades\GlobalSet;
use Statamic\Fields\Value;
use Statamic\Support\Arr;

abstract class NewsletterMailable extends Mailable
{
    use Queueable, SerializesModels;

    protected Settings $settings;

    public $viewData = [];

    public $subject;

    public ?string $fromName;

    public ?string $fromEmail;

    public ?string $listId;

    public ?string $listName;

    public string $newsletterType = 'newsletter';

    public Value $newsletterBuilder;

    public ?string $activateSubscription = null;

    public ?string $cancelSubscription = null;

    public ?string $cancelSubscriptionOneClick = null;

    public ?string $manageSubscription = null;

    public array $trackingParameters = [];

    public function __construct()
    {
        $this->settings = Pigeon::settings();

        $this->fromName = Arr::get($this->settings->raw(), 'send_from_name', config('mail.from.name'));
        $this->fromEmail = Arr::get($this->settings->raw(), 'send_from_email', config('mail.from.address'));
        $this->from($this->fromEmail, $this->fromName);

        $this->listId = Arr::get($this->settings->raw(), 'default_list_id') ?? 'newsletter';
        $this->listName = Arr::get($this->settings->raw(), 'default_list_name');

        $settingsBlueprint = SettingsBlueprint::make();
        $settingsValues = $settingsBlueprint->fields()->addValues($this->settings->raw())->augment()->values();
        $layout = $settingsValues->get('layout')->value();

        $globals = GlobalSet::all()->mapWithKeys(fn ($global) => [$global->handle() => $global->inDefaultSite()])->filter();

        $this->viewData = [
            ...config('pigeon.theme', []),
            ...$layout->toArray(),
            ...$globals->all(),
        ];
    }

    protected function fillNewsletterData(array $content): void
    {
        $fieldsetValues = Fieldset::find('pigeon::newsletter_builder')->fields()->addValues(['newsletter_builder' => $content])->augment()->values();
        $this->newsletterBuilder = $fieldsetValues->get('newsletter_builder');
    }

    protected function initSubscriptionLinks(Subscriber $subscriber): void
    {
        $this->activateSubscription = $subscriber->activateSubscriptionLink();
        $this->cancelSubscription = $subscriber->cancelSubscriptionLink();
        $this->cancelSubscriptionOneClick = $subscriber->cancelSubscriptionOneClickLink();
        $this->manageSubscription = $subscriber->manageSubscriptionLink();
    }

    protected function initTracking(NewsletterModel $newsletter): void
    {
        $sendoutSettings = $newsletter->sendout_settings;

        if (isset($sendoutSettings['use_tracking_links']) && $sendoutSettings['use_tracking_links']) {
            $this->trackingParameters = collect([
                'utm_medium' => 'email',
                'utm_source' => $sendoutSettings['utm_source'] ?? null,
                'utm_campaign' => $sendoutSettings['utm_campaign'] ?? null,
            ])->filter()->toArray();
        }
    }
}
