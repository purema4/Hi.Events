<?php

namespace Tests\Feature\Http\ApiKeys;

use Carbon\CarbonImmutable;
use HiEvents\DomainObjects\Enums\ApiKeyAccess;
use HiEvents\DomainObjects\Enums\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsAccountUsers;
use Tests\Concerns\UsesApiKeys;
use Tests\TestCase;

class ApiKeyIntrospectionTest extends TestCase
{
    use ActsAsAccountUsers;
    use DatabaseTransactions;
    use UsesApiKeys;

    public function test_a_read_only_key_describes_only_itself_and_the_instance(): void
    {
        [$owner, $accountId] = $this->createAccountOwner();
        $other = $this->createApiKey($owner, $accountId, name: 'Other');
        $key = $this->createApiKey($owner, $accountId, ApiKeyAccess::READ_ONLY, 30, 'Reporting');
        $row = DB::table('personal_access_tokens')->where('token', hash('sha256', $key))->first();
        $otherId = DB::table('personal_access_tokens')->where('token', hash('sha256', $other))->value('id');

        $response = $this->getJson("/api-key?id=$otherId", $this->apiKeyHeaders($key))->assertOk();
        $data = $response->json('data');
        $this->assertSame(['data'], array_keys($response->json()));
        $this->assertEqualsCanonicalizing([
            'id', 'name', 'access', 'account_id', 'expires_at', 'last_used_at',
            'permissions', 'scope', 'organizer_ids', 'event_ids',
            'app_version', 'api_key_contract', 'features',
        ], array_keys($data));
        $this->assertSame($row->id, $data['id']);
        $this->assertSame('Reporting', $data['name']);
        $this->assertSame('READ_ONLY', $data['access']);
        $this->assertSame($accountId, $data['account_id']);
        $this->assertSame('ACCOUNT', $data['scope']);
        $this->assertSame(
            $this->getJson('/users/me', $this->apiKeyHeaders($key))->assertOk()->json('data.access.permissions'),
            $data['permissions'],
        );
        $this->assertSame([], $data['organizer_ids']);
        $this->assertSame([], $data['event_ids']);
        $this->assertTrue(CarbonImmutable::parse($row->expires_at)->equalTo($data['expires_at']));
        $this->assertNotNull($data['last_used_at']);
        $this->assertSame(trim(file_get_contents(base_path('VERSION'))), $data['app_version']);
        $this->assertSame(2, $data['api_key_contract']);
        $this->assertEqualsCanonicalizing([
            'webhook_delivery_id',
            'attendee_webhooks_complete',
            'orders_updated_at',
            'orders_stable_sort',
            'attendees_stable_sort',
        ], $data['features']);

        foreach ([$key, $row->token, $owner->email, $owner->first_name, $owner->last_name] as $privateValue) {
            $this->assertNotContains($privateValue, $data);
        }
    }

    public function test_a_write_key_returns_the_same_member_permissions_and_grants_as_me(): void
    {
        [, $accountId] = $this->createAccountOwner();
        $organizer = $this->createOrganizer($accountId);
        $event = $this->createEvent($accountId, $this->createOrganizer($accountId));
        $member = $this->addRestrictedAccountUser(
            $accountId,
            Role::ORGANIZER,
            organizerIds: [$organizer],
            eventIds: [$event],
            permissions: ['VIEW_FINANCIALS' => false],
        );
        $key = $this->createApiKey($member, $accountId, expiresInDays: null);
        $recent = now()->subMinute()->startOfSecond();
        DB::table('personal_access_tokens')->where('account_id', $accountId)->update(['last_used_at' => $recent]);

        $expected = $this->getJson('/users/me', $this->apiKeyHeaders($key))->assertOk()->json('data.access');
        $data = $this->getJson('/api-key', $this->apiKeyHeaders($key))->assertOk()->json('data');

        $this->assertSame('READ_WRITE', $data['access']);
        $this->assertNull($data['expires_at']);
        $this->assertTrue($recent->equalTo($data['last_used_at']));
        $this->assertSame('RESTRICTED', $data['scope']);
        $this->assertSame([$organizer], $data['organizer_ids']);
        $this->assertSame([$event], $data['event_ids']);
        $this->assertNotContains('VIEW_FINANCIALS', $data['permissions']);
        foreach (['permissions', 'scope', 'organizer_ids', 'event_ids'] as $field) {
            $this->assertSame($expected[$field], $data[$field]);
        }
    }

    public function test_a_session_cannot_describe_a_key(): void
    {
        [$owner, $accountId] = $this->createAccountOwner();
        $this->createApiKey($owner, $accountId);

        $this->getJson('/api-key', $this->headersFor($owner, $accountId))->assertUnauthorized();
    }

    public function test_the_route_requires_authentication(): void
    {
        $this->getJson('/api-key')->assertUnauthorized();
    }

    public function test_expired_and_revoked_keys_cannot_describe_themselves(): void
    {
        [$owner, $accountId] = $this->createAccountOwner();
        $key = $this->createApiKey($owner, $accountId);
        DB::table('personal_access_tokens')->where('account_id', $accountId)->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api-key', $this->apiKeyHeaders($key))->assertUnauthorized();

        $revoked = $this->createApiKey($owner, $accountId);
        DB::table('personal_access_tokens')->where('account_id', $accountId)->delete();
        $this->getJson('/api-key', $this->apiKeyHeaders($revoked))->assertUnauthorized();
    }
}
