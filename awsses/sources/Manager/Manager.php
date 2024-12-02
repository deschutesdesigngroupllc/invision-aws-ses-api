<?php

namespace IPS\awsses\Manager;

use Illuminate\Http\Client\ConnectionException;
use IPS\Application;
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
        if (Settings::i()->awsses_secret_key) {
            $decryptedSecret = Encrypt::fromTag(Settings::i()->awsses_secret_key)->decrypt();
        }

        $this->accessKey = $accessKey ?? Settings::i()->awsses_access_key;
        $this->secretKey = $secretKey ?? $decryptedSecret;
        $this->region = $region ?? (Settings::i()->awsses_region ?? 'us-west-2');
    }

    /**
     * @throws ConnectionException
     */
    public function active(): bool
    {
        return Settings::i()->awsses_enabled
            && License::i()->active()
            && filled($this->accessKey)
            && filled($this->secretKey)
            && filled($this->region);
    }
}
