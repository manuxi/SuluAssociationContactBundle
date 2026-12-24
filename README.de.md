# SuluAssociationContactBundle!
![php workflow](https://github.com/manuxi/SuluAssociationContactBundle/actions/workflows/php.yml/badge.svg)
![symfony workflow](https://github.com/manuxi/SuluAssociationContactBundle/actions/workflows/symfony.yml/badge.svg)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://github.com/manuxi/SuluAssociationContactBundle/blob/main/LICENSE)
![GitHub Tag](https://img.shields.io/github/v/tag/manuxi/SuluAssociationContactBundle)
![Supports Sulu 3.0 or later](https://img.shields.io/badge/%20Sulu->=3.0-0088cc?color=00b2df)

[🇬🇧 English Version](README.md)

Das SuluAssociationContactBundle erweitert Sulu CMS um eine Vereins- und Mitgliedschaftsverwaltung für Kontakte.

Es fügt im Sulu-Admin einen zusätzlichen Tab zum Kontakt-Bearbeitungsformular hinzu, mit Feldern wie Mitgliedsstatus, Mitgliedschaftsdaten, Anzeige-Einstellungen und mehr.

![Form](docs/img/contact_form.de.png)

## Features

### Mitgliedschaftsverwaltung
- **Mitgliedsstatus** - 11 Status: aktiv, passiv, Ehren-, Förder-, Gründungs-, Jugend-, Vorstands-, Probe-, auswärtig, ruhend, Gast ([wie sie gespeichert werden](#werte-des-mitgliedsstatus))
- **Anzeige-Steuerung** - Konfigurierbar ob und wie Mitglieder auf der Webseite erscheinen (keine Anzeige, nur Vorname, voller Name)
- **Daten** - Mitglied-seit-Datum, Ruht-seit-Datum
- **Notizen** - Anmerkungen zur Mitgliedschaft

### Weitere Daten
- **Namenszusätze** - Prefix und Suffix für Mitgliedsnamen
- **Anmerkungen & Motivation** - Rich-Text-Felder für persönliche Notizen
- **Verstorben-Markierung** - Verstorbene Mitglieder mit Datum erfassen

### Einstellungen
- **Toggle-Steuerung** - Header, Hero und Breadcrumb Anzeige-Toggles
- **Seitenverweise** - Konfigurierbare Übersichtsseiten pro Mitgliedsstatus für Breadcrumbs

### Integration
- **Sulu Admin Tab** - Nahtlose Integration in das Bearbeitungsformular der Kontakte
- **Admin-Listenspalten** - Mitgliedsstatus, Daten und Anzeigetyp in der Kontaktliste such- und filterbar
- **Aktivitätsprotokoll** - Änderungen an Kontaktdaten werden über Sulus Aktivitätssystem erfasst
- **Twig-Extensions** - Zugriff auf Mitgliedsstatus und Einstellungen in Templates

## Voraussetzungen

- PHP 8.2 oder höher
- Sulu CMS 3.0 oder höher
- Symfony 7.0 oder höher

## Installation

### Schritt 1: Paket installieren

```bash
composer require manuxi/sulu-association-contact-bundle
```

Falls *nicht* Symfony Flex verwendet wird, das Bundle in `config/bundles.php` hinzufügen:

```php
return [
    //...
    Manuxi\SuluAssociationContactBundle\SuluAssociationContactBundle::class => ['all' => true],
];
```

### Schritt 2: Routen konfigurieren

Zu `config/routes/sulu_association_contact_admin.yaml` hinzufügen:

```yaml
SuluAssociationContactBundle:
    resource: '@SuluAssociationContactBundle/Resources/config/routes_admin.yaml'
```

### Schritt 3: Datenbank aktualisieren

```bash
# Migration erzeugen und vor dem Ausführen prüfen
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Das Bundle ergänzt Spalten in `co_contacts` und legt die Tabelle `app_association_contact_settings` an. Die erzeugte Migration kann auch andere offene Schema-Änderungen der Anwendung enthalten, alles Unerwünschte also entfernen. Ohne Doctrine Migrations die Ausgabe von `php bin/console doctrine:schema:update --dump-sql` prüfen und nur die Anweisungen für diese Tabellen ausführen; `--force` wendet alle Unterschiede an, nicht nur die dieses Bundles.

### Schritt 4: Berechtigungen erteilen

1. Navigation zu Sulu Admin > Einstellungen > Benutzerrollen
2. Passende Rolle finden
3. Berechtigungen für "Contacts / settings" aktivieren
4. Seite neuladen

## Werte des Mitgliedsstatus

Der Status wird in `co_contacts.member_status` als **Kürzel** gespeichert (`AM`, `PM`, `EM`, ...), nicht als sprachunabhängiger Code. Die Kürzel werden immer aus den englischen Übersetzungen gelesen (Schlüssel `association_contact.status.short.*`, Domain `admin`), unabhängig von der Sprache der Anfrage.

**Die Kürzel nicht ändern**, sobald Mitglieder gespeichert sind, etwa durch Überschreiben dieser Schlüssel im `en`-Katalog der Anwendung. Gespeicherte Werte gehörten sonst zu keinem Status mehr: Der Titel bliebe leer, `association_sorted_members()` würde diese Mitglieder unter dem gespeicherten Wert gruppieren, und Vergleiche in Templates träfen nicht mehr zu. Muss ein Kürzel doch geändert werden, auch die gespeicherten Werte in der Datenbank anpassen.

## Dokumentation

- [Upgrade](UPGRADE.de.md) - Was beim Update des Bundles zu tun ist
- [Einstellungen](docs/settings.de.md) - Konfigurationsoptionen
- [Website-Controller](docs/website-controller.de.md) - Beispiel-Controller und Templates für das Frontend

## Konfiguration

Es ist keine weitere Konfiguration erforderlich. Das Bundle registriert die notwendigen Services und Formulare selbst.

## Mitwirken

Beiträge sind willkommen! Bitte erstelle Issues oder Pull Requests.

## Lizenz

Dieses Bundle ist unter der MIT-Lizenz lizenziert. Siehe [LICENSE](LICENSE).

## Credits

Erstellt und gewartet von [manuxi](https://github.com/manuxi).

Danke an das Sulu-Team für das tolle CMS und den fantastischen Support!
