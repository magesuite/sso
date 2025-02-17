<?php
use Magento\TestFramework\Helper\Bootstrap;
use Magento\User\Model\UserFactory;
use Magento\Framework\Encryption\EncryptorInterface;

$objectManager = Bootstrap::getObjectManager();
$userFactory = $objectManager->get(UserFactory::class);
$encryptor = $objectManager->get(EncryptorInterface::class);

$adminUsers = [
    [
        'username' => 'mgsadmin',
        'firstname' => 'Mgs',
        'lastname' => 'Admin',
        'email' => 'mgsadmin@example.com',
        'password' => $encryptor->getHash('password123', true),
        'is_active' => 1,
        'role_id' => 1,
        'allow_single_sign_on' => 1
    ],
    [
        'username' => 'mgsadmin_no_sso',
        'firstname' => 'Mgs',
        'lastname' => 'Admin',
        'email' => 'mgsadmin_no_sso@example.com',
        'password' => $encryptor->getHash('password123', true),
        'is_active' => 1,
        'role_id' => 1,
        'allow_single_sign_on' => 0
    ]
];

foreach ($adminUsers as $adminUserData) {
    $adminUser = $userFactory->create();
    $adminUser->setData($adminUserData);
    $adminUser->save();
}
