# Changelog

## v1.0.3 — 2026-12-07

- The token issuer now rejects bad credentials with HTTP 200 and `data.message` (no `id_token`). Map it to the new `CredentialsRejectedException` (an `AuthException`) with `reason()`, `incorrectPassword()`, `hasActiveMembership()` and `accountLocked()`, instead of the misleading "Token response has no \"id_token\"".

## v1.0.2 — 2026-09-10

- Fix the default catalogue prefix to `/rest-catalogue`, removing the extra `/rest-api` that caused HTTP 404.
- Reject non-JSON catalogue responses instead of reporting an empty catalogue; keep the documented empty response for an unavailable neighborhood.
- Preserve custom catalogue prefixes and original `text` labels returned by business types.
- Validate the route with real development catalogues and regression tests.
