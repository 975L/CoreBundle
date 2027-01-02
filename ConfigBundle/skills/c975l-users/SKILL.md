---
name: c975l-users
description: "Use this skill when working on accounts, roles or access control in a Symfony application built on the c975L ecosystem — the User contract, the site-role-* settings, ROLE_SUPER_ADMIN and restricted configs, previewing a lower role, registration and its anti-spam layers, password reset, login throttling and back-office access. Triggers on: UserInterface contract, UserCrudController, deleteEntity, TutorialAccount, site-role-admin, site-role-editor, site-role-contributor, ROLE_CONTRIBUTOR, ROLE_SUPER_ADMIN, RolePreview, role preview, View as, RolePreviewRoleVoter, RolePreviewRoleVoterPass, RolePreviewBanner, user-roles-available, UserManagementVoter, BackOfficeAccessVoter, C975L_ACCESS_BACK_OFFICE, EmailVerifier, UserRegistrar, PasswordResetter, isEnabled, isVerified, UserChecker, sendEmailConfirmation, resend confirmation, confirmation cooldown, EmailVerifier::COOLDOWN, delete a user, unverified account, ON DELETE SET NULL, login_throttling, access_control, register form, reset_password_request, honeypot, DnsEmail, user-creation-notification, InactivityAwareInterface, users-cleanup, c975l:config:users-cleanup, UsersCleanupCommand, InactiveUserFinder, UserAnonymizedEvent, UserCreatedEvent, welcome new members, ResetPasswordRequestAnonymizedListener, removeForUser, AccountDeleteController, config_account_delete, delete my account, AccountDeletionController, config_account_deletion, /account/deletion, account deletion link, Google Play data deletion, anonymize action, anonymize a user, AccountController, config_account, my account page, /account, AccountSectionProviderInterface, AccountSectionBuilder, AccountPasswordType, PasswordPolicy, password rules, change password, AccountEmailType, EmailChanger, change email, config_account_email_confirm, account_email_change, account_email_changed, AccountProfileType, AccountProfileTypeExtension, AccountDataProviderInterface, AccountDataCollector, config_account_export, data export, account_password_changed, sendSignedLink, right to erasure, LastLoginSubscriber, lastLogin, user-inactivity-days, user-inactivity-notice-days, anonymize, inactive accounts, tutorial-account, c975l:config:tutorial-account, login-admin-code, LoginCode, LoginCodeShortcutController, LoginCodeSubscriber, LoginCodeController, config_login_code, config_login_code_resend, config-login-code, config-registration, RememberMeBadge, remember_me, Keep me signed in, isRemembered, TrustedDevice, trusted device, login_code, two-factor, 2FA, email code, TutorialAccount, tutorial@example.com, end-to-end account, screen recorder account, AgentToken, AgentTokenManager, AgentTokenHandler, AgentTokenCrudController, McpController, McpServer, McpToolProviderInterface, McpTool, McpGuard, mcp-enabled, /api/mcp, MCP, agent token, AccountTools, ConfigEntryTools, config_accounts, config_account_approve, config_tokens, config_token_revoke, config_activity_log, config_entries, config_entry_edit, AppTokenManager, AppConnectController, AppTokenHandler, AppToken, AppTokenSubscriber, site_app_token, app-connect-schemes, config_app_connect, config_app_token, config_app_token_revoke, config_app_me, AppConnectCspSubscriber, CspFormAction, form-action, turbo-visit-control, /app/connect, /app/api/, access_token, token_handler, Bearer token, PKCE, RFC 8252, mobile app, connect the app, OAuthLoginProviderInterface, OAuthCredentialTrait, OAuthLoginClient, GoogleOAuthLoginProvider, AppleOAuthLoginProvider, Sign in with Google, Sign in with Apple, login-apple-private-key, connecter-apple, config_oauth_check_posted, /connect/apple/check, OAuthSignUpInterface, getOAuthFieldNames, prepareOAuthUser, config_oauth_sign_up, REASON_SIGN_UP_PENDING, sign-up through Google, date of birth, Child, ChildInvitation, child-profiles, children's profiles, kid sign-in, config_child_login, config_children, ChildLoginController, ChildController, ChildInvitationController, ChildProfileLoader, ChildUserProvider, ChildUserProviderPass, ChildHandOver, ChildHandedOverEvent, ChildProfileSuggester, child_invitation, SignUpTargetPath, config_child_sign_up, ChildCreatedMailer, child_created, notifyChild, target path after sign-up, ROLE_CHILD, config_account_children, ChildTools, parental consent, passkeys, WebAuthn, login-passkeys, PasskeyController, PasskeyManager, PasskeyOffer, site_passkey, passkey_added, Security:Login, Security:Passkey, ui-passkey, ui-login-door, ChildLoginState, ChildRecoveryController, child_recovery, AppLoginController, AppLoginOffer, /app/api/login, native sign-in, NativeIdentityVerifier, NativeLoginProviderInterface, MemberAuthenticator, ChildAuthenticator, LastLoginRecorder, OneTimeStore, MobileApp, AppAssociationController, apple-app-site-association, assetlinks.json, app-ios-bundle-id, app-android-package, app-android-fingerprints, login-google-ios-client-id, Invitation, invite someone, invitation link, InvitationTargetInterface, InvitationSender, InvitationAccepter, InvitationController, InvitationCrudController, InvitationTools, config_invitation, config_invitations, config_invitation_send, site_invitation."
---

# c975L ConfigBundle — users, roles and access

