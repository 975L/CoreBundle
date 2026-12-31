---
name: c975l-forms-emails
description: "Use this skill when building a form or sending an email in a Symfony application built on the c975L ecosystem — the admin-editable Form and FormField entities, the form block, form actions, the shared anti-spam layers and reCAPTCHA, the EmailTemplate builder, EmailService and the email layout registry. Covers why a contact form needs no controller and why a bundle never writes an email layout. Triggers on: FormTranslator, ui_form_label, ui_form_links, FormLinksTranslationType, followMovedLinks, translation_locale, FormTranslationBuilder, SeededTranslationWriteListener, translate a form, EmailAttachment, EmailAttachmentProviderInterface, EmailAttachmentRegistry, attachmentsFor, LegalDocumentAttachmentProvider, attachments, attaching a PDF, durable medium, Form entity, FormField, FormFieldTemplate, FormOutput, calculator, calculateur, ExpressionEvaluator, CalculatorExpressionLanguage, CalculatorController, ui_form_compute, isComputeOnly, submittable calculator, quote simulator, ui-calculator-form, ui-calculator-submit, _submit.html.twig, _flashes.html.twig, COMPUTED, ValidExpressions, FormOutputType, ui-calculator, TYPE_RANGE, TYPE_CHOICE, TYPE_CHECKBOX, TYPE_IMAGE, IMAGE_MIME_TYPES, IMAGE_MAX_SIZE, getMaxFiles, photo upload, image field, validateOptionValues, duplicate option value, NUMERIC_TYPES, yes/no switch, shareable link, query string, reset link, ui-calculator-reset, label.calculator_reset, autocomplete, PriceFormatter, optionLabel, price, priced field, priced choice, hiddenWhenZero, data-ui-calculator-hide-zero, detailed quote, outputsFirst, outputs_first, formulaVariables, formula-variables, FormExportProvider, FormImportProvider, site_form, exportSelection, FormController, form block, label.form_registered, label.form_submitted, FormActionInterface, SuccessUrlFormActionInterface, getSuccessUrl, successUrl, thank-you page, minDelay, submitLabel, getSubmitLabel, submit button label, FormActionRegistry, SendEmailFormAction, FormSeeder, form_url, FormPageUrlProviderInterface, FormBotProtection, honeypot, SenderDenylist, checkSender, form-sender-denylist, form-sender-denylist-source, c975l:ui:sender-denylist:update, disposable email, throwaway domain, no_limit, ui_rating, ui_favorite, ui_review, CaptchaType, CaptchaProviderInterface, RecaptchaProvider, captcha_provider, captcha-provider, captcha-recaptcha-site-key, site-form-delay, url-privacy-policy, text.gdpr_information, FormField::$url, bracketed label, plainLabel, splitLinkedLabel, EmailTemplateProviderInterface, EmailTemplateProviderRegistry, ProviderPass, EmailTemplateFactory, EmailTemplateHealthCheckProvider, EmailTemplateRepository, findForRendering, renderNamed, c975l:ui:email-templates:ensure, EmailTemplateEnsureCommand, seededBlocks, locale, TYPE_SLOT, TYPE_HTML, html block, slot, DATA_TYPES, isDataBlock, data block, backfill, FormEditUrl, EmailTemplate, EmailBlock, EmailService, EmailSendRequest, wrapLayout, EmailLayoutProviderInterface, email_template_body, email-debug, EmailDebugShortcutController, consumeDebugPreviews, EmailDebugExtension, ui_email_debug_previews, Email:DebugPreview, absolute_urls, AbsoluteUrlsExtension, FormTools, EmailTemplateTools, ui_form_field_edit, ui_email_block_edit, FieldTemplateTools, ui_field_template_save, ui_field_template_delete, ReportTargetProviderInterface, ui_report, ui_report_enabled, ReportPolicy, ui-enable-reports, ReportSetting, ReportController, ReportFormSeeder, FormSubmissionLabeller, ReportStateField, ReportStateType, ReportStateQueue, ReviewFormSeeder, ReviewType, ui_report_new, ReportFeedController, /status/reports, ui_report_list, ui_report_settings, ui_report_setting_edit, report a problem, signaler un problème, MCP."
---

# c975L UiBundle — forms and emails

> A form is a database row an editor composes, processed by a key your bundle registers. An email is a template body your bundle renders, wrapped by whichever layout the site has.

