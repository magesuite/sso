<?php

declare(strict_types=1);

namespace MageSuite\Sso\Helper;

class Configuration
{
    public const XML_PATH_SSO_GENERAL_IS_ENABLED = 'sso/general/is_enabled';
    public const XML_PATH_SSO_GENERAL_GOOGLE_CLIEND_ID = 'sso/general/client_id';
    public const XML_PATH_SSO_GENERAL_CLIENT_SECRET = 'sso/general/client_secret';
    public const XML_PATH_SSO_GENERAL_APPLICATION_NAME = 'sso/general/application_name';
    public const XML_PATH_SSO_GENERAL_WHITELISTED_EMAIL_DOMAINS = 'sso/general/whitelisted_email_domains';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        protected \Magento\Framework\Encryption\EncryptorInterface $encryptor
    ) {}

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SSO_GENERAL_IS_ENABLED);
    }

    public function getGoogleClientId(): string
    {
        return (string)$this->scopeConfig->getValue(self::XML_PATH_SSO_GENERAL_GOOGLE_CLIEND_ID);
    }

    public function getGoogleClientSecret(): string
    {
        return $this->encryptor->decrypt($this->scopeConfig->getValue(self::XML_PATH_SSO_GENERAL_CLIENT_SECRET));
    }

    public function getApplicationName(): string
    {
        return (string)$this->scopeConfig->getValue(self::XML_PATH_SSO_GENERAL_APPLICATION_NAME);
    }

    public function getWhitelistedEmailDomains(): array
    {
        return explode(',', (string)$this->scopeConfig->getValue(self::XML_PATH_SSO_GENERAL_WHITELISTED_EMAIL_DOMAINS));
    }
}
