<?php

namespace IPS\awsses\modules\admin\system;

use IPS\awsses\sources\Enums\Action;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
use IPS\Helpers\Form\Interval;
use IPS\Helpers\Form\Select;
use IPS\Helpers\Form\YesNo;
use IPS\Member;
use IPS\Member\Group;
use IPS\Output;
use IPS\Session;
use IPS\Settings;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class bounces extends Controller
{
    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('bounces_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        $form = new Form;

        $groups = [];
        foreach (Group::groups() as $group) {
            $groups[$group->g_id] = $group->name;
        }

        $form->addTab('awsses_settings_tab_soft_bounces');
        $form->addMessage('awsses_settings_bounce_message', 'ipsPad ipsMessage ipsMessage_warning ipsType_reset ipsSpacer_top');
        $form->addMessage('awsses_settings_header_bounces');
        $form->add(new Interval('awsses_soft_bounce_interval', Settings::i()->awsses_soft_bounce_interval ?? 0, true, [
            'unlimited' => '-1',
            'unlimitedLang' => 'awsses_form_process_immediately',
        ]));
        $form->add(new YesNo('awsses_soft_bounce_ignore_admins', Settings::i()->awsses_soft_bounce_ignore_admins ?? null, true));
        $form->add(new Select('awsses_soft_bounce_action', Settings::i()->awsses_soft_bounce_action ?? null, true, [
            'options' => collect(Action::cases())->mapWithKeys(function (Action $action) {
                return [$action->value => $action->getLabel()];
            })->toArray(),
            'multiple' => true,
            'toggles' => [
                'group' => ['awsses_soft_bounce_action_group'],
            ],
        ]));
        $form->add(new Select('awsses_soft_bounce_action_group', Settings::i()->awsses_soft_bounce_action_group ?? null, false, ['options' => $groups], null, null, null, 'awsses_soft_bounce_action_group'));

        $form->addTab('awsses_settings_tab_hard_bounces');
        $form->addMessage('awsses_settings_bounce_message', 'ipsPad ipsMessage ipsMessage_warning ipsType_reset ipsSpacer_top');
        $form->addMessage('awsses_settings_header_bounces');
        $form->add(new Interval('awsses_hard_bounce_interval', Settings::i()->awsses_hard_bounce_interval ?? 0, true, [
            'unlimited' => '-1',
            'unlimitedLang' => 'awsses_form_process_immediately',
        ]));
        $form->add(new YesNo('awsses_hard_bounce_ignore_admins', Settings::i()->awsses_hard_bounce_ignore_admins ?? null, true));
        $form->add(new Select('awsses_hard_bounce_action', Settings::i()->awsses_hard_bounce_action ?? null, true, [
            'options' => collect(Action::cases())->mapWithKeys(function (Action $action) {
                return [$action->value => $action->getLabel()];
            })->toArray(),
            'multiple' => true,
            'toggles' => [
                'group' => ['awsses_hard_bounce_action_group'],
            ],
        ]));
        $form->add(new Select('awsses_hard_bounce_action_group', Settings::i()->awsses_hard_bounce_action_group ?? null, false, ['options' => $groups], null, null, null, 'awsses_hard_bounce_action_group'));

        if ($values = $form->values()) {
            Session::i()->log('awsses_settings_updated');

            $form->saveAsSettings($values);
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('settings');
        Output::i()->output = $form;
    }
}
