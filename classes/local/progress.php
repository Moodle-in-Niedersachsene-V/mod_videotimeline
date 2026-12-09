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

namespace mod_videotimeline\local;

use stdClass;

/**
 * Which parts of each clip a user has watched.
 *
 * Same measurement as mod_videolearn: a clip is divided into buckets of BUCKET_SIZE seconds, and for
 * every bucket the server counts how often it was watched (0..255). The browser reports the segments
 * that really played; the server accepts at most MAX_RATE times the time since the previous report
 * plus a tolerance. Jumping forward therefore never counts as watching.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress {
    /** @var int Seconds per bucket. */
    public const BUCKET_SIZE = 2;

    /** @var float Highest playback rate that is accepted. */
    public const MAX_RATE = 2.0;

    /** @var int Extra seconds accepted per report (network delays, rounding). */
    public const TOLERANCE = 10;

    /** @var int Video time accepted in the very first report of a user for a clip. */
    public const FIRST_REPORT = 30;

    /** @var float Longest clip handled (10 hours). */
    public const MAX_DURATION = 36000.0;

    /**
     * Progress record of a user for a clip, or null.
     *
     * @param int $itemid Clip id.
     * @param int $userid User id.
     * @return stdClass|null
     */
    public static function get(int $itemid, int $userid): ?stdClass {
        global $DB;
        $record = $DB->get_record('videotimeline_progress', ['itemid' => $itemid, 'userid' => $userid]);
        return $record ?: null;
    }

    /**
     * Watched share per clip of one user.
     *
     * @param int $videotimelineid Activity id.
     * @param int $userid User id.
     * @return int[] Percent indexed by clip id (clips without progress are missing).
     */
    public static function get_percents(int $videotimelineid, int $userid): array {
        global $DB;
        return array_map('intval', $DB->get_records_menu(
            'videotimeline_progress',
            ['videotimelineid' => $videotimelineid, 'userid' => $userid],
            '',
            'itemid, watchedpercent'
        ));
    }

    /**
     * Whether a user watched every clip of the activity at least to the threshold.
     *
     * An activity without clips is never complete.
     *
     * @param int $videotimelineid Activity id.
     * @param int $userid User id.
     * @param int $threshold Required share per clip in percent.
     * @return bool
     */
    public static function all_watched(int $videotimelineid, int $userid, int $threshold): bool {
        $itemids = array_keys(items::get_items($videotimelineid));
        if (!$itemids) {
            return false;
        }
        $percents = self::get_percents($videotimelineid, $userid);
        foreach ($itemids as $itemid) {
            if (($percents[$itemid] ?? 0) < $threshold) {
                return false;
            }
        }
        return true;
    }

    /**
     * Decode the bucket counts.
     *
     * @param string|null $watchmap Stored value.
     * @return int[]
     */
    public static function decode(?string $watchmap): array {
        if ($watchmap === null || $watchmap === '') {
            return [];
        }
        $bytes = base64_decode($watchmap, true);
        return $bytes === false || $bytes === '' ? [] : array_values(unpack('C*', $bytes));
    }

    /**
     * Encode the bucket counts.
     *
     * @param int[] $counts Counts per bucket.
     * @return string
     */
    public static function encode(array $counts): string {
        if (!$counts) {
            return '';
        }
        return base64_encode(pack('C*', ...array_map(fn($c) => max(0, min(255, (int) $c)), $counts)));
    }

    /**
     * Number of buckets for a duration.
     *
     * @param float $duration Duration in seconds.
     * @return int
     */
    public static function bucket_count(float $duration): int {
        return (int) ceil(max(0, $duration) / self::BUCKET_SIZE);
    }

    /**
     * Normalise segments: inside [0, duration], start < end, sorted.
     *
     * @param array $segments List of ['start' => float, 'end' => float].
     * @param float $duration Duration in seconds.
     * @return array
     */
    public static function clean_segments(array $segments, float $duration): array {
        $clean = [];
        foreach ($segments as $segment) {
            $start = max(0.0, (float) ($segment['start'] ?? 0));
            $end = min($duration, (float) ($segment['end'] ?? 0));
            if (is_finite($start) && is_finite($end) && $end - $start >= 0.2) {
                $clean[] = ['start' => $start, 'end' => $end];
            }
        }
        usort($clean, fn($a, $b) => $a['start'] <=> $b['start']);
        return $clean;
    }

    /**
     * Cut the segments down to a total length.
     *
     * @param array $segments Clean segments.
     * @param float $budget Maximum total length in seconds.
     * @return array
     */
    public static function limit_segments(array $segments, float $budget): array {
        $result = [];
        foreach ($segments as $segment) {
            if ($budget <= 0) {
                break;
            }
            $length = $segment['end'] - $segment['start'];
            if ($length > $budget) {
                $segment['end'] = $segment['start'] + $budget;
                $length = $budget;
            }
            $result[] = $segment;
            $budget -= $length;
        }
        return $result;
    }

    /**
     * Add segments to bucket counts. A bucket counts when a segment covers at least half of it.
     *
     * @param int[] $counts Existing counts.
     * @param array $segments Clean segments.
     * @param float $duration Duration in seconds.
     * @return int[]
     */
    public static function apply_segments(array $counts, array $segments, float $duration): array {
        $buckets = self::bucket_count($duration);
        $counts = array_pad(array_slice($counts, 0, $buckets), $buckets, 0);
        foreach ($segments as $segment) {
            $first = (int) floor($segment['start'] / self::BUCKET_SIZE);
            $last = min($buckets - 1, (int) floor(($segment['end'] - 0.0001) / self::BUCKET_SIZE));
            for ($i = max(0, $first); $i <= $last; $i++) {
                $bucketstart = $i * self::BUCKET_SIZE;
                $bucketend = min($duration, $bucketstart + self::BUCKET_SIZE);
                $overlap = min($segment['end'], $bucketend) - max($segment['start'], $bucketstart);
                if ($overlap >= ($bucketend - $bucketstart) / 2) {
                    $counts[$i] = min(255, $counts[$i] + 1);
                }
            }
        }
        return $counts;
    }

    /**
     * Share of buckets watched at least once, in percent (rounded down).
     *
     * @param int[] $counts Counts per bucket.
     * @return int
     */
    public static function percent(array $counts): int {
        if (!$counts) {
            return 0;
        }
        $covered = count(array_filter($counts, fn($count) => $count > 0));
        return (int) floor($covered / count($counts) * 100);
    }

    /**
     * Watched ranges in seconds, merged from neighbouring buckets.
     *
     * @param int[] $counts Counts per bucket.
     * @param float $duration Duration in seconds.
     * @return array List of [start, end].
     */
    public static function ranges(array $counts, float $duration): array {
        $ranges = [];
        $start = null;
        foreach ($counts as $i => $count) {
            if ($count > 0 && $start === null) {
                $start = $i * self::BUCKET_SIZE;
            } else if ($count === 0 && $start !== null) {
                $ranges[] = [(float) $start, (float) min($duration, $i * self::BUCKET_SIZE)];
                $start = null;
            }
        }
        if ($start !== null) {
            $ranges[] = [(float) $start, (float) min($duration, count($counts) * self::BUCKET_SIZE)];
        }
        return $ranges;
    }

    /**
     * Store reported segments and the playback position of a clip.
     *
     * @param stdClass $item Clip record.
     * @param int $userid User id.
     * @param array $segments Reported segments.
     * @param float $position Current position.
     * @param float $reportedduration Duration reported by the player.
     * @param int|null $now Current time (for tests).
     * @return stdClass The updated record.
     */
    public static function record(
        stdClass $item,
        int $userid,
        array $segments,
        float $position,
        float $reportedduration,
        ?int $now = null
    ): stdClass {
        global $DB;

        $now = $now ?? time();
        $record = self::get((int) $item->id, $userid);

        // The length read from PeerTube wins; otherwise the first length a player reported for this user.
        $duration = (float) $item->duration;
        if ($duration <= 0) {
            $duration = $record && $record->duration > 0 ? (float) $record->duration : $reportedduration;
        }
        $duration = min(self::MAX_DURATION, max(0.0, $duration));

        $budget = $record
            ? max(0, $now - (int) $record->timemodified) * self::MAX_RATE + self::TOLERANCE
            : self::FIRST_REPORT;
        $segments = self::limit_segments(self::clean_segments($segments, $duration), $budget);
        $counts = self::apply_segments($record ? self::decode($record->watchmap) : [], $segments, $duration);

        $data = $record ?: (object) [
            'videotimelineid' => $item->videotimelineid,
            'itemid' => $item->id,
            'userid' => $userid,
            'timecreated' => $now,
        ];
        $data->duration = round($duration, 2);
        $data->bucketsize = self::BUCKET_SIZE;
        $data->watchmap = self::encode($counts);
        $data->watchedpercent = self::percent($counts);
        $data->lastposition = round(min(max(0.0, $position), $duration > 0 ? $duration : $position), 2);
        $data->timemodified = $now;
        if ($record) {
            $DB->update_record('videotimeline_progress', $data);
        } else {
            $data->id = $DB->insert_record('videotimeline_progress', $data);
        }
        return $data;
    }

    /**
     * Progress of a user for the player: per clip the watched ranges, the share and the last position.
     *
     * @param int $videotimelineid Activity id.
     * @param int $userid User id.
     * @return array Indexed by clip id: ['ranges', 'percent', 'position'].
     */
    public static function export(int $videotimelineid, int $userid): array {
        global $DB;
        $records = $DB->get_records(
            'videotimeline_progress',
            ['videotimelineid' => $videotimelineid, 'userid' => $userid]
        );
        $result = [];
        foreach ($records as $record) {
            $result[(int) $record->itemid] = [
                'ranges' => self::ranges(self::decode($record->watchmap), (float) $record->duration),
                'percent' => (int) $record->watchedpercent,
                'position' => (float) $record->lastposition,
            ];
        }
        return $result;
    }
}
