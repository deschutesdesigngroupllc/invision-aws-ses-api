<?php

namespace IPS\awsses\modules\admin\system;

use IPS\awsses\sources\Enums\Action;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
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
    public static bool $csrfProtected = true;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('bounces_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        $form = new Form;

        $groups = collect(Group::groups())->mapWithKeys(fn (Group $group) => [$group->g_id => $group->name])->toArray();

        $form->addTab('awsses_settings_tab_soft_bounces');
        $form->addMessage('awsses_settings_bounce_message', 'ipsPad ipsMessage ipsMessage_warning ipsType_reset ipsSpacer_top');
        $form->addMessage('awsses_settings_header_bounces');
        $form->add(new Form\Interval('awsses_soft_bounce_interval', Settings::i()->awsses_soft_bounce_interval ?? '-1', true, [
            'unlimited' => '-1',
            'unlimitedLang' => 'awsses_form_process_immediately',
        ]));
        $form->add(new Form\YesNo('awsses_soft_bounce_ignore_admins', Settings::i()->awsses_soft_bounce_ignore_admins ?? true, true));
        $form->add(new Form\Select('awsses_soft_bounce_action', Settings::i()->awsses_soft_bounce_action ?? [Action::AWSSES_ACTION_NOTHING->value], true, [
            'options' => collect(Action::cases())->mapWithKeys(fn (Action $action) => [$action->value => $action->getLabel()])->toArray(),
            'multiple' => true,
            'toggles' => [
                'group' => ['awsses_soft_bounce_action_group'],
            ],
        ]));
        $form->add(new Form\Select('awsses_soft_bounce_action_group', Settings::i()->awsses_soft_bounce_action_group ?? null, false, ['options' => $groups], null, null, null, 'awsses_soft_bounce_action_group'));

        $form->addTab('awsses_settings_tab_hard_bounces');
        $form->addMessage('awsses_settings_bounce_message', 'ipsPad ipsMessage ipsMessage_warning ipsType_reset ipsSpacer_top');
        $form->addMessage('awsses_settings_header_bounces');
        $form->add(new Form\Interval('awsses_hard_bounce_interval', Settings::i()->awsses_hard_bounce_interval ?? '-1', true, [
            'unlimited' => '-1',
            'unlimitedLang' => 'awsses_form_process_immediately',
        ]));
        $form->add(new Form\YesNo('awsses_hard_bounce_ignore_admins', Settings::i()->awsses_hard_bounce_ignore_admins ?? true, true));
        $form->add(new Form\Select('awsses_hard_bounce_action', Settings::i()->awsses_hard_bounce_action ?? [Action::AWSSES_ACTION_NOTHING->value], true, [
            'options' => collect(Action::cases())->mapWithKeys(fn (Action $action) => [$action->value => $action->getLabel()])->toArray(),
            'multiple' => true,
            'toggles' => [
                'group' => ['awsses_hard_bounce_action_group'],
            ],
        ]));
        $form->add(new Form\Select('awsses_hard_bounce_action_group', Settings::i()->awsses_hard_bounce_action_group ?? null, false, ['options' => $groups], null, null, null, 'awsses_hard_bounce_action_group'));

        if ($values = $form->values()) {
            Session::i()->log('awsses_settings_updated');

            $form->saveAsSettings($values);
        }

        Output::i()->title = Member::loggedIn()->language()->addToStack('settings');
        Output::i()->output = $form;
    }
}