**Package:** `c975l/core-bundle` · **Bundle:** `c975L\UiBundle\` · **Twig namespace:** `@c975LUi` · **Translation domain:** `ui`

**Key source paths** (relative to this bundle's directory inside the package):
`src/Entity/Form.php`, `src/Entity/FormField.php`, `src/Entity/FormFieldTemplate.php`, `src/Entity/FormOutput.php`, `src/Service/ExpressionEvaluator.php`, `src/Service/CalculatorExpressionLanguage.php`, `src/Controller/CalculatorController.php`, `src/Validator/ValidExpressions.php`, `src/Form/FormOutputType.php`, `src/Management/FormExportProvider.php`, `src/Management/FormImportProvider.php`, `assets/js/formula-variables.js`, `src/Entity/EmailTemplate.php`, `src/Controller/FormController.php`, `src/Controller/Management/FormCrudController.php`, `src/Contract/FormActionInterface.php`, `src/Contract/SuccessUrlFormActionInterface.php`, `src/Service/FormSeeder.php`, `src/Service/SendEmailFormAction.php`, `src/Service/EmailService.php`, `src/Service/EmailTemplateRenderer.php`, `src/Service/EmailTemplateFactory.php`, `src/Service/FormEditUrl.php`, `src/Contract/EmailTemplateProviderInterface.php`, `src/Registry/EmailTemplateProviderRegistry.php`, `src/Command/EmailTemplateEnsureCommand.php`, `src/Management/EmailTemplateHealthCheckProvider.php`, `src/Repository/EmailTemplateRepository.php`, `src/Entity/EmailBlock.php`, `src/Model/EmailSendRequest.php`, `src/Model/EmailAttachment.php`, `src/Contract/EmailAttachmentProviderInterface.php`, `src/Registry/EmailAttachmentRegistry.php`, `src/Service/LegalDocumentAttachmentProvider.php`, `src/Controller/Management/EmailDebugShortcutController.php`, `src/Service/FormBotProtection.php`, `src/Form/CaptchaType.php`, `src/Twig/CaptchaExtension.php`, `src/Twig/EmailDebugExtension.php`, `templates/components/Form/`, `templates/components/Email/`, `src/Mcp/FormTools.php`, `src/Mcp/EmailTemplateTools.php`, `src/Mcp/FieldTemplateTools.php`

**Related skills:** `c975l-blocks`, `c975l-media`, `c975l-ui-assets`, `c975l-js-testing` in this same bundle, and `c975l-users`, `c975l-config` in ConfigBundle beside it.

## Forms are rows, not controllers

`Entity\Form` / `Entity\FormField` (`site_form`, `site_form_field`) hold a named form and its fields.
An editor composes one entirely from the back office; a bundle seeds its own and locks what it must.
**Registration, password reset and contact are all just rows** — there is no `RegistrationController`,
no contact controller, and there should be none of yours either.

- Rendering and submission are `Controller\FormController`'s, through the **`form` block kind**
  (embeds any form by name, anywhere a block can go) or the bare route.
- `Form::$enabled` pauses a form without unpublishing its page.
- `Form::$restricted` / `FormField::$restricted` lock what a bundle seeded — the field's type and its
  deletion, or the form's own name — while leaving it reorderable and relabellable.
- `Entity\FormFieldTemplate` is a catalogue of ready-made fields picked from a select rather than
  composed by hand.
- `FormField::$url` links the label: the words in brackets become the link ("I accept the [terms of
  use]"), else a "(read)" one follows it. Brackets are read only when a url is set, and the
  notification email lists the label without them (`FormSubmissionType::plainLabel()`).
- An `image` field (`FormField::TYPE_IMAGE`) takes photos: JPEG, PNG or WebP (`IMAGE_MIME_TYPES`), each
  under `IMAGE_MAX_SIZE`, and as many as its `maxValue` says (`getMaxFiles()`, one when unset, a
  `multiple` input above that). The action receives the `UploadedFile`s themselves and **owns their
  storage** - this bundle keeps none. `SendEmailFormAction` names them in the table and attaches them.
- `Form::$links` are the way out of a dead end ("already have an account, sign in"), following the
  form wherever it is rendered. Templates print them through `ui_form_links(form)`, labels in the
  visitor's language, never `form.links` straight.

### Processing a submission

Implement `Contract\FormActionInterface`, one `getKey()` per implementation; `Form::$action` stores
which key handles a form and `Form::$actionConfig` is free-shape JSON only that action reads. **This
bundle never knows what your action does.**

`Service\SendEmailFormAction` (key `send_email`) is the built-in one, so a form built purely through
the admin still notifies someone, configured through `actionConfig` (`to`, `from`, `replyTo`,
`subject`, `template` or `emailTemplate`, `senderEmailField`, `offerReceiveCopy`), everything unset
falling back on the site-wide `email-*` settings. `offerReceiveCopy` sends the whole copy to the signed-in
account's own address (`CurrentAccountAddress`, `copyToEmail`). Any other address, which proves nothing, only gets a
fixed acknowledgement on a request of its own (`label.form_acknowledgement_subject`, `text.form_acknowledgement`),
carrying nothing the visitor typed: the site never relays a visitor's text to a third party; one address gets
three a day at most whoever types it (`limiter.ui_form_acknowledgement`, keyed on its sha256), the message
still reaching the site past that. Its box therefore
reads "Receive an acknowledgement of receipt" (`label.receive_copy`), the most any visitor is sure to get.

**The flash shown after a submission is picked on the action's key**, in `FormController::submit()`:
`send_email` says the message was sent, `register` says a confirmation email may not have been resent
(`EmailVerifier` holds an address for an hour), everything else keeps the generic `label.form_submitted`.
An action whose success genuinely needs its own wording adds a branch there and a key in the `ui` domain —
`Form` carries no per-row success text.

**Where a successful submission leads** is back to the page the visitor came from, with that flash,
unless a page of its own is named — then the visitor is redirected there and the flash left out. An
action implementing **`Contract\SuccessUrlFormActionInterface`** answers `getSuccessUrl()` after a
`handle()` returning `true` (the page of what it just created; it implements `ResetInterface`, since it
keeps that url between the two calls); otherwise the **`successUrl`** key of `actionConfig`, which an
editor sets for any action (a thank-you page). A failed action never leads to either.

**The submit button's wording** is the generic `label.send` unless the **`submitLabel`** key of
`actionConfig` names one — a single text, or one per language (`{"fr": "Je raccourcis", "en": "Shorten"}`),
a language the map misses falling back on `label.send` (`Form::getSubmitLabel($locale)`).

`Service\FormSeeder::ensureForm()` / `ensureEmailTemplate()` are how a bundle gets its rows in place
out of the box — idempotent, seeding `restricted` rows, backfilling an older seed in place, **never
overwriting an admin's edit**, and neither flushes, so a batch stays one transaction.

`form_url(name)` answers where a form is actually reachable: a bundle displaying it on something
richer than the bare route contributes its url through `FormPageUrlProviderInterface`, and a template
linking to a form never has to know which bundles are installed.

### A form that computes instead of being sent

A `Form` owning at least one `Entity\FormOutput` (`site_form_output`) is a **calculator**:
`Form::isCalculator()` is what every path branches on. Left **without an action** it computes and
displays and never submits; **given one** (`send_email`, any `FormActionInterface`) it is also sent — a
quote simulator, the visitor reading the estimate then asking for the quote without typing anything
twice. `FormController::isComputeOnly()` (`isCalculator()` and no action) is the one discriminant: the
outputs decide that it computes, the action decides that it is sent. The `form` block embeds it like
any other form.

- An output is a **formula an admin types** (`km_an / 100 * conso * prix_e85`) plus its format, unit
  and decimals. The unit is trimmed and set off from the figure by a **non-breaking space**, as the
  percent sign is — an admin types `t`, never ` t`, and never the space itself. Order matters: an
  expression only sees the outputs **above** it. An invisible output
  is an intermediate step the others read — which is why there is no table of constants: a
  coefficient is a literal, an editable price is a field with a default, a sub-total is a hidden output.
- **Variables** are the `number`/`range`/`choice` fields plus the outputs above, named by the row's
  own slug with dashes turned into underscores. `FormFieldNamer` names fields and outputs in **one**
  namespace; `FormCrudController` hands the current ones to `assets/js/formula-variables.js`, which
  makes them buttons inserting a name at the cursor, and still spells them out in the outputs help.
- **Two `choice` options never share a value**: `FormField::validateOptionValues()` refuses it on
  `optionsText`, since Symfony's `ChoiceType` then submits 0, 1, 2... and the formula reads those instead.
- `Service\ExpressionEvaluator` is the only place a formula becomes a number.
  `Service\CalculatorExpressionLanguage` overrides `registerFunctions()` **without calling the
  parent** — that is what drops `constant()`/`enum()` — and keeps `abs ceil floor max min round`.
  **Never evaluate an expression in JavaScript**: one formula, one implementation.
- `Validator\ValidExpressions` checks every formula on **every** save, because relabelling a field
  renames the variable the formulas read. `ExpressionEvaluator::lint()` answers in the site's own
  language: which way the brackets fail to match, the mistyped name with the closest declared one
  beside it, and otherwise its own wording with the parser's message kept behind it.
- `Form::$outputsFirst` (`site_form.outputs_first`) is the admin's call on which column is read first
  — the results or the controls that move them. The template carries it as a class, the stylesheet
  reorders the same DOM, so nothing focusable is reached out of the order it is read in.
- `Controller\CalculatorController` (`ui_form_compute`, `/form/{name}/compute/{_locale}`) answers a
  recomputation as JSON: a read, so no CSRF, no session, and **outside** `limiter.ui_form` — a dragged
  slider would exhaust it. The page's language rides the url as a route attribute, which
  `LocaleListener` leaves alone: the recomputation is a main request of its own, and would otherwise
  print `1,620 €` on a French page read with an English browser. Never pass it as `?_locale=`, which
  that listener keeps in session as the visitor's choice.
- The results are rendered **server-side** before any script runs; `assets/js/calculator.js` only
  keeps them in step, debounced, sending the number, range, checkbox and select controls alone
  (`COMPUTED`) — a name, an email or a message never rides the query string of that GET.
- An estimate is **shared by its link**: `calculator.js` writes the `COMPUTED` controls moved off their
  default into the page's own query string, keyed by field name, and sets them back on load; those
  controls carry `autocomplete="off"` so a reload never restores them — a checkbox excepted, HTML
  forbidding the attribute there, and `calculator.js` asking the results again when Firefox restores one.
  Never put a name or email there.
- A **reset link** (`reset` target, `.ui-calculator-reset`, `label.calculator_reset`) shows once a
  `COMPUTED` control leaves its default, and puts every control and the query string back to the defaults.
- A `checkbox` is a numeric type (`FormField::NUMERIC_TYPES`): a yes/no switch reading `1` ticked and
  `0` otherwise, sent by its state even unticked, its default applying only when nothing was sent.
- A field given a `price` (`FormField::$price`, in cents, read in euros by `getPriceAmount()`) reads as its value times that price in a formula — a
  ticked box reads its price — and shows it after its label, on the page and in the email, written by
  `Service\PriceFormatter`, the one writer of an amount. Never repeat that price inside a formula.
  A priced `choice` shows value × price after each option instead (`PriceFormatter::optionLabel()`),
  never after its own label, and leaves an option worth 0 or a non-numeric one bare.
- An output ticked `hiddenWhenZero` (`FormOutput::$hiddenWhenZero`) is a line of a detailed quote: hidden
  on the page (`data-ui-calculator-hide-zero`, toggled by `calculator.js`) and left out of the email while it is 0.
- A compute-only calculator gets **none** of the protections below: nothing is submitted, and no CSRF
  token or bot timer starts a session on a cached page. A calculator given an action gets **all** of
  them, exactly as any form.
- A submittable calculator is still drawn by `Calculator.html.twig`, wrapped in a
  `<form class="ui-calculator-form">` set to `display: contents` so the two columns stay the grid's
  items, its button under both (`.ui-calculator-submit`). The button and its notes are the
  `templates/components/Form/_submit.html.twig` partial, the flashes
  `templates/components/Form/_flashes.html.twig`, both included by `Form.html.twig` too — override
  them once for both. A failed validation re-renders the results of what the visitor typed.
- `SendEmailFormAction` writes a `choice` by its option's **label** and a `checkbox` as a translated
  `label.yes`/`label.no` (for every form), and appends each
  visible output of a calculator, formatted as the page showed it, after the fields — through an
  optional `ExpressionEvaluator` constructor argument, so a subclass wiring it by hand still works and
  simply sends no results.
- A calculator **travels**: `Management\FormExportProvider`/`FormImportProvider` (kind `site_form`)
  plug Forms into the **Export sync (everything)** shortcut and the **Import content** screen, and the
  Form index carries an "Export selection" batch action. A `Form`, its fields and its outputs are all
  matched by `name`; a row the payload drops is removed, except a **restricted** field, and
  `restricted` is only ever set on a row the import creates.

### A form in the site's other languages

What an admin types in the form builder is text a visitor reads, not a translation key, so it is
translated the way a page's own text is. `Service\FormTranslator` puts `FormField`'s `label`,
`placeholder` and `defaultValue`, and `FormOutput`'s `label` and `unit`, in the shared `Translation`
table (`Translation::OWNER_FORM_FIELD` / `OWNER_FORM_OUTPUT`) — **one form in every language**,
`Form::$name` being unique site-wide, so a second row was never an option. No migration: the table
takes a new owner type as it stands.

- A field's `name` is its programmatic key — the HTML input name, the key an expression reads — and is
  **never** translated. Choice options are not covered yet, living inside a JSON column.
- The labels of `Form::$links` are translated under the form itself (`Translation::OWNER_FORM`,
  `links.<index>.label`), offered on its language screen by `FormLinksTranslationType`, their urls left
  as typed. A link moved, rewritten or removed on the composing screen takes its translations along or
  loses them (`FormTranslator::followMovedLinks()`, the rule `BlockType` applies to a block's cards
  through `ContentTranslator::movedFields()`).
- The public form reads them in one query for the whole form (`preloadFields()`, called by
  `Form\FormSubmissionType`); a calculator's results read theirs through `ExpressionEvaluator` for the
  unit and the **`ui_form_label()`** Twig function for the label — named apart from Symfony's own
  `form_label()`.
- The back office writes them on the form's own screen: the same `?contenu=xx` language selector the
  page screen has, offering the translatable texts alone, unmapped, with the source between brackets
  marking what is left to do (`FormFieldType` / `FormOutputType`'s `translation_locale`, shared through
  `FormTranslationBuilder`). That screen **neither adds nor deletes a row** — a form is composed once,
  and a field taken away from one language would be taken away from every language at once.
- A seeded form carries the wording its declaration shipped for the other languages, but only for a
  form the run has just created: `SeededTranslationWriteListener` writes them once the caller's flush
  has given the fields their ids.
- `TranslationPurgeListener` takes a removed field's, result's or form's translations with it.
- A site declaring a single language pays nothing for any of this — `ContentTranslator` short-circuits
  on `isActive()`.

### Protections, already there

Shared by every public form, with **nothing to wire**: a rotating honeypot and a minimum submit delay
(`site-form-delay`, which a form overrides with `minDelay` in its `actionConfig`), a site-wide GDPR information line (`url-privacy-policy`), a live MX/A DNS check on every
email-typed field, a denylist of sender domains dropping the submission silently like the honeypot
(`form-sender-denylist` plus the community list of throwaway domains `c975l:ui:sender-denylist:update`
downloads nightly into `var/`, the password reset request exempted; a controller of its own calls `FormBotProtection::isUntimed()` then `isSuspicious()` before
`handleRequest()` and `startTimer()` right before rendering: a POST no display armed is shown back filled with
`text.form_resend`, never run), `IsTrue` on every required checkbox, a rate limiter counting a caller rather than
an address (an IPv6 one by its /64), and a captcha — a no-op unless `captcha-provider` names a service
whose own keys are filled in (`captcha-recaptcha-*` for reCAPTCHA v3, the one shipped), and always in
the `dev` environment, whose production keys refuse localhost. A template saying which service the site
uses (the privacy policy) reads `captcha_provider()` instead, `dev` included.

**The captcha is a connector**: a new service is a `Contract\CaptchaProviderInterface` (auto-tagged
`c975l.captcha_provider`) plus a driver registered in the driver map of `assets/js/captcha.js` and its paragraph
in `templates/models/france/providers/captcha-<slug>.*.html.twig`. **Never write a service's name, url
or keys into `CaptchaVerifier`, `CaptchaType` or `captcha.js`** — they belong to its provider.

**Under `test` no limiter of this bundle refuses anything** — `ui_form`, `ui_rating`, `ui_favorite`,
`ui_ai_search`, `ui_ai_search_site`, `ui_review`, `ui_report` and `ui_form_acknowledgement` are prepended with `policy: no_limit` there, so a site's own functional suite never
meets a 429 it caused itself. The numbers stay declared and `RateLimiterGuard` stays wired: only the
refusal disappears, and what a refusal does is tested against a limiter a test builds for itself.

Google's script is fetched only once the visitor interacts, and the token requested only on submit —
a token grabbed on page load expires after two minutes anyway. If Google is unreachable the form is
submitted with an empty token and the server decides: a visitor is never stuck on a page that
silently refuses to submit.

## Visitor forms served by a route of their own

The report form and the review form are seeded Form rows without action (`ReportFormSeeder`, `ReviewFormSeeder`,
run by `c975l:ui:email-templates:ensure`), so their wording and extra fields are the administrator's, while their
own routes (`ui_report_new`, `ui_review_new`) know what the visitor writes about. The fields they read are named
by the seeder's constants; any added field is passed through `FormSubmissionLabeller` to the site only. A form
of this kind is never offered by the form block nor served by `/form/{name}`: never give it an action.

## Reporting a problem: a form a bundle never writes

A "report a problem" link under a page, a book or a film step needs no controller of the bundle owning the thing;
its form is the seeded `report` Form (`ReportFormSeeder`, no action, `message` and `email` read by name, any added
field stored under its label), served only by `ui_report_new`: implement `Contract\ReportTargetProviderInterface` (autoconfigured) - `getReportTypes()`
names the kinds, `isReportedByDefault()` says which are open before an administrator sets them (off for a book or a product), `resolveReportTarget(type, key, step)` answers a `Model\ReportTarget` read from the bundle's own data,
`null` for whatever a visitor may not see - then drop `{{ ui_report('book', book.id) }}` (or `ui_report('tutorial', slug,
loop.index)` under a step) in the template. **Never put what is reported in a form field**: the route names it and the
provider resolves it, a forged post naming nothing else. Whether the link shows is `ReportPolicy`'s three levels
(`ui-enable-reports`, then the kind, then the thing, set on the Report settings screen or by `ui_report_setting_edit`),
read again on submit, and the bundle puts `Field\ReportStateField::new('book')` on the thing's edit screen for its own level; a template caching the link tags it `ReportPolicy::CACHE_TAG`. A ticketing reads the reports
from `/status/reports?after=<id>` with the site's status key - the site never pushes them anywhere.

## Emails

Two natures of content, two paths — **do not confuse them**:

- **Editorial content** (account confirmation, forgotten password, a contact notification): an
  `EmailTemplate` seeded by `FormSeeder::ensureEmailTemplate()`, editable in the back office.
  Substitution of `{{ variables }}` is **literal**, the block vocabulary is closed (`heading`, `text`,
  `html`, `button`, `image`, `divider`, `spacer`, `fields_table`, `slot`), and **there is no loop**. `html`
  is the one kind rendered as written rather than escaped - what a link or a bold word needs; a bare
  newline in it becomes a `<br>`, and placeholder values are still escaped on the way in.
- **Structured content** (an order recap, a list of tickets, download links): a Twig template of
  **body only**, living in your bundle, rendering its own components. It cannot be expressed in blocks
  — and there is no point: a client does not edit a table of order lines.

```php
$this->emailService->send(new EmailSendRequest(
    subject: $subject,
    context: ['basket' => $basket],
    template: '@c975LPayment/emails/confirm_order.html.twig',  // the BODY alone, no extends
    wrapLayout: true,
    to: $basket->getEmail(),
    bcc: $this->configService->get('shop-email-bcc'),
));
```

`headers` sets extra headers on the message, name => value (a reminder's `List-Unsubscribe` and
`List-Unsubscribe-Post`, RFC 8058): a name EmailService sets itself (From, To, Subject...) or a value
spanning lines is dropped, and the copy sent to `copyToEmail` carries none of them.

**`wrapLayout: true` is what dresses it**: `EmailLayoutProviderInterface` answers with SiteBundle's
branded layout when that bundle is installed, and with this bundle's bare one otherwise. Its
`wrap(string $bodyHtml, ?string $locale = null)` receives the language the body was resolved in, so the
layout's own wording follows the recipient rather than whichever row the database returns first;
`EmailService` passes none, `findForRendering()` then falling back on the site's default locale. A request
carries **exactly one** body — `template`, `html` or `text` — anything else is refused rather than
sent as whichever the chain tested first. A `text` body (a system email: digest, alert) goes out as
plain text plus its HTML twin (`@c975LUi/emails/text.html.twig`) in the layout, when one is registered:
an address alone on its line becomes a button, any other address a link - write it on a line of its own.
`SendEmailFormAction`'s default body is wrapped too; a site's own `template` stays a whole document.

**A root-relative path does not survive the send.** A mailbox has no page to resolve `/medias/…`
against, so an `src` or an `href` starting with a single slash is a broken picture and a dead link the
moment the message leaves. `|absolute_urls(baseUrl)` (`Twig\AbsoluteUrlsExtension`) rewrites them
against the site's own address, applied to the whole rendered layout rather than template by template:
the paths come from `asset()`, from components building their own `src` and from addresses typed
relative in the back office, and the layout is the one place they all pass through. `//host/…` and
`data-src` are left alone, and an empty address leaves the html untouched.

