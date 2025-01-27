<?php
$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
$userFactory = $objectManager->get(\Magento\User\Model\UserFactory::class);
$encryptor = $objectManager->get(\Magento\Framework\Encryption\EncryptorInterface::class);

$adminUserData = [
    'username' => 'mgsadmin',
    'firstname' => 'Mgs',
    'lastname' => 'Admin',
    'email' => 'mgsadmin@example.com',
    'password' => $encryptor->getHash('password123', true),
    'is_active' => 1,
    'role_id' => 1
];

$adminUser = $userFactory->create();
$adminUser->setData($adminUserData);
$adminUser->save();
