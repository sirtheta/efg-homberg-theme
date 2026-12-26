# WordPress-Theme EFG Homberg

Theme für [efg-homberg.ch](https://efg-homberg.ch/) mit Terminen, Predigten, Personen, Songliste und
Bibelvers des Tages. Voraussetzung: WordPress 7.2 und PHP 8.5.

## Updates auf der Website

WordPress sucht etwa alle 12 Stunden nach neuen [Releases](../../releases/latest) und zeigt sie wie bei jedem
anderen Theme an. Einmalig unter *Design → Themes → EFG Homberg* «Automatische Aktualisierungen aktivieren»
wählen, dann installiert WordPress sie selbst. Sofort geht es unter *Dashboard → Aktualisierungen*.

Dafür muss dieses Repo öffentlich bleiben und die Datei am Release `efg-homberg.zip` heissen.

Von Hand: `efg-homberg.zip` vom Release herunterladen (nicht «Source code») und unter
*Design → Themes → Theme hinzufügen → Theme hochladen* einspielen.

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
3. Pull Request mergen. Der Release mit dem ZIP erscheint kurz danach,
   die Website holt ihn sich selbst.

Die Version steht nur in `efg-homberg/style.css` und wird automatisch angepasst.

Das Theme liegt in `efg-homberg/`. Was man wo bearbeitet, steht in `efg-homberg/readme.txt`.
