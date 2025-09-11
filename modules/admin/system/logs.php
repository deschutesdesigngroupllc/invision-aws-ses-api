<?php

namespace IPS\awsses\modules\admin\system;

use ErrorException;
use Illuminate\Support\Str;
use IPS\awsses\Outgoing\Log;
use IPS\DateTime;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
use IPS\Helpers\Form\Number;
use IPS\Helpers\Table\Db;
use IPS\Http\Url;
use IPS\Member;
use IPS\Output;
use IPS\Request;
use IPS\Settings;
use IPS\Theme;

use function blank;
use function data_get;
use function data_set;
use function defined;
use function extension_loaded;
use function filled;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class logs extends Controller
{
    public static bool $csrfProtected = true;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('logs_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        $table = new Db(Log::$databaseTable, Url::internal('app=awsses&module=system&controller=logs'));
        $table->langPrefix = 'log_';
        $table->include = ['date', 'status', 'subject', 'from', 'to', 'cc', 'bcc'];
        $table->sortBy = $table->sortBy ?: 'date';
        $table->sortDirection = $table->sortDirection ?: 'desc';
        $table->rowClasses = ['messageId' => ['ipsTable_wrap ']];

        $table->quickSearch = function ($search) {
            return ["payload LIKE '%$search%'"];
        };

        $table->parsers = [
            'date' => function ($val) {
                return DateTime::ts($val)->html();
            },
            'status' => function ($val, $row) {
                return Theme::i()->getTemplate('logs', 'awsses', 'admin')->messageStatus(
                    success: filled(data_get($row, 'message_id'))
                );
            },
            'from' => function ($val, $row) {
                if (! extension_loaded('imap')) {
                    return 'Please enable the PHP IMAP extension to view the source.';
                }

                $payload = json_decode($row['payload'], true);

                if (filled(data_get($payload, 'Source'))) {
                    $decoded = imap_mime_header_decode(data_get($payload, 'Source'));

                    $name = isset($decoded[0]) ? str_replace(['<', '>', '"'], '', $decoded[0]->text) : null;
                    $email = isset($decoded[1]) ? str_replace(['<', '>', '"'], '', $decoded[1]->text) : null;

                    return $email ? (string) $email : (string) $name;
                }

                return null;
            },
            'to' => function ($val, $row) {
                $payload = json_decode($row['payload'], true);

                return implode(', ', data_get($payload, 'Destination.ToAddresses') ?? []);
            },
            'cc' => function ($val, $row) {
                $payload = json_decode($row['payload'], true);

                return implode(', ', data_get($payload, 'Destination.CcAddresses') ?? []);
            },
            'bcc' => function ($val, $row) {
                $payload = json_decode($row['payload'], true);

                return implode(', ', data_get($payload, 'Destination.BccAddresses') ?? []);
            },
            'subject' => function ($val, $row) {
                $payload = json_decode($row['payload'], true);

                return data_get($payload, 'Message.Subject.Data');
            },
        ];

        $table->rowButtons = function ($row) {
            return [
                'view' => [
                    'title' => 'view',
                    'icon' => 'search',
                    'link' => Url::internal('app=awsses&module=system&controller=logs&do=view')->setQueryString('id', data_get($row, 'id')),
                ],
                'delete' => [
                    'title' => 'delete',
                    'icon' => 'times-circle',
                    'link' => Url::internal('app=awsses&module=system&controller=logs&do=delete')->setQueryString('id', data_get($row, 'id')),
                    'data' => ['delete' => ''],
                ],
            ];
        };

        $actions = [];

        if (Member::loggedIn()->hasAcpRestriction('awsses', 'logs', 'logs_prune_settings')) {
            data_set($actions, 'settings', [
                'title' => 'awsses_logs_prune',
                'icon' => 'cog',
                'link' => Url::internal('app=awsses&module=system&controller=logs&do=pruneSettings'),
                'data' => [
                    'ipsDialog' => '',
                    'ipsDialog-title' => Member::loggedIn()->language()->addToStack('awsses_logs_prune'),
                ],
            ]);
        }

        data_set($actions, 'bounces', [
            'title' => 'awsses_bounce_logs',
            'icon' => 'exclamation-circle',
            'link' => Url::internal('app=awsses&module=system&controller=logs&do=bounces'),
        ]);

        data_set($actions, 'complaints', [
            'title' => 'awsses_complaint_logs',
            'icon' => 'exclamation-circle',
            'link' => Url::internal('app=awsses&module=system&controller=logs&do=complaints'),
        ]);

        Output::i()->sidebar['actions'] = $actions;
        Output::i()->title = Member::loggedIn()->language()->addToStack('awsses_logs');
        Output::i()->output = $table;
    }

    protected function bounces(): void
    {
        $table = new Db('awsses_bounce_logs', Url::internal('app=awsses&module=system&controller=logs&do=bounces'));
        $table->langPrefix = 'log_';
        $table->include = ['date', 'member_id', 'email', 'type', 'action'];
        $table->sortBy = $table->sortBy ?: 'date';
        $table->sortDirection = $table->sortDirection ?: 'desc';
        $table->rowClasses = ['messageId' => ['ipsTable_wrap']];

        $table->quickSearch = function ($search) {
            return ["action LIKE '%{$search}%'"];
        };

        $table->widths = [
            'date' => '15',
            'member_id' => '15',
            'email' => '20',
            'type' => '15',
        ];

        $table->parsers = [
            'date' => function ($val) {
                return DateTime::ts($val)->html();
            },
            'member_id' => function ($val) {
                $member = Member::load($val);

                if (blank($member->member_id)) {
                    return null;
                }

                return $member->link();
            },
            'type' => function ($val) {
                $value = Str::ucfirst($val);

                return "$value Bounce";
            },
            'action' => function ($val) {
                return Member::loggedIn()->language()->addToStack("awsses_action_$val");
            },
        ];

        $actions = [];

        if (Member::loggedIn()->hasAcpRestriction('awsses', 'logs', 'logs_prune_settings')) {
            data_set($actions, 'settings', [
                'title' => 'awsses_logs_prune',
                'icon' => 'cog',
                'link' => Url::internal('app=awsses&module=system&controller=logs&do=pruneSettings'),
                'data' => [
                    'ipsDialog' => '',
                    'ipsDialog-title' => Member::loggedIn()->language()->addToStack('awsses_logs_prune'),
                ],
            ]);
        }

        data_set($actions, 'outgoing', [
            'title' => 'awsses_logs',
            'icon' => 'envelope',
            'link' => Url::internal('app=awsses&module=system&controller=logs'),
        ]);

        data_set($actions, 'complaints', [
            'title' => 'awsses_complaint_logs',
            'icon' => 'exclamation-circle',
            'link' => Url::internal('app=awsses&module=system&controller=logs&do=complaints'),
        ]);

        Output::i()->sidebar['actions'] = $actions;
        Output::i()->title = Member::loggedIn()->language()->addToStack('awsses_bounce_logs');
        Output::i()->output = $table;
    }

    protected function complaints(): void
    {
        $table = new Db('awsses_complaint_logs', Url::internal('app=awsses&module=system&controller=logs&do=complaints'));
        $table->langPrefix = 'log_';
        $table->include = ['date', 'member_id', 'email', 'action'];
        $table->sortBy = $table->sortBy ?: 'date';
        $table->sortDirection = $table->sortDirection ?: 'desc';
        $table->rowClasses = ['messageId' => ['ipsTable_wrap ']];

        $table->quickSearch = function ($search) {
            return ["action LIKE '%{$search}%'"];
        };

        $table->widths = [
            'date' => '15',
            'member_id' => '15',
            'email' => '25',
        ];

        $table->parsers = [
            'date' => function ($val) {
                return DateTime::ts($val)->html();
            },
            'member_id' => function ($val) {
                $member = Member::load($val);

                if (blank($member->member_id)) {
                    return null;
                }

                return $member->link();
            },
            'action' => function ($val) {
                return Member::loggedIn()->language()->addToStack("awsses_action_$val");
            },
        ];

        $actions = [];

        if (Member::loggedIn()->hasAcpRestriction('awsses', 'logs', 'logs_prune_settings')) {
            data_set($actions, 'settings', [
                'title' => 'awsses_logs_prune',
                'icon' => 'cog',
                'link' => Url::internal('app=awsses&module=system&controller=logs&do=pruneSettings'),
                'data' => [
                    'ipsDialog' => '',
                    'ipsDialog-title' => Member::loggedIn()->language()->addToStack('awsses_logs_prune'),
                ],
            ]);
        }

        data_set($actions, 'outgoing', [
            'title' => 'awsses_logs',
            'icon' => 'envelope',
            'link' => Url::internal('app=awsses&module=system&controller=logs'),
        ]);

        data_set($actions, 'bounces', [
            'title' => 'awsses_bounce_logs',
            'icon' => 'exclamation-circle',
            'link' => Url::internal('app=awsses&module=system&controller=logs&do=bounces'),
        ]);

        Output::i()->sidebar['actions'] = $actions;
        Output::i()->title = Member::loggedIn()->language()->addToStack('awsses_complaint_logs');
        Output::i()->output = $table;
    }

    protected function view(): void
    {
        try {
            $log = Log::load(Request::i()->id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('awsses_error_log_not_found', '1AWSSES/2', 404);
        }

        Output::i()->sidebar['actions']['delete'] = [
            'icon' => 'times-circle',
            'link' => Url::internal('app=awsses&module=system&controller=logs&do=delete')->setQueryString('id', $log->id),
            'title' => 'delete',
            'data' => ['confirm' => ''],
        ];

        Output::i()->title = Member::loggedIn()->language()->addToStack('awsses_log');
        Output::i()->breadcrumb[] = [
            Url::internal('app=awsses&module=system&controller=logs'),
            Member::loggedIn()->language()->addToStack('awsses_logs'),
        ];
        Output::i()->output = Theme::i()->getTemplate('logs', 'awsses', 'admin')->messageLog(
            log: $log
        );
    }

    protected function delete(): void
    {
        try {
            $log = Log::load(Request::i()->id);
        } catch (\OutOfRangeException $e) {
            Output::i()->error('awsses_error_log_not_found', '1AWSSES/1', 404);
        }

        Request::i()->confirmedDelete();

        $log->delete();

        Output::i()->redirect(Url::internal('app=awsses&module=system&controller=logs'), 'deleted');
    }

    /**
     * @throws ErrorException
     */
    protected function pruneSettings(): void
    {
        Dispatcher::i()->checkAcpPermission('logs_prune_settings');

        $form = new Form;
        $form->add(new Number('awsses_log_prune_settings', Settings::i()->awsses_log_prune_settings ?? 0, false, [
            'unlimited' => 0,
            'unlimitedLang' => 'never',
        ], null, Member::loggedIn()->language()->addToStack('after'), Member::loggedIn()->language()->addToStack('days'), 'prune_log_moderator'));

        if ($form->values()) {
            $form->saveAsSettings();

            Output::i()->redirect(Url::internal('app=awsses&module=system&controller=logs'), 'saved');
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('awsses_log_prune_settings');
        Output::i()->output = Theme::i()->getTemplate('global', 'core', 'admin')->block('awsses_log_prune_settings', $form, false);
    }
}
