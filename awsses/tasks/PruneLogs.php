<?php

namespace IPS\awsses\tasks;

use DateMalformedIntervalStringException;
use IPS\awsses\Bounce\Log as BounceLog;
use IPS\awsses\Complaint\Log as ComplaintLog;
use IPS\awsses\Outgoing\Log as OutgoingLog;
use IPS\Settings;
use IPS\Task;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class PruneLogs extends Task
{
    /**
     * @throws DateMalformedIntervalStringException
     */
    public function execute(): mixed
    {
        if (Settings::i()->awsses_log_prune_settings) {
            OutgoingLog::pruneLogs(Settings::i()->awsses_log_prune_settings);
            BounceLog::pruneLogs(Settings::i()->awsses_log_prune_settings);
            ComplaintLog::pruneLogs(Settings::i()->awsses_log_prune_settings);
        }

        return null;
    }
}