> Accounts, the roles that gate the back office, and the layers that keep a public registration form from becoming a way to farm confirmation emails.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\ConfigBundle\`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Contract/UserInterface.php`, `src/Controller/Management/UserCrudController.php`, `src/Controller/RolePreviewController.php`, `src/Security/`, `src/Service/UserRegistrar.php`, `src/Service/EmailVerifier.php`, `src/Service/PasswordResetter.php`, `src/Service/UserFormSeeder.php`, `src/EventSubscriber/LoginRequestSubscriber.php`, `src/Command/UserCreateCommand.php`, `src/Command/UsersCleanupCommand.php`, `src/Contract/InactivityAwareInterface.php`, `src/Service/InactiveUserFinder.php`, `src/EventSubscriber/LastLoginSubscriber.php`, `src/Event/UserAnonymizedEvent.php`, `src/Event/UserCreatedEvent.php`, `src/Controller/AccountDeleteController.php`, `src/Security/LoginCode.php`, `src/Security/TrustedDevice.php`, `src/EventSubscriber/LoginCodeSubscriber.php`, `src/Controller/LoginCodeController.php`, `src/Command/TutorialAccountCommand.php`, `src/Service/TutorialAccount.php`, `src/Service/AppTokenManager.php`, `src/Controller/AppConnectController.php`, `src/Security/AppTokenHandler.php`, `src/EventSubscriber/AppConnectCspSubscriber.php`, `src/Service/CspFormAction.php`, `src/Controller/OAuthLoginController.php`, `src/Service/OAuthLoginClient.php`, `src/Service/OAuthUserResolver.php`, `src/Contract/OAuthSignUpInterface.php`, `src/Entity/AppToken.php`, `src/Entity/AgentToken.php`, `src/Service/AgentTokenManager.php`, `src/Mcp/`, `src/Controller/McpController.php`, `src/Controller/Management/AgentTokenCrudController.php`, `src/Entity/Child.php`, `src/Controller/ChildLoginController.php`, `src/Security/ChildUserProvider.php`, `src/DependencyInjection/Compiler/ChildUserProviderPass.php`, `src/Service/ChildHandOver.php`, `src/Contract/InvitationTargetInterface.php`, `src/Service/InvitationSender.php`, `src/Service/InvitationAccepter.php`, `src/Controller/InvitationController.php`, `scaffold/src/`

**Related skills:** `c975l-config`, `c975l-management` in this same bundle, and `c975l-forms-emails` in UiBundle beside it.

## The contract

The application owns its `App\Entity\User`; this bundle owns the contract every c975L entity relates
to. **`App\Entity\User` must implement `c975L\ConfigBundle\Contract\UserInterface`** — the scaffolded
one already does, an older one adds the `implements` with no migration and no configuration change.

A satellite bundle typing a `$user` property does so against that interface, never against `App\Entity\User`.

## Roles

There is **no `role_hierarchy`**: each role is granted explicitly, so `ROLE_ADMIN` never implies
`ROLE_EDITOR`, and an account holding only the former fails every `site-role-editor` action.

| Setting | Gates |
| --- | --- |
| `site-role-admin` | the site's own settings, the User screen, the health check, the failed messages |
| `site-role-editor` | content screens — pages, menus, galleries, the front-office edit buttons |
| `site-role-contributor` | the back-office floor alone, each screen deciding whether a contributor gets in |
| `user-roles-available` | the roles (`json`) the User form offers — `ROLE_ADMIN`, `ROLE_EDITOR` and `ROLE_CONTRIBUTOR` by default |

Both `site-role-admin` and `user-roles-available` are `restricted`: they gate the whole admin and
decide which roles exist, so a plain `ROLE_ADMIN` must never reach them.

`site-role-admin` is the one entry read before it can exist — `ConfigService::loadAll()` falls back on
its declared default, `ROLE_ADMIN`, while the row is absent, or a fresh install would lock everyone
out including whoever would fix it. The same fallback answers when the database cannot be read at
all: an outdated schema, or a mapping still pointing at the `App\Entity\User` that `make:user` has
yet to write. A role setting left empty takes the level above's role, an empty `site-role-admin`
standing for `ROLE_SUPER_ADMIN` (`ConfigService::ROLE_FALLBACKS`): EasyAdmin grants an empty permission
to anybody.

### The back-office floor

Standing in the back office at all is one voter attribute, **`BackOfficeAccessVoter::ACCESS`**
(`C975L_ACCESS_BACK_OFFICE`), granting on any of `site-role-contributor`, `site-role-editor`,
`site-role-admin` or `ROLE_SUPER_ADMIN` held outright. An attribute and not one of the two settings, for the very reason
above: with no hierarchy, `denyAccessUnlessGranted($configService->get('site-role-editor'))` would
lock out an account holding only the admin role — the very account the dashboard is meant for.

The dashboard, the "What's new" page, the guided-project panel and the agent tokens are gated by it;
every other screen states its own bar on top. Each block of the dashboard then filters itself by role (menus, links,
alerts, shortcuts, guided projects), so a user gets the part of the back office that is theirs rather
than a 403 on the way in. The attribute works as an EasyAdmin `setPermission()` too — that goes
through `isGranted()` just the same.

### ROLE_SUPER_ADMIN

It is decided by `UserCrudController`, **not read from the config**: stripped from whatever
`user-roles-available` holds, and put back — first in the list — only for an acting user who already
holds it. Server-side, not merely visually: out of the choices means out of the submitted form's
allowed values, so a crafted submission is rejected. Without that, any `ROLE_ADMIN` could grant it to
themselves and bypass every restricted config in one step.

