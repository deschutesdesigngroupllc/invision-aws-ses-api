<?php

namespace IPS\awsses\Manager;

use Aws\Ses\SesClient;
use DateInterval;
use Illuminate\Support\Arr;
use IPS\awsses\Bounce\Log as BounceLog;
use IPS\awsses\Complaint\Log as ComplaintLog;
use IPS\awsses\sources\Enums\Action;
use IPS\DateTime;
use IPS\Db;
use IPS\Login;
use IPS\Member;
use IPS\Settings;
use UnderflowException;

use function in_array;

if (! \defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class SES extends Manager
{
    public ?string $configSet;

    public SesClient $client;

    public function __construct()
    {
        parent::__construct();

        $this->configSet = data_get(Settings::i(), 'awsses_config_set_name');

        $this->client = new SesClient([
            'version' => '2010-12-01',
            'region' => $this->region,
            'credentials' => [
                'key' => $this->accessKey,
                'secret' => $this->secretKey,
            ],
        ]);
    }

    public function processSoftBouncedEmailAddresses(string|array|null $emailAddresses = []): void
    {
        if (blank($emailAddresses)) {
            return;
        }

        $emailAddresses = Arr::wrap($emailAddresses);

        $actions = Arr::wrap(Settings::i()->awsses_soft_bounce_action);

        foreach ($emailAddresses as $emailAddress) {
            if (blank($actions) || in_array(Action::AWSSES_ACTION_NOTHING->value, $actions)) {
                $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_NOTHING);

                continue;
            }

            $member = Member::load($emailAddress, 'email');

            if (blank($member) || blank($member->email)) {
                continue;
            }

            $process = $this->shouldProcessAction($member, 'soft');

            if (! $process) {
                continue;
            }

            foreach ($actions as $action) {
                switch (Action::from($action)) {
                    case Action::AWSSES_ACTION_MOVE_GROUP:
                        $this->moveToGroup($member, Settings::i()->awsses_soft_bounce_action_group);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_MOVE_GROUP, 'soft', $member);
                        break;

                    case Action::AWSSES_ACTION_SET_VALIDATING:
                        $this->setAsValidating($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_SET_VALIDATING, 'soft', $member);
                        break;

                    case Action::AWSSES_ACTION_SET_SPAMMER:
                        $this->setAsSpammer($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_SET_SPAMMER, 'soft', $member);
                        break;

                    case Action::AWSSES_ACTION_DELETE_MEMBER:
                        $this->deleteMember($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_DELETE_MEMBER, 'soft', $member);
                        break;

                    case Action::AWSSES_ACTION_TEMP_BAN:
                        $this->tempBan($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_TEMP_BAN, 'soft', $member);
                        break;

                    case Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL:
                        $this->unsubscribeFromAdminEmails($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL, 'soft', $member);
                        break;

                    default:
                        break;
                }
            }
        }
    }

    public function processHardBouncedEmailAddresses(string|array|null $emailAddresses = []): void
    {
        if (blank($emailAddresses)) {
            return;
        }

        $emailAddresses = Arr::wrap($emailAddresses);

        $actions = Arr::wrap(Settings::i()->awsses_hard_bounce_action);

        foreach ($emailAddresses as $emailAddress) {
            if (blank($actions) || in_array(Action::AWSSES_ACTION_NOTHING->value, $actions)) {
                $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_NOTHING, 'hard');

                continue;
            }

            $member = Member::load($emailAddress, 'email');

            if (blank($member) || blank($member->email)) {
                continue;
            }

            $process = $this->shouldProcessAction($member, 'hard');

            if (! $process) {
                continue;
            }

            foreach ($actions as $action) {
                switch (Action::from($action)) {
                    case Action::AWSSES_ACTION_MOVE_GROUP:
                        $this->moveToGroup($member, Settings::i()->awsses_hard_bounce_action_group);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_MOVE_GROUP, 'hard', $member);
                        break;

                    case Action::AWSSES_ACTION_SET_VALIDATING:
                        $this->setAsValidating($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_SET_VALIDATING, 'hard', $member);
                        break;

                    case Action::AWSSES_ACTION_SET_SPAMMER:
                        $this->setAsSpammer($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_SET_SPAMMER, 'hard', $member);
                        break;

                    case Action::AWSSES_ACTION_DELETE_MEMBER:
                        $this->deleteMember($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_DELETE_MEMBER, 'hard', $member);
                        break;

                    case Action::AWSSES_ACTION_TEMP_BAN:
                        $this->tempBan($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_TEMP_BAN, 'hard', $member);
                        break;

                    case Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL:
                        $this->unsubscribeFromAdminEmails($member);
                        $this->logBounceAction($emailAddress, Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL, 'hard', $member);
                        break;

                    default:
                        break;
                }
            }
        }
    }

    public function processComplaintEmailAddresses(string|array|null $emailAddresses = []): void
    {
        if (blank($emailAddresses)) {
            return;
        }

        $emailAddresses = Arr::wrap($emailAddresses);

        $actions = Arr::wrap(Settings::i()->awsses_complaint_action);

        foreach ($emailAddresses as $emailAddress) {
            if (blank($actions) || in_array(Action::AWSSES_ACTION_NOTHING->value, $actions)) {
                $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_NOTHING);

                continue;
            }

            $member = Member::load($emailAddress, 'email');

            if (blank($member) || blank($member->email)) {
                continue;
            }

            $process = $this->shouldProcessAction($member, 'complaint');

            if (! $process) {
                continue;
            }

            foreach ($actions as $action) {
                switch (Action::from($action)) {
                    case Action::AWSSES_ACTION_MOVE_GROUP:
                        $this->moveToGroup($member, Settings::i()->awsses_complaint_action_group);
                        $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_MOVE_GROUP, $member);
                        break;

                    case Action::AWSSES_ACTION_SET_VALIDATING:
                        $this->setAsValidating($member);
                        $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_SET_VALIDATING, $member);
                        break;

                    case Action::AWSSES_ACTION_SET_SPAMMER:
                        $this->setAsSpammer($member);
                        $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_SET_SPAMMER, $member);
                        break;

                    case Action::AWSSES_ACTION_DELETE_MEMBER:
                        $this->deleteMember($member);
                        $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_DELETE_MEMBER, $member);
                        break;

                    case Action::AWSSES_ACTION_TEMP_BAN:
                        $this->tempBan($member);
                        $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_TEMP_BAN, $member);
                        break;

                    case Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL:
                        $this->unsubscribeFromAdminEmails($member);
                        $this->logComplaintAction($emailAddress, Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL, $member);
                        break;

                    default:
                        break;
                }
            }
        }
    }

    protected function shouldProcessAction(Member $member, string $type): bool
    {
        $callback = match ($type) {
            'soft' => function (Member $member) {
                $interval = Settings::i()->awsses_soft_bounce_interval !== '-1' ? Settings::i()->awsses_soft_bounce_interval : false;

                if (! $interval) {
                    return true;
                }

                try {
                    $log = Db::i()->select('*', BounceLog::$databaseTable, [
                        'type=? AND member_id=?',
                        'soft',
                        $member->member_id,
                    ], 'date DESC')->first();
                    $last = DateTime::ts($log['date']);

                    $cutoff = new \DateTime;
                    $cutoff->sub(new DateInterval("PT{$interval}S"));

                    if ($last < $cutoff) {
                        return false;
                    }
                } catch (UnderflowException $exception) {
                    return false;
                }

                $ignoreAdmins = Settings::i()->awsses_soft_bounce_ignore_admins ?? true;

                if ($ignoreAdmins && ($member->isAdmin() || $member->modPermissions())) {
                    return false;
                }

                return true;
            },
            'hard' => function (Member $member) {
                $interval = Settings::i()->awsses_hard_bounce_interval !== '-1' ? Settings::i()->awsses_hard_bounce_interval : false;

                if (! $interval) {
                    return true;
                }

                try {
                    $log = Db::i()->select('*', BounceLog::$databaseTable, [
                        'type=? AND member_id=?',
                        'hard',
                        $member->member_id,
                    ], 'date DESC')->first();
                    $last = DateTime::ts($log['date']);

                    $cutoff = new \DateTime;
                    $cutoff->sub(new DateInterval("PT{$interval}S"));

                    if ($last < $cutoff) {
                        return false;
                    }
                } catch (UnderflowException $exception) {
                    return false;
                }

                $ignoreAdmins = Settings::i()->awsses_hard_bounce_ignore_admins ?? true;

                if ($ignoreAdmins && ($member->isAdmin() || $member->modPermissions())) {
                    return false;
                }

                return true;
            },
            'complaint' => function (Member $member) {
                $interval = Settings::i()->awsses_complaint_interval !== '-1' ? Settings::i()->awsses_complaint_interval : false;

                if (! $interval) {
                    return true;
                }

                try {
                    $log = Db::i()->select('*', ComplaintLog::$databaseTable, [
                        'member_id=?',
                        $member->member_id,
                    ], 'date DESC')->first();
                    $last = DateTime::ts($log['date']);

                    $cutoff = new \DateTime;
                    $cutoff->sub(new DateInterval("PT{$interval}S"));

                    if ($last < $cutoff) {
                        return false;
                    }
                } catch (UnderflowException $exception) {
                    return false;
                }

                $ignoreAdmins = Settings::i()->awsses_complaint_ignore_admins ?? true;

                if ($ignoreAdmins && ($member->isAdmin() || $member->modPermissions())) {
                    return false;
                }

                return true;
            }
        };

        return value($callback, $member);
    }

    protected function moveToGroup(Member $member, string|int|null $group): void
    {
        if (blank($group)) {
            return;
        }

        $groups = explode(',', $member->mgroup_others);
        $groups[] = $group;
        $member->mgroup_others = implode(',', array_filter($groups));
        $member->save();
    }

    protected function setAsValidating(Member $member): void
    {
        $vid = md5($member->members_pass_hash.Login::generateRandomString());
        Db::i()->insert('core_validating', [
            'vid' => $vid,
            'member_id' => $member->member_id,
            'user_verified' => false,
            'spam_flag' => false,
            'entry_date' => time(),
        ]);

        $member->members_bitoptions['validating'] = true;
        $member->save();
    }

    protected function setAsSpammer(Member $member): void
    {
        $member->flagAsSpammer();
    }

    protected function tempBan(Member $member): void
    {
        $member->temp_ban = -1;
        $member->save();
    }

    protected function deleteMember(Member $member): void
    {
        $member->delete();
    }

    protected function unsubscribeFromAdminEmails(Member $member): void
    {
        $member->allow_admin_mails = false;
        $member->save();
    }

    protected function logBounceAction(string $email, Action $action, $type = 'soft', ?Member $member = null): void
    {
        BounceLog::log($email, $action, $type, $member);
    }

    protected function logComplaintAction(string $email, Action $action, ?Member $member = null): void
    {
        ComplaintLog::log($email, $action, $member);
    }

    public function getSendingEmailAddress(?string $fromEmail = null): ?string
    {
        $email = Settings::i()->awsses_default_verified_identity;

        $identities = explode(',', Settings::i()->awsses_verified_identities);

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailArray = explode('@', $fromEmail);
            $domain = array_pop($emailArray);

            if ($fromEmail && (in_array($fromEmail, $identities) || in_array($domain, $identities))) {
                return $fromEmail;
            }
        }

        return $email;
    }
}