The six address settings (`email-from`, `email-from-name`, `email-to`, `email-to-name`,
`email-reply-to`, `email-reply-to-name`) live in ConfigBundle and resolve on their own; an explicit
`to:` wins. A `to:` or `replyTo:` other than the configured address never takes the configured name: without
a name of its own, it is named by the address. `bcc` is a real blind copy, not to be confused with `copyToEmail`, which sends a **second**
message. `preface` is one plain sentence `EmailService` escapes and writes ahead of an `html` or `template`
body, inside the layout when `wrapLayout` is on; a `text` body ignores it.

**Nothing is sent while the debug mode is on.** `email-debug` (a restricted config) plus
`ROLE_SUPER_ADMIN` makes `EmailService` render the message and stash its preview in the session
instead of sending it — anyone else keeps getting real sends. Whichever page follows shows it, the
layout rendering `<twig:c975LUi:Email:DebugPreview/>` above the flashes, so an email dispatched from a
message handler or a command is as visible as one a form sent. Nothing to implement anywhere: every
email of the site goes out through `EmailService::send()`, which is the only place the mode is read.
A send with no session to stash a preview in goes out for real rather than being destroyed silently.
It is switched from the dashboard's **"Enable / Disable"** row
(`Controller\Management\EmailDebugShortcutController`), whose tile stays warning-colored for as long
as the mode is on.