The reverse is blocked too: `UserManagementVoter`, handed to EasyAdmin as the entity permission and
therefore evaluated per row, keeps a plain `ROLE_ADMIN` off a super admin's account entirely — email,
password reset and deletion included. On such a record the `roles` field is rendered **disabled**,
because Symfony's `ChoiceType` silently drops a value missing from the choices when displaying, which
would have demoted them on save without either of them seeing it.

Any config flagged `restricted: true` is invisible below `ROLE_SUPER_ADMIN` — index, edit form and
every export.

### Role preview

An account looks at the site through any level below its own — admin, editor, contributor, member —
from the "View as" section `DashboardController::configureUserMenu()` adds to EasyAdmin's user menu,
with no second account. **Only the session remembers the level** (`RolePreview`): the token keeps its
real roles, and `RolePreviewRoleVoter`, standing in for Symfony's role voter, hands the previewed role
to every `isGranted()`, `#[IsGranted]`, EasyAdmin permission and `access_control` rule.
`RolePreviewRoleVoterPass` picks which of Symfony's two role voters it decorates, so a site declaring a
`role_hierarchy` still compiles, its hierarchy applied to the previewed roles.

The stored level is checked against the account's real roles on every read, never trusted as is.
`<twig:c975LConfig:Security:RolePreviewBanner />` shows it with the way back: UiBundle's layout renders
it, and the back office appends it to every page. Previewing as a member leaves the back office, which
is why `RolePreviewController` lives outside `/management`.

## Registration and password reset

**They are not controllers.** Both are plain `c975L\UiBundle\Entity\Form` rows (`register`,
`reset_password_request`), processed by UiBundle's generic `FormController`, their fields editable from
the Forms screen. The work itself is done by a `FormActionInterface` implementation:
`RegisterFormAction` in the app's scaffold, `ResetPasswordRequestFormAction` in this bundle, an app writing
its own under the same key to replace it. They call `UserRegistrar`, `EmailVerifier` and `PasswordResetter`.

**To disable registration, uncheck the `register` form's `enabled` field** — no deployment. The
dashboard shortcut and the status report find that row by its **action**, not by its name, the name
being editable. The `config-registration` guided project walks that tile.

Protections, all shared with every other public form:

- `Assert\Email` plus a live MX/A DNS lookup (`DnsEmail`) on every email field, `User::$email`
  included;
- a rotating honeypot and a minimum submit delay (`site-form-delay`, default 3 seconds) — either
  failing redirects back with the very same flash a real submission gets, giving a bot no signal;
- a GDPR information line pointing at `url-privacy-policy`, never a consent checkbox, and, for
  registration, a terms-of-use one;
- a **duplicate email succeeds silently** — same flash, no account created — the same non-revealing
  stance a reset request has for an unknown address; an address whose account is still unverified is
  sent a new confirmation email, the only way out of an undelivered or expired link, keyed on
  `isVerified` so an account an administrator disabled cannot re-enable itself;
- rate limiting by caller through the shared `limiter.ui_form` (sliding window, 5 per 10 minutes),
  prepended by UiBundle, an IPv6 caller counted by its /64;
- **one confirmation email per hour and per address** — `EmailVerifier` holds the address in
  `cache.app` for `EmailVerifier::COOLDOWN` and answers `false` rather than sending a second one. The
  registration flash says so (`label.form_registered`, the wording `FormController` picks for the
  `register` action), that hour being long enough for a visitor to think the email never came. The
  limiter above counts the caller, and a block of IPv6 addresses opens as many buckets as it holds:
  since anyone may post a stranger's address on a form that never says whether it is taken, the mailbox
  is what has to be capped, the way SymfonyCasts already caps a reset request.

## Login and access

```yaml
security:
    firewalls:
        main:
            user_checker: App\Security\UserChecker
            login_throttling: { max_attempts: 5, interval: '15 minutes' }
    access_control:
        - { path: ^/management, roles: IS_AUTHENTICATED_FULLY }
```

`c975l:site:create` writes all three. `IS_AUTHENTICATED_FULLY` rather than a role on purpose:
**which roles grant the back office is editable from the dashboard**, so the screens check it
themselves (see the back-office floor above). On a `lazy: true` firewall it also makes the token
resolve up front, without which the dashboard runs before the firewall has restored it.

`LoginRequestSubscriber` sends a POST to `app_login` carrying no usable `_username` straight back to
the form: scanners otherwise trigger a `BadRequestHttpException` the kernel logs at `ERROR`, burying a
production log. Nothing that could ever authenticate is turned away.

`isEnabled` gates login independently from `isVerified`. `EmailVerifier::handleEmailConfirmation()`
sets both on confirmation (`isEnabled` left false on an account awaiting approval, see below), and
dispatches `UserCreatedEvent` the first time only — the moment the account becomes usable, at its
approval for one awaiting it (see below), which `OAuthUserResolver` also marks when it creates an account or takes over
one never confirmed. An account registered and never confirmed dispatches nothing. `isVerified` is readonly in the back office — only that confirmation may
set it — while `isEnabled` stays editable, which is how an account is locked out without being
deleted, its open sessions included: the scaffolded `User` is an `EquatableInterface` whose `isEqualTo()`
compares identifier, password crc32c, roles and `isEnabled`. On an account nobody confirmed, `isEnabled` is frozen too
(`UserCrudController::editsAnUnverifiedAccount()`): unverified and disabled are the very same state on
a fresh sign-up, so the two cannot be told apart afterwards and the registration resend would hand the
account its way back in. **Such an account is deleted, not disabled.**

