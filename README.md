# WordPress-Theme EFG Homberg

Theme für [efg-homberg.ch](https://efg-homberg.ch/) mit Terminen, Predigten, Personen, Songliste und
Bibelvers des Tages. Voraussetzung: WordPress 7.2 und PHP 8.5.

## Neue Version installieren

1. Unter [Releases](../../releases/latest) die Datei **`efg-homberg.zip`** herunterladen
   (nicht «Source code»).
2. In WordPress: *Design → Themes → Theme hinzufügen → Theme hochladen*, ZIP wählen, Ersetzen bestätigen.

## Neue Version veröffentlichen

1. Änderungen mit einem dieser Präfixe nach `main` committen:

   | Präfix | Bedeutung | Version |
   |---|---|---|
   | `fix:` | Fehler behoben | 1.2.1 → 1.2.**2** |
   | `feat:` | neue Funktion | 1.2.1 → 1.**3**.0 |
   | `feat!:` | bricht Bestehendes | 1.2.1 → **2**.0.0 |
   | `docs:`, `chore:`, `ci:` | kein Release | – |

2. GitHub öffnet einen Pull Request «chore(main): release …» mit Versionsnummer und Änderungsliste.
   Weitere Commits kommen automatisch dazu.
3. Pull Request mergen. Der Release mit dem ZIP erscheint kurz danach.

Die Version steht nur in `efg-homberg/style.css` und wird automatisch angepasst.

## Aufbau

- `efg-homberg/` – das Theme. Was wo liegt, steht in `efg-homberg/readme.txt`.
- `.local/` – Backups, altes Theme und einmalige Skripte. Bleibt auf diesem PC und gehört nicht auf GitHub.
