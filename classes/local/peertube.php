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

namespace mod_videoplaylist\local;

/**
 * PeerTube videos: reading addresses, allowed instances, video information and the embed address.
 *
 * Follows mod_videolearn (same rules for addresses and allowed instances), so that both activities
 * accept the same videos from repository_peertubeoauth.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class peertube {
    /** @var string Pattern of a PeerTube video id: UUID or short UUID (base58). */
    private const ID_PATTERN = '[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}|[1-9A-HJ-NP-Za-km-z]{20,24}';

    /** @var string Video can be watched without login (public or unlisted). */
    public const INFO_OK = 'ok';

    /** @var string Video needs a PeerTube login or password (private, internal, password protected). */
    public const INFO_PRIVATE = 'private';

    /** @var string Video does not exist. */
    public const INFO_NOTFOUND = 'notfound';

    /** @var string PeerTube did not answer usefully; nothing is known about the video. */
    public const INFO_UNREACHABLE = 'unreachable';

    /** @var int[] PeerTube privacy values that need a login or password: private, internal, password protected. */
    private const PRIVACY_PROTECTED = [3, 4, 5];

    /** @var array Answers of fetch_video_info() in this request (form check and saving use the same answer). */
    private static $infocache = [];

    /**
     * Read origin and video id from a PeerTube watch, short or embed address.
     *
     * Supported: /w/{id}, /videos/watch/{id}, /videos/embed/{id}. Playlists are not supported.
     *
     * @param string $url Address chosen by the teacher.
     * @return array|null ['origin' => 'https://host', 'id' => '...'] or null.
     */
    public static function parse_url(string $url): ?array {
        $parts = parse_url(trim($url));
        if (!$parts || empty($parts['host']) || empty($parts['scheme'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        $pattern = '~^/(?:w|videos/watch|videos/embed)/(' . self::ID_PATTERN . ')/?$~';
        if (!preg_match($pattern, $parts['path'] ?? '', $matches)) {
            return null;
        }
        $origin = $scheme . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
        return ['origin' => $origin, 'id' => $matches[1]];
    }

    /**
     * Origins from which PeerTube videos may be embedded.
     *
     * Uses the plugin setting; if that is empty, the instance of repository_peertubeoauth. An empty result
     * means that no instance is allowed, because learners' browsers connect to the instance.
     *
     * @return string[] List of origins like "https://tube.example.org".
     */
    public static function get_allowed_origins(): array {
        $setting = (string) get_config('mod_videoplaylist', 'peertubehosts');
        if (trim($setting) === '') {
            $setting = (string) get_config('peertubeoauth', 'instanceurl');
        }
        $origins = [];
        foreach (preg_split('/[\s,]+/', $setting, -1, PREG_SPLIT_NO_EMPTY) as $entry) {
            if (!preg_match('~^https?://~i', $entry)) {
                $entry = 'https://' . $entry;
            }
            $parts = parse_url($entry);
            if (!empty($parts['host'])) {
                $origins[] = strtolower($parts['scheme']) . '://' . strtolower($parts['host'])
                    . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
            }
        }
        return array_values(array_unique($origins));
    }

    /**
     * Whether videos from the origin may be embedded.
     *
     * @param string $origin Origin like "https://tube.example.org".
     * @return bool
     */
    public static function is_allowed_origin(string $origin): bool {
        return in_array(strtolower($origin), self::get_allowed_origins(), true);
    }

    /**
     * Origin and id of a video address, if it is a PeerTube video from an allowed instance.
     *
     * @param string $url Stored address of a clip.
     * @return array|null ['origin', 'id'] or null.
     */
    public static function get_allowed_video(string $url): ?array {
        $parsed = self::parse_url($url);
        return ($parsed && self::is_allowed_origin($parsed['origin'])) ? $parsed : null;
    }

    /**
     * Build the embed address with PeerTube's JavaScript API.
     *
     * PeerTube's own control bar stays visible: learners may jump inside a clip. The watched share is
     * measured on the server from the parts that really played, so jumping does not count as watching.
     *
     * @param string $origin Instance origin.
     * @param string $id Video id.
     * @return string
     */
    public static function build_embed_url(string $origin, string $id): string {
        $params = [
            'api' => 1,
            'title' => 0,
            'warningTitle' => 0,
            'peertubeLink' => 0,
            'autoplay' => 0,
            'p2p' => get_config('mod_videoplaylist', 'peertubep2p') ? 1 : 0,
        ];
        return $origin . '/videos/embed/' . rawurlencode($id) . '?' . http_build_query($params, '', '&');
    }

    /**
     * Read whether a video can be watched without login, its title and its length.
     *
     * Uses GET /api/v1/videos/{id} without login, exactly what a learner's browser can see. Never throws:
     * when PeerTube cannot be reached, the result says so and the caller decides.
     *
     * @param string $origin Instance origin (must be allowed).
     * @param string $id Video id.
     * @param int $timeout Request timeout in seconds (short, because a teacher waits for the form).
     * @return array ['status' => INFO_ constant, 'duration' => int seconds, 'name' => string]
     */
    public static function fetch_video_info(string $origin, string $id, int $timeout = 5): array {
        global $CFG;
        $key = $origin . '|' . $id;
        if (isset(self::$infocache[$key])) {
            return self::$infocache[$key];
        }
        $result = ['status' => self::INFO_UNREACHABLE, 'duration' => 0, 'name' => ''];
        if (!self::is_allowed_origin($origin)) {
            return $result;
        }
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $response = $curl->get($origin . '/api/v1/videos/' . rawurlencode($id), [], [
            'CURLOPT_TIMEOUT' => $timeout,
            'CURLOPT_CONNECTTIMEOUT' => min(5, $timeout),
            'CURLOPT_HTTPHEADER' => ['Accept: application/json'],
        ]);
        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        if ($curl->get_errno()) {
            $status = -1;
        }
        if ($status === 401 || $status === 403) {
            $result['status'] = self::INFO_PRIVATE;
        } else if ($status === 404) {
            $result['status'] = self::INFO_NOTFOUND;
        } else if ($status === 200 || $status === 0) {
            // Status 0 without a curl error only happens with responses mocked in unit tests.
            $data = json_decode((string) $response, true);
            if (is_array($data) && isset($data['privacy'])) {
                $privacy = (int) (is_array($data['privacy']) ? ($data['privacy']['id'] ?? 0) : $data['privacy']);
                $result['duration'] = max(0, (int) ($data['duration'] ?? 0));
                $result['name'] = clean_param((string) ($data['name'] ?? ''), PARAM_TEXT);
                $result['status'] = in_array($privacy, self::PRIVACY_PROTECTED, true) ? self::INFO_PRIVATE : self::INFO_OK;
            }
        }
        self::$infocache[$key] = $result;
        return $result;
    }

    /**
     * Forget the answers of fetch_video_info() (unit tests).
     */
    public static function reset_info_cache(): void {
        self::$infocache = [];
    }
}
