# Funktionen und Rechte im Sitzungstool

MISS führt die **Funktionen mit Zeitraum** (`md_member_functions`) und gleicht daraus die Rechte der
Sitzungsverwaltung ab (`svmembers.aktiv`, `svmembers.funktion`, `svmembers.role`).

## Betriebsart

Nur im **Standalone-Betrieb** der Sitzungsverwaltung (`svmembers` ist führend). Im Adapterbetrieb (`MEMBER_SOURCE = 'berechtigte'`,
Tabelle `berechtigte` führend) bleibt MISS gesperrt: `MD_SV_MODE` muss `'standalone'` sein, sonst antwortet jede Seite mit 503.

**Folge für die Sitzungsverwaltung:** Im Adminbereich der Sitzungsverwaltung (`process_admin.php`) sollten `aktiv` und `funktion` dann nicht mehr
von Hand geändert werden. Der nächste Abgleich würde sie wieder überschreiben (nur bei Mitgliedern mit Funktionszuordnung).

## Regeln

| Regel | Umsetzung |
|---|---|
| Mehrere Funktionen gleichzeitig | Alle sind erfasst und stehen im Dashboard und in der Dokumentation. |
| Höchstes Level gewinnt | Von den am heutigen Tag gültigen Funktionen bestimmt die mit dem höchsten Level `aktiv` und `funktion`. Bei Gleichstand die zuerst angelegte Funktionsart. |
| Level | `md_member_functions.aktiv_level`, sonst `md_functions.sv_aktiv_level` (Standard laut `PERMISSIONS.md`). Individuelle Abweichungen (RL 14/15/17; VA ist 17 voreingestellt: ab 16 erscheint die Person in der Einladungsliste wie die GF) gehören an die Zuordnung. |
| Zeiträume | Beginn in der Zukunft wirkt erst ab dem Tag. Ende ist inklusive; „beenden“ in der Oberfläche setzt „gestern“, damit die Rechte sofort entfallen. |
| Keine gültige Funktion mehr | `funktion` wird leer, `aktiv` = `md_settings.default_aktiv` (Voreinstellung 0). Ehemalige Funktionen (`Vx`, `Rx`, `Xx`) haben Level 0. |
| Rolle | In `svmembers.role` (ENUM `'vorstand','gf','assistenz','fuehrungsteam','Mitglied'`) wird exakt diese Schreibweise geschrieben. Ableitung wie `mapRole()` in `adapters/MemberAdapter.php`: `aktiv` 19 → `vorstand`, 18 → `gf`, sonst nach Funktion (Vo/FVo/FVv, VA/SV/MB/Ka/Orga, RL/PL/JT/TM, sonst `mitglied`). |
| Rolle | Dient nur der Anzeige; Rechte steuern `aktiv`, Funktionen und die Flags unten. |
| Persönliche Flags | Für verwaltete Mitglieder setzt der Abgleich `is_assistenz` (VA, SV, MB, Orga), `is_kasse` (Ka) und `is_pruefung` (FP) in der gemeinsamen Tabelle `svrechte_person` – auch als ausdrückliches „nein“. Von Hand in der Sitzungsverwaltung gesetzte Flags solcher Mitglieder werden beim nächsten Abgleich überschrieben. Ohne die Tabelle (Sitzungsverwaltung noch nicht aktualisiert) entfällt dieser Schritt. |
| `is_admin`, `is_confidential` | Werden **nie** verändert, bleiben von Hand gepflegt. |
| Nicht verwaltete Mitglieder | Ohne jede Funktionszuordnung in `md_member_functions` bleibt `svmembers` unangetastet (Einführung Schritt für Schritt möglich). |
| Ressortleitung | Ist eine Funktion (`RL`). Das Ressort steht in `md_member_functions.ressort_id` und verweist lose auf `svressorts.ID` (die Ressortliste der Sitzungsverwaltung). Es steuert hier keine Rechte. |
| Protokoll | Jede Änderung steht im `md_changelog` (`rights`), mit Quelle selbst/admin/import/system. |

## Wann wird abgeglichen?

1. Sofort beim Zuordnen oder Beenden einer Funktion (Oberfläche) und beim CSV-Import mit Funktionen.
2. Täglich per Cronjob, damit Beginn und Ende von Ämtern von selbst wirken:

```
10 0 * * *  php /pfad/zu/miss/tools/sync_rights.php
```

`php tools/sync_rights.php --dry-run` zeigt nur, was sich ändern würde.

## Prüfung

`php tools/test_rights.php` (nach `php tools/demo_setup.php`) prüft Höchstes-Level-Regel, Zeiträume, nicht verwaltete Mitglieder, unveränderte Flags
und dass der Demo-Stand mit den Werten der Sitzungsverwaltung übereinstimmt. Der Test läuft in einer Transaktion und verändert die Demo nicht.