## A declared email, one row per language

`FormSeeder::ensureEmailTemplate()` seeds a template on the spot; **declaring** it instead is what makes it
reachable to everything else. Implement `Contract\EmailTemplateProviderInterface::getEmailTemplates()`
(auto-discovered by interface, no tag - see `ProviderPass`) and return `name => locale => blocks`:

```php
public function getEmailTemplates(): array
{
    return ['shop_order_confirmation' => ['fr' => [...blocks...], 'en' => [...]]];
}
```

One declaration, four readers - the seeder, `c975l:ui:email-templates:ensure`, `renderNamed()` and
`Management\EmailTemplateHealthCheckProvider`. A bundle that seeds its templates from inside its own installer
is invisible to the other three, which is how a site ends up quietly unable to send a password reset.

- **The languages come from ConfigBundle's `CatalogueLocalesInterface::shipping('<domain>')`**, never from a list
  written in the provider nor from `kernel.enabled_locales`: it keeps the site's languages having a catalogue of
  their own, where the translator would fill a missing one with its fallback. A regional language counts by its parent
  (`fr_CA` by `fr`), and English is added when the default language is not shipped, its row being seeded from it.
- **`EmailTemplate::$name` is unique *with* its `locale`**, not on its own: one e-mail is one name, written once
  per language the site answers in. `renderNamed(name, variables, locale)` takes the **recipient's** language -
  neither the request's nor the site's, a reminder going out from a nightly command - and
  `EmailTemplateRepository::findForRendering()` tries it, then the site's own, then whichever version exists.
