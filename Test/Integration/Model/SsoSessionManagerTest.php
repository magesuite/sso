<?php

declare(strict_types=1);

namespace MageSuite\Sso\Test\Integration\Model;

class SsoSessionManagerTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager;
    protected ?\Google\Client $googleClientMock;
    protected ?\Google\Service\Oauth2 $googleOauthServiceMock;
    protected ?\Google\Service\Oauth2\Resource\Userinfo $userInfoResourceMock;
    protected ?\Google\Service\Oauth2\Userinfo $userInfoMock;
    protected ?\Magento\Framework\App\RequestInterface $request;
    protected ?\MageSuite\Sso\Service\SsoUserProvider $ssoUserProvider;
    protected ?\Magento\Backend\Model\Auth\Session $authSession;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

        $this->googleClientMock = $this->createMock(\Google\Client::class);
        $this->googleOauthServiceMock = $this->createMock(\Google\Service\Oauth2::class);

        $googleClientFactoryMock = $this->createMock(\Google\ClientFactory::class);
        $googleOauth2FactoryMock = $this->createMock(\Google\Service\Oauth2Factory::class);

        $objectManager->addSharedInstance(
            $googleClientFactoryMock,
            \Google\ClientFactory::class,
            true
        );
        $objectManager->addSharedInstance(
            $googleOauth2FactoryMock,
            \Google\Service\Oauth2Factory::class,
            true
        );

        $googleClientFactoryMock->method('create')
            ->willReturn($this->googleClientMock);
        $googleOauth2FactoryMock->method('create')
            ->willReturn($this->googleOauthServiceMock);

        $this->ssoUserProvider = $objectManager->create(\MageSuite\Sso\Service\SsoUserProvider::class, [
            'googleClientFactory' => $googleClientFactoryMock,
            'googleOauth2Factory' => $googleOauth2FactoryMock
        ]);
        $this->userInfoResourceMock = $this->createMock(\Google\Service\Oauth2\Resource\Userinfo::class);
        $this->userInfoMock = $this->createMock(\Google\Service\Oauth2\Userinfo::class);
        $this->userInfoResourceMock->method('get')->willReturn($this->userInfoMock);

        $this->googleOauthServiceMock->userinfo = $this->userInfoResourceMock;

            $objectManager->addSharedInstance(
            $this->ssoUserProvider,
            \MageSuite\Sso\Service\SsoUserProvider::class,
            true
        );

        $this->ssoSessionManager = $objectManager->get(\MageSuite\Sso\Model\SsoSessionManager::class);
        $this->request = $objectManager->get(\Magento\Framework\App\RequestInterface::class);
        $this->authSession = $objectManager->get(\Magento\Backend\Model\Auth\Session::class);
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea adminhtml
     * @magentoDataFixture MageSuite_Sso::Test/Integration/_files/admin_user.php
     * @magentoConfigFixture default/sso/general/is_enabled 1
     * @magentoConfigFixture default/sso/general/whitelisted_email_domains sso.com
     */
    public function testItLoginSsoUser(): void
    {
        $this->request->setParams([
            'code' => 'test_code',
        ]);
        $this->googleClientMock->method('fetchAccessTokenWithAuthCode')->with('test_code')
            ->willReturn([
                'access_token' => 'test_access_token',
                'expires_in' => 3600,
                'scope' => \MageSuite\Sso\Service\SsoUserProvider::CLIENT_SCOPE,
                'token_type' => 'Bearer',
            ]);

        $this->userInfoMock->method('getEmail')->willReturn('mgsadmin@sso.com');

        $this->ssoSessionManager->loginUser();

        $this->assertTrue($this->authSession->isLoggedIn());
        $this->assertTrue($this->ssoSessionManager->isLoggedBySso());
        $this->assertEquals('mgsadmin', $this->authSession->getUser()->getUsername());
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea adminhtml
     * @magentoDataFixture MageSuite_Sso::Test/Integration/_files/admin_user.php
     * @magentoConfigFixture default/sso/general/is_enabled 1
     * @magentoConfigFixture default/sso/general/whitelisted_email_domains sso.com
     */
    public function testItNotAllowUseSsoWithNonWhitelistedDomain(): void
    {
        $this->request->setParams([
            'code' => 'test_code',
        ]);

        $this->googleClientMock->method('fetchAccessTokenWithAuthCode')->with('test_code')
            ->willReturn([
                'access_token' => 'test_access_token',
                'expires_in' => 3600,
                'scope' => \MageSuite\Sso\Service\SsoUserProvider::CLIENT_SCOPE,
                'token_type' => 'Bearer',
            ]);

        $this->userInfoMock->method('getEmail')->willReturn('mgsadmin_no_sso@example.com');

        $this->expectExceptionMessage('User is not allowed to use SSO login.');
        $this->ssoSessionManager->loginUser();
    }
}
