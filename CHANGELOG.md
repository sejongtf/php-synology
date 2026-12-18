# Changelog

Notable changes per release. Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Versions are `0.x`, where **a minor bump is the breaking one** and a patch carries fixes and
backward-compatible additions — the same axis Composer's `^0.2` constraint uses.

## [Unreleased]

## [0.3.0] — 2026-12-18

### Changed

- **Breaking:** every Calendar API (`$syno->calendar->…`) now sends string parameters
  JSON-quoted, as the Calendar web UI does. Calendar reads each value as JSON, so an empty
  string sent raw — `color: ''`, or `tz_id: ''` for an all-day event — was rejected with 9009,
  and a string such as `'123'` could be read as a number. Pass strings and arrays as plain PHP
  values; **a JSON string you encoded yourself is now sent as a string**, so pass the array
  instead. Other services are unchanged.
- **Breaking:** `$syno->calendar->event`'s `set`, `list` and `get` go out as v5 (they were v3,
  v3 and v4), matching `create` and `delete`. v1–v4 are an older generation with different field
  names, so a payload built for the old versions will not fit:
  - Times are Unix seconds (`dtstart`, `dtend`, `start`, `end`), and the time zone key is
    `tz_id`. Reminders are `notify_setting`, repeats `repeat_setting`, the occurrence key
    `recurrence_id` (underscore).
  - `list` takes `cal_id_list` (an array of calendar ids) with `start`/`end`, and answers
    `{list: [...]}` with recurring events **expanded into one entry per occurrence** — the same
    `evt_id` can appear many times.
  - `get` takes `evt_id`, or `ical_uid` with `cal_id` (plus `recurrence_id` for one
    occurrence).
  - `set` takes the event's input fields — `evt_id`, `cal_id`, `original_cal_id`, `dav_etag`,
    `summary`, `description`, `color`, `is_all_day`, `tz_id`, `dtstart`, `dtend`,
    `is_repeat_evt`, `participant`, `notify_setting`, `attachments`, `location_info`,
    `personal_property` — and answers with the updated event. `get` does not return `cal_id`;
    take it from the calendar list. Leave `repeat_setting` out for an event that does not repeat.

  On Calendar 3.0, v4 `get` given `evt_id` and `cal_id` was measured failing with 121. To keep
  the old behaviour of `list` (v3 still answers), name the version:
  `$syno->calendar->event->request('list', version: 3, params: [...])`.

## [0.2.4] — 2026-12-18

### Added

- `CalendarException` describes Calendar's own error codes 9001–9023 — for example 9004 when
  the `dav_etag` you sent no longer matches, 9009 for an invalid parameter. They used to read
  `Unknown error code: 9004`. Only the message is new: the class, the 400–421 table and
  `getErrorCode()` are unchanged.
- `$syno->calendar->cal->set([...])` sends `SYNO.Cal.Cal` v5 `set`; it used to throw
  `BadMethodCallException` ("not implemented"). Send the whole calendar as `get` returns it, not
  only the fields you change — the server appears to check every field as required.
- `$syno->calendar->event` gains `subevent_set`, `invite_event_set`, `invite_subevent_set`,
  `set_exdate` and `set_personal_property`, all at v5. They take v5 field names
  (`notify_setting`, `tz_id`, `dtstart` in Unix seconds). `set`, `list` and `get` are still
  pinned to v3/v4 and take the older names, so don't reuse one payload across the two.

### Changed

- The package as Composer installs it now carries only what runs in your process: `src/`,
  `composer.json`, both READMEs, `CHANGELOG.md` and `LICENSE`. `tests/`, `tools/` and the
  registry dumps under `resources/registry/` no longer land in `vendor/`. Nothing loads them at
  runtime; if you were reading the dumps, ask the NAS with `$syno->discover()` instead.

### Fixed