**Approving registrations one by one** (`site-registration-approval`, off by default): the scaffolded
`RegisterFormAction` refuses an address over the 180 characters of `User::$email`, then hands each new account to `AccountApprover::request()`, which keeps an
`AccountApproval` row (`site_account_approval`) with the name read from the optional `firstname` and
`lastname` fields of the `register` form. On confirmation `EmailVerifier` sets `isVerified` but leaves
`isEnabled` false while that row is pending, then `AccountApprover::notifyAdministrator()` writes once to
`email-to` with a signed button (`config_account_approve`, two weeks, `site-role-admin` asked too).
That button opens a page naming the account whose form posts back to the signed address (a GET writes
nothing), and the Users screen offers an « Approve » row action on a waiting account
(`AccountApprovalRepository::findPendingUserIds()`, read once per list). `approve()` opens the account,
writes to its holder, dispatches `UserCreatedEvent` (held back at confirmation, the account usable only
now) then `UserApprovedEvent`; the scaffolded `UserChecker` tells a confirmed account still waiting so,
rather than « Account is disabled. ». `OAuthUserResolver` honours it too: a first sign-in through a
provider is created closed, put on the list (`AccountApprover::nameFrom()` on its answers) and the
administrator written to at once, the resolution refused with `REASON_APPROVAL_PENDING`, which a waiting
account signing in that way again also gets instead of `REASON_ACCOUNT_DISABLED`. Only the accounts
registered while the setting is on wait: the row is what holds them, not the setting.

**Deleting an account never fails on the rows it merely touched.** `Config::$user`, `Block::$user` and
`Media::$user` — the user columns of `site_config`, `site_block` and `site_media` — are joined
`ON DELETE SET NULL`: none of the three records an author, only who last changed the entry, edited the
block or uploaded the file, and all three outlive whoever did. `VichMediaTrait`, which the satellite bundles
build their own media entities on, joins the same way. Left restricting, one config entry ever
saved was enough to make an account undeletable — which a demo site, whose visitors signing in and
changing things is the whole point, meets on its first reset. Sites installed before this have to
migrate; the statements are in the package's `UPGRADE.md`.

**Sign in with Google or Apple** is one `OAuthLoginProviderInterface` per button, collected on its own
and routed at `/connect/{provider}`; the button shows once `getClientId()` and `getClientSecret()` both
return a value. A provider reads its own credentials (`OAuthCredentialTrait::credential()` for a
config slug), may add consent parameters (`getAuthorizationParameters()`) and reads the identity from
the token endpoint's whole answer (`fetchIdentity(array $token)`). `AppleOAuthLoginProvider` needs the
four `login-apple-*` configs, signs its client secret itself (ES256) and gets its answer posted:
`config_oauth_check_posted` turns that POST into a GET so the session cookie comes along. The buttons
carry `data-turbo="false"`, Turbo's `fetch()` being unable to follow the redirection to the provider:
an override of the component keeps it. A first sign-in skips the "register" Form: an application
needing some of its fields (a date of birth, the terms) implements `OAuthSignUpInterface` on its
"register" action, and `config_oauth_sign_up` (`/connect/{provider}/sign-up`) asks them before
`OAuthUserResolver` creates anything, `prepareOAuthUser()` filling the account or turning it down by a
url. An action asking nothing creates the account at once.

Every account created through `UserRegistrar` also notifies the site's own `email-to` address, in
`kernel.default_locale`. Uncheck `user-creation-notification` to stop it. It never gets in the way of
the registration itself.

## Email code for admins

`login-admin-code` (bool, off by default, not restricted, flipped by the dashboard tile `LoginCodeShortcutController::TOGGLE_ROUTE`) makes `LoginCodeSubscriber` hold a password login
(`app_login` only) of an account granted `site-role-admin` on `config_login_code` until the 6-digit code
`LoginCode` emailed (template `login_code`, `{{ code }}`) is typed; every other route redirects there, the
logout and `_`-prefixed routes aside. 10 minutes per code, a resend per minute, 5 wrong codes log out, and
the `c975l_login_code` limiter counts failures per account (20 per 24 h) across password logins.
`TrustedDevice` then sets a 30-day cookie signed with `kernel.secret` over the identifier, the expiry and the
password hash — no table, and a password change forgets every browser. A code that cannot be sent lets the
login through (logged), so a mailer outage never locks the admin out. The held login's remember-me badge is
disabled at priority -48 (after `CheckRememberMeConditionsListener`, -32), so no cookie skips the code; its wish is kept
with the held login (`LoginCode::isRemembered()`) and `LoginCodeController` sets the cookie through `RememberMeHandlerInterface` once the code is right. The scaffolded login form posts `_remember_me` from its "Keep me signed in" box (`label.remember_me`), read by the firewall's `remember_me`. The `config-login-code` guided project walks the tile.

## Sign-in page and passkeys

`<twig:c975LConfig:Security:Login :error="error" :lastUsername="last_username"/>` is the whole sign-in page, the
scaffold holding nothing else: passkey button, password form, `Security:OAuthLogin`, and with `child-profiles` on, two
radio tiles (`.login-choice`) showing `.login-panel--child` or `--member` by `:has()` alone, UiBundle's `ui-login-door`
controller keeping the side picked in the `c975l_login_door` cookie. The child's form
(`security/_child_form.html.twig`) posts `_from_login`, so `ChildLoginController` sends a refusal back there, kept by
`ChildLoginState`, never in the members' `AuthenticationUtils` keys. Site art: `templates/security/_login_child.html.twig`
and `_login_member.html.twig`.

