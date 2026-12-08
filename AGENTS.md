# MageSuite_Sso

## Overview

- Module: `MageSuite_Sso`
- Namespace: `MageSuite\Sso`
- Package: `creativestyle/magesuite-sso`
- GitLab repo: `magesuite/sso`
- Project: reusable MageSuite module
- Depends on:
  - `google/apiclient` (composer): OAuth 2.0 client and the `Oauth2` userinfo service
  - `Magento_User`: admin user model, identity check, `recordLogin()`
  - `Magento_TwoFactorAuth`: 2FA is granted for SSO sessions
  - `Magento_Backend`, `Magento_Ui` (not declared in `module.xml`): auth session, admin URL builder, `Ui\Component\Form\Element\Hidden::NAME`
- Admin config: MageSuite tab, section `sso` (default scope only)
- ACL: `MageSuite_Sso::config`
- Config reader: `Helper/Configuration.php`

## Summary

Adds "Sign in with Google" to the Magento admin login page: Google OAuth 2.0 resolves the account's email, which is matched to an active admin user whose email domain is whitelisted, and that user is logged in without a password and with Magento 2FA granted. Whitelisted users are blocked from password login, their admin session lifetime is capped at one hour (Redis sessions), forced password change is skipped, and admin "current password" checks are satisfied by a per-session SSO token.

## Features

### 1. Google login flow (MGS-5372, KRA-2133, MGS-5803)

- Why: manage agency admin accounts centrally through Google Workspace instead of per-project passwords and 2FA
- Entry: button `view/adminhtml/templates/sso_login_button.phtml` in `form.buttons` of `adminhtml_auth_login` (`ifconfig="sso/general/is_enabled"`, view model `ViewModel/GoogleAccountData.php`); callback route `sso/sso/index` (`etc/adminhtml/routes.xml`) -> `Controller/Adminhtml/Sso/Index.php`
- Config: `sso/general/is_enabled` (no default, off), `client_id`, `client_secret` (obscure, encrypted), `application_name` (default `Login to Magesuite SSO`), `whitelisted_email_domains` (default `creativestyle.pl,creativestyle.de`, no admin field)
- Logic:
  - `Service/SsoUserProvider.php` exchanges `code` for a token, reads the email from Google userinfo, loads the active admin user with that email and validates it with `Model/Validator/SsoUserValidator.php` (module enabled + email domain in the whitelist)
  - `Service/Authentication.php` sets the user on `Backend\Model\Auth\Session`, stores `sso_token` (hash of the auth code) in the session, calls `processLogin()` and `recordLogin()` (MGS-5803: "last logged in" was not updated) and `TfaSessionInterface::grantAccess()`
  - errors become an admin message; the controller always redirects to `admin/dashboard/index`
- Gotchas:
  - redirect URI is the admin URL `sso/sso/index` with the secret key turned off; it must be registered in the Google OAuth client
  - the controller implements only `HttpGetActionInterface` (not `Backend\App\Action`) so it is reachable before login; no OAuth `state` parameter is sent or checked
  - login bypasses `Magento\Backend\Model\Auth::login()`, so its events and plugins do not run; Magento_Security creates the admin session record lazily on the next request
  - whitelisted domains can only be changed via `config:set` / `config.xml`; all config is read at default scope

### 2. Restrictions for whitelisted users

- Entry (all `etc/adminhtml/di.xml`):
  - `Plugin/Magento/User/Model/User/PreventStandardLogin.php`, `beforeVerifyIdentity` on `Magento\User\Model\User`, sortOrder 10: whitelisted users cannot log in with a password while SSO is enabled
  - `Plugin/Magento/Framework/Session/SaveHandler/Redis/Config/LimitSsoSession.php`, `afterGetLifetime`, sortOrder 10: 3600 s session lifetime for SSO sessions
  - `Plugin/Magento/User/Model/Backend/Config/ObserverConfig/SsoDisableForcedPasswordChange.php`, `afterIsPasswordChangeForced`, sortOrder 10
- Gotchas:
  - the session cap applies only with Redis session storage
  - the plugins are adminhtml-only: in `webapi_rest` a whitelisted user can still obtain an admin token with a password

### 3. Identity check with the SSO token (MGS-5372)

- Why: SSO users have no known password, but admin forms (user, role, integration, own account) require "Your Password"
- Entry: `Plugin/Magento/Backend/Block/Widget/Form/Generic/UpdatePasswordFieldForSsoUser.php`, `beforeGetFormHtml` on `Magento\Backend\Block\Widget\Form\Generic` (sortOrder 10) -> `Service/ReplacePasswordWithGoogleAuthNotice.php`; `Plugin/Magento/User/Model/User/GoogleIdentityCheck.php`, `aroundPerformIdentityCheck` (sortOrder 20)
- Logic:
  - for SSO sessions, the `current_password` field in `current_user_verification_fieldset` becomes hidden with the session's `sso_token` as value, plus a notice block (`Block/Adminhtml/Sso/AuthNotice.php`)
  - `performIdentityCheck()` passes when the submitted value equals the session token, without calling the original method
- Gotchas:
  - the token is printed into the form HTML, so re-authentication is effectively off for SSO sessions (by design)

## Tests

- `Test/Integration/Model/SsoSessionManagerTest.php`: login of a whitelisted user, rejection of a non-whitelisted domain (Google client mocked)
- `Test/Integration/Plugin/Magento/User/Model/User/GoogleIdentityCheckTest.php`: identity check with SSO token, standard check for password users
- Run as in `mgs-cli` with `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-sso/Test/Integration/`
- Not covered: password-login block, session lifetime, forced password change, form field replacement
