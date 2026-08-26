# Moodle - Time Window Quiz Access Rule (quizaccess_timewindow)

## Description

Restricts the **start** of new quiz attempts to a recurring daily time-of-day window (e.g.
"14:00-16:00, every day", or only on selected weekdays), evaluated in each student's own
timezone. This applies on top of the quiz's own open/close dates - both continue to work
normally - and repeats every day the quiz is available, for as long as it stays open. An
attempt already in progress when the window closes is never interrupted; only the start of a
*new* attempt is gated.

**Why not one of the other time-related quiz access rules?** None of them do this:

- [`quizaccess_startlimit`](https://moodle.org/plugins/quizaccess_startlimit) - a single,
  one-off window right after the quiz opens, not a window that repeats every day.
- [`quizaccess_delayed`](https://moodle.org/plugins/quizaccess_delayed) - a random delay meant
  only to spread server load at opening time, not an access restriction.
- `quizaccess_delaybetweenattempts` (Moodle core) - a minimum gap between one attempt and the
  next, not a time-of-day window at all.

`quizaccess_timewindow` is for the case none of those cover: "only allow new attempts between
2pm and 4pm, every day the quiz is open."

## Known limitations

### Windows that cross midnight are not supported

A window is defined by a start time and an end time on the *same* day (e.g. 14:00-16:00, or
even 23:00-24:00). A window like "22:00-02:00" that crosses into the next day is not supported
in v1 - the settings form rejects an end time that isn't later than the start time. This is a
deliberate scope decision for the first release, not a bug; workaround today is to configure
two separate quizzes, or wait for a future release (see Roadmap below).

### One window per day, no per-user/group overrides

Only a single window applies, the same for every day it's active, and the same for every
student on the quiz. Multiple windows per day (e.g. a morning slot and an afternoon slot) and
per-group/per-user overrides are not implemented - see Roadmap.

## Requirements

- Moodle 3.9 (2020060900) through Moodle 5.2, tested via CI against every stable branch in that
  range (see `.github/workflows/main.yml`).

## Installation

Please refer to the official documentation: [Installing Plugins](https://docs.moodle.org/en/Installing_plugins)

## Development

Please, use GitHub for issues.

### Contributing code or translations

If you'd like to contribute a fix, a new feature, or a translation, a **pull request is strongly
preferred over attaching a file to an issue** (e.g. a zip with translated strings). A PR shows
exactly what changed, runs through CI automatically, and is much easier to review and merge than a
file someone has to download and apply by hand. If you're not comfortable with git/GitHub, opening
an issue with the file attached is still welcome - it just takes longer to get merged.

### Reporting a bug

To help diagnose the issue, please include:

- **Moodle version** (Site administration → General → Version)
- **PHP version** and database (MySQL/MariaDB/Postgres) and its version
- **Plugin version** (see `version.php`'s `release`, e.g. `vX.Y.Z`, or the exact commit if
  installed from git)
- **Time window settings**: start/end time, days of the week selected, and the affected user's
  timezone
- **Steps to reproduce**, and what you expected to happen vs. what actually happened
- Any relevant error message, or entry from the Moodle/PHP error log

Reports without this context are usually much harder to act on, so including it up front saves a
round trip.

### Packaging a release for moodle.org

The Moodle plugins directory takes a zip upload rather than linking directly to this repo, so a
release needs to be packaged first. `.gitattributes` marks the files that don't belong in that zip
(CI config) via `export-ignore`, so `git archive` produces a clean package on its own - no manual
exclude flags to keep in sync:

```bash
ref=$(git describe --tags --exact-match 2>/dev/null || git rev-parse --short HEAD)
git archive --format=zip --prefix=timewindow/ "$ref" -o "quizaccess_timewindow-${ref}.zip"
```

Run this after checking out (or tagging) the exact commit to release. It picks up the tag pointing
at the current commit automatically (falling back to the short commit hash if there isn't one yet)
and uses it both as the archive ref and in the output filename, so there's nothing to edit by hand.
`--prefix=timewindow/` wraps the contents in a single top-level folder named after the plugin's
install path (`mod/quiz/accessrule/timewindow`), matching what moodle.org expects. `tests/` is
intentionally still included - useful for anyone installing from the zip who wants to run the
suite locally.

## Status / Roadmap

- [x] Publish plugin on GitHub

- [ ] Submit to [Moodle Plugins directory](https://moodle.org/plugins/)

- [x] GDPR (this plugin stores no personal data - implemented as a `null_provider`)

- [x] Unit tests

- [ ] Behat tests

- [x] Translate to other languages - Portuguese (`pt_br`) ships from v1; further languages are
      handled via [AMOS](https://lang.moodle.org) once this plugin is published on the Moodle
      Plugins directory, the same as the author's other plugins

- [ ] Support windows that cross midnight (e.g. 22:00-02:00)

- [ ] Support multiple windows per day (e.g. a morning slot and an afternoon slot)

- [ ] Evaluate per-group/per-user overrides, if there's real demand for them

## Changelog

- **2026-08 - v1.0.0** - Initial release.

## Credits

Structure and CI setup based on the author's other Moodle plugins:

- [Fail grade quiz access rule](https://github.com/rigao-alexandre/moodle-quizaccess_failgrade)
- [Attempts availability condition](https://github.com/rigao-alexandre/moodle-availability_attempts)

## License

Licensed under the [GNU GPL License](http://www.gnu.org/copyleft/gpl.html)
