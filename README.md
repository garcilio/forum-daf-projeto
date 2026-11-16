# DAF Forum

A questions and answers forum built with Symfony 8.1 (PHP 8.4+), organised as DDD / hexagonal
(`src/Domain`, `src/Application`, `src/Infrastructure`). The same application serves a Twig web
site and, through an OAuth 2.0 server, an API.

## Getting started

```sh
docker compose up -d
docker compose exec php composer install
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

The site is at <http://localhost:8086>. Commands below use `bin/console`; run them inside the
`php` container (`docker compose exec php bin/console ...`).

Create a user and run the tests:

```sh
bin/console app:user:create "John Doe" john.doe@example.com
vendor/bin/pest
```

The integration tests that touch the database use a separate `app_test` database (every test is
rolled back). Create it once, and migrate it again after a new migration:

```sh
bin/console doctrine:database:create --env=test --if-not-exists
bin/console doctrine:migrations:migrate --env=test --no-interaction
```

## OAuth 2.0 server

The app is an OAuth 2.0 authorization server and resource server, built on
[`league/oauth2-server-bundle`](https://github.com/thephpleague/oauth2-server-bundle).
OpenID Connect is not supported.

| What | Where |
|---|---|
| Authorization endpoint (consent screen) | `GET/POST /authorize` |
| Token endpoint | `POST /token` |
| Resource server (access token required) | everything under `/api` |

- **Grants served:** `authorization_code` with PKCE (required for public clients) and
  `refresh_token`. `client_credentials`, `password` and `implicit` are disabled.
- **Two firewalls:** the web site uses the session and the form login; `/api` is stateless and
  only accepts a bearer access token.
- **Token subject:** the `sub` of a token is the user's domain `UserId`, not the email address.
- **Scopes:** `profile`, `email`, `forum:read`, `forum:write`. They are defined once, in the
  `app.oauth.scopes` parameter (`config/services.yaml`), and described for the consent screen in
  `ScopeDescriptions`. A token with scope `forum:read` gets the role `ROLE_OAUTH2_FORUM:READ`.
- **Consent:** a signed in user is asked to allow or deny each authorization request. A visitor is
  sent to sign in first and comes back to the request afterwards.

### Keys and secrets

Generate the signing key pair once per environment (the files are git-ignored):

```sh
bin/console league:oauth2-server:generate-keypair
```

`.env` only holds placeholders (`OAUTH_PASSPHRASE=ChangeMe`, `OAUTH_ENCRYPTION_KEY=ChangeMe`).
Put the real values in `.env.local`, or in the secrets vault in production, using the same
passphrase the key pair was generated with. The tests use a separate key pair committed under
`tests/Fixtures/oauth/`; it signs nothing real.

## Managing OAuth clients

A client is an application that asks users for access. Besides what the bundle stores (name,
redirect URIs, grants, scopes, secret), each client has an optional **logo URL** and **web site
URL**, which the consent screen shows so users can tell who is asking.

Clients are managed from the command line.

### Create

```sh
# A single page app: public, no secret, PKCE required
bin/console app:oauth:client:create "Forum SPA" forum-spa \
    --redirect-uri=http://localhost:5173/callback \
    --scope=profile --scope=forum:read --scope=forum:write \
    --public \
    --logo-url=https://spa.example.com/logo.svg \
    --homepage-url=https://spa.example.com

# A server side app: confidential, a secret is generated
bin/console app:oauth:client:create "Backend" backend --redirect-uri=https://backend.example.com/callback
```

| Option | Meaning |
|---|---|
| `name` (argument) | The name shown on the consent screen |
| `identifier` (argument) | Letters, digits, `.`, `_`, `-`, up to 32 characters. Generated when omitted |
| `--redirect-uri` | Where users are sent back to. Required, repeat for more than one |
| `--grant-type` | `authorization_code` and/or `refresh_token` (both by default) |
| `--scope` | Scopes the client may ask for (`profile` by default) |
| `--public` | No secret. Use it for SPAs and other apps that cannot keep one |
| `--allow-plain-text-pkce` | Allow the `plain` PKCE method (S256 only by default) |
| `--logo-url`, `--homepage-url` | `http(s)` addresses shown on the consent screen |

A confidential client's secret is printed **once**; only its hash is stored.

### Update

```sh
bin/console app:oauth:client:update forum-spa --name="Forum App" --homepage-url=https://app.example.com
bin/console app:oauth:client:update forum-spa --remove-logo
bin/console app:oauth:client:update forum-spa --add-redirect-uri=https://spa.example.com/callback \
    --remove-redirect-uri=http://localhost:5173/callback
