<?php

namespace HiEvents\Resources\User;

use HiEvents\DomainObjects\Enums\Permission;
use HiEvents\Services\Domain\Auth\Access\AccountUserAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AccountUserAccess
 */
class AccountUserAccessResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            /** @var 'ACCOUNT'|'RESTRICTED' */
            'scope' => $this->scope->value,
            /** @var int[] */
            'organizer_ids' => $this->organizerIds,
            /** @var int[] */
            'event_ids' => $this->eventIds,
            /** @var array<int, 'EDIT'|'VIEW_FINANCIALS'|'ISSUE_REFUNDS'|'MANAGE_PAYMENTS'|'DELETE_EVENTS'|'MANAGE_TEAM'|'MANAGE_ACCOUNT'> */
            'permissions' => array_map(static fn (Permission $permission) => $permission->value, $this->permissions),
        ];
    }
}
