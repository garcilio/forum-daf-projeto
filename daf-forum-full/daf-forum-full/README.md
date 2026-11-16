# DAF Forum: Symfony 8.1 / Twig templates (full package)

Everything designed so far, with each file at its latest version. Copy it over the project root.

## Files

```
assets/styles/app.css                           # full stylesheet: tokens, layout, auth, consent, admin
assets/admin/confirm.js                         # confirmation dialog for forms with data-confirm
assets/ui/menu.js                               # closes <details data-menu> dropdowns (outside click, Escape)
config/packages/twig.yaml                       # registers the form theme
src/Controller/HomeController.php               # app_home (GET /)

templates/base.html.twig                        # layout: header, flashes, footer, importmap
templates/partials/_header.html.twig            # Sign in / Create account; user dropdown (My account, Admin, Sign out); "Admin" nav link for ROLE_ADMIN
templates/partials/_footer.html.twig            # "You" column (My account / Sign out, or Sign in / Create account) + "Admin" column
templates/partials/_flashes.html.twig
templates/partials/_logo.html.twig
templates/form/daf_form_theme.html.twig         # form_row / checkbox_row / help / errors markup

templates/home/index.html.twig
templates/registration/register.html.twig       # make:registration-form (registrationForm)
templates/security/login.html.twig              # make:security:form-login (last_username, error)
templates/oauth/authorize.html.twig             # OAuth 2.0 consent (contract in the file header)
templates/oauth/_scope_icon.html.twig

templates/account/index.html.twig              # My account: UpdateUserDetails + ChangePassword

templates/admin/_confirm_dialog.html.twig
templates/admin/users/index.html.twig           # list, filters, search; click a row to edit
templates/admin/users/edit.html.twig            # profile, promote/demote, permanent ban with reason, delete
templates/admin/users/_delete_button.html.twig
templates/admin/users/_role_badge.html.twig
templates/admin/users/_status_badge.html.twig
templates/admin/users/_icon_ban|shield|trash.html.twig
```

## `assets/app.js`

```js
import './styles/app.css';
import './ui/menu.js';
import './admin/confirm.js';
```

## Routes used by the templates

| Route                | Method   | Notes                                                        |
|----------------------|----------|--------------------------------------------------------------|
| `app_home`           | GET      | `/`                                                          |
| `app_register`       | GET/POST | maker                                                        |
| `app_login`          | GET/POST | maker; fields `_username`, `_password`, `_remember_me`, CSRF `authenticate` |
| `app_logout`         | GET      | firewall logout                                              |
| `app_account`        | GET      | My account page                                              |
| `app_account_details`| POST     | UpdateUserDetails form (`name`, `email`)                     |
| `app_account_password`| POST    | ChangePassword form (`currentPassword`, `newPassword` repeated) |
| `admin_user_index`   | GET      | `/admin/users?filter=&q=`                                    |
| `admin_user_edit`    | GET/POST | `/admin/users/{id}/edit`                                     |
| `admin_user_promote` | POST     | CSRF `user_promote_{id}`                                     |
| `admin_user_demote`  | POST     | CSRF `user_demote_{id}`                                      |
| `admin_user_ban`     | POST     | CSRF `user_ban_{id}`, field `reason` (required, ≥ 10 chars)  |
| `admin_user_delete`  | POST     | CSRF `user_delete_{id}`                                      |

The OAuth consent page has no route of its own here. It posts to the `action` URL that the controller passes in.

## Template contracts

- **oauth/authorize**: `client.name`, `client.identifier`, `scopes[] {id, label, description}`, `action`, `csrf_token`, `error`.
- **account/index**: `detailsForm` (`name`, `email`), `passwordForm` (`currentPassword`, `newPassword.first`/`.second`), `app.user` (`name`, `userIdentifier`, `createdAt`).
- **admin/users/index**: `users`, `stats {total, admins, banned}`, `filter`, `query`.
- **admin/users/edit**: `user` (+ `banReason`, `bannedAt`, `bannedBy`), `form` (`name`, `email`), optional `ban_error` / `ban_reason`.

## Rules to enforce on the server (the UI is not a security boundary)

- Every `admin_*` route requires `ROLE_ADMIN`; every `app_account*` route requires a signed-in user.
- ChangePassword checks `currentPassword` (`#[SecurityAssert\UserPassword]` or the hasher) before hashing the new one.
- UpdateUserDetails keeps the email unique; after an email change, refresh the security token so the session follows the new identifier.
- An admin can't change their own role, ban or delete themselves.
- Bans are permanent: there is no unban. Banned users can't be promoted.
- The ban reason is required (≥ 10 characters).
- Banned users are blocked at login: a `UserChecker::checkPreAuth()` throws `CustomUserMessageAccountStatusException`.
- `remember_me` must be enabled on the firewall if you keep the "Keep me signed in" checkbox.
