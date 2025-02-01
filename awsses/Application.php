<?php

namespace IPS\awsses;

use Illuminate\Http\Client\ConnectionException;
use IPS\Application as SystemApplication;
use IPS\awsses\Manager\Manager;
use IPS\awsses\Outgoing\SES;
use IPS\Email\Outgoing\Debug;
use IPS\Email\Outgoing\Php;
use IPS\Email\Outgoing\Postmark;
use IPS\Email\Outgoing\SendGrid;
use IPS\Email\Outgoing\Smtp;

require 'vendor/autoload.php';

class Application extends SystemApplication
{
    /**
     * @throws ConnectionException
     */
    public function __construct()
    {
        $manager = new Manager;

        if ($manager->active()) {
            class_alias(SES::class, Debug::class);
            class_alias(SES::class, Postmark::class);
            class_alias(SES::class, SendGrid::class);
            class_alias(SES::class, Smtp::class);
            class_alias(SES::class, Php::class);
        }

        parent::__construct();
    }

    protected function get__icon(): string
    {
        return 'aws fa-brands';
    }
}
