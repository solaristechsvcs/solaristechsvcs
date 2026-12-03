# Solaris Tech Service LLC

A responsive PHP company landing page and portfolio with optional Solaris ID sign-in. The public page works before Solaris ID is configured. No database is required.

## Install on cPanel

1. In **MultiPHP Manager**, select the latest available patched PHP 8.6 release for the domain. Where 8.6 is unavailable, use the latest patched PHP 8.5 release. The application requires at least PHP 8.5.12. PHP 8.5.12 addressed CVE-2026-109618 and CVE-2026-109619, and PHP 8.6 received the fixes before its stable release. Check the host's actual PHP package and keep it updated. See [PHP downloads](https://www.php.net/downloads.php) and the [PHP 2026 release archive](https://www.php.net/archive/2026.php).
2. In **Domains**, find the site's document root and enable **Force HTTPS Redirect** with a valid certificate. Serve the site from the root of its HTTPS hostname. Set PHP to log production errors with display_errors off, and enable cURL, OpenSSL and sessions. Use a cURL build with libcurl 7.85 or newer for CURLOPT_PROTOCOLS_STR.
3. Upload the **contents** of public/ into the document root, normally /home/USERNAME/public_html. Copy solaris-private/ beside that document root, as /home/USERNAME/solaris-private. Keep it outside every domain's web root. For an addon domain with a different directory layout, adjust PRIVATE_DIR in bootstrap.php to point to your private directory by absolute filesystem path. Keep the repository checkout and any archive outside the document root.
4. Open the landing page over HTTPS and verify the project links. Edit the portfolio list in public/index.php if product names, descriptions or URLs change.

## Connect Solaris ID

1. In the existing Solaris ID Keycloak realm, create an **OpenID Connect** client named solaris-website, or choose another client ID and use it below. Enable **Client authentication** and **Standard flow**. Disable **Direct access grants**, **Implicit flow** and **Service accounts**. Require PKCE **S256**, select **RS256** for ID token signatures, and use the client secret authentication method. Use the profile client scope for display names.
2. Add one exact **Valid redirect URI** for the site's canonical HTTPS origin. For example, register https://your-solaris-site.example/identity.php?action=callback. Replace the example hostname with the hostname visitors will use. Redirect aliases to that canonical hostname at the web server or CDN.
3. From the private directory, run Composer using the same PHP release as the website. On a host with cPanel Terminal, run:

       cd ~/solaris-private
       composer install --no-dev --optimize-autoloader
       composer audit

   The first install resolves dependencies and creates composer.lock. On a host without Composer, run these commands on a compatible trusted machine and upload vendor/ and composer.lock to the private directory. Keep the generated lock file for repeatable installations.
4. Copy config.example.php to config.php **inside the private directory**. Set origin to the canonical site URL, issuer to the exact HTTPS realm issuer published in Keycloak's OpenID discovery document, and client_id and client_secret to the client's settings. Restrict file access to the hosting account where the PHP handler permits it. Keep config.php and the secret out of GitHub.
5. Test on the deployed site. Select **Solaris ID**, sign in, and confirm your account name appears. Select **Sign out** and confirm the website session ends. Sign-out is local to this website, so the Keycloak SSO session can still be active for other Solaris services.

The login exchanges an authorization code with PKCE and validates the signed ID token against the realm's RSA signing keys. The website keeps its own short-lived session and discards the provider tokens after the callback. If a CDN sits in front of the site, keep PHP responses out of shared caches and limit access to callback query strings in logs.
