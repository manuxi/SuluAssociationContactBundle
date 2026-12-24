# Upgrade

[🇩🇪 Deutsche Version](UPGRADE.de.md)

## 1.3.2

No database schema changes and no admin build. Update the package and clear the caches:

```bash
composer update manuxi/sulu-association-contact-bundle
php bin/adminconsole cache:clear
php bin/websiteconsole cache:clear
```

### Default locale

Applications that configure `framework.default_locale` now get their own value; before, the bundle silently forced `en`. Check locale dependent output after updating.

The bundle ships German and English texts. For another default locale add translations or set `framework.translator.fallbacks: ['en']`, otherwise translation keys appear instead of the titles.

### Abbreviations of the member status

The stored abbreviations are now always read from the English translations. If your application overrides `association_contact.status.short.*` for another locale, move the override to the `en` catalogue.

### Member status stored as translation key

Up to 1.3.1 the form preselected the translation key `association_contact.status.short.active` for contacts without a status, and saving the tab stored it. Version 1.3.2 reads such a value as `AM` and no longer preselects a status. The stored value only changes when the tab of that contact is saved, and the admin allows saving only after a change. Comparisons in your own templates see the stored value until then, so look for these rows:

```sql
SELECT id, firstName, lastName FROM co_contacts
WHERE member_status = 'association_contact.status.short.active';
```

The status was preselected, not chosen: set `'AM'` for active members and `NULL` for everybody else. The switch "Active member" (`activeMember`) is a field of its own and off (`false`) by default: setting `'AM'` does not switch it on, so decide that for each of these contacts by hand. Depending on the naming strategy of your application the column is called `member_status` or `memberStatus`.

### Admin API

The API of the tab and of the settings only accepts what the forms offer: dates as `YYYY-MM-DD`, one of the offered abbreviations as `memberStatus`, `0`, `1` or `2` as `displayType`, booleans for the switches and strings for the page selections. Other values are answered with HTTP 400. This matters only if you call the API yourself.

### Own templates

- `descr` of `association_all_member_status()` contains the description of the status instead of the plural title.
- `ContactStatusSelect::getDefaultValue()` returns the abbreviation (`AM`) instead of the translation key.

## 1.3.1

The security context of the settings was renamed from `sulu.settings.association_contact` to `sulu.contacts.settings`. Enable "Contacts / settings" for your roles again. The settings are now found under **Contacts > Settings**.

## 1.3.0 (from 1.2.x)

Version 1.3 and later require Sulu 3.0, so upgrade your application to Sulu 3 first.

1. In your route configuration, point to `routes_admin.yaml` instead of `routes_admin.yml` (see [installation](README.md#step-2-configure-routes)).
2. `manuxi/sulu-app-settings-basic-bundle` is no longer required.
3. **Grant the permissions again.** The security context `sulu.settings.app_settings_members` is now `sulu.contacts.settings` (since 1.3.1), so existing roles lose access to the settings until you enable "Contacts / settings" for them.

The database tables and the stored data stay the same.
