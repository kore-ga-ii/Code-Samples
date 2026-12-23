<?php

namespace App\Retrieve\CJ;

use App\GraphQL\QueryAbstract;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class GraphQLFetchService
{
    // 200 requests every 5 minutes
    const REQUEST_LIMIT = 200;
    const PER_TIME_PERIOD = 300;

    private $client;
    private int $count = 0;
    private int $startTime = 0;

    public function __construct(HttpClientInterface $client)
    {
        $this->client = $client;
    }

    public function delayIfExceedingRateLimits()
    {
        if (0 === $this->startTime)
        {
            $this->startTime = time();
        }

        $elapsed = time() - $this->startTime;

        // If CJ is slow...
        if (static::PER_TIME_PERIOD < $elapsed)
        {
            $this->reset();
        }

        // If CJ is fast
        if (static::REQUEST_LIMIT === $this->count)
        {
            sleep(static::PER_TIME_PERIOD - $elapsed + 1);

            $this->reset();
        }

        ++$this->count;
    }

    public function reset()
    {
        $this->count = 0;
        $this->startTime = time();
    }

    public function requestQueryResponse(QueryAbstract $query): ResponseInterface
    {
        $this->delayIfExceedingRateLimits();

        return $this->client->request(
            $query->getHttpVerb(),
            $query->getEndpointUrl(),
            $query->getRequestPayload()
        );
    }
}