<?php

namespace App\Http\Controllers;

use App\Models\EmailSuppression;
use Aws\Sns\Message;
use Aws\Sns\MessageValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Receives Amazon SES bounce and complaint notifications through Amazon SNS.
 * Every message's signature is checked before anything is trusted.
 */
class SesEventsController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = json_decode($request->getContent(), true);
        if (! is_array($data)) {
            return response('Bad request', 400);
        }
        try {
            $message = new Message($data);
            if (! (new MessageValidator())->isValid($message)) {
                return response('Invalid signature', 403);
            }
        } catch (\Throwable $e) {
            return response('Invalid message', 400);
        }

        $topic = (string) config('booksuite.ses_events_topic');
        if ($topic === '' || ! hash_equals($topic, (string) $message['TopicArn'])) {
            Log::warning('SES events: unexpected topic', ['topic' => $message['TopicArn']]);
            return response('Unknown topic', 403);
        }

        $type = $message['Type'];
        if ($type === 'SubscriptionConfirmation') {
            $url = (string) $message['SubscribeURL'];
            if (preg_match('#^https://sns\.[a-z0-9-]+\.amazonaws\.com/#', $url)) {
                Http::timeout(10)->get($url);
                Log::info('SES events: subscription confirmed');
            }
            return response('OK');
        }
        if ($type !== 'Notification') {
            return response('OK');
        }

        $n = json_decode((string) $message['Message'], true) ?: [];
        $kind = $n['notificationType'] ?? $n['eventType'] ?? '';
        if ($kind === 'Bounce' && ($n['bounce']['bounceType'] ?? '') === 'Permanent') {
            foreach ($n['bounce']['bouncedRecipients'] ?? [] as $r) {
                EmailSuppression::add($r['emailAddress'] ?? '', 'bounce', $r['diagnosticCode'] ?? ($n['bounce']['bounceSubType'] ?? null));
            }
        } elseif ($kind === 'Complaint') {
            foreach ($n['complaint']['complainedRecipients'] ?? [] as $r) {
                EmailSuppression::add($r['emailAddress'] ?? '', 'complaint', $n['complaint']['complaintFeedbackType'] ?? null);
            }
        }
        return response('OK');
    }
}
