<?php

use SchantlDev\Pigeon\Mail\NewsletterPreview;
use Statamic\Addons\FileSettings;
use Statamic\Contracts\Addons\SettingsRepository;
use Statamic\Facades\Addon;

/**
 * Bind an in-memory addon settings repository so the addon settings don't have to
 * be written to (and read back from) the file based settings repository.
 */
function fakeAddonSettings(array $values = []): void
{
    app()->instance(SettingsRepository::class, new class($values) extends \Statamic\Addons\SettingsRepository
    {
        public function __construct(private readonly array $values) {}

        public function find(string $addon): ?\Statamic\Contracts\Addons\Settings
        {
            $addon = Addon::get($addon);

            return $addon ? new FileSettings($addon, $this->values) : null;
        }

        public function save(\Statamic\Contracts\Addons\Settings $settings): bool
        {
            return true;
        }

        public function delete(\Statamic\Contracts\Addons\Settings $settings): bool
        {
            return true;
        }
    });
}

/**
 * The preview mailable stores its recipient in a private property, it is
 * only applied as a real recipient when the mailable gets built for delivery.
 */
function previewRecipient(NewsletterPreview $mailable): string
{
    return (new ReflectionProperty(NewsletterPreview::class, 'sendToEmail'))->getValue($mailable);
}
