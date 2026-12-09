# Video timeline (mod_videotimeline)

Plays several PeerTube videos one after another, like clips on a timeline. For every clip the teacher decides
whether the next clip starts right away or whether playback stops and a text – for example a task or a question –
is shown first. Moodle records which parts of each clip a learner has really watched; this can be used for activity
completion, and teachers see the progress of each learner in a report.

Developed by Moodle in Niedersachsen e. V. Free software under the GNU GPL v3 or later.
*Deutsche Beschreibung: siehe unten.*

## Features

- **Timeline editor:** clips side by side, sorted by drag and drop (also with the keyboard through Moodle's move
  dialog); per clip a title, the behaviour after the clip and an optional text
- **Videos from PeerTube:** chosen with the file picker through `repository_peertubeoauth` (public or unlisted
  videos); private, internal and password protected videos are refused because learners could not watch them
- **Player:** PeerTube's own player with its control bar; the timeline moves on automatically or stops after a clip
  and shows its text with a button to continue; resumes a clip at the last position
- **Progress measured on the server** (2-second segments with a plausibility check, same method as
  `mod_videolearn`): jumping forward does not count as watching
- **Completion:** "watch at least x % of every clip"
- **Report:** watched share of every clip per learner, group mode respected
- **Moodle APIs:** backup/restore (with user data), course reset, privacy API, events, custom completion

## Migration from mod_videoplaylist

Until build 2026112001 this plugin was called `mod_videoplaylist`. That name belongs to a different plugin in the
Moodle plugins directory. When `mod_videotimeline` is installed, it takes over all activities of the former plugin
(build 2026112001): settings, clips, progress, site settings. The course modules keep their ids, so position,
restrictions, completion states and permission overrides stay. **Install `mod_videotimeline` before uninstalling
`mod_videoplaylist`** – uninstalling first deletes the activities.

## Requirements

- Moodle 5.1 – 5.3, PHP 8.2 – 8.4, MariaDB, MySQL or PostgreSQL
- A PeerTube instance; recommended: `repository_peertubeoauth` for choosing the videos

## Installation

