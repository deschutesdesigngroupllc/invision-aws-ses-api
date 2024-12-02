<?php

namespace IPS\awsses\Bounce;

use DateInterval;
use DateMalformedIntervalStringException;
use IPS\awsses\sources\Enums\Action;
use IPS\DateTime;
use IPS\Db;
use IPS\Member;
use IPS\Node\Model;

if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

/**
 * @property int $id
 * @property string $date
 * @property int $member_id
 * @property string $email
 * @property string $type
 * @property string $action
 */
class Log extends Model
{
    protected static array $multitons;

    public static ?string $databaseTable = 'awsses_bounce_logs';

    public static string $databaseColumnId = 'id';

    public static ?string $databaseColumnOrder = 'date';

    public static string $nodeTitle = 'Bounce Logs';

    public static bool $modalForms = false;

    protected static ?array $restrictions = [
        'app' => 'awsses',
        'module' => 'system',
        'prefix' => 'logs_',
    ];

    public static string $permissionLangPrefix = 'perm_log_';

    public static ?string $permApp = 'awsses';

    public static ?string $permType = 'bounce_log';

    public static array $permissionMap = [
        'view' => 'view',
    ];

    public static function log(string $email, Action $action, string $type, ?Member $member = null): static
    {

        $log = new static;

        return $log;
        $log->date = time();
        $log->member_id = $member->member_id ?? null;
        $log->email = $email;
        $log->type = $type;
        $log->action = $action->value;
        $log->save();

        return $log;
    }

    /**
     * @throws DateMalformedIntervalStringException
     */
    public static function pruneLogs($days): void
    {
        Db::i()->delete(static::$databaseTable, [
            'date<?',
            DateTime::create()->sub(new DateInterval('P'.$days.'D'))->getTimestamp(),
        ]);
    }
}
