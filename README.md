# Video playlist (mod_videoplaylist)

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
- **Player:** PeerTube's own player with its control bar; the playlist moves on automatically or stops after a clip
  and shows its text with a button to continue; resumes a clip at the last position
- **Progress measured on the server** (2-second segments with a plausibility check, same method as
  `mod_videolearn`): jumping forward does not count as watching
- **Completion:** "watch at least x % of every clip"
- **Report:** watched share of every clip per learner, group mode respected
- **Moodle APIs:** backup/restore (with user data), course reset, privacy API, events, custom completion

## Requirements

- Moodle 5.1 – 5.3, PHP 8.2 – 8.4, MariaDB, MySQL or PostgreSQL
- A PeerTube instance; recommended: `repository_peertubeoauth` for choosing the videos

## Installation

1. Copy the folder to `public/mod/videoplaylist`.
2. Visit *Site administration > Notifications* or run `php admin/cli/upgrade.php`.
3. Settings: *Site administration > Plugins > Activity modules > Video playlist*
   - **Allowed PeerTube instances** (one per line; empty = instance of `repository_peertubeoauth`)
   - **Peer-to-peer** for PeerTube (off by default, so that learners' IP addresses are not shared)

## Usage

1. Add the activity "Video playlist" to a course and save it.
2. Open *Edit clips*, add clips with the file picker and set for each clip what happens after it.
3. Drag the clips into the right order.

## Capabilities

| Capability | Default roles | Purpose |
|---|---|---|
| `mod/videoplaylist:addinstance` | editing teacher, manager | add the activity |
| `mod/videoplaylist:view` | guest, student, teacher, editing teacher, manager | watch the clips (progress is recorded for logged in users, not for guests) |
| `mod/videoplaylist:manage` | editing teacher, manager | timeline editor |
| `mod/videoplaylist:viewreports` | teacher, editing teacher, manager | progress report |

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
npx grunt amd --root=public/mod/videoplaylist      # build JavaScript
phpcs --standard=moodle-extra public/mod/videoplaylist
semgrep --config /root/moodle-tools/moodle-security.yml public/mod/videoplaylist
```

---

# Video-Wiedergabeliste (mod_videoplaylist)

Spielt mehrere PeerTube-Videos nacheinander ab, wie Clips auf einer Zeitleiste. Für jeden Clip legt die Lehrkraft
fest, ob der nächste Clip sofort startet oder ob angehalten und zuerst ein Text – zum Beispiel eine Aufgabe oder
eine Denkfrage – gezeigt wird. Moodle erfasst, welche Abschnitte jedes Clips die Lernenden wirklich angesehen haben;
das kann für den Aktivitätsabschluss genutzt werden, und Lehrkräfte sehen den Fortschritt in einem Bericht.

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

1. Ordner nach `public/mod/videoplaylist` kopieren.
2. *Website-Administration > Mitteilungen* aufrufen oder `php admin/cli/upgrade.php` ausführen.
3. Einstellungen unter *Website-Administration > Plugins > Aktivitäten > Video-Wiedergabeliste*: zugelassene
   PeerTube-Instanzen (leer = Instanz von `repository_peertubeoauth`) und Peer-to-Peer (standardmäßig aus).

## Datenschutz

Gespeichert wird je Person und Clip: angesehene Abschnitte, angesehener Anteil und letzte Position. Export und
Löschung laufen über die Datenschutz-API. Die Browser der Lernenden laden die Clips von der PeerTube-Instanz, die
dabei deren IP-Adresse sieht; als Referrer wird nur die Adresse der Moodle-Website übermittelt.
