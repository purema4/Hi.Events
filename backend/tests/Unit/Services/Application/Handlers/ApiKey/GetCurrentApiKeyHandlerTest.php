<?php

namespace Tests\Unit\Services\Application\Handlers\ApiKey;

use HiEvents\Exceptions\UnauthorizedException;
use HiEvents\Repository\Interfaces\PersonalAccessTokenRepositoryInterface;
use HiEvents\Services\Application\Handlers\ApiKey\GetCurrentApiKeyHandler;
use HiEvents\Services\Domain\Auth\AuthUserService;
use Mockery;
use Tests\TestCase;

class GetCurrentApiKeyHandlerTest extends TestCase
{
    public function test_no_key_is_looked_up_without_an_authenticated_key_id(): void
    {
        $auth = Mockery::mock(AuthUserService::class);
        $auth->shouldReceive('getAuthenticatedApiKeyId')->once()->andReturnNull();
        $keys = Mockery::mock(PersonalAccessTokenRepositoryInterface::class);
        $keys->shouldNotReceive('findFirstWhere');

        $this->expectException(UnauthorizedException::class);
        (new GetCurrentApiKeyHandler($auth, $keys))->handle();
    }

    public function test_the_key_must_still_exist_for_the_same_account_and_member(): void
    {
        $auth = Mockery::mock(AuthUserService::class);
        $auth->shouldReceive('getAuthenticatedApiKeyId')->once()->andReturn(12);
        $auth->shouldReceive('getAuthenticatedUserId')->once()->andReturn(34);
        $auth->shouldReceive('getAuthenticatedAccountId')->once()->andReturn(56);
        $keys = Mockery::mock(PersonalAccessTokenRepositoryInterface::class);
        $keys->shouldReceive('findFirstWhere')->once()->with([
            'id' => 12,
            'tokenable_id' => 34,
            'account_id' => 56,
            ['oauth_connection_id', 'null', null],
        ])->andReturnNull();

        $this->expectException(UnauthorizedException::class);
        (new GetCurrentApiKeyHandler($auth, $keys))->handle();
    }
}
