<?php
// This file is part of Moodle - http://moodle.org/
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
 * Strings for the quizaccess_timewindow plugin.
 *
 * @package quizaccess
 * @subpackage timewindow
 * @copyright 2026 Alexandre Paes Rigão <rigao.com.br>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Time window';

$string['timewindowenabled'] = 'Restrict new attempts to a daily time window';
$string['timewindowenabled_help'] = 'When enabled, students may only start a new attempt during the configured time-of-day window, on the selected weekdays. This applies on top of the quiz\'s own open/close dates, and repeats every day the quiz is available. It does not affect an attempt that is already in progress.';

$string['timewindowstarttime'] = 'Window start time';
$string['timewindowstarttime_help'] = 'The time of day (in each student\'s own timezone) at which the window opens.';

$string['timewindowendtime'] = 'Window end time';
$string['timewindowendtime_help'] = 'The time of day (in each student\'s own timezone) at which the window closes. Must be later than the start time - a window that crosses midnight is not supported yet.';

$string['timewindowdays'] = 'Days of the week';
$string['timewindowdays_help'] = 'The weekdays on which this window applies. All days are selected by default.';

$string['timewindowendtimebeforestart'] = 'The end time must be later than the start time. A window that crosses midnight is not supported yet.';

$string['everyday'] = 'every day';

$string['privacy:metadata'] = 'The Time window plugin only stores quiz-level configuration (whether the rule is enabled, the configured start/end time, and the allowed weekdays) - it does not store any personal data.';

$string['windowdescription'] = 'Available from {$a->starttime} to {$a->endtime}, {$a->days}.';
$string['notinwindow'] = 'New attempts are only allowed from {$a->starttime} to {$a->endtime}, {$a->days}.';
$string['notinwindowwithnext'] = 'New attempts are only allowed from {$a->starttime} to {$a->endtime}, {$a->days}. The window next opens on {$a->next}.';
