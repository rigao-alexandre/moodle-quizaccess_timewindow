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
 * Unit tests for the quizaccess_timewindow plugin.
 *
 * @package quizaccess
 * @subpackage timewindow
 * @category phpunit
 * @copyright 2026 Alexandre Paes Rigão <rigao.com.br>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_timewindow;

use advanced_testcase;
use quizaccess_timewindow;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;

require_once($CFG->dirroot . '/mod/quiz/accessrule/timewindow/rule.php');

// This work-around is required until Moodle 4.2 is the lowest version we support.
// Use plugin-specific alias names (not the generic 'quiz') so this does not collide with
// other plugins' test bootstraps doing the same trick in the same PHPUnit run.
if (class_exists('\mod_quiz\local\access_rule_base')) {
    \class_alias('\mod_quiz\quiz_settings', 'quizaccess_timewindow_test_quiz');
} else {
    \class_alias('quiz', 'quizaccess_timewindow_test_quiz');
}

/**
 * A minimal stand-in for quiz_settings, used by the pure time/weekday logic tests below,
 * which do not need a real course/quiz/DB round trip - only access_rule_base's constructor
 * requirement that $quizobj->get_quiz() returns something.
 */
class timewindow_test_stub_quizobj
{
    /** @return stdClass */
    public function get_quiz()
    {
        return new stdClass();
    }
}