- **`c975l:ui:email-templates:ensure` belongs in `deploy.yml`.** It is safe on every deployment and is the only
  thing that reaches a site built before your bundle gained that e-mail. It also **adopts** the rows a site had
  before e-mails carried a language, instead of seeding a duplicate beside each one - a generated migration
  brings the column and never the rows.
- **`renderNamed()` renders the declaration itself when the site has no row**, through `EmailTemplateFactory` -
  the one place a declaration becomes an `EmailTemplate`, shared with the seeder, which persists it. A template
  deleted in the back office is an uneditable e-mail rather than a missing one, so a missing row is a warning
  and not an error.
- **Put the default wording in your translation catalogue** and have the provider read it, rather than writing
  the sentences into the PHP: the same string then serves the seeded row, the fallback render and any language
  a translator adds later. Declare the locales your catalogues actually cover.

### Data blocks: what an email is *for*

`slot` and `fields_table` are the two kinds the **code** fills in (`EmailBlock::DATA_TYPES`, `isDataBlock()`).
An order confirmation without the order's lines confirms nothing.

- **A `slot` is a fragment the sending bundle rendered** - an order's lines, its delivery address - named by the
  block's `label` and handed over in the `slots` key of `$variables`. It is written out **raw**, deliberately
  kept away from `substitute()` and from the escaping every other block goes through, which is safe **only**
  because that markup comes from a bundle's own Twig and never from anything typed in the back office. A slot
  holding nothing renders nothing, so an order carrying no gift card shows no empty row.
