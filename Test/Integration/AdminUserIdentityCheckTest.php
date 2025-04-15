<?php

declare(strict_types=1);

namespace MageSuite\Sso\Test\Integration;

class AdminUserIdentityCheckTest extends \PHPUnit\Framework\TestCase
{
    private ?\Magento\User\Model\ResourceModel\User $userResource;
    private ?\Magento\Backend\Model\Auth\Session $adminSession;

    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
        $this->userResource = $objectManager->get(\Magento\User\Model\ResourceModel\User::class);
        $this->adminSession = $objectManager->get(\Magento\Backend\Model\Auth\Session::class);
    }

    /**
     * @magentoDbIsolation enabled
     * @magentoAppArea adminhtml
     * @magentoDataFixture MageSuite_Sso::Test/Integration/_files/admin_user.php
     */
    public function testAdminUserIdentityCheck(): void
    {
        $userWithSso = $this->getAdminUserByUsername('mgsadmin');
        $userWithoutSso = $this->getAdminUserByUsername('mgsadmin_no_sso');

        $this->loginAdminUser($userWithSso);
        $this->assertTrue(
            (bool)$userWithSso->performIdentityCheck('111'),
            'SSO user should pass identity check'
        );

        $this->loginAdminUser($userWithoutSso);
        try {
            $userWithoutSso->performIdentityCheck('111');
            $this->fail('Expected AuthenticationException for non-SSO user');
        } catch (\Magento\Framework\Exception\AuthenticationException $e) {
            $this->assertStringContainsString(
                'The password entered for the current user is invalid',
                $e->getMessage(),
                'Non-SSO user should fail identity check'
            );
        }
    }

    protected function getAdminUserByUsername(string $username): \Magento\User\Model\User
    {
        $user = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->create(\Magento\User\Model\User::class);
        $this->userResource->load($user, $username, 'username');

        if (!$user->getId()) {
            throw new \Exception("Admin user '$username' not found");
        }

        return $user;
    }

    protected function loginAdminUser(\Magento\User\Model\User $user): void
    {
        $this->adminSession->destroy();
        $this->adminSession->setUser($user);
        $this->adminSession->processLogin();
    }
}
