<?php

namespace IPS\awsses\api;

use IPS\awsses\API\SES;
use IPS\Api\Controller;
use IPS\Api\Response;

use function defined;

if (! defined('\IPS\SUITE_UNIQUE_KEY')) {
    header((isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0').' 403 Forbidden');
    exit;
}

class complaints extends Controller
{
    /**
     * POST /awsses/complaints
     * Webhook for processing complaint notifications from AWS Simple Notification Service.
     *
     * @return		null
     */
    public function POSTindex()
    {
        $handler = new SES();
        $handler->handleIncomingRequest('complaint');

        return new Response(200, [
            'status' => 'success',
        ]);
    }
}
