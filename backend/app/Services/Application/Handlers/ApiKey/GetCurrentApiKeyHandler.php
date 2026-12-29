<?php

namespace HiEvents\Services\Application\Handlers\ApiKey;

use HiEvents\DomainObjects\PersonalAccessTokenDomainObject;
use HiEvents\Exceptions\UnauthorizedException;
use HiEvents\Repository\Interfaces\PersonalAccessTokenRepositoryInterface;
use HiEvents\Services\Domain\Auth\AuthUserService;

class GetCurrentApiKeyHandler
{
    public function __construct(
        private readonly AuthUserService $authUserService,
        private readonly PersonalAccessTokenRepositoryInterface $apiKeyRepository,
    ) {}

    public function handle(): PersonalAccessTokenDomainObject
    {
        $id = $this->authUserService->getAuthenticatedApiKeyId() ?? throw new UnauthorizedException;

        return $this->apiKeyRepository->findFirstWhere([
            PersonalAccessTokenDomainObject::ID => $id,
            PersonalAccessTokenDomainObject::TOKENABLE_ID => $this->authUserService->getAuthenticatedUserId(),
            PersonalAccessTokenDomainObject::ACCOUNT_ID => $this->authUserService->getAuthenticatedAccountId(),
            [PersonalAccessTokenDomainObject::OAUTH_CONNECTION_ID, 'null', null],
        ]) ?? throw new UnauthorizedException;
    }
}