## Offen

- Die Sitzungsverwaltung kann `aktiv`/`funktion` im Admin schreibgeschützt anzeigen, wenn MISS aktiv ist.
- Ob `default_aktiv` = 0 für Mitglieder ohne Funktion passt, bitte anhand des Ist-Zustands in der Sitzungsverwaltung prüfen.

---

# Rechte in MISS selbst

Unabhängig vom Abgleich nach `svmembers` (oben) regelt eine **einstellbare Tabelle** (`md_permissions`, Seite *Einstellungen*), wer in MISS was darf.

| Bereich | Stufen | Bedeutung |
|---|---|---|
| Mitgliederverzeichnis | keine / ansehen | Das Verzeichnis mit den für andere freigegebenen Angaben |
| Verzeichnis: Funktionen/Rollen | keine / ansehen | Ob im Verzeichnis die Funktionen anderer Mitglieder erscheinen (Spalte, Filter, Suche). Voreinstellung: Zeile „Stufe in der Sitzungsverwaltung aktiv > 10“; die eigenen Funktionen sieht jeder |
| Mitglieder | keine / ansehen / bearbeiten | Fremde Dashboards, Mitgliederliste, Vereinsdaten, Gruppen, Funktionen |
| Finanzen | keine / ansehen / bearbeiten | Buchungen aller Mitglieder (Kassenseite) |
| Beiträge | keine / ansehen / bearbeiten | Beitragsgruppen, Zuordnung, Beitragslauf, Rechnungen, Zahlungszuordnung, Mahnwesen |
| Veranstaltungen | keine / bearbeiten | Fremde Veranstaltungen verwalten; anlegen und buchen darf jedes Mitglied mit Zustimmung |
| E-Mail | keine / ansehen / bearbeiten | Ausgang, Versand, Einladungen und Passwort-Links |
| SEPA | keine / ansehen / bearbeiten | Mandate, Einzugsläufe, XML-Datei, Rücklastschriften (IBAN-Abruf wird protokolliert) |
| Nutzungsbedingungen | keine / ansehen / bearbeiten | Versionen anlegen, Zustimmungen erfassen |
| Spendenbescheinigungen | keine / ansehen / bearbeiten | Zuwendungsbestätigungen ausstellen (bearbeiten) bzw. nachdrucken als Duplikat (ansehen) |
| Datenschutz | keine / ansehen / bearbeiten | Auskunft für andere Mitglieder erzeugen (ansehen); Anfragen bearbeiten, Löschung ausführen, Fristen ändern (bearbeiten) |
| CSV-Import | keine / bearbeiten | Mitglieder importieren |
| Einstellungen | keine / bearbeiten | Rechtetabelle, Standard-Sichtbarkeit, Funktionen, Teilgruppen |

**Regeln**
- Je Funktion (und eine Zeile „Alle Mitglieder“) steht pro Bereich eine Stufe in der Tabelle.
- Wirksam ist die **höchste Stufe über alle aktuell gültigen Funktionen** des Mitglieds, je Bereich einzeln (Mitgliederbetreuung + Finanzprüfung = Mitglieder bearbeiten, Finanzen ansehen).
  Das ist unabhängig von der Regel „höchstes Level gewinnt“ beim Abgleich nach `svmembers`, die nur `aktiv` und `funktion` für das Sitzungstool betrifft.
- `svmembers.is_admin` darf immer alles, damit sich niemand aussperren kann.
- **Nur ansehen** in fremden Dashboards: Angaben mit der Sichtbarkeit „Nur ich“ bleiben ausgeblendet; wer bearbeiten darf, sieht alles, was er zum Bearbeiten braucht.
- Voreinstellung (bei `install.php` gesetzt, danach änderbar): Vorstand ansehen; Finanzvorstand und Kassenführung buchen, führen Beitragslauf und Mahnwesen und stellen Spendenbescheinigungen aus; Geschäftsführung, Mitgliederbetreuung und Sekretariat pflegen Mitglieder; Finanzprüfung sieht Mitglieder und Finanzen; Geschäftsführung führt den Datenschutz (Löschung), Vorstand, Mitgliederbetreuung und Assistenz erzeugen Auskünfte; technischer Admin ändert Einstellungen.

**Zustimmung zu den Nutzungsbedingungen:** Wer der aktuellen Fassung nicht zugestimmt hat, sieht nur die eigenen Daten und kann nichts ändern (auch nicht mit Funktion oder Admin-Flag) – außer eben zustimmen. Gibt es noch keine Version, gilt die Sperre nicht.
