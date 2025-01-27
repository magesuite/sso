<?php

declare(strict_types=1);

namespace MageSuite\Sso\Model\ResourceModel;

class GetAllowSsoForAdminUser
{
    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection
    ) {
    }

    public function execute(string $email): bool
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName('admin_user');

        $select = $connection->select()
            ->from($tableName, ['allow_single_sign_on'])
            ->where('email = :email');

        $bind = [':email' => $email];

        return (bool)$connection->fetchOne($select, $bind);
    }
}
