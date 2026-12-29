<?php

namespace HiEvents\Http\Actions\ApiKeys;

use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\ApiKey\CurrentApiKeyResource;
use HiEvents\Services\Application\Handlers\ApiKey\GetCurrentApiKeyHandler;
use Illuminate\Http\JsonResponse;

class GetCurrentApiKeyAction extends BaseAction
{
    public function __construct(
        private readonly GetCurrentApiKeyHandler $handler,
    ) {}

    public function __invoke(): JsonResponse
    {
        return $this->resourceResponse(CurrentApiKeyResource::class, $this->handler->handle());
    }
}
