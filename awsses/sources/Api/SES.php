<?php

namespace IPS\awsses\Api;

use Aws\Exception\AwsException;
use Aws\Sns\Message;
use Aws\Sns\MessageValidator;
use Exception;
use IPS\awsses\Manager\SES as SESManager;
use IPS\awsses\Manager\SNS;
use IPS\Log;

if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class SES
{
    public static function handleIncomingRequest(string $type = 'bounce'): void
    {
        $api = new SES;

        $message = Message::fromRawPostData();

        if (data_get($message, 'Type') === 'SubscriptionConfirmation') {
            $api->confirmSubscription($message);
        } else {
            $api->processRequest($message, $type);
        }
    }

    protected function processRequest(Message $message, string $endpoint = 'bounce'): void
    {
        try {
            $valid = true;

            if (! defined('IN_DEV')) {
                $validator = new MessageValidator;
                $validator->validate($message);
                $valid = $validator->isValid($message);
            }

            if (! $valid) {
                return;
            }

            if (data_get($message, 'Type') !== 'Notification') {
                return;
            }

            $notification = \is_array($message['Message']) ? $message['Message'] : json_decode($message['Message'], true, 512, JSON_THROW_ON_ERROR);
            $type = data_get($notification, 'notificationType');

            if ($type === 'Bounce' && $endpoint === 'bounce') {
                $this->parseBouncedEmails($notification);
            }

            if ($type === 'Complaint' && $endpoint === 'complaint') {
                $this->parseComplaintEmails($notification);
            }
        } catch (Exception $exception) {
            Log::log($exception, 'awsses_process_api');
        }
    }

    protected function parseBouncedEmails(Message|array $message): void
    {
        $recipients = [];
        foreach (data_get($message, 'bounce.bouncedRecipients') ?? [] as $recipient) {
            $recipients[] = data_get($recipient, 'emailAddress');
        }

        switch (data_get($message, 'bounce.bounceType')) {
            case 'Transient':
                $manager = new SESManager;
                $manager->processSoftBouncedEmailAddresses($recipients);
                break;

            case 'Permanent':
                $manager = new SESManager;
                $manager->processHardBouncedEmailAddresses($recipients);
                break;

            default:
                break;
        }
    }

    protected function parseComplaintEmails(Message|array $message): void
    {
        $recipients = [];
        foreach (data_get($message, 'complaint.complainedRecipients') ?? [] as $recipient) {
            $recipients[] = data_get($recipient, 'emailAddress');
        }

        $manager = new SESManager;
        $manager->processComplaintEmailAddresses($recipients);
    }

    protected function confirmSubscription(Message|array $message): static
    {
        try {
            $manager = new SNS;

            $manager->client->confirmSubscription([
                'Token' => data_get($message, 'Token'),
                'TopicArn' => data_get($message, 'TopicArn'),
            ]);
        } catch (AwsException $exception) {
            Log::log($exception, 'awsses_confirm_subscription');
        }

        return $this;
    }

    public function getOutput(): ?string
    {
        return null;
    }
}