bin/console app:oauth:client:update forum-spa --add-scope=email --remove-scope=forum:write
bin/console app:oauth:client:update forum-spa --deactivate   # or --activate
```

Available options: `--name`, `--logo-url` / `--remove-logo`, `--homepage-url` /
`--remove-homepage`, `--add-redirect-uri` / `--remove-redirect-uri`, `--add-grant-type` /
`--remove-grant-type`, `--add-scope` / `--remove-scope`, `--activate` / `--deactivate`. A client
must keep at least one redirect URI.

### Delete

```sh
bin/console app:oauth:client:delete forum-spa          # asks for confirmation
bin/console app:oauth:client:delete forum-spa --force  # does not ask
```

Deleting a client also deletes the authorization codes and tokens it was given.

### List, and clean up tokens

These come from the bundle and work with the same clients:

```sh
bin/console league:oauth2-server:list-clients
bin/console league:oauth2-server:clear-expired-tokens
```

Schedule `clear-expired-tokens` (cron or Symfony Scheduler) so expired tokens do not pile up.

## Getting a token (authorization code with PKCE)

1. The app creates a random `code_verifier` and sends the browser to:

   ```
   /authorize?response_type=code&client_id=forum-spa
       &redirect_uri=http://localhost:5173/callback
       &scope=profile%20forum:read&state=<random>
       &code_challenge=<BASE64URL(SHA256(code_verifier))>&code_challenge_method=S256
   ```

2. The user signs in, reviews the consent screen and allows or denies. The browser returns to the
   `redirect_uri` with `?code=...&state=...` (or `?error=access_denied`).

3. The app exchanges the code for tokens:

   ```sh
   curl -X POST http://localhost:8086/token \
       -d grant_type=authorization_code -d client_id=forum-spa \
       -d redirect_uri=http://localhost:5173/callback \
       -d code=<code> -d code_verifier=<code_verifier>
   ```

4. It calls the API with `Authorization: Bearer <access_token>`, and renews the token with
   `grant_type=refresh_token` when it expires.

## API

Everything under `/api` is a [JSON:API](https://jsonapi.org) 1.1 resource server, built on
[`slick/json-api-bundle`](https://github.com/slickframework/json-api-bundle) (settings in
`config/packages/slick_json_api.yaml`; the base URL for links is `JSON_API_SERVER_URL`).
Responses use `Content-Type: application/vnd.api+json`. A request needs
`Authorization: Bearer <access_token>`; the web session is not accepted.

| Endpoint | Scope | Answer |
|---|---|---|
| `GET /api/me` | `profile` (and `email` to see the email address) | The user the token was issued to, as a `users` resource |
| `GET /api/users` | `profile` (and `email` to see the email addresses); the user must be an admin | A page of the users, as `users` resources |

```sh
curl -H "Authorization: Bearer <access_token>" http://localhost:8086/api/me
```

```json
{
    "jsonapi": {"version": "1.1"},
    "data": {
        "type": "users",
        "id": "01a1b891-8091-720f-932d-224cd53a3f69",
        "attributes": {"name": "John Doe", "email": "john.doe@example.com"}
    }
}
```

Errors are JSON:API error documents too: `401` (with `WWW-Authenticate: Bearer`) for a missing,
invalid, expired or revoked token, `403` when the token lacks the scope (or the user is not an
admin, for `/api/users`), and `404`. The `email` member is absent, not `null`, when the token has
no `email` scope.

### Listing the users

`GET /api/users` answers one page at a time, in alphabetical order of the names. Narrow it down
and pick the page with these query parameters, all optional:

| Parameter | Meaning |
|---|---|
| `filter[text]` | Text the name contains, whatever the case (up to 100 characters). It also looks in the email address when the token has the `email` scope |
| `filter[admin]` | `true` for the admins only, `false` for the users that are not |
| `filter[banned]` | `true` for the banned users only, `false` for the users that are not. Banning does not exist yet, so for now `true` finds nobody and `false` finds everyone |
| `sort` | What to sort by, as in `sort=-name,email`: the names of the fields, separated by commas, the first one first. A field sorts from A to Z, or from Z to A with a minus sign before it. The fields are `name` (the default, A to Z) and `email`, which needs the `email` scope. Case does not matter, and users that the sort cannot tell apart always come in the same order, so no user shows up on two pages |
| `page[number]` | The page, from 1 (default 1) |
| `page[size]` | How many users a page holds, from 1 to 100 (default 20) |

The flags are `true`, `false`, `1` or `0`; anything else is a `400`. So is a `sort` by a field the
list does not offer, by a field twice, or by a field with no name. A `400` has an error for each
parameter that is not valid, with its name in `source.parameter`, as in `page[size]`. Sorting by
`email` without the `email` scope is a `400` too, with the code `sort_not_allowed`: the order of the
email addresses would tell what they are like.

```sh
curl -H "Authorization: Bearer <access_token>" \
  "http://localhost:8086/api/users?filter[text]=john&filter[admin]=false&sort=-name&page[size]=10"
```

The top level `meta.page` has the `number`, `size`, `total` (of the whole list) and `pages`, and
`links` has `self`, `first`, `last`, and `prev` and `next` when there is a page before or after
(they keep the filter and the sort). A page after the last one is empty, but still tells the `total`.

## Where things live

| Path | What |
|---|---|
| `src/Infrastructure/Http/OAuth/` | Consent screen listener, `sub` = `UserId` converter, API user provider, client rules |
| `src/Infrastructure/Http/OAuth/Client/Client.php` | The client entity (bundle client + logo and web site) |
| `src/Infrastructure/Console/OAuth/` | The `app:oauth:client:*` commands |
| `src/Infrastructure/Http/Api/` | API controllers and the JSON:API error listener |
| `src/Application/Identity/` | The `users` JSON:API resources, shared by the use cases below |
| `src/Application/Identity/GetUser/` | The `GET /api/me` use case |
| `src/Application/Identity/ListUsers/` | The `GET /api/users` use case and the `UserReader` port it reads the users through |
| `src/Application/Shared/` | `Page`, `ResultSet` and the other types of the lists |
| `src/Infrastructure/JsonApi/` | The JSON:API collection of each type of resource |
| `templates/oauth/` | Consent screen |
| `config/packages/league_oauth2_server.yaml` | Bundle configuration |
