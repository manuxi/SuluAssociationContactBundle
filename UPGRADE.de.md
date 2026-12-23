# Upgrade

[🇬🇧 English Version](UPGRADE.md)

## 1.3.2

Keine Schema-Änderungen und kein Admin-Build. Das Paket aktualisieren und die Caches leeren:

```bash
composer update manuxi/sulu-association-contact-bundle
php bin/adminconsole cache:clear
php bin/websiteconsole cache:clear
```

### Standardsprache

Anwendungen, die `framework.default_locale` setzen, bekommen jetzt ihren eigenen Wert; bisher hat das Bundle still `en` erzwungen. Nach dem Update sprachabhängige Ausgaben prüfen.

Das Bundle liefert deutsche und englische Texte. Bei einer anderen Standardsprache Übersetzungen ergänzen oder `framework.translator.fallbacks: ['en']` setzen, sonst erscheinen Übersetzungsschlüssel statt der Titel.

### Kürzel des Mitgliedsstatus

Die gespeicherten Kürzel werden jetzt immer aus den englischen Übersetzungen gelesen. Überschreibt die Anwendung `association_contact.status.short.*` für eine andere Sprache, gehört das in den `en`-Katalog.

### Mitgliedsstatus als Übersetzungsschlüssel gespeichert

Bis 1.3.1 hat das Formular bei Kontakten ohne Status den Übersetzungsschlüssel `association_contact.status.short.active` vorbelegt, und das Speichern des Tabs hat ihn abgelegt. Version 1.3.2 liest einen solchen Wert als `AM` und belegt keinen Status mehr vor. Der gespeicherte Wert ändert sich erst, wenn der Tab dieses Kontakts gespeichert wird, und speichern lässt der Admin nur nach einer Änderung. Vergleiche in eigenen Templates sehen bis dahin den gespeicherten Wert, deshalb diese Zeilen suchen:

```sql
SELECT id, firstName, lastName FROM co_contacts
WHERE member_status = 'association_contact.status.short.active';
```

Der Status war vorbelegt, nicht ausgewählt: für aktive Mitglieder `'AM'` setzen, für alle anderen `NULL`. Der Schalter „Aktives Mitglied“ (`activeMember`) ist ein eigenes Feld und standardmäßig aus (`false`): `'AM'` schaltet ihn nicht ein, das also bei jedem dieser Kontakte von Hand entscheiden. Je nach Naming-Strategie der Anwendung heißt die Spalte `member_status` oder `memberStatus`.

### Admin-API

Die API des Tabs und der Einstellungen nimmt nur noch an, was die Formulare anbieten: Datumswerte als `YYYY-MM-DD`, als `memberStatus` eines der angebotenen Kürzel, als `displayType` `0`, `1` oder `2`, Wahrheitswerte für die Schalter und Zeichenketten für die Seitenauswahlen. Andere Werte werden mit HTTP 400 beantwortet. Das betrifft nur eigene Aufrufe der API.

### Eigene Templates

- `descr` aus `association_all_member_status()` enthält die Beschreibung des Status statt des Plural-Titels.
- `ContactStatusSelect::getDefaultValue()` liefert das Kürzel (`AM`) statt des Übersetzungsschlüssels.

## 1.3.1

Der Sicherheitskontext der Einstellungen wurde von `sulu.settings.association_contact` in `sulu.contacts.settings` umbenannt. "Contacts / settings" für die Rollen erneut aktivieren. Die Einstellungen liegen jetzt unter **Kontakte > Einstellungen**.

## 1.3.0 (von 1.2.x)

Ab Version 1.3 wird Sulu 3.0 vorausgesetzt, zuerst also die Anwendung auf Sulu 3 aktualisieren.

1. In der Routen-Konfiguration auf `routes_admin.yaml` statt `routes_admin.yml` verweisen (siehe [Installation](README.de.md#schritt-2-routen-konfigurieren)).
2. `manuxi/sulu-app-settings-basic-bundle` wird nicht mehr benötigt.
3. **Berechtigungen neu erteilen.** Der Sicherheitskontext `sulu.settings.app_settings_members` heißt jetzt `sulu.contacts.settings` (seit 1.3.1). Bestehende Rollen haben daher keinen Zugriff auf die Einstellungen, bis "Contacts / settings" für sie aktiviert ist.

Datenbanktabellen und gespeicherte Daten bleiben gleich.
