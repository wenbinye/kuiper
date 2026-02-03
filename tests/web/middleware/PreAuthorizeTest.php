<?php

declare(strict_types=1);

namespace kuiper\web\test\middleware;

use kuiper\web\exception\HttpUnauthorizedException;
use kuiper\web\middleware\PreAuthorize;
use kuiper\web\security\AclInterface;
use kuiper\web\security\PermissionEvaluator;
use kuiper\web\security\SecurityContext;
use kuiper\web\security\UserIdentity;
use kuiper\web\test\WebTestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;

/**
 * PreAuthorize 中间件单元测试.
 *
 * 测试基于角色的访问控制中间件的功能。
 */
class PreAuthorizeTest extends WebTestCase
{
    use ProphecyTrait;

    /**
     * 测试已授权用户通过必需权限验证.
     */
    public function testProcessWithAuthorizedUserPassesRequiredAuthorities(): void
    {
        // Arrange
        $request = $this->createServerRequest();
        $response = $this->createResponse();
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn($response);

        $user = $this->createMockUserIdentity(1, 'admin', ['admin']);
        $acl = $this->prophesize(AclInterface::class);
        $securityContext = $this->prophesize(SecurityContext::class);

        $securityContext->getIdentity($request)->willReturn($user);
        $acl->isAllowed($user, ['admin'])->willReturn(true);

        $middleware = new PreAuthorize($acl->reveal(), ['admin'], []);

        // Act
        $result = $middleware->process($request, $handler);

        // Assert
        $this->assertSame($response, $result);
    }

    /**
     * 测试无权限用户抛出禁止访问异常.
     */
    public function testProcessWithUnauthorizedUserThrowsForbiddenException(): void
    {
        // Arrange
        $request = $this->createServerRequest();
        $handler = $this->createMock(RequestHandlerInterface::class);

        $user = $this->createMockUserIdentity(1, 'user', ['user']);
        $acl = $this->prophesize(AclInterface::class);
        $securityContext = $this->prophesize(SecurityContext::class);

        $securityContext->getIdentity($request)->willReturn($user);
        $acl->isAllowed($user, ['admin'])->willReturn(false);

        $middleware = new PreAuthorize($acl->reveal(), ['admin'], []);

        // Assert & Act
        $this->expectException(HttpForbiddenException::class);
        $middleware->process($request, $handler);
    }

    /**
     * 测试游客用户抛出未授权异常.
     */
    public function testProcessWithGuestUserThrowsUnauthorizedException(): void
    {
        // Arrange
        $request = $this->createServerRequest();
        $handler = $this->createMock(RequestHandlerInterface::class);

        $acl = $this->prophesize(AclInterface::class);
        $securityContext = $this->prophesize(SecurityContext::class);

        $securityContext->getIdentity($request)->willReturn(null);

        $middleware = new PreAuthorize($acl->reveal(), ['admin'], []);

        // Assert & Act
        $this->expectException(HttpUnauthorizedException::class);
        $middleware->process($request, $handler);
    }

    /**
     * 测试任意权限验证通过（有一个匹配）.
     */
    public function testProcessWithAnyAuthoritiesOneMatchPasses(): void
    {
        // Arrange
        $request = $this->createServerRequest();
        $response = $this->createResponse();
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn($response);

        $user = $this->createMockUserIdentity(1, 'editor', ['editor']);
        $acl = $this->prophesize(AclInterface::class);
        $securityContext = $this->prophesize(SecurityContext::class);

        $securityContext->getIdentity($request)->willReturn($user);
        $acl->isAllowed($user, ['admin', 'editor'])->willReturn(false);
        $acl->isAllowed($user, ['user', 'editor'])->willReturn(true);

        $middleware = new PreAuthorize($acl->reveal(), [], ['admin', 'editor', 'user']);

        // Act
        $result = $middleware->process($request, $handler);

        // Assert
        $this->assertSame($response, $result);
    }

    /**
     * 测试空权限数组不进行验证.
     */
    public function testProcessWithEmptyAuthoritiesSkipsValidation(): void
    {
        // Arrange
        $request = $this->createServerRequest();
        $response = $this->createResponse();
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn($response);

        $user = $this->createMockUserIdentity();
        $acl = $this->prophesize(AclInterface::class);
        $securityContext = $this->prophesize(SecurityContext::class);

        $securityContext->getIdentity($request)->willReturn($user);

        $middleware = new PreAuthorize($acl->reveal(), [], []);

        // Act
        $result = $middleware->process($request, $handler);

        // Assert
        $this->assertSame($response, $result);
        // 确保 ACL 未被调用
        $acl->isAllowed(Argument::cetera())->shouldNotHaveBeenCalled();
    }
}
