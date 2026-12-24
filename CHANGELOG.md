# Release Notes for Prefilled Text, for Craft

## 1.0.0 - 2026-12-24

### Added
- Initial release.
- A "Plain Text (with default)" field type, built on Craft's own Plain Text field with all of its settings.
- A default as plain text or Twig. Twig gets `element` and `field` and runs in site template mode.
- A switch to keep the default live (read when an entry has no text of its own, nothing stored) or to save it into new entries.
- The default shows as placeholder text in the control panel in live mode.
- GraphQL support through the same string type as Craft's Plain Text field.
