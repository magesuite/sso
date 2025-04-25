<?php

declare(strict_types=1);

namespace MageSuite\Sso\Service;

class SsoUserProvider
{
    public const CLIENT_SCOPE = 'email';

    protected ?\Google\Client $client = null;
    protected ?\Google\Service\Oauth2 $oauthService = null;
    protected ?\Magento\User\Api\Data\UserInterface $resolvedUser = null;

    public function __construct(
        protected \Google\ClientFactory $googleClientFactory,
        protected \Google\Service\Oauth2Factory $googleOauth2Factory,
        protected \MageSuite\Sso\Helper\Configuration $configuration,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Backend\Model\UrlInterface $urlBuilder,
        protected \Magento\User\Model\ResourceModel\User\CollectionFactory $userCollectionFactory,
        protected \MageSuite\Sso\Model\Validator\SsoUserValidator $ssoUserValidator,
        protected \Magento\Framework\Encryption\EncryptorInterface $encryptor
    ) {
    }

    public function get(): \Magento\User\Api\Data\UserInterface
    {
        if (!$this->resolvedUser) {
            try {
                $email = $this->resolveEmailAddress();
            } catch (\Exception $e) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Unable to resolve user: %1', $e->getMessage()));
            }

            $user = $this->userCollectionFactory->create()
                ->addFieldToFilter('email', $email)
                ->addFilter('is_active', 1)
                ->setPageSize(1)
                ->getFirstItem();

            if (!$this->ssoUserValidator->validate($user)) {
                throw new \Magento\Framework\Exception\AuthenticationException(
                    __('User is not allowed to use SSO login.')
                );
            }

            $ssoToken = $this->encryptor->getHash($this->getAuthCode());
            $user->setSsoToken($ssoToken);

            $this->resolvedUser = $user;
        }

        return $this->resolvedUser;
    }

    protected function getAuthCode(): string
    {
        $code = $this->request->getParam('code');
        if (empty($code)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Authorization code is missing.'));
        }

        return $code;
    }

    protected function resolveEmailAddress(): ?string
    {
        $code = $this->getAuthCode();
        $token = $this->getClient()->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Error fetching access token: %1', $token['error_description'] ?? $token['error'])
            );
        }

        if (!isset($token['access_token'])) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Access token not found in the response.')
            );
        }

        $this->getClient()->setAccessToken($token['access_token']);

        try {
            return $this->getOauthService()->userinfo->get()->getEmail();
        } catch (\Exception $e) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Error fetching user info: %1', $e->getMessage())
            );
        }
    }

    protected function getOauthService(): \Google\Service\Oauth2
    {
        if ($this->oauthService === null) {
            $this->oauthService = $this->googleOauth2Factory->create([
                'clientOrConfig' => $this->getClient()
            ]);
        }

        return $this->oauthService;
    }
    public function getClient(): ?\Google\Client
    {
        if ($this->client === null) {
            $this->client = $this->googleClientFactory->create();
            $this->client->setApplicationName($this->configuration->getApplicationName());
            $this->client->setClientId($this->configuration->getGoogleClientId());
            $this->client->setClientSecret($this->configuration->getGoogleClientSecret());
            $this->client->setRedirectUri($this->getRedirectUri());
            $this->client->addScope(self::CLIENT_SCOPE);
        }

        return $this->client;
    }

    protected function getRedirectUri(): string
    {
        $url = $this->urlBuilder->turnOffSecretKey()->getUrl('sso/sso/index');
        $this->urlBuilder->turnOnSecretKey();

        return $url;
    }
}
