<?php

declare(strict_types=1);

namespace MageSuite\Sso\Test\Integration\Service;

class AuthenticationTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\Sso\Service\Authentication $authentication;
    protected ?\Magento\Backend\Model\Auth $magentoAuth;

    protected function setUp(): void
    {
        $objectManager = \Magento\TestFramework\ObjectManager::getInstance();
        $this->authentication = $objectManager->get(\MageSuite\Sso\Service\Authentication::class);
        $this->magentoAuth = $objectManager->get(\Magento\Backend\Model\Auth::class);
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoAppArea adminhtml
     * @magentoDataFixture MageSuite_Sso::Test/Integration/_files/admin_user.php
     */
    public function testExecuteAdminLogin(): void
    {
        $this->authentication->execute('mgsadmin@example.com');

        $loggedInUser = $this->magentoAuth->getUser();

        $this->assertNotNull($loggedInUser, 'Admin user is not logged in.');
        $this->assertEquals('mgsadmin', $loggedInUser->getUsername(), 'Logged in admin username does not match.');
    }
}
