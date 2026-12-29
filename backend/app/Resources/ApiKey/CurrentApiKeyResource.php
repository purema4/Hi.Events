<?php

namespace HiEvents\Resources\ApiKey;

use HiEvents\DomainObjects\PersonalAccessTokenDomainObject;
use HiEvents\Exceptions\UnauthorizedException;
use HiEvents\Resources\BaseResource;
use HiEvents\Resources\User\AccountUserAccessResource;
use HiEvents\Services\Domain\Auth\Access\AccountUserAccessService;
use Illuminate\Http\Request;

/**
 * @mixin PersonalAccessTokenDomainObject
 */
class CurrentApiKeyResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $access = app(AccountUserAccessService::class)->forCurrentUser() ?? throw new UnauthorizedException;

        return [
            'id' => $this->getId(),
            'name' => $this->getName(),
            /** @var 'READ_ONLY'|'READ_WRITE' */
            'access' => $this->getAccess()->value,
            'account_id' => $this->getAccountId(),
            'expires_at' => $this->getExpiresAt(),
            'last_used_at' => $this->getLastUsedAt(),
            ...(new AccountUserAccessResource($access))->toArray($request),
            'app_version' => trim(@file_get_contents(base_path('VERSION')) ?: 'unknown'),
            'api_key_contract' => 2,
            'features' => [
                'webhook_delivery_id',
                'attendee_webhooks_complete',
                'orders_updated_at',
                'orders_stable_sort',
                'attendees_stable_sort',
            ],
        ];
    }
}