`login-passkeys` (bool, off, needs `site_passkey`) opens `PasskeyController`: `PasskeyManager` issues options whose
challenge is kept in the session for one answer and 5 minutes, and checks it through `web-auth/webauthn-lib` (user
verification required, `site-url`'s domain as RP id, the request's own origin only). `Security::login($user, 'form_login')`
signs in, so no authenticator and nothing in `security.yaml`. The calls adding a device carry
the `config_passkey` token in `X-CSRF-Token`; those signing in carry none, a token starting a session for every visitor of
the sign-in page, and must be JSON. `PasskeyOfferSubscriber` (priority -80, `app_login` and the invitation only, never towards `/app/connect` nor with a login code
pending) sends a capable device without any key through `config_passkey_offer` once, and again when `_passkey_capable` says `missed`
(a passkey sign-in just failed on the page), whatever the cookie and the account's other keys. On `/account`, a remembered
session lists the devices only, a link to `app_login` replacing the buttons that need `IS_AUTHENTICATED_FULLY`; the site's `login.html.twig` tests that same attribute, not `app.user`, to show its form. `Passkey::$provider` remembers the
OAuth provider of the session that added it, put back in `SESSION_OAUTH_LOGIN` at sign-in. `PasswordResetter` (unless
`notify: false`) and `AppTokenSubscriber` delete an account's keys. `Security:Passkey` (`mode` `login` or `add`) is the
button, driven by UiBundle's `ui-passkey` controller.

## Inactive accounts

`c975l:config:users-cleanup`, scheduled weekly by `ConfigMaintenanceTaskProvider`, acts only on a
User implementing **`InactivityAwareInterface`** (the scaffolded one does). An account unused for
`user-inactivity-days` is emailed the `account_inactivity_notice` template twice,
`user-inactivity-first-notice-days` (90) then `user-inactivity-notice-days` (30) before the end; still
unused, it is **anonymized, never deleted**, so what refers to it stays for the accounting retention.
Before each of these, `UserInactivityEvent` lets a listener `keep()` the account (a running subscription)
or `addConsequence()`, a translated sentence the email shows on what is erased with it. A disabled account is anonymized without a notice. The app's
`anonymize()` blanks its own personal fields, and an app unlinking what a user owns listens to
`UserAnonymizedEvent` (its `email` is the address held before `anonymize()`). `LastLoginSubscriber` restarts the clock on every login, an app's call and a
child's login (for the parent's account) included.

