<?php

namespace IPS\awsses\modules\admin\system;

use DomainException;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use IPS\awsses\Bounce\Log as BounceLog;
use IPS\awsses\Complaint\Log as ComplaintLog;
use IPS\awsses\Helpers\Form\VerifiedIdentity;
use IPS\awsses\Manager\License;
use IPS\awsses\Outgoing\Log as OutgoingLog;
use IPS\Db;
use IPS\Dispatcher;
use IPS\Dispatcher\Controller;
use IPS\Helpers\Form;
use IPS\Helpers\Form\Email;
use IPS\Helpers\Form\Password;
use IPS\Helpers\Form\Stack;
use IPS\Helpers\Form\Text;
use IPS\Helpers\Form\YesNo;
use IPS\Http\Url;
use IPS\Log;
use IPS\Member;
use IPS\Output;
use IPS\Session;
use IPS\Settings as IPSSettings;
use IPS\Text\Encrypt;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class settings extends Controller
{
    public static bool $csrfProtected = true;

    public function execute(): void
    {
        Dispatcher::i()->checkAcpPermission('settings_manage');

        parent::execute();
    }

    protected function manage(): void
    {
        $form = new Form;

        if ($secret = IPSSettings::i()->awsses_secret_key ?? null) {
            $secret = Encrypt::fromTag($secret)->decrypt();
        }

        $form->addTab('awsses_license');
        $form->add(new Text('awsses_license_key', IPSSettings::i()->awsses_license_key ?? null, true, [], function ($value) {
            if ($value === IPSSettings::i()->awsses_license_key) {
                return;
            }

            $license = new License;
            $result = $license->activate($value);

            if (! $result->successful()) {
                Log::log("License key activation error: {$result->body()}", 'awsses');

                throw new DomainException('The license key you provided is not valid.');
            }

            $data = $result->json();

            IPSSettings::i()->changeValues([
                'awsses_license_key' => $value,
                'awsses_license_instance_id' => data_get($data, 'instance.id'),
            ]);
        }));

        $form->addTab('awsses_settings');
        $form->addMessage('awsses_settings_email_override_message', ' ipsMessage ipsMessage_warning ipsType_reset ipsSpacer_top');
        $form->addMessage('awsses_settings_message');
        $form->add(new YesNo('awsses_enabled', IPSSettings::i()->awsses_enabled ?? false, true));
        $form->add(new Text('awsses_access_key', IPSSettings::i()->awsses_access_key ?? null, true));
        $form->add(new Password('awsses_secret_key', $secret, true));
        $form->add(new Text('awsses_region', IPSSettings::i()->awsses_region ?? null, true, [
            'placeholder' => 'us-west-2',
        ]));
        $form->add(new Text('awsses_config_set_name', IPSSettings::i()->awsses_config_set_name ?? null, false));
        $form->add(new Stack('awsses_verified_identities', explode(',', IPSSettings::i()->awsses_verified_identities ?? ''), true, [
            'stackFieldType' => VerifiedIdentity::class,
        ]));
        $form->add(new Email('awsses_default_verified_identity', IPSSettings::i()->awsses_default_verified_identity ?? null, true));

        if ($values = $form->values()) {
            Session::i()->log('awsses_settings_updated');

            if (filled(data_get($values, 'awsses_secret_key'))) {
                $values['awsses_secret_key'] = Encrypt::fromPlaintext($values['awsses_secret_key'])->tag();
            }

            if (filled(data_get($values, 'awsses_verified_identities'))) {
                $values['awsses_verified_identities'] = implode(',', $values['awsses_verified_identities']);
            }

            $form->saveAsSettings($values);
        }

        Output::i()->sidebar['actions']['clear'] = [
            'primary' => false,
            'icon' => 'trash',
            'title' => 'awsses_reset',
            'link' => Url::internal('app=awsses&module=system&controller=settings')->setQueryString([
                'do' => 'reset',
            ]),
            'data' => ['confirm' => ''],
        ];

        Output::i()->title = Member::loggedIn()->language()->addToStack('settings');
        Output::i()->output = $form;
    }

    /**
     * @throws ConnectionException
     * @throws Exception
     */
    public function reset(): void
    {
        $licenseKey = IPSSettings::i()->awsses_license_key;
        $instanceId = IPSSettings::i()->awsses_license_instance_id;

        if ($licenseKey && $instanceId) {
            $license = new License;
            $license->deactivate($licenseKey, $instanceId);
        }

        Db::i()->delete(OutgoingLog::$databaseTable);
        Db::i()->delete(BounceLog::$databaseTable);
        Db::i()->delete(ComplaintLog::$databaseTable);

        IPSSettings::i()->changeValues([
            'awsses_enabled' => false,
            'awsses_license_key' => null,
            'awsses_license_instance_id' => null,
        ]);

        Output::i()->redirect(Url::internal('app=awsses&module=system&controller=settings'), 'awsses_reset_success');
    }
}
