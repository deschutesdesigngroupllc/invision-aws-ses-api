<?php

namespace IPS\awsses\Manager;

use Illuminate\Http\Client\ConnectionException;
use IPS\Settings;
use IPS\Text\Encrypt;

class Manager
{
    protected ?string $accessKey;

    protected ?string $secretKey;

    protected ?string $region;

    public function __construct(?string $accessKey = null, ?string $secretKey = null, ?string $region = null)
    {
        $decryptedSecret = null;
        if (filled(data_get(Settings::i(), 'awsses_secret_key'))) {
            $decryptedSecret = Encrypt::fromTag(data_get(Settings::i(), 'awsses_secret_key'))->decrypt();
        }

        $this->accessKey = $accessKey ?? data_get(Settings::i(), 'awsses_access_key') ?: null;
        $this->secretKey = $secretKey ?? $decryptedSecret;
        $this->region = $region ?? data_get(Settings::i(), 'awsses_region') ?: 'us-east-1';
    }

    /**
     * @throws ConnectionException
     */
    public function active(): bool
    {
        return (Settings::i()->awsses_enabled ?? false)
            && License::active()
            && filled($this->accessKey)
            && filled($this->secretKey)
            && filled($this->region);
    }
}