A user deletes their own account at `/account/delete` (`config_account_delete`, fully authenticated,
404 for a User without `InactivityAwareInterface`, 403 for a `ROLE_SUPER_ADMIN`): typing their email
again, and their current password (`AccountDeleteType`'s `ask_password`, true unless the session came
through `OAuthLoginController::SESSION_OAUTH_LOGIN`, as for the page's other forms), anonymizes it the
same way, dispatches `UserAnonymizedEvent`, then logs them out and returns the firewall's logout
response. No menu links to it, the site does. PaymentBundle's `UserAnonymizedEvent` listener deletes the account's unpaid baskets; paid orders, invoices and credits stay, nominative.
The scaffold's `ResetPasswordRequestAnonymizedListener` deletes its pending password resets
(`ResetPasswordRequestRepository::removeForUser()`): the row stays, so the `onDelete: 'CASCADE'` of
`ResetPasswordRequest.user` only serves an account really deleted.

`/account/deletion` (`config_account_deletion`, `AccountDeletionController`, open to anyone) is the
page a store links to (Google Play's account deletion URL): the site's name, the three steps, what is
erased and kept (`_delete_effects.html.twig`, shared with the form), and a link to `/account/delete`.

An admin anonymizes an account from the Users screen: `UserCrudController`'s `anonymize` row action
(`site-role-admin`, GET behind a CSRF token and a confirmation) runs the same sequence, and is offered
neither on a `ROLE_SUPER_ADMIN`, nor on the acting admin's own account, nor on one already anonymized.
The rare hard deletes — the screen's `DELETE` action (`UserCrudController::deleteEntity()`, batch included)
and `TutorialAccount::close()` — dispatch `UserAnonymizedEvent` right before the removal, so one
listener detaches what an account owns whichever way it goes.
The `config-user-anonymize` guided project walks it.

## The member's own page

`/account` and `/{_locale}/account` (`config_account`, `ROLE_USER`, answered through
`LocalizedRouteNegotiator` like PaymentBundle's orders) open on two page sections ConfigBundle draws
itself: the profile — email, creation and last login read with `??` since only the scaffold's `User`
has them, the language read, all laid out by UiBundle's `Facts` component, and a link to
then `AccountPasswordType` (current password checked by `UserPassword`, the new one under UiBundle's
`PasswordPolicy`, the rule registration and reset share). One page section per provider follows, then
`account_actions`: sign out, and the deletion when `/account/delete` would accept the account — a
`<twig:c975LUi:Dialog:Dialog>` drawing `account/_delete_form.html.twig` (the page's own form, posted
there), disabled with `text.account_delete_owner` for a `ROLE_SUPER_ADMIN`. A password is
only changed under `IS_AUTHENTICATED_FULLY`, hashed and flushed by `PasswordResetter`. A session opened
through OAuth (`OAuthLoginController::SESSION_OAUTH_LOGIN`) gets no form: its account holds a password
nobody knows, and nothing on the account itself tells it apart.

Between them, `AccountEmailType` (current password, new address) hands the address to `EmailChanger`,
which sends the `account_email_change` template to it — nothing when an account holds it, the flash
being the same — through `EmailVerifier::sendSignedLink()`, the new address in the signed URL's
`email` parameter. `config_account_email_confirm` (`/account/email/confirm`, `ROLE_USER`) validates the
link against the current address (`getEmail()`, not the identifier), swaps it with `setEmail()`, and sends `account_email_changed` to the
old one. No `pendingEmail` column. Hidden for an OAuth session, whose provider finds the account by
that address. `AccountProfileType` (bound to `App\Entity\User`) holds every mapped column but
`AccountProfileType::MANAGED_FIELDS`, type guessed, `locale` as the site's languages, labels
`label.<snake_case>` in `config` when translated; an `AbstractTypeExtension` changes or removes one.
Any column the site adds is member-editable: one it keeps for itself (credits, a ban) must be removed that way.
The profile section shows it once it has a field; the column equal to `getUserIdentifier()` is left out.
`/account/export` (`config_account_export`, fully authenticated) downloads `AccountDataCollector`'s JSON:
`ProfileAccountDataProvider` (`profile`, no password), `ActivityAccountDataProvider` (UiBundle's favorites,
plays, ratings, reviews) plus every `AccountDataProviderInterface`. `PasswordResetter`
sends `account_password_changed` after every change (`notify: false` for `AccountSessionsType`, which
hashes the same password again to sign every other device out). `SESSION_OAUTH_LOGIN` holds the provider's name.

A section is an `AccountSectionProviderInterface::getAccountSections(UserInterface $user)` entry —
`title` and `translation_domain`, a `template` drawing one page section as a block template does
(`block-section`, `section-wrap`, UiBundle's `Section/_head.html.twig`), given its `context` plus the
translated `title` and an `anchor_id` only (`with_context = false`), a `position` lowest first (PaymentBundle 10, PurchaseCreditsBundle 20) —
autoconfigured and merged by `AccountSectionBuilder`. `LinkableRouteProvider` offers `config_account`
as a SiteBundle menu target in every site language, and the back office's user menu links it for
every account.

A front area open to some accounts only brings its navbar menu through
`AccountMenuProviderInterface::getAccountMenus()` — `label`, `translation_domain` (the links' too), a
`role` or voter attribute, `links` of `route` and `label`, a `position` lowest first — autoconfigured,
merged and filtered by `AccountMenuBuilder`, read in Twig by `account_menus()` and drawn by SiteBundle.
Never override SiteBundle's `AccountMenu` for it; the controllers keep asking for the right.

## The site's mobile app

A site's app acts for a member without holding their password (RFC 8252, PKCE): it opens
`/app/connect` (`config_app_connect`) in the browser with `redirect`, `challenge` (S256) and `state`, the
member signs in and agrees (CSRF id `app_connect`), and the app gets a one-time code on its own url
scheme, traded at `POST /app/api/token` (`config_app_token`, `{code, verifier}`) for a token sent as
`Authorization: Bearer`. `DELETE /app/api/token` revokes it, `GET /app/api/me` names the account and says
whether it is a child's profile (`child`): a child signed in on `/kid-sign-in` connects the app too, the
token held by their `Child` (`AppToken::getHolder()`), closed with the parent's account or `child-profiles`.
`AppTokenManager` holds the logic; `site_app_token` stores sha256 hashes only, a code living two minutes, a token unused for a year being deleted.
The `app-connect-schemes` slug lists the schemes a code may be sent to (`http`, `https`, `javascript`, `data`,
`file`, `vbscript` and `blob` ignored): empty, every route is a 404. A token left unused a year
(`IDLE_LIFETIME`), or of a disabled account, opens nothing. The
app declares a stateless firewall over `^/app/api/`, before `main`, with
`access_token.token_handler: c975L\ConfigBundle\Security\AppTokenHandler` (see the readme); no token
goes through as a visitor. `AppErrorFormatListener` answers every error under `/app/api/` in JSON whatever
the `Accept`, the site's own routes included. Tokens cascade with the account, `AppTokenSubscriber` deletes them on
`UserAnonymizedEvent`, and `PasswordResetter` on a password change, a reset or the "other devices" sign-out.
`AppConnectCspSubscriber` adds the schemes to the policy's `form-action` on `config_app_connect` only,
through `CspFormAction::widen()`; a policy without `form-action` is left alone. It also sends
`X-Frame-Options: DENY` and a policy `frame-ancestors 'none'` of its own there, so the page is never framed.
The agreement form carries `data-turbo="false"`: Turbo's `fetch()` would follow the redirection to the
app under `connect-src`, which no app scheme is in, so an override of `app/connect.html.twig` keeps it.
The page also carries `<meta name="turbo-visit-control" content="reload">` in its `meta` block: a Turbo
visit from the login form would keep that page's policy, without the widened `form-action`, so an
override keeps it too.

The app may also sign in from its own screens, `AppLoginController` under the same firewall: `GET /app/api/login`
(`AppLoginOffer`), then `password`, `child`, `nonce`, `provider/{key}`, `passkey/options` and `passkey` under
`/app/api/login/`. `MemberAuthenticator` and `ChildAuthenticator` check the passwords and count them on the account found, whatever the accents typed,
or on what was typed without its accents when none is found, so that the count never tells whether it exists (`CountedAccountTrait`),
`NativeIdentityVerifier` the id_token of a `NativeLoginProviderInterface` (signature, issuer, audience, expiry, nonce of
the site good once). 422 carries a `message` to show, 409 `browser` sends the app to `/app/connect`. A passkey is added
with the one-time grant a sign-in answers (`OneTimeStore`), never with the token alone. `MobileApp` reads
`app-ios-bundle-id`, `app-android-package` and `app-android-fingerprints`, which `AppAssociationController` publishes
under `/.well-known/`; without them, Google and Apple stay in the browser. `app-link-paths` (`MobileApp::linkPaths()`)
adds the `applinks` of Apple's file, the addresses an iPhone opens in the app; Android's are in the app's own intent filters.

## AI agents (MCP)

`McpController` answers `/api/mcp` (`config_mcp`), a 404 until `mcp-enabled` is checked, 401 without a
valid agent token (`AgentTokenManager::fromHeader()`, refused the day after its expiry), 403 when no firewall
signed the token's account in, 429 with `Retry-After` past the `c975l_mcp` limiter (`$mcpLimiter`, 120 per account and per minute), every answer carrying `X-RateLimit-Limit`, `-Remaining` and `-Reset`. The site declares a stateless
firewall over `^/api/mcp$` with `access_token.token_handler: c975L\ConfigBundle\Security\AgentTokenHandler`
and opens the path to `PUBLIC_ACCESS`, so the agent acts as the token's account and every `is_granted` applies.
`McpServer` builds an `mcp/sdk` server per request from the tagged `McpToolProviderInterface` services
(`c975l.mcp_tool_provider`), its log going through `McpLogger` (an unknown tool, prompt or resource is a warning, not an error): only the bundles `AgentToken::allows()`, and only the tools flagged neither `writes` nor `destroys`
for a token that is not `isWritable()`. Tokens are made and revoked on `AgentTokenCrudController`, `createEntity()` requiring `IS_AUTHENTICATED_FULLY`, each account
its own (`createIndexQueryBuilder()`, `deleteEntity()` refusing another's), the secret shown once in a flash
(`flash.agent_token_created`), `site_agent_token` keeping the sha256; `PasswordResetter::resetPassword()` deletes them with the app tokens, and
`AppTokenSubscriber` on `UserAnonymizedEvent`. The `config-agent-token` guided project walks making one. `ActivityLogListener` logs the writes made under `McpController::PATH`;
`McpRateLimitExemption` keeps the path out of the front limiter. A tool asks the role of its back office
screen and runs the entity's constraints through `McpGuard` (`role()`, `valid()`), or asks the voter that
screen asks (`BackOfficeAccessVoter`, `UserManagementVoter`), never a check of its own.

`Mcp\AccountTools` and `Mcp\ConfigEntryTools` join `ConfigMcpProvider` under the `config` key. An
administrator lists the accounts `UserManagementVoter` lets them manage, approves one waiting through
`AccountApprover::approve()` and reads the activity log; roles, switching off and anonymizing stay on the
back office. Every account of the back office (`BackOfficeAccessVoter::ACCESS`) lists its own agent
tokens and revokes them, never makes one. `config_entries` masks a secret and `site-maintenance-hash` (`ConfigEntryTools::MASKED`, `set` or null)
and hides a restricted entry below `ROLE_SUPER_ADMIN`; `config_entry_edit` refuses a secret, a restricted
entry, the `site-role-*` entries and `ConfigEntryTools::DENYLIST` (`mcp-enabled`, `user-roles-available`,
`site-maintenance`, `site-maintenance-hash`, `login-admin-code`, `site-registration-approval`), so no agent
grants itself more than its token gives nor opens or closes the site, then empties the configuration cache
as the screen does.

## Invitations

An administrator invites by email (`InvitationCrudController`, `site-role-admin`, or the `config_invitation_*` tools of
`InvitationTools`). `InvitationSender::prepare($target, $reference)` ties the `Invitation` (`site_invitation`) to a bundle's
`InvitationTargetInterface`, null when the pair leads to nothing; `send()` keeps the token's sha256, replaces the one waiting
for the same address and reference, and mails the `invitation` template, or the `InvitationEmail` (subject, template, variables) of a
target implementing `InvitationEmailTargetInterface`. `InvitationController` (`config_invitation`,
`/invitation/{token}`) writes nothing on GET. `InvitationAccepter::state()` decides between `register`, `accept`, `sign_in`,
`other`, `disabled` and `invalid`; `register()` and `accept()` first win `InvitationRepository::claim()`, one DELETE that only
one request gets, then call the target's `acceptInvitation()` in the same transaction. The account is born verified and enabled,
whether the registration form is enabled or not and whatever `site-registration-approval` says, `OAuthUserResolver::prepareSignUp()` letting the application
fill it or turn it down. `acceptInvitation()` never checks a right: the administrator decided by sending.

## Children's profiles

Behind `child-profiles` (bool, off): every screen calls `ChildProfilesTrait::ensureChildProfiles()` and
answers 404 while it is off, and `ChildProfileLoader` (the one way a profile is read for a sign-in) returns
null, which also signs a child already in out at the next request. `Child` (`site_child_profile`) hangs on
`parent` (`Contract\UserInterface`, CASCADE) and `coParents` (`site_child_profile_co_parent`), with a unique
`pseudo` (`Child::PSEUDO_PATTERN`), a `birthYear` (`MIN_AGE` 6 to `MAX_AGE` 14) and the hashed `code`;
`__serialize()` keeps a crc32c of the hash and drops the parents. It holds `ROLE_CHILD`, never `ROLE_USER`.
`ChildController` (`config_children`, `config_children_suggest`, `config_child_password`,
`config_child_delete`, each with its `_localized` twin) serves the parent, `findOneByParentAndPseudo()`
answering 404 for a profile they do not follow; a profile created goes through `ChildCreatedMailer` (`child_created`
template to the parent, pseudo and children's sign-in, never the password; `UserCreationNotifier::notifyChild()` to the site). `ChildInvitationController` sends `ChildInvitationService`'s
`child_invitation` template (seeded by `UserFormSeeder`, `c975l_child_invitation` 10 a day) and accepts
the link for the address it was sent to only.
`ChildLoginController` (`config_child_login`, `/kid-sign-in`) checks CSRF, consumes `c975l_child_login`
(pseudo + IP) and `c975l_child_login_pseudo` (pseudo alone), counted on the pseudo of the profile found so that accents open no fresh count, through a `CompoundLimiter` reset on success, checks the hash, then calls `Security::login($child, 'form_login', badges: [RememberMeBadge])`.
`ChildRecoveryController` (`config_child_recovery`, `/kid-sign-in/help`) mails the pseudos to the parent whose address is typed
(`ChildRecoveryMailer`, `child_recovery` template), at the address the account holds, same answer for any address.
`config_child_sign_up` sends a parent to the members' sign-up form, unchanged, and keeps the profiles
through `SignUpTargetPath`, which `EmailVerifier::sendEmailConfirmation()` carries in the signed link (`next`) and
`handleEmailConfirmation()` keeps again, so signing in lands there whichever device opens the link.
`ChildUserProviderPass` decorates every `security.user.provider.concrete.*` built from
`doctrine.orm.security.user.provider` for a `Contract\UserInterface` class with `ChildUserProvider`: the
member first, then a child by pseudo; `refreshUser()` reloads a child through the loader. The site's
`security.yaml` declares nothing. `ChildProfilesListener` hands the profiles over on `UserAnonymizedEvent`
(`ChildRepository::handOver()` in SQL, then one `ChildHandedOverEvent` per profile) and deletes the rest.
`ChildrenAccountProvider` adds the section and the export, `LinkableRouteProvider` offers `config_children`
while the setting is on, and `ChildTools` (`config_account_children`) lets an administrator read them.

## Tutorial account

`c975l:config:tutorial-account` opens a throwaway account for whatever drives the back office in a
browser on a development copy — a tutorial recorder, an end-to-end run, a screenshot tool. It prints
`{"email": ..., "password": ...}` on one line, the password fresh on every call; `--as` picks the level
from `RolePreview::ladder()` (`contributor` by default, an emptied level taking the role above it), `--email` overrides `tutorial@example.com`, and `--close` removes it. An account left behind
is taken over, never duplicated. The command refuses to run outside the `dev` environment.

## Do not

- **Do not type a property against `App\Entity\User`** from a bundle. Use the contract.
- **Do not write the new address before it is confirmed**, nor add a pending column — the signed
  link carries it. Go through `EmailChanger`.
- **Do not put `PasswordStrength` or a hand-made `Length`/`Regex` on a new password** — use
  `PasswordPolicy`, one rule for every form. UiBundle shows the rule under the field by itself; a
  `help` on the field replaces it.
- **Do not add a `role_hierarchy`** expecting `ROLE_ADMIN` to imply `ROLE_EDITOR`.
- **Do not list `ROLE_SUPER_ADMIN` in `user-roles-available`.**
- **Do not reduce the token's roles to preview a level** — the firewall writes it back to the session
  as the real one. Go through `RolePreview`.
- **Do not keep the tutorial account** once the run is over, nor open it anywhere but `dev` — close it
  with `--close`.
- **Do not touch the session in `OAuthLoginController::checkPosted()`** — the cross-site POST carries no
  cookie, so it would start a new session over the visitor's.
- **Do not gate Google's or remember-me logins behind the login code**, nor lock the login when the code
  cannot be sent — the admin would be shut out of the site they have to repair.
- **Do not check `ROLE_ADMIN` in a controller** — read `site-role-admin` or `site-role-editor`.
- **Do not gate a screen open to the whole back office on `site-role-editor`** — use
  `BackOfficeAccessVoter::ACCESS`, or an admin-only account is turned away.
- **Do not put an admin role in the firewall's access control for `^/management`.**
- **Do not write a `RegistrationController` or a `ResetPasswordController`.** They are `Form` rows and
  a `FormActionInterface`.
- **Do not reveal that an email is already registered**, or that an address has no account.
- **Do not make `isVerified` editable** in a back-office form.
- **Do not disable an account nobody has confirmed** — delete it: the back office freezes `isEnabled`
  there, and a resent confirmation link would re-enable it.
- **Do not key the registration resend on `isEnabled`** — a disabled account would mail itself a link
  re-enabling it.
- **Do not cap the confirmation email on the caller alone** — a rate limiter keyed on an IP leaves a
  stranger's mailbox open to whoever holds a block of addresses.
- **Do not delete an inactive account** — anonymize it: its payments and invoices must outlive it.
- **Do not welcome a new member from the registration form** — listen to `UserCreatedEvent`, dispatched once the account is confirmed, so a bot posting addresses is handed nothing.
- **Do not listen to Doctrine's `preRemove` to detach what a user owns** — listen to `UserAnonymizedEvent`, dispatched before a hard delete as well.
- **Do not send an app code to an address outside `app-connect-schemes`**, nor store a code or a token
  in clear — `AppTokenManager` keeps their sha256 only.
- **Do not believe an id_token sent by the app** before `NativeIdentityVerifier::verify()`, nor add a passkey on the app's token alone.
- **Do not leave a personal field of the app's User out of `anonymize()`** — the command only knows the contract.
- **Do not write a custom authenticator or a second user provider for children** — the profiles go
  through `ChildLoginController` and the decorated provider, so the site's `security.yaml` stays as it is.
- **Do not give `ROLE_CHILD` the `ROLE_USER` rights** — a child's profile has no account page, no email,
  no export of its own; the parent holds them.
