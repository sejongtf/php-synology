# AGENTS.md

`sejongtf/synology` — a PHP 8.2+ Composer library wrapping the Synology DSM Web API.

**Read [CONTRIBUTING.md](CONTRIBUTING.md) before changing code.** Layout, design intent,
commands, tests, codegen, release and documentation rules all live there; this file does not
repeat them. How the library is used is in [README.md](README.md).

## Before you finish

```bash
vendor/bin/phpunit                      # no network
php tools/generate-apis.php --diff      # must be empty
php -l <changed files>
```

Run `composer install` first if `vendor/` is missing. Never commit `composer.lock` or
`phpunit.xml`.

## Things that look wrong but are not

Much of this code was settled against real hardware. These are the parts an agent is most likely
to "fix"; the reasoning is in the named section of CONTRIBUTING.md.

- **Don't JSON-encode string params.** Raw strings are correct, whatever the official examples
  show. Arrays are encoded once, in `Api::raw()`; never `json_encode()` in an Api method.
  The one exception is `SYNO.Cal.*`, whose classes set `QUOTE_STRINGS` (measured) — don't widen
  it, and keep `_sid` appended after the encoding. (Design › Api)
- **Don't put `SynoToken` in the body, don't send an empty body, don't move routing keys to the
  URL.** They fail with 119 and 101. (Design › Wire format)
- **`_sid` belongs to `Api::raw()`, `SynoToken` to `Http\Connection`** — don't collapse them.
  Never call `$this->connection->request()` from an Api method. (Design › Who attaches what)
- **Keep the assembly in `Connector`.** Don't wire a client anywhere else, don't hoist the
  store lookup in `Http\Connection::request()` above the `_sid` check, and don't hand
  `Authenticator` the decorated store — each makes the lazy login recurse.
  (Design › Session and login)
- **In `Authenticator`, read `did` before `forget()`, and clear the OTP code before the login
  call.** Reordering either breaks enforced-2FA accounts without failing a retry-path test.
- **Don't move version pins to the registry's `maxVersion`.** `SYNO.API.Auth` at 6,
  `SYNO.Chat.Channel::enter` at 2 and `SYNO.Cal.Event` at 5 (not 6) are deliberate. Codegen drift and `미선언` lines are not bugs.
  Don't wire `ApiRegistry::negotiate()` into the request path. (Registry dumps, Codegen)
- **Don't let codegen overwrite an existing Api file.**
- **Don't merge `AuthException`'s and `FileOperationException`'s code tables** — the 400s collide.
- **Don't wrap `Response::data()`/`error()` in value objects or interfaces again.** (Design › Responses)
- **Don't add upload methods back to `$methods`** — there is no multipart transport.
- **Don't relax `DependencyGuardTest`.** A failure is a regression. No `Nyholm\`, Laravel or
  Guzzle references in `src/`.

## Working rules

- Integration tests (`tests/Integration/`) hit a live NAS. Don't run them unless asked, and never
  add one that writes. Judge on whether the result actually narrowed, not on `success`.
- New `src/` files declare `strict_types=1`; code comments are in Korean.
- Keep `@method`/`@property` docblocks in sync with `$methods`/`$apis`.
- Never add or bump `version` in `composer.json`.
- A new top-level file or directory needs a decision in `.gitattributes`.
- When behaviour changes, update README.md **and** README.ko.md in the same commit, plus
  CONTRIBUTING.md; a change a caller would notice also gets a `## [Unreleased]` entry in
  CHANGELOG.md.
