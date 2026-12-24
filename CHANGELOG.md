# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.2] - 2026-12-24

See [UPGRADE.md](UPGRADE.md) for what to check when updating.

### Changed
- The admin API (contact tab and settings) only accepts what the forms offer: dates are expected as `YYYY-MM-DD`, `memberStatus` as one of the offered abbreviations (a stored value may be sent back unchanged), `displayType` as 0, 1 or 2, the switches as booleans and the page selections as strings. Everything else is answered with HTTP 400 instead of HTTP 500 or a silent conversion
- `descr` of the status options (`association_all_member_status()`, `getValues()`) contains the description of the status (`status.description.*`) instead of the plural title
- `ContactStatusSelect::getDefaultValue()` returns the abbreviation, matching the stored values, instead of the translation key
- The bundle no longer configures `framework.translator`; Symfony loads its translations on its own

### Fixed
- Applications that configure `framework.default_locale` now get their own value; before, the bundle silently forced `en`. Check locale dependent output after updating
- The abbreviations of the member status, which are the stored values, are always taken from the English translations. With a locale other than German or English they would have been translation keys
- The form preselected the translation key instead of the abbreviation as member status, and saving stored it. No status is preselected any more, stored keys are read as abbreviation
- `association_sorted_members()` no longer fails on members with an unknown or missing status
- English labels for name prefix and suffix, two wrong labels ("Passive Member", "Passive Mitglieder")
- Outdated statements in README, changelog and controller example

### Removed
- Unused translation keys and the form defaults of the three switches of the contact form, which were never applied

## [1.3.1] - 2026-03-11

### Changed
- The settings navigation item moved from Sulu's settings area to "Contacts"
- Security context changed from `sulu.settings.association_contact` to `sulu.contacts.settings` (grant the permission to your roles again), now with view and edit permission
- Boolean fields of the contact form are displayed as togglers
- Documentation reworked (settings, website controller)

### Fixed
- The settings endpoint returns the `id`, `Contact::setLocale()` returns the contact

### Removed
- MassiveSearch integration (`massive-search/Contact.xml`) — MassiveSearch was replaced by SEAL in Sulu 3

## [1.3.0] - 2026-03-10

### Changed
- Upgraded to Sulu 3.0 and Symfony 7.0
- Replaced `services.xml` with `services.yaml`
- Replaced `@RouteResource` annotations with `#[Route]` PHP attributes on controllers
- Replaced `ClassResourceInterface` / REST-routing with attribute-based routing (`type: attribute`)
- Replaced `handleView()` / `view()` responses with `JsonResponse`
- Moved forms and lists from `config/` to `src/Resources/config/`
- Moved translations from `translations/` to `src/Resources/translations/`
- Replaced service IDs with FQCN in `services.yaml`
- Updated form XML service references to use FQCN
- Settings admin is now standalone (no longer depends on SuluAppSettingsBasicBundle)
- Settings admin registers its own navigation item in Sulu's settings area (moved to "Contacts" in 1.3.1)
- Security context changed from `sulu.settings.app_settings_members` to `sulu.settings.association_contact` (renamed again in 1.3.1)
- Controller methods use `array_key_exists` checks for partial updates
- DI Extension uses `YamlFileLoader` instead of `XmlFileLoader`
- Updated route names: `sulu_association_contact.get`, `sulu_association_contact.put`, `sulu_association_contact.get_settings`, `sulu_association_contact.put_settings`

### Added
- Type declarations on all method signatures
- Readonly constructor promotion where applicable
- Fluent setter return types on entity methods
- German README (`README.de.md`)
- Security contexts registration via `getSecurityContexts()`

### Removed
- Dependency on `manuxi/sulu-app-settings-basic-bundle`
- Dependency on `phpcr/phpcr-migrations-bundle`
- `routes_admin.yml` (replaced by `routes_admin.yaml`)
- Old `config/services.xml`
- Old `config/packages/association_contact_settings_admin.yaml` (now in DI Extension)
