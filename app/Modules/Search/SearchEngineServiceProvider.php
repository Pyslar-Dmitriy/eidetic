<?php

namespace App\Modules\Search;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use OpenSearch\Client;
use OpenSearch\ClientBuilder;

class SearchEngineServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $host = Config::string('opensearch.host');
        $user = Config::string('opensearch.user');
        $pass = Config::string('opensearch.password');
        $verify = Config::boolean('opensearch.ssl_verify');

        $this->app->singleton(Client::class, function () use ($host, $user, $pass, $verify) {
            return ClientBuilder::create()
                ->setHosts([$host])
                ->setBasicAuthentication($user, $pass)
                ->setSSLVerification($verify)
                ->build();
        });
    }

    public function provides(): array
    {
        return [Client::class];
    }
}
