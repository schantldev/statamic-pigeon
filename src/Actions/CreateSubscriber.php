<?php

namespace SchantlDev\Pigeon\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use SchantlDev\Pigeon\Exceptions\SubscriberAlreadyExists;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Pigeon;
use Statamic\Facades\Site;

class CreateSubscriber
{
    public function __invoke(array $data, ?array $newsletterLists, bool $manualCreation = false): ?Subscriber
    {
        try {
            $doubleOptInEnabled = (bool) Pigeon::settings()->get('double_opt_in', false);
            $data['email'] = str($data['email'])->trim()->toString();

            /*
             * Check if the email already exists in the database and whether the user has unsubscribed from the
             * newsletter. If so, send a new double-opt-in mail for reactivation or reactivate the email directly.
            */
            $subscriber = Subscriber::where('email', $data['email'])->first();

            if (! $manualCreation && $subscriber) {
                if ($subscriber->active === false) {
                    if ($doubleOptInEnabled) {
                        $sendDoubleOptIn = new SendDoubleOptIn;
                        $sendDoubleOptIn($subscriber);
                    } else {
                        $subscriber->active = true;
                        $subscriber->save();
                    }

                    if ($newsletterLists) {
                        $subscriber->lists()->sync($newsletterLists);
                    }
                }

                return $subscriber;
            }

            if ($manualCreation && $subscriber) {
                throw new SubscriberAlreadyExists;
            }

            if (! isset($data['site_handle'])) {
                $data['site_handle'] = Site::current()->handle();
            }

            $activeValue = match ($manualCreation) {
                true => $data['active'], // when creating manually, pick whatever value is there from the publish form
                false => ! $doubleOptInEnabled, // follow the double opt-in setting
            };

            if (! $manualCreation && $subscriber) {
                $subscriber->active = $activeValue;
                $subscriber->deleted_at = null;
            }

            if (! $subscriber) {
                $subscriber = Subscriber::create(array_merge($data, [
                    'security_token' => Str::ulid()->toString(),
                    'active' => $activeValue,
                ]));
            }

            if ($newsletterLists) {
                $subscriber->lists()->sync($newsletterLists);
            }

            if (! $manualCreation && $doubleOptInEnabled) {
                $sendDoubleOptIn = new SendDoubleOptIn;
                $sendDoubleOptIn($subscriber->refresh());
            }

            return $subscriber;
        } catch (QueryException $e) {
            $errorCode = $e->errorInfo[0];
            if ($errorCode == 23000) {
                throw new SubscriberAlreadyExists;
            }
        }

        return null;
    }
}
