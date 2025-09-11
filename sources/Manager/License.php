<?php

namespace IPS\awsses\Manager;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use IPS\Data\Store;
use IPS\Settings;
use OutOfRangeException;

use function blank;
use function data_get;

class License
{
    protected static string $baseUrl = 'https://api.lemonsqueezy.com';

    protected static string $cacheKey = 'awsses_license_cache';

    /**
     * @throws ConnectionException
     */
    public static function active(): bool
    {
        $licenseKey = Settings::i()->awsses_license_key;
        $instanceId = Settings::i()->awsses_license_instance_id;

        if (! $licenseKey || ! $instanceId) {
            return false;
        }

        $cache = null;
        try {
            $cache = Store::i()->{License::$cacheKey};
        } catch (OutOfRangeException $exception) {
        }

        $licenseManager = new self;

        if (blank($cache) || Carbon::parse(data_get($cache, 'last_fetched_at', Carbon::now()))->addDay()->isPast()) {
            $results = $licenseManager->validate($licenseKey, $instanceId);

            if ($results->successful()) {
                Store::i()->{License::$cacheKey} = $cache = [
                    'results' => $results->json(),
                    'last_fetched_at' => Carbon::now()->getTimestamp(),
                ];
            }
        }

        return data_get($cache, 'results.valid') ?? false;
    }

    /**
     * @throws ConnectionException
     */
    public function activate(string $licenseKey): PromiseInterface|Response
    {
        $boardName = Settings::i()->board_name;
        $boardUrl = Settings::i()->base_url;

        return $this
            ->factory()
            ->post('v1/licenses/activate', [
                'license_key' => $licenseKey,
                'instance_name' => "$boardName ($boardUrl)",
            ]);
    }

    /**
     * @throws ConnectionException
     */
    public function deactivate(string $licenseKey, string $instanceId): PromiseInterface|Response
    {
        return $this
            ->factory()
            ->post('v1/licenses/deactivate', [
                'license_key' => $licenseKey,
                'instance_id' => $instanceId,
            ]);
    }

    /**
     * @throws ConnectionException
     */
    public function validate(string $licenseKey, string $instanceId): PromiseInterface|Response
    {
        return $this
            ->factory()
            ->post('v1/licenses/validate', [
                'license_key' => $licenseKey,
                'instance_id' => $instanceId,
            ]);
    }

    private function factory(): Factory|PendingRequest
    {
        $factory = new Factory;

        return $factory
            ->baseUrl(License::$baseUrl)
            ->acceptJson()
            ->asJson()
            ->withUserAgent('AwsSesForInvisionCommunity');
    }
}
