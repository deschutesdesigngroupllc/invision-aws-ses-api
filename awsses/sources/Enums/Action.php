<?php

namespace IPS\awsses\sources\Enums;

enum Action: string
{
    case AWSSES_ACTION_NOTHING = 'nothing';
    case AWSSES_ACTION_MOVE_GROUP = 'group';
    case AWSSES_ACTION_SET_VALIDATING = 'validating';
    case AWSSES_ACTION_SET_SPAMMER = 'spam';
    case AWSSES_ACTION_DELETE_MEMBER = 'delete';
    case AWSSES_ACTION_TEMP_BAN = 'ban';
    case AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL = 'admin_mail';

    public function getLabel(): string
    {
        return match ($this) {
            Action::AWSSES_ACTION_NOTHING => 'Do Nothing',
            Action::AWSSES_ACTION_MOVE_GROUP => 'Add/Move To A Group',
            Action::AWSSES_ACTION_SET_VALIDATING => 'Set Member As Validating',
            Action::AWSSES_ACTION_SET_SPAMMER => 'Flag As Spammer',
            Action::AWSSES_ACTION_DELETE_MEMBER => 'Delete Recipient',
            Action::AWSSES_ACTION_TEMP_BAN => 'Temporarily Ban',
            Action::AWSSES_ACTION_UNSUBSCRIBE_ADMIN_EMAIL => 'Unsubscribe From Admin Emails/Newsletter',
        };
    }
}
