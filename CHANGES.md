# Changes

## 2026120901

- Renamed from `mod_videoplaylist` to `mod_videotimeline`, because the Moodle plugins directory already has a
  different plugin called `mod_videoplaylist`.
- On installation, activities of the former `mod_videoplaylist` (build 2026112001) are taken over: activity
  settings, clips and progress are copied, and the existing course modules are switched to the new plugin. Course
  module ids, position in the course, restrictions, completion states and permission overrides stay the same.

## 2026112001 (as mod_videoplaylist)

- First version: timeline editor with drag and drop, PeerTube clips through `repository_peertubeoauth`,
  continue or stop with text after each clip, progress measured on the server, completion rule
  "every clip watched", progress report, backup/restore, privacy API.
