<?php

namespace SchantlDev\Pigeon\Http\Controllers;

use Exception;
use Illuminate\Support\Facades\Log;
use SchantlDev\Pigeon\Actions\ActivateSubscriber;
use SchantlDev\Pigeon\Actions\Unsubscribe;
use SchantlDev\Pigeon\Models\Subscriber;
use SchantlDev\Pigeon\Pigeon as Addon;
use Statamic\Exceptions\NotFoundHttpException;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;

class SubscriptionController
{
    public function activate()
    {
        try {
            // ignore if already active subscriber is activated again
            $subscriber = Subscriber::where('email', request('email'))->where('security_token', request('token'))->first();

            if (! $subscriber) {
                throw new NotFoundHttpException('Subscriber not found');
            }

            $successPageId = Addon::settings()->get('subscribe_success_page', null);
            $redirect = $successPageId ? Entry::find($successPageId)->url() : Site::default()->url();

            $activate = new ActivateSubscriber;
            $activate($subscriber);

            return redirect($redirect);
        } catch (Exception $e) {
            Log::error($e);

            return response($e->getMessage(), 428);
        }
    }

    public function manage()
    {
        try {
            $subscriber = Subscriber::findActive(request('email'))
                ->where('security_token', request('token'))
                ->first();

            if (! $subscriber) {
                throw new NotFoundHttpException('Subscriber not found');
            }

            $managePageId = Addon::settings()->get('manage_page', null);
            $redirect = $managePageId ? Entry::find($managePageId)->url() : Site::default()->url();

            return redirect()->to($redirect)->withInput([
                ...request()->only(['email', 'token']),
                'newsletter_lists' => $subscriber->lists->map->id,
            ]);
        } catch (Exception $e) {
            Log::error($e);

            return response($e->getMessage(), 428);
        }
    }

    public function cancel()
    {
        try {
            $subscriber = Subscriber::findActive(request('email'))->where('security_token', request('token'))->first();

            if (! $subscriber) {
                throw new NotFoundHttpException('Subscriber not found');
            }

            $unsubscribeSuccessPageId = Addon::settings()->get('unsubscribe_success_page', null);
            $redirect = $unsubscribeSuccessPageId ? Entry::find($unsubscribeSuccessPageId)->url() : Site::default()->url();

            $unsubscribe = new Unsubscribe;
            $unsubscribe($subscriber);

            return redirect($redirect);
        } catch (Exception $e) {
            Log::error($e);

            return response($e->getMessage(), 428);
        }
    }

    public function cancelOneClick()
    {
        try {
            // The one click unsub relies on the security_token (ULID) to unsubscribe. The email may not be in the URL
            $subscriber = Subscriber::where('security_token', request('token'))->first();

            if ($subscriber) {
                $unsubscribe = new Unsubscribe;
                $unsubscribe($subscriber);
            }
        } catch (Exception $e) {
            // ignore
        }

        return response('', 200);
    }
}
