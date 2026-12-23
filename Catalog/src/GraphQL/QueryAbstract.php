<?php

namespace App\GraphQL;

abstract class QueryAbstract
{
    abstract public function generateQueryString(): string;

    public function getEndpointUrl(): string
    {
        return static::ENDPOINT_URL;
    }

    public function getRequestPayload(): array
    {
        return $this->requestPayload ?? [];
    }

    public function getHttpVerb(): string
    {
        return static::HTTP_VERB;
    }
}