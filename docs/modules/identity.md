# Identity

Who may use the application. People sign in with Authentik (OpenID Connect) and keep a session; the API and the
MCP endpoint take a key. No user is stored: the session holds whom Authentik vouched for.

## Sign-in

1. A page needs `ROLE_MEMBER`. A visitor without a session is sent to `/login` (`identity_login`); the page asked for
   is remembered.
2. `/login` starts a `SignInAttempt` — a random state and a PKCE verifier, kept in the session (`SignInSession`) —
   and redirects to Authentik's authorization endpoint (scopes `openid email profile`, `S256` challenge).
3. Authentik sends the browser back to `/login/callback` (`identity_callback`). `OidcAuthenticator` takes the attempt
   out of the session (an answer can be used once), checks the state, and `OidcProvider` exchanges the code at the
   token endpoint (client secret, PKCE verifier) and reads `userinfo` with the access token.
4. `Application\Admission` lets in members of `OIDC_ALLOWED_GROUP` only (Authentik's `groups` claim, part of the
   `profile` scope). Anyone else gets 403 and the "access denied" page; a failed exchange gets 401 and a retry link.
5. The session keeps an `IdentityUser` (subject, email, name). `/logout` (POST, CSRF-protected) ends it. Removing
   someone from the group takes effect at their next sign-in.

The ID token is not used: both answers come from Authentik over TLS, which OpenID Connect Core 3.1.3.7 accepts in place
of checking its signature. Discovery (`<issuer>/.well-known/openid-configuration`) is cached for an hour; its
`issuer` must equal `OIDC_ISSUER`, and every endpoint must be HTTPS.

Sessions live in Redis under `inventory:session:<id>` (`Shared\Infrastructure\Session\RedisSessionHandler`), cookie
`coins_session`: HTTP-only, `SameSite=Lax`, secure on HTTPS, ended with the browser, 12 hours at most.

## Local development

`/dev/login` (`Presentation/Dev/DevLoginController`) signs in as a fixed "Developer" without Authentik. It is guarded
twice: the route is defined in `config/routes/dev.yaml` under `when@dev`, so it exists only in the dev environment, and
the controller itself answers 404 in any other. `config/packages/security.yaml` lets the path through the firewall; in
test and production there is nothing behind it. `DevLoginRouteTest` checks that it is a 404 outside dev.

## API key

`/api/*` and `/_mcp` sit in the stateless `api` firewall: `ApiKeyAuthenticator` wants
`Authorization: Bearer <API_KEY>`, compares it in constant time and answers 401 with `WWW-Authenticate: Bearer`
otherwise. An empty `API_KEY` refuses every call. `/api/maintenance/health` stays open for the probes. The key gives
`ROLE_API` and opens no page.

## Configuration

| Variable | Meaning |
|---|---|
| `OIDC_ISSUER` | Authentik's "OpenID Configuration Issuer" of the application, e.g. `https://auth.example.com/application/o/coins-inventory/` |
| `OIDC_CLIENT_ID`, `OIDC_CLIENT_SECRET` | The confidential client of the Authentik OAuth2/OpenID provider |
| `OIDC_ALLOWED_GROUP` | The Authentik group whose members may sign in |
| `API_KEY` | The key of the API and the MCP endpoint |
| `TRUSTED_PROXIES` | Optional; defaults to private subnets, so the callback URL is built from the ingress's `X-Forwarded-*` |

In Authentik: an OAuth2/OpenID provider, client type confidential, redirect URI `<application URL>/login/callback`,
the default scopes `openid`, `email`, `profile`; an application bound to it; and the group.

## Tests

`config/services_test.yaml` puts `tests/Modules/Identity/Fixture/FakeAuthentik.php` behind the identity HTTP client:
discovery, the token endpoint (only `good-code`) and userinfo with configurable groups. `SignInTest` walks the whole
trip, `ApiKeyTest` the key; `RedisWebTestCase::signIn()` logs a page test in directly.