/**
 * Unit tests for the quizaccess_timewindow plugin.
 *
 * @copyright 2026 Alexandre Paes Rigão <rigao.com.br>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule_test extends advanced_testcase
{
    /** Bitmask for every day of the week. */
    const ALLDAYS = 127;

    /**
     * Build a quizaccess_timewindow instance directly, bypassing the DB, for tests that only
     * exercise the time-of-day/weekday logic.
     * @param int $starttime minutes since midnight.
     * @param int $endtime minutes since midnight.
     * @param int $days weekday bitmask (bit 0 = Monday ... bit 6 = Sunday).
     * @param int $timenow unix timestamp to use as 'now'.
     * @return quizaccess_timewindow
     */
    private function make_rule($starttime, $endtime, $days, $timenow)
    {
        $settings = new stdClass();
        $settings->starttime = $starttime;
        $settings->endtime = $endtime;
        $settings->days = $days;

        return new quizaccess_timewindow(new timewindow_test_stub_quizobj(), $timenow, $settings);
    }

    /**
     * Build the same form field names add_settings_form_fields() defines (timewindowenabled,
     * timewindowstarthour, etc.), the shape save_settings() expects on the $quiz object it is
     * given - whether that object comes from a real settings form submission, or (in these
     * tests) from re-populating a $quiz object by hand.
     * @return array field name => value.
     */
    private function timewindow_fields($enabled, $starttime, $endtime, $days)
    {
        $fields = [
            'timewindowenabled' => $enabled,
            'timewindowstarthour' => intdiv($starttime, 60),
            'timewindowstartminute' => $starttime % 60,
            'timewindowendhour' => intdiv($endtime, 60),
            'timewindowendminute' => $endtime % 60,
        ];
        foreach ([1, 2, 4, 8, 16, 32, 64] as $bit) {
            $fields['timewindowday' . $bit] = ($days & $bit) ? 1 : 0;
        }

        return $fields;
    }

    /**
     * Create a course and a quiz with the given time window settings.
     * @return array [$quizobj, $quiz]
     */
    private function create_test_quiz($course, $enabled, $starttime, $endtime, $days)
    {
        $generator = $this->getDataGenerator();
        $quizgenerator = $generator->get_plugin_generator('mod_quiz');

        $options = array_merge(
            ['course' => $course->id, 'name' => 'Time window quiz'],
            $this->timewindow_fields($enabled, $starttime, $endtime, $days)
        );

        $quiz = $quizgenerator->create_instance($options);
        $quizobj = \quizaccess_timewindow_test_quiz::create($quiz->id);

        return [$quizobj, $quiz];
    }

    public function test_make_returns_null_when_disabled()
    {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        [$quizobj] = $this->create_test_quiz($course, 0, 840, 960, self::ALLDAYS);

        $rule = quizaccess_timewindow::make($quizobj, time(), false);
        $this->assertNull($rule);
    }

    public function test_make_reads_settings_from_db()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        $course = $this->getDataGenerator()->create_course();
        [$quizobj] = $this->create_test_quiz($course, 1, 840, 960, self::ALLDAYS); // 14:00-16:00.

        // 2026-01-05 is a Monday. 15:00 UTC is inside the window.
        $inside = gmmktime(15, 0, 0, 1, 5, 2026);
        $rule = quizaccess_timewindow::make($quizobj, $inside, false);
        $this->assertInstanceOf(quizaccess_timewindow::class, $rule);
        $this->assertEmpty($rule->prevent_new_attempt(0, null));

        // 10:00 UTC is outside the window.
        $outside = gmmktime(10, 0, 0, 1, 5, 2026);
        $rule = quizaccess_timewindow::make($quizobj, $outside, false);
        $this->assertNotEmpty($rule->prevent_new_attempt(0, null));
    }

    public function test_inside_window_is_allowed()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        // 2026-01-05 is a Monday, 15:00 UTC, window 14:00-16:00, every day.
        $timenow = gmmktime(15, 0, 0, 1, 5, 2026);
        $rule = $this->make_rule(840, 960, self::ALLDAYS, $timenow);

        $this->assertTrue($rule->is_within_window($timenow));
        $this->assertFalse($rule->prevent_new_attempt(0, null));
    }

    public function test_before_and_after_window_are_blocked()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        $before = gmmktime(13, 59, 0, 1, 5, 2026);
        $after = gmmktime(16, 0, 0, 1, 5, 2026);

        $rulebefore = $this->make_rule(840, 960, self::ALLDAYS, $before);
        $ruleafter = $this->make_rule(840, 960, self::ALLDAYS, $after);

        $this->assertFalse($rulebefore->is_within_window($before));
        $this->assertNotEmpty($rulebefore->prevent_new_attempt(0, null));

        $this->assertFalse($ruleafter->is_within_window($after));
        $this->assertNotEmpty($ruleafter->prevent_new_attempt(0, null));
    }

    public function test_start_time_is_inclusive_end_time_is_exclusive()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        $atstart = gmmktime(14, 0, 0, 1, 5, 2026);
        $atend = gmmktime(16, 0, 0, 1, 5, 2026);

        $this->assertTrue($this->make_rule(840, 960, self::ALLDAYS, $atstart)->is_within_window($atstart));
        $this->assertFalse($this->make_rule(840, 960, self::ALLDAYS, $atend)->is_within_window($atend));
    }

    public function test_weekday_not_selected_blocks_even_inside_hours()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        // 2026-01-05 is a Monday (bit 1). Only Sunday (bit 64) is allowed.
        $timenow = gmmktime(15, 0, 0, 1, 5, 2026);
        $rule = $this->make_rule(840, 960, 64, $timenow);

        $this->assertFalse($rule->is_within_window($timenow));
        $this->assertNotEmpty($rule->prevent_new_attempt(0, null));
    }

    /**
     * A window ending exactly at midnight (endtime = 1440) does not cross into the next day -
     * it is a same-day window that simply touches midnight. 23:59 must be inside, and 00:00
     * of the following day must not be treated as still being inside (that would be a wrap
     * bug, which v1 deliberately does not support).
     */
    public function test_window_touching_midnight_does_not_wrap()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        // Window 23:00-24:00 (1380-1440), every day.
        $latenight = gmmktime(23, 59, 0, 1, 5, 2026);
        $midnight = gmmktime(0, 0, 0, 1, 6, 2026);

        $this->assertTrue($this->make_rule(1380, 1440, self::ALLDAYS, $latenight)->is_within_window($latenight));
        $this->assertFalse($this->make_rule(1380, 1440, self::ALLDAYS, $midnight)->is_within_window($midnight));
    }

    public function test_next_window_start_same_day()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        // 10:00 UTC, window 14:00-16:00 later the same day.
        $timenow = gmmktime(10, 0, 0, 1, 5, 2026);
        $rule = $this->make_rule(840, 960, self::ALLDAYS, $timenow);

        $expected = gmmktime(14, 0, 0, 1, 5, 2026);
        $this->assertEquals($expected, $rule->next_window_start($timenow));
    }

    public function test_next_window_start_skips_to_next_allowed_weekday()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        // 2026-01-05 is a Monday, 09:00 UTC. Only Sunday (2026-01-11) is allowed, 10:00-11:00.
        $timenow = gmmktime(9, 0, 0, 1, 5, 2026);
        $rule = $this->make_rule(600, 660, 64, $timenow);

        $expected = gmmktime(10, 0, 0, 1, 11, 2026);
        $this->assertEquals($expected, $rule->next_window_start($timenow));
    }

    /**
     * This rule only overrides prevent_new_attempt(), never prevent_access() - so an attempt
     * already in progress must never be interrupted by the window closing, only the start of
     * a *new* attempt is gated. prevent_access() is inherited unchanged from the base class
     * (always returns false), regardless of the window state.
     */
    public function test_running_attempt_is_not_interrupted()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        $outside = gmmktime(10, 0, 0, 1, 5, 2026);
        $rule = $this->make_rule(840, 960, self::ALLDAYS, $outside);

        $this->assertNotEmpty($rule->prevent_new_attempt(0, null));
        $this->assertFalse($rule->prevent_access());
    }

    /**
     * The window must be evaluated in the user's own timezone, not the server's. Server is
     * UTC; user is America/Sao_Paulo (UTC-3, no DST since 2019). 17:30 UTC is 14:30 in
     * Sao Paulo - inside a 14:00-16:00 window - even though the raw UTC time (17:30) is not.
     */
    public function test_uses_user_timezone_not_server_timezone()
    {
        $this->resetAfterTest();
        $this->setTimezone('UTC');

        $user = $this->getDataGenerator()->create_user(['timezone' => 'America/Sao_Paulo']);
        $this->setUser($user);

        $timenow = gmmktime(17, 30, 0, 1, 5, 2026);
        $rule = $this->make_rule(840, 960, self::ALLDAYS, $timenow);

        $this->assertTrue($rule->is_within_window($timenow));
        $this->assertFalse($rule->prevent_new_attempt(0, null));
    }

    /**
     * save_settings()/delete_settings() persist the enabled flag, start/end time, and days
     * bitmask in the quizaccess_timewindow table.
     */
    public function test_save_and_delete_settings()
    {
        global $DB;

        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        [, $quiz] = $this->create_test_quiz($course, 1, 840, 960, self::ALLDAYS);

        $record = $DB->get_record('quizaccess_timewindow', ['quizid' => $quiz->id]);
        $this->assertNotFalse($record);
        $this->assertEquals(1, $record->enabled);
        $this->assertEquals(840, $record->starttime);
        $this->assertEquals(960, $record->endtime);
        $this->assertEquals(self::ALLDAYS, $record->days);

        // Re-saving while already enabled must not insert a duplicate row. $quiz, as returned
        // by create_instance(), only carries real quiz-table columns - not our custom fields,
        // which live in a separate table - so re-populate them by hand first, the same way a
        // real settings form submission would.
        foreach ($this->timewindow_fields(1, 840, 960, self::ALLDAYS) as $name => $value) {
            $quiz->$name = $value;
        }
        quizaccess_timewindow::save_settings($quiz);
        $this->assertEquals(1, $DB->count_records('quizaccess_timewindow', ['quizid' => $quiz->id]));

        // Disabling deletes the record.
        $quiz->timewindowenabled = 0;
        quizaccess_timewindow::save_settings($quiz);
        $this->assertEquals(0, $DB->count_records('quizaccess_timewindow', ['quizid' => $quiz->id]));

        // delete_settings() removes any existing record regardless of the flag's value.
        $quiz->timewindowenabled = 1;
        quizaccess_timewindow::save_settings($quiz);
        quizaccess_timewindow::delete_settings($quiz);
        $this->assertEquals(0, $DB->count_records('quizaccess_timewindow', ['quizid' => $quiz->id]));
    }
}
