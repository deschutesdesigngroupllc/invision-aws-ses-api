<?php

namespace IPS\awsses\Outgoing;

use Aws\Exception\AwsException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use IPS\awsses\Manager\SES as Manager;
use IPS\awsses\Outgoing\Log as OutgoingLog;
use IPS\Email;
use IPS\Log;
use IPS\Settings;

if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class SES extends Email
{
    /**
     * @throws ConnectionException
     */
    public static function isUsable(string $type): bool
    {
        $manager = new Manager;

        return $manager->active();
    }

    /**
     * @throws ConnectionException
     */
    public function _send($to, $cc = [], $bcc = [], $fromEmail = null, $fromName = null, $additionalHeaders = []): void
    {
        $manager = new Manager;

        if (! $manager->active()) {
            return;
        }

        $payload = $this->composeEmailPayload($to, $cc, $bcc, $fromEmail, $fromName, $additionalHeaders, $manager->configSet);

        try {
            $result = $manager->client->sendEmail($payload);

            OutgoingLog::log($payload, $result['MessageId']);
        } catch (AwsException $exception) {
            OutgoingLog::log($payload, null, preg_replace("/\n/", '<br>', $exception->getTraceAsString()), $exception->getAwsErrorMessage());

            Log::log($exception, 'awsses');
        }
    }

    private function composeEmailPayload($to, $cc = [], $bcc = [], $fromEmail = null, $fromName = null, $additionalHeaders = [], $configSet = null): array
    {
        $manager = new Manager;

        $fromName = $fromName ?? Settings::i()->board_name;
        $fromEmail = $manager->getSendingEmailAddress($fromEmail) ?? Settings::i()->email_out;

        $payload = [
            'ReplyToAddresses' => [$fromEmail],
            'Source' => static::encodeHeader($fromName, $fromEmail),
            'Message' => [
                'Body' => [
                    'Html' => [
                        'Charset' => 'UTF-8',
                        'Data' => $this->compileContent('html', static::_getMemberFromRecipients($to)),
                    ],
                    'Text' => [
                        'Charset' => 'UTF-8',
                        'Data' => $this->compileContent('plaintext', static::_getMemberFromRecipients($to)),
                    ],
                ],
                'Subject' => [
                    'Charset' => 'UTF-8',
                    'Data' => $this->compileSubject(static::_getMemberFromRecipients($to)),
                ],
            ],
        ];

        data_set($payload, 'Destination.ToAddresses', collect(explode(',', static::_parseRecipients($to, true)))
            ->transform(fn ($to) => Str::squish($to))
            ->unique()
            ->toArray());

        if (filled($cc)) {
            data_set($payload, 'Destination.CcAddresses', collect(explode(',', static::_parseRecipients($cc, true)))
                ->transform(fn ($cc) => Str::squish($cc))
                ->unique()
                ->toArray()
            );
        }

        if (filled($bcc)) {
            data_set($payload, 'Destination.BccAddresses', collect(explode(',', static::_parseRecipients($bcc, true)))
                ->transform(fn ($bcc) => Str::squish($bcc))
                ->unique()
                ->toArray()
            );
        }

        if (filled($configSet)) {
            data_set($payload, 'ConfigurationSet', $configSet);
        }

        return $payload;
    }
}
