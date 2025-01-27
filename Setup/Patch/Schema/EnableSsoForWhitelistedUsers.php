<?php

declare(strict_types=1);

namespace MageSuite\Sso\Setup\Patch\Schema;

class EnableSsoForWhitelistedUsers implements \Magento\Framework\Setup\Patch\SchemaPatchInterface
{
    public function __construct(
        protected \Magento\Framework\Setup\SchemaSetupInterface $schemaSetup,
        protected \MageSuite\Sso\Helper\Configuration $configuration
    ) {
    }

    public function apply()
    {
        $this->schemaSetup->startSetup();

        foreach ($this->configuration->getWhitelistedEmailDomains() as $whitelistedEmailDomain) {
            $this->schemaSetup->getConnection()->update(
                $this->schemaSetup->getTable('admin_user'),
                ['allow_single_sign_on' => 1],
                ["email LIKE ?" => '%'.$whitelistedEmailDomain]
            );
        }

        $this->schemaSetup->endSetup();
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