- **A `fields_table` reads the `fields` key** (label => value, both escaped) and an optional `field_urls` key
  (the same label => an absolute url), which turns the label into a link.
- **On a restricted template, a data block moves but is never deleted.** `EmailTemplateCrudController` puts back
  any that a submission dropped, and `EmailBlockType` locks a saved one's kind and slot name (retyping a `slot`
  into a `text` is a deletion by another road). `email-data-block.js` takes the delete button out of the page,
  but the page is only the courtesy - the guarantee is server-side. A restricted `Form` keeps its restricted
  fields the same way, and a restricted `Form`, `EmailTemplate` or `FormFieldTemplate` is left in place
  by `deleteEntity()` with a warning flash, which EasyAdmin's batch delete calls directly, the rest of the batch going on.
- **A declaration that grows after the sites were built** is backfilled: `ensure` appends the data blocks a
  template never had, once each, `EmailTemplate::$seededBlocks` recording what it has already been offered.
  That is the whole difference between a template that never received a block and one whose admin took it out.
  **Wording is never backfilled** - a sentence is the admin's to write and has no identity to match on.

## Attaching a file to an email

`Model\EmailAttachment` + `EmailSendRequest::$attachments`:

```php
new EmailSendRequest(
    subject: $subject, context: [], template: $template, to: $email,
    attachments: [new EmailAttachment('conditions-generales-de-vente.pdf', $pdf)],
);
```