1. Copy the folder to `public/mod/videotimeline`.
2. Visit *Site administration > Notifications* or run `php admin/cli/upgrade.php`.
3. Settings: *Site administration > Plugins > Activity modules > Video timeline*
   - **Allowed PeerTube instances** (one per line; empty = instance of `repository_peertubeoauth`)
   - **Peer-to-peer** for PeerTube (off by default, so that learners' IP addresses are not shared)

## Usage

1. Add the activity "Video timeline" to a course and save it.
2. Open *Edit clips*, add clips with the file picker and set for each clip what happens after it.
3. Drag the clips into the right order.

## Capabilities

| Capability | Default roles | Purpose |
|---|---|---|
| `mod/videotimeline:addinstance` | editing teacher, manager | add the activity |
| `mod/videotimeline:view` | guest, student, teacher, editing teacher, manager | watch the clips (progress is recorded for logged in users, not for guests) |
| `mod/videotimeline:manage` | editing teacher, manager | timeline editor |
| `mod/videotimeline:viewreports` | teacher, editing teacher, manager | progress report |

## Privacy

Stored per user and clip: watched parts, watched share and last position. All of it is covered by the privacy API
(export and deletion). Learners' browsers load the clips from the PeerTube instance, which therefore sees their IP
address; only the address of the Moodle site is passed on as referrer. Peer-to-peer is off by default.

## Known limits

- Browsers may refuse to start a clip without a click (especially Safari and iPad). Then PeerTube's play button
  stays visible and the learner starts the next clip with one tap.
- Learners can jump inside a clip with PeerTube's control bar. This does not count as watching, but it is not
  prevented.
- Learners who already completed the activity keep their completion when clips are added later.

## Development

```bash
npx grunt amd --root=public/mod/videotimeline      # build JavaScript
phpcs --standard=moodle-extra public/mod/videotimeline
semgrep --config /root/moodle-tools/moodle-security.yml public/mod/videotimeline
```

---

# Video-Zeitleiste (mod_videotimeline)

Spielt mehrere PeerTube-Videos nacheinander ab, wie Clips auf einer Zeitleiste. Für jeden Clip legt die Lehrkraft
fest, ob der nächste Clip sofort startet oder ob angehalten und zuerst ein Text – zum Beispiel eine Aufgabe oder
eine Denkfrage – gezeigt wird. Moodle erfasst, welche Abschnitte jedes Clips die Lernenden wirklich angesehen haben;
das kann für den Aktivitätsabschluss genutzt werden, und Lehrkräfte sehen den Fortschritt in einem Bericht.

## Umstieg von mod_videoplaylist

Bis Build 2026112001 hieß dieses Plugin `mod_videoplaylist`. Der Name gehört im Moodle-Plugin-Verzeichnis einem
anderen Plugin (Eduardo Kraus). Bei der Installation von `mod_videotimeline` werden alle Aktivitäten des alten
Plugins automatisch übernommen: Einstellungen, Clips, Fortschritt und die Website-Einstellungen. Die Kursmodule
behalten ihre ID; Position im Kurs, Voraussetzungen, Abschlussstatus und Rechte-Overrides bleiben erhalten.

1. Sicherung der Datenbank (mindestens `mdl_videoplaylist*` und `mdl_course_modules`).
2. **`mod_videoplaylist` noch nicht deinstallieren** – sonst löscht Moodle die Aktivitäten.
3. `mod_videotimeline` installieren und die Aktualisierung durchführen. Die Übernahme läuft dabei automatisch.
4. Die übernommenen Aktivitäten prüfen (Clips, Bericht).
5. `mod_videoplaylist` über *Website-Administration > Plugins > Plugin-Übersicht* deinstallieren. Moodle sollte dort
   keine Aktivitäten mehr anzeigen.
6. Die verwaiste Tabelle `mdl_videoplaylist_items` mit Adminer löschen (das Marktplatz-Plugin kennt sie nicht und
   entfernt sie deshalb nicht).

## Funktionen

- **Zeitleiste:** Clips nebeneinander, Reihenfolge per Drag & Drop (auch per Tastatur über Moodles
  Verschieben-Dialog); je Clip Titel, Verhalten nach dem Clip und optional ein Text
- **Videos von PeerTube:** Auswahl über die Dateiauswahl mit `repository_peertubeoauth` (öffentliche oder nicht
  gelistete Videos); private, interne und passwortgeschützte Videos werden abgelehnt
- **Wiedergabe:** PeerTube-Player mit eigener Steuerleiste; automatischer Übergang oder Halt mit Text und
  „Weiter“-Schaltfläche; Fortsetzen an der letzten Position
- **Fortschritt serverseitig gemessen** (2-Sekunden-Abschnitte mit Plausibilitätsprüfung wie in `mod_videolearn`):
  Vorspulen zählt nicht als Ansehen
- **Aktivitätsabschluss:** „mindestens x % jedes Clips angesehen“
- **Bericht:** angesehener Anteil je Clip und Lernendem, Gruppenmodus wird beachtet
- **Moodle-Schnittstellen:** Sicherung/Wiederherstellung (mit Nutzerdaten), Kurs zurücksetzen, Datenschutz-API,
  Ereignisse, eigene Abschlussbedingung

## Installation

1. Ordner nach `public/mod/videotimeline` kopieren.
2. *Website-Administration > Mitteilungen* aufrufen oder `php admin/cli/upgrade.php` ausführen.
3. Einstellungen unter *Website-Administration > Plugins > Aktivitäten > Video-Zeitleiste*: zugelassene
   PeerTube-Instanzen (leer = Instanz von `repository_peertubeoauth`) und Peer-to-Peer (standardmäßig aus).

## Datenschutz

Gespeichert wird je Person und Clip: angesehene Abschnitte, angesehener Anteil und letzte Position. Export und
Löschung laufen über die Datenschutz-API. Die Browser der Lernenden laden die Clips von der PeerTube-Instanz, die
dabei deren IP-Adresse sieht; als Referrer wird nur die Adresse der Moodle-Website übermittelt.