- `$syno->calendar->cal->delete()` and `$syno->calendar->event->delete()` return the response
  `data` (`array|null`) like every other API call, instead of throwing it away. A DSM error now
  comes back as `null`. If DSM answers a successful delete with no `data` key, that is `null`
  too — call `raw('delete', params: [...])->success()` when you need to tell the two apart.
  `Event::delete()` no longer declares `: void`.

## [0.2.3] — 2026-07-30

### Added

- `Synology::to($url)` returns a `Connector` that assembles the client. `withSession()`,
  `withStore()` and `connect()` now delegate to it and behave exactly as before.
- `Connector::onLogin()` wraps the **cold-start login** — the one `AuthenticatingStore` performs
  when the store comes up empty. It receives the default login closure and may return a session
  without calling it. This is the only cover for a login stampede when a store is shared across
  processes and empties (cache TTL lapse, deploy, cache server restart): the expiry retry never
  fires there, because there was no session to expire. Requires `credentials()`; without them
  nothing would ever call it, so `connect()` throws `InvalidArgumentException` rather than
  leave you believing the login is serialized.
- `Connector::onSessionExpired()` replaces the expiry retry at build time, so a client built
  without credentials can handle 106/107/119 itself. The callback takes
  `(string $staleSid, ?Authenticator $auth)`; the second argument exists because the
  `Authenticator` does not exist until the client is built, and a one-argument closure is still
  accepted.

Neither hook is a lock. The package picks no lock, TTL or wait policy — it only makes the two
seams reachable.

## [0.2.2] — 2026-07-30

### Changed

- `Http\Connection::onSessionExpired()` passes the callback **the sid that was on the request
  that just failed**. With a store shared across processes, comparing it against the current
  one tells you whether another process already refreshed; logging in again there would cut
  that process loose with a 107. Existing zero-argument callbacks keep working — PHP ignores
  extra arguments to userland closures.

### Documented

- A re-authentication callback must not clear the store before calling
  `Authenticator::refresh()`. `refresh()` reads the device token off the expiring session
  first, and an emptied store makes that read come up blank, which breaks re-login on an
  account with enforced 2FA.

## [0.2.1] — 2026-07-29

### Fixed

- The OTP code is consumed when it is **sent**, not when the login succeeds. A rejected code
  used to stay on the `Authenticator` and go out again with the next login, so DSM kept
  answering 404 (*failed to authenticate 2-factor code*), which masked the 403 (*code
  required*) a consumer branches on via `AuthException::requiresOtp()`. In a resident worker
  the authenticator outlives the request, so that state stuck permanently.

## [0.2.0] — 2026-07-29

### Removed

- `Auth\Credentials::withOtpCode()` — it built a new value object that a live `Authenticator`
  had no way to accept. Pass a fresh code to `Authenticator::login($otpCode)` instead.
- `Services\Api\Auth::RECOMMENDED_VERSION` — duplicated the version pin already in `$methods`.

Neither had a caller, but both were public, which is what makes this a minor bump.

### Fixed

- The re-login path dropped the device token, so on an account with enforced 2FA the automatic
  session refresh could never succeed. `Authenticator` now carries the `did` forward and reads
  it off the current session **before** clearing the store.

### Documented

- README is English; the Korean copy lives at [README.ko.md](README.ko.md).

## [0.1.0] — 2026-07-29

First public release. PHP 8.2+, PSR-18/17/7 interfaces only — no HTTP implementation bundled.

[Unreleased]: https://github.com/sejongtf/php-synology/compare/0.3.0...0.x
[0.3.0]: https://github.com/sejongtf/php-synology/compare/0.2.4...0.3.0
[0.2.4]: https://github.com/sejongtf/php-synology/compare/0.2.3...0.2.4
[0.2.3]: https://github.com/sejongtf/php-synology/compare/0.2.2...0.2.3
[0.2.2]: https://github.com/sejongtf/php-synology/compare/0.2.1...0.2.2
[0.2.1]: https://github.com/sejongtf/php-synology/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/sejongtf/php-synology/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/sejongtf/php-synology/releases/tag/0.1.0
