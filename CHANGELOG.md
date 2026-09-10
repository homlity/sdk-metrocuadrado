# Changelog

## v1.0.2 — 2026-09-10

- Fix the default catalogue prefix to `/rest-catalogue`, removing the extra `/rest-api` that caused HTTP 404.
- Reject non-JSON catalogue responses instead of reporting an empty catalogue; keep the documented empty response for an unavailable neighborhood.
- Preserve custom catalogue prefixes and original `text` labels returned by business types.
- Validate the route with real development catalogues and regression tests.