The **bytes** and not a path: what is attached is commonly a document drawn for that very message and written
nowhere (see `PdfGeneratorInterface` in `c975l-media`). A copy sent to `copyToEmail` carries the same files - it
is the same message, sent to a second address. In debug mode the preview **names** the attached files and never
carries them, the preview living in the session.

**Attach rather than link where the law asks for a durable medium.** A distance seller owes its customer the
confirmation of the contract on a support the customer keeps (art. L221-13 du Code de la consommation); a link
points at a page that can be rewritten, which the CJEU said is not one (C-49/11).

### Which documents a named email carries is stored, not coded

The constructor above is the low-level path, for a caller already holding the file. For a **named** e-mail, the
answer lives in the database beside the blocks that make up its body - same rule as every sentence in it.

```php
class InvoiceAttachmentProvider implements EmailAttachmentProviderInterface
{
    public function getAttachmentKinds(): array
    {
        // Namespace the kind: it is stored as it is in the template's row
        return ['shop:invoice' => t('label.invoice', [], 'shop')];
    }

    public function createAttachment(string $kind, array $context): ?EmailAttachment
    {
        $basket = $context['basket'] ?? null;

        // null for the ordinary nothing-to-attach: a kind another provider owns, an order with no invoice yet
        return $basket instanceof Basket ? new EmailAttachment('facture.pdf', $this->draw($basket)) : null;
    }
}
```

