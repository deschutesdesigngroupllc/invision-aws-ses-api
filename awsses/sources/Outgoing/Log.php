<?php

namespace IPS\awsses\Outgoing;

use IPS\DateTime;
use IPS\Db;
use IPS\Node\Model;

if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

/**
 * @property int $id
 * @property string $date
 * @property string $payload
 * @property string $message_id
 * @property string $exception
 * @property string $error_message
 */
class Log extends Model
{
    protected static array $multitons;

    public static ?string $databaseTable = 'awsses_mail_logs';

    public static string $databaseColumnId = 'id';

    public static ?string $databaseColumnOrder = 'date';

    public static string $nodeTitle = 'Outgoing Logs';

    public static bool $modalForms = false;

    protected static ?array $restrictions = [
        'app' => 'awsses',
        'module' => 'system',
        'prefix' => 'logs_',
    ];

    public static string $permissionLangPrefix = 'perm_log_';

    public static ?string $permApp = 'awsses';

    public static ?string $permType = 'log';

    public static array $permissionMap = [
        'view' => 'view',
    ];

    public static function log(array $payload = [], ?string $messageId = null, ?array $exception = null, ?string $errorMessage = null): static
    {
        data_forget($payload, 'Message.Body.Html');

        $log = new static;
        $log->date = time();
        $log->payload = optional($payload, fn (array $payload) => json_encode($payload)) ?? null;
        $log->message_id = $messageId;
        $log->exception = optional($exception, fn (array $exception) => json_encode($exception)) ?? null;
        $log->error_message = $errorMessage;
        $log->save();

        return $log;
    }

    public static function pruneLogs(string|int $days): void
    {
        Db::i()->delete(static::$databaseTable, [
            'date<?',
            DateTime::create()->sub(new \DateInterval('P'.$days.'D'))->getTimestamp(),
        ]);
    }
}
