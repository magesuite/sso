<?php

declare(strict_types=1);

namespace MageSuite\Sso\Service;

class Authentication
{
    public function __construct(
        protected \Magento\Backend\Model\Auth\Session $authSession,
        protected \Magento\Framework\App\ResourceConnection $resourceConnection,
        protected \Magento\User\Model\UserFactory $userFactory,
        protected \Magento\User\Model\ResourceModel\User\CollectionFactory $userCollectionFactory
    ) {
    }

    public function execute(string $email): bool
    {
        $this->loginAdminUserByEmail($email);

        return true;
    }

    public function loginAdminUserByEmail(string $email): void
    {
        $user = $this->getAdminUserByEmail($email);

        if (!$user->getId()) {
            throw new \Magento\Framework\Exception\NoSuchEntityException(__('Admin user with the specified email does not exist.'));
        }

        if (!$user->getIsActive()) {
            throw new \Magento\Framework\Exception\AuthenticationException(__('The admin user is inactive.'));
        }

        $this->authSession->setUser($user);
        $this->authSession->processLogin();
    }

    protected function getAdminUserByEmail(string $email): \Magento\Framework\DataObject
    {
        $collection = $this->userCollectionFactory->create();
        $collection->addFilter('email', $email);

        return $collection->getFirstItem();
    }
}
