<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * German strings for mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addclip'] = 'Clip hinzufügen';
$string['backtoplaylist'] = 'Zurück zur Wiedergabeliste';
$string['clipdeleted'] = 'Der Clip wurde gelöscht.';
$string['clipnotplayable'] = 'Dieser Clip kann nicht abgespielt werden: Das Video liegt nicht auf einer zugelassenen PeerTube-Instanz.';
$string['clipnumber'] = 'Clip {$a}';
$string['clipsaved'] = 'Der Clip wurde gespeichert.';
$string['clipsinfo'] = 'Nach dem Speichern fügen Sie die Clips auf der Seite „Clips bearbeiten“ hinzu.';
$string['clipsinfo_help'] = 'Die Videos der Wiedergabeliste werden auf einer eigenen Seite, der Zeitleiste, hinzugefügt, sortiert und eingestellt. Sie öffnen sie nach dem Speichern über die Schaltfläche „Clips bearbeiten“ oder im Menü der Aktivität.';
$string['clipswatched'] = 'Gesehene Clips';
$string['cliptitle'] = 'Titel';
$string['cliptitle_help'] = 'Titel des Clips auf der Zeitleiste. Bleibt das Feld leer, wird der Titel des PeerTube-Videos übernommen.';
$string['completionwatched'] = 'Jeden Clip ansehen';
$string['completionwatched_desc'] = 'Mindestens {$a} % jedes Clips ansehen';
$string['completionwatched_help'] = 'Die Aktivität ist abgeschlossen, wenn die Lernenden von jedem Clip mindestens diesen Anteil angesehen haben. Es zählen nur Abschnitte, die wirklich abgespielt wurden: Vorspulen zählt nicht als Ansehen. Werden später Clips ergänzt, müssen auch diese angesehen werden.';
$string['completionwatchedpercent'] = 'Anteil in Prozent';
$string['continueafter'] = 'Nächster Clip startet';
$string['deleteclip'] = 'Clip löschen';
$string['deleteclipconfirm'] = 'Möchten Sie den Clip „{$a}“ wirklich löschen? Der Fortschritt aller Lernenden für diesen Clip wird ebenfalls gelöscht.';
$string['deleteclipnamed'] = 'Clip „{$a}“ löschen';
$string['editclip'] = 'Clip bearbeiten';
$string['editclipnamed'] = 'Clip „{$a}“ bearbeiten';
$string['editclips'] = 'Clips bearbeiten';
$string['editintro'] = 'Die Clips laufen von links nach rechts. Ziehen Sie einen Clip an seinem Griff, um die Reihenfolge zu ändern.';
$string['errorinvalidpercent'] = 'Geben Sie einen Wert zwischen 1 und 100 ein.';
$string['errorloadclip'] = 'Der Clip konnte nicht geladen werden. Bitte laden Sie die Seite neu.';
$string['errorpeertubehost'] = 'Es können nur Videos von diesen PeerTube-Instanzen verwendet werden: {$a}';
$string['errorpeertubenohosts'] = 'Es ist noch keine PeerTube-Instanz zugelassen. Bitten Sie die Administration, eine in den Einstellungen der Video-Wiedergabeliste einzutragen.';
$string['errorpeertubenotfound'] = 'PeerTube kennt dieses Video nicht.';
$string['errorpeertubeprivate'] = 'Dieses Video ist privat, intern oder durch ein Passwort geschützt. Lernende können es nicht ansehen. Stellen Sie es in PeerTube auf „Nicht gelistet“.';
$string['errorpeertubeurl'] = 'Das ist keine Adresse eines PeerTube-Videos. Wählen Sie das Video über die Dateiauswahl aus.';
$string['errortoomanyclips'] = 'Eine Wiedergabeliste kann höchstens {$a} Clips enthalten.';
$string['eventitemcreated'] = 'Clip hinzugefügt';
$string['eventitemdeleted'] = 'Clip gelöscht';
$string['eventitemsreordered'] = 'Clips neu sortiert';
$string['eventitemupdated'] = 'Clip geändert';
$string['finished'] = 'Sie sind am Ende der Wiedergabeliste angekommen.';
$string['modulename'] = 'Video-Wiedergabeliste';
$string['modulename_help'] = 'Eine Video-Wiedergabeliste spielt mehrere PeerTube-Videos nacheinander ab, wie Clips auf einer Zeitleiste. Für jeden Clip legt die Lehrkraft fest, ob der nächste Clip sofort startet oder ob angehalten und zuerst ein Text, zum Beispiel eine Aufgabe, gezeigt wird. Moodle erfasst, welche Abschnitte jedes Clips die Lernenden angesehen haben; das kann für den Aktivitätsabschluss genutzt werden. Lehrkräfte sehen den Fortschritt aller Lernenden in einem Bericht.';
$string['modulenameplural'] = 'Video-Wiedergabelisten';
$string['moveclip'] = 'Clip „{$a}“ verschieben';
$string['nextclip'] = 'Als Nächstes: {$a}';
$string['noclips'] = 'Diese Wiedergabeliste enthält noch keine Clips.';
$string['noclipsyet'] = 'Noch keine Clips. Fügen Sie den ersten Clip hinzu.';
$string['nolearners'] = 'In dieser Aktivität gibt es keine Lernenden.';
$string['pauselabel'] = 'Zwischen zwei Clips';
$string['playnext'] = '„{$a}“ abspielen';
$string['pluginadministration'] = 'Verwaltung der Video-Wiedergabeliste';
$string['pluginname'] = 'Video-Wiedergabeliste';
$string['privacy:metadata:peertube'] = 'Die Clips lädt der Browser der Lernenden von der PeerTube-Instanz. Moodle übermittelt keine personenbezogenen Daten an PeerTube; weitergegeben wird nur die Adresse der Moodle-Website.';
$string['privacy:metadata:peertube:ipaddress'] = 'Die IP-Adresse des Geräts der Lernenden, die die PeerTube-Instanz beim Laden des Clips sieht.';
$string['privacy:metadata:progress'] = 'Welche Abschnitte jedes Clips eine Person angesehen hat.';
$string['privacy:metadata:progress:itemid'] = 'Der Clip.';
$string['privacy:metadata:progress:lastposition'] = 'Die letzte Abspielposition im Clip.';
$string['privacy:metadata:progress:timemodified'] = 'Der Zeitpunkt der letzten Meldung.';
$string['privacy:metadata:progress:userid'] = 'Die Person, die den Clip angesehen hat.';
$string['privacy:metadata:progress:watchedpercent'] = 'Der angesehene Anteil des Clips.';
$string['privacy:metadata:progress:watchmap'] = 'Wie oft jeder Abschnitt des Clips angesehen wurde.';
$string['report'] = 'Fortschritt';
$string['reportintro'] = 'Angesehener Anteil jedes Clips. Ein Clip gilt ab {$a} % als gesehen.';
$string['resetprogress'] = 'Fortschritt aller Lernenden löschen';
$string['restart'] = 'Von vorn beginnen';
$string['saveclip'] = 'Clip speichern';
$string['settings_peertubehosts'] = 'Zugelassene PeerTube-Instanzen';
$string['settings_peertubehosts_desc'] = 'Eine Adresse pro Zeile, zum Beispiel https://tube.example.org. Bleibt das Feld leer, wird die Instanz des PeerTube-Repositorys (repository_peertubeoauth) verwendet. Die Browser der Lernenden laden die Clips von diesen Instanzen.';
$string['settings_peertubep2p'] = 'Peer-to-Peer für PeerTube';
$string['settings_peertubep2p_desc'] = 'Wenn aktiviert, tauschen die Browser der Lernenden Videodaten untereinander aus und sehen dabei gegenseitig ihre IP-Adressen. Standardmäßig aus.';
$string['stopafter'] = 'Hält nach diesem Clip an';
$string['summary'] = '{$a->done} von {$a->total} Clips gesehen';
$string['timeline'] = 'Zeitleiste';
$string['transition'] = 'Nach diesem Clip';
$string['transition_continue'] = 'Nächsten Clip starten';
$string['transition_help'] = '„Nächsten Clip starten“: Die Wiedergabe läuft ohne Halt weiter. „Anhalten und Text zeigen“: Nach dem Clip hält die Wiedergabe an, der Text darunter erscheint, und die Lernenden machen über eine Schaltfläche weiter. Das eignet sich für eine Aufgabe oder eine Denkfrage.';
$string['transition_stop'] = 'Anhalten und Text zeigen';
$string['transitiontext'] = 'Text nach dem Clip';
$string['transitiontext_help'] = 'Wird angezeigt, wenn die Wiedergabe nach diesem Clip anhält, zum Beispiel eine Aufgabe oder eine Frage. Mit einer Schaltfläche geht es zum nächsten Clip weiter.';
$string['videoplaylist:addinstance'] = 'Video-Wiedergabeliste hinzufügen';
$string['videoplaylist:manage'] = 'Clips einer Video-Wiedergabeliste bearbeiten';
$string['videoplaylist:view'] = 'Video-Wiedergabeliste ansehen';
$string['videoplaylist:viewreports'] = 'Fortschritt aller Lernenden ansehen';
$string['videourl'] = 'PeerTube-Video';
$string['videourl_help'] = 'Wählen Sie das Video über die Schaltfläche der Dateiauswahl: Das PeerTube-Repository zeigt die Videos Ihres Kanals. Sie können auch die Adresse eines Videos einfügen. Das Video muss öffentlich oder nicht gelistet sein, damit Lernende es ohne PeerTube-Konto ansehen können.';
$string['videourl_placeholder'] = 'z. B. {$a}/w/…';
$string['videourl_placeholdergeneric'] = 'Adresse eines PeerTube-Videos';
$string['watchedpercent'] = 'Gesehen: {$a} %';
