<?php

declare(strict_types=1);

namespace MageSuite\Sso\Test\Integration\Plugin\Magento\User\Model\User;

class GoogleIdentityCheckTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\User\Model\ResourceModel\User\CollectionFactory $userCollectionFactory;
    protected ?\Magento\Backend\Model\Auth\Session $authSession;
    protected ?\MageSuite\Sso\Service\SsoUserProvider $ssoUserProviderMock;
    protected ?\MageSuite\Sso\Model\SsoSessionManager $ssoSessionManager;
    protected ?\Magento\Framework\App\RequestInterface $request;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->userCollectionFactory = $objectManager->get(\Magento\User\Model\ResourceModel\User\CollectionFactory::class);
        $this->authSession = $objectManager->get(\Magento\Backend\Model\Auth\Session::class);
        $this->ssoUserProviderMock = $this->getMockBuilder(\MageSuite\Sso\Service\SsoUserProvider::class)->onlyMethods(['resolveEmailAddress'])->setConstructorArgs(
            [
                $objectManager->get(\Google\ClientFactory::class),
                $objectManager->get(\Google\Service\Oauth2Factory::class),
                $objectManager->get(\MageSuite\Sso\Helper\Configuration::class),
                $objectManager->get(\Magento\Framework\App\RequestInterface::class),
                $objectManager->get(\Magento\Backend\Model\UrlInterface::class),
                $objectManager->get(\Magento\User\Model\ResourceModel\User\CollectionFactory::class),
                $objectManager->get(\MageSuite\Sso\Model\Validator\SsoUserValidator::class),
                $objectManager->get(\Magento\Framework\Encryption\EncryptorInterface::class)
            ]
        )->getMock();
        
        $objectManager->addSharedInstance(
            $this->ssoUserProviderMock,
            \MageSuite\Sso\Service\SsoUserProvider::class,
            true
        );

        $this->ssoSessionManager = $objectManager->get(\MageSuite\Sso\Model\SsoSessionManager::class);
        $this->request = $objectManager->get(\Magento\Framework\App\RequestInterface::class);
    }

    protected function getUserByUsername(string $username)
    {
        $user = $this->userCollectionFactory->create()->addFieldToFilter('username', $username)->getFirstItem();
        if (!$user->getId()) {
            $this->fail(sprintf('User %s does not exists', $username));
        }

        return $user;
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea adminhtml
     * @magentoDataFixture MageSuite_Sso::Test/Integration/_files/admin_user.php
     * @magentoConfigFixture default/sso/general/is_enabled 1
     * @magentoConfigFixture default/sso/general/whitelisted_email_domains sso.com
     */
    public function testItPassIdentityCheckWhenUserIsLoggedBySso()
    {
        $this->request->setParams([
            'code' => 'test_code',
        ]);
        $this->ssoUserProviderMock->method('resolveEmailAddress')->willReturn($this->getUserByUsername('mgsadmin')->getEmail());

        $this->expectNotToPerformAssertions();
        $this->ssoSessionManager->loginUser();

        $user = $this->authSession->getUser();
        try {
            $user->performIdentityCheck($this->ssoSessionManager->getSsoToken());
        } catch (\Magento\Framework\Exception\State\UserLockedException | \Magento\Framework\Exception\AuthenticationException $e) {
            $this->fail('SSO user should pass identity check');
        }
    }

     /**
      * @magentoDbIsolation enabled
      * @magentoAppIsolation enabled
      * @magentoAppArea adminhtml
      * @magentoDataFixture MageSuite_Sso::Test/Integration/_files/admin_user.php
      */
    public function testItNotPassIdentityCheckWhenUserUsesStandardLogin()
    {
        $user = $this->getUserByUsername('mgsadmin_no_sso');

        $this->expectException(\Magento\Framework\Exception\AuthenticationException::class);
        $this->expectExceptionMessage('The password entered for the current user is invalid');
        $user->performIdentityCheck('111');
    }
}
