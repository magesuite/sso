<?php

declare(strict_types=1);

namespace MageSuite\Sso\Service;

class LoginManagement
{
    public const CLIENT_SCOPE = 'email';

    protected ?\Google_Client $client = null;

    public function __construct(
        protected \Google_Client $googleClientFactory,
        protected \Google\Service\Oauth2 $googleOauth2Service,
        protected \MageSuite\Sso\Helper\Configuration $configuration,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \MageSuite\Sso\Service\Authentication $authentication,
        protected \Magento\Backend\Model\UrlInterface $urlBuilder,
        protected \MageSuite\Sso\Model\ResourceModel\GetAllowSsoForAdminUser $getAllowSsoForAdminUser
    ) {
    }

    public function execute(): bool
    {
        $code = $this->request->getParam('code');

        if (!isset($code)) {
            return false;
        }

        $email = $this->getUserEmail($code);

        if (!$email) {
            return false;
        }

        if (!$this->getAllowSsoForAdminUser->execute($email)) {
            return false;
        }

        return $this->authentication->execute($email);
    }

    public function getUserEmail(string $code): ?string
    {
        $client = $this->getClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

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

        $this->client->setAccessToken($token['access_token']);

        $google_oauth = new \Google_Service_Oauth2($this->client);
        $google_account_info = $google_oauth->userinfo->get();

        return $google_account_info->email;
    }

    public function getClient(): ?\Google_Client
    {
        if ($this->client === null) {
            $this->initClient();
        }

        return $this->client;
    }

    protected function initClient(): void
    {
        $this->client = new \Google_Client();
        $this->client->setApplicationName($this->configuration->getApplicationName());
        $this->client->setClientId($this->configuration->getGoogleClientId());
        $this->client->setClientSecret($this->configuration->getGoogleClientSecret());
        $this->client->setRedirectUri($this->getRedirectUri());
        $this->client->addScope(self::CLIENT_SCOPE);
    }

    protected function getRedirectUri(): string
    {
        $url = $this->urlBuilder->turnOffSecretKey()->getUrl('sso/sso/index');
        $this->urlBuilder->turnOnSecretKey();

        return $url;
    }
}
