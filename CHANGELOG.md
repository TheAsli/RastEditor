# Changelog

All notable changes to RastEditor are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-11-28

### Added

- RastEditor and RastEditor Pro plugin identities (headers, plugin slugs, authors, metadata).
- Runtime branding layer: UI string rebranding, admin menu label and icon, product version.
- Mandatory credit footer `© Argneshin · Coded by AsliCode` in the editor and on every
  RastEditor-built front-end page, together with the product version.
- `VERSION` file, CI (PHP lint + package build) and tag-driven release workflow.

### Changed

- Engine versions are kept internal for migration and compatibility checks; the product
  version is `RASTEDITOR_VERSION` (1.0.0).
- Pro package now requires the `rasteditor` plugin slug and points activation/update links at
  RastEditor instead of the upstream plugin.

### Removed

- Fake license injection and the plain-HTTP template proxy (`wn.norefer.fyi`) from the Pro
  package.

### Security

- No remote template fetch with disabled TLS verification.