- Auto-discovered, no tag (`Registry\EmailAttachmentRegistry`, `Compiler\ProviderPass`).
- The label is a `TranslatableInterface`, so it carries its own domain - a shop's document is named in the shop's
  catalogue. The builder translates it once, a choice label being an array key.
- The admin ticks kinds per template in **Email templates → Attachments** (`EmailTemplate::$attachments`, a JSON
  column). **Nothing is ticked by default**: whether an order confirmation travels with the terms of sale is a
  shopkeeper's decision about their own shop, not a bundle's.
- The sender asks `EmailTemplateRenderer::attachmentsFor(name, context, locale)` and hands the result to
  `EmailSendRequest::$attachments`. See the basket e-mail factory of `c975l/payment-bundle`, which passes the
  order and the language it was placed in, so every basket e-mail gains the feature at once.
- Read off the site's **own row** only: an e-mail falling back on a declared body (a row deleted in the back-office)
  goes out alone until `c975l:ui:email-templates:ensure` seeds the row again.
- `Service\LegalDocumentAttachmentProvider` ships every `LegalModelCatalog` model as `legal:france/terms-of-sales`
  and friends, drawn through `Service\LegalDocument` - the page and the attached file are the same document, and
  the PDF is redrawn as soon as its text changes. The document is the oldest visible `legal_model` block of a
  published page (else the model as shipped), never a copy in the trash. The filename is written in the recipient's language.
- New column: `site_email_template.attachments`. Generate a migration on each site.


## Forms and e-mails for an AI agent

`Mcp\FormTools` and `Mcp\EmailTemplateTools` join `UiMcpProvider` under the `ui` key, for
`site-role-admin` as on their screens. An agent reads the forms field by field and the e-mails block by
block, then writes a field's label or placeholder (`FormFieldNamer::nameFields()` then the whole form
validated, so a formula losing its variable refuses the label) and the words of a heading, text, button
or image block. Markup, links, slots, fields tables, a form's action and its `actionConfig` (addresses)
and what visitors sent are never given nor written.

`Mcp\FieldTemplateTools` gives the field templates to an administrator: `ui_field_template_save` adds
one (name and label required) or changes only what is given, a type outside `FormField::TYPES`
refused, and `ui_field_template_delete` keeps a template the site seeded (`isRestricted()`).

## Do not

- **Do not write a controller for a form.** It is a `Form` row and a `FormActionInterface`.
- **Do not create a fields table for your bundle's form.** Use `Form` / `FormField`.
- **Do not add your own honeypot, delay, captcha or rate limiter** — they are already on every form.
- **Do not build a second form to send a calculator's estimate** — give the calculator an action.
- **Do not multiply a priced field by its price again in a formula** — it already reads as value × price.
- **Do not test `isCalculator()` alone to decide whether a form is sent** — a calculator with an action
  is; the branch is `isComputeOnly()`.
- **Do not overwrite an admin's edit when seeding.** `FormSeeder` only ever fills what is unset.
- **Do not translate a field's `name`** — an expression and the HTML input read it, and both break the day a language changes one.
- **Do not write an email layout in a satellite bundle**, and do not `extends` a layout from an email
  template: send the body with `wrapLayout: true`.
- **Do not write a color, radius or font inline on an email button** (`.btn`/`.btn-primary`): the layout's
  inliner keeps an inline value over the theme's, and every site's buttons would come out the same blue.
- **Do not turn structured content into an `EmailTemplate`** — the blocks have no loop, and the
  structure would be lost without becoming editable.
- **Do not seed a bundle's e-mails from its own installer** — declare them through
  `EmailTemplateProviderInterface`, or the command, the renderer and the health check never see them.
- **Do not ship a Twig body beside a declared e-mail.** It reads like a safety net and is really a second
  copy of the same sentences, which drift. `renderNamed()` falling back on the declaration is the net.
- **Do not put anything typed in the back office into a `slot`** — it is rendered raw, unescaped.
- **Do not pass more than one body** to an `EmailSendRequest`.
- **Do not declare your own `email-*` address settings** when the six shared ones answer.
- **Do not leave the email debug mode on.** While it is, a `ROLE_SUPER_ADMIN` only ever gets a
  preview and no message leaves the site.
