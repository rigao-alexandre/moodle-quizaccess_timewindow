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
 * Implementaton of the quizaccess_timewindow plugin.
 *
 * @package quizaccess
 * @subpackage timewindow
 * @copyright 2026 Alexandre Paes Rigão <rigao.com.br>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// This work-around is required until Moodle 4.2 is the lowest version we support.
// Use plugin-specific alias names (not the generic 'quiz' / 'quiz_access_rule_base') so this
// does not collide with other quizaccess_* plugins doing the same compatibility trick when
// their rule.php files are loaded together in the same request (e.g. admin/category.php).
if (class_exists('\mod_quiz\local\access_rule_base')) {
    \class_alias('\mod_quiz\local\access_rule_base', 'quizaccess_timewindow_access_rule_base');
    \class_alias('\mod_quiz\quiz_settings', 'quizaccess_timewindow_quiz');
} else {
    require_once ($CFG->dirroot . '/mod/quiz/accessrule/accessrulebase.php');
    \class_alias('quiz_access_rule_base', 'quizaccess_timewindow_access_rule_base');
    \class_alias('quiz', 'quizaccess_timewindow_quiz');
}

/**
 * A rule restricting the start of new attempts to a recurring daily time-of-day window.
 *
 * @copyright 2026 Alexandre Paes Rigão <rigao.com.br>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_timewindow extends quizaccess_timewindow_access_rule_base
{
    /** @var stdClass the quizaccess_timewindow settings row for this quiz. */
    protected $settings;

    /**
     * Create an instance of this rule for a particular quiz.
     * @param quizaccess_timewindow_quiz $quizobj information about the quiz in question.
     * @param int $timenow the time that should be considered as 'now'.
     * @param stdClass $settings the quizaccess_timewindow settings row for this quiz.
     */
    public function __construct($quizobj, $timenow, $settings)
    {
        parent::__construct($quizobj, $timenow);
        $this->settings = $settings;
    }

    /**
     * Return an appropriately configured instance of this rule, if it is applicable
     * to the given quiz, otherwise return null.
     * @param quizaccess_timewindow_quiz $quizobj information about the quiz in question.
     * @param int $timenow the time that should be considered as 'now'.
     * @param bool $canignoretimelimits whether the current user is exempt from
     *      time limits by the mod/quiz:ignoretimelimits capability.
     * @return quizaccess_timewindow_access_rule_base|null the rule, if applicable, else null.
     */
    public static function make(quizaccess_timewindow_quiz $quizobj, $timenow, $canignoretimelimits)
    {
        $quiz = $quizobj->get_quiz();

        if (empty($quiz->timewindowenabled)) {
            return null;
        }

        $settings = new stdClass();
        $settings->starttime = (int) $quiz->timewindowstarttime;
        $settings->endtime = (int) $quiz->timewindowendtime;
        $settings->days = (int) $quiz->timewindowdays;

        return new self($quizobj, $timenow, $settings);
    }

    /**
     * Whether or not a user should be allowed to start a new attempt at this quiz now.
     * @param int $numprevattempts the number of previous attempts this user has made.
     * @param object $lastattempt information about the user's last completed attempt.
     * @return string false if access should be allowed, a message explaining the
     *      reason if access should be prevented.
     */
    public function prevent_new_attempt($numprevattempts, $lastattempt)
    {
        if ($this->is_within_window($this->timenow)) {
            return false;
        }

        $a = new stdClass();
        $a->starttime = $this->format_time($this->settings->starttime);
        $a->endtime = $this->format_time($this->settings->endtime);
        $a->days = $this->format_days();

        $nextstart = $this->next_window_start($this->timenow);
        if ($nextstart !== null) {
            $a->next = userdate($nextstart);
            return get_string('notinwindowwithnext', 'quizaccess_timewindow', $a);
        }

        return get_string('notinwindow', 'quizaccess_timewindow', $a);
    }

    /**
     * Information, such as might be shown on the quiz view page, relating to this restriction.
     * @return string a message explaining the restriction.
     */
    public function description()
    {
        $a = new stdClass();
        $a->starttime = $this->format_time($this->settings->starttime);
        $a->endtime = $this->format_time($this->settings->endtime);
        $a->days = $this->format_days();

        return get_string('windowdescription', 'quizaccess_timewindow', $a);
    }

    /**
     * Whether $timestamp falls inside the configured time-of-day window and weekday set,
     * evaluated in the current user's timezone.
     * @param int $timestamp
     * @return bool
     */
    public function is_within_window($timestamp)
    {
        $now = $this->to_user_datetime($timestamp);

        $daybit = 1 << ((int) $now->format('N') - 1); // N: 1 (Monday) to 7 (Sunday).
        if (!($this->settings->days & $daybit)) {
            return false;
        }

        $minutes = ((int) $now->format('H')) * 60 + (int) $now->format('i');

        return $minutes >= $this->settings->starttime && $minutes < $this->settings->endtime;
    }

    /**
     * Find the next timestamp, at or after $timestamp, at which the window opens.
     * Returns null only if no day has its bit set in the configured days bitmask.
     * @param int $timestamp
     * @return int|null
     */
    public function next_window_start($timestamp)
    {
        if (empty($this->settings->days)) {
            return null;
        }

        $now = $this->to_user_datetime($timestamp);
        $minutes = ((int) $now->format('H')) * 60 + (int) $now->format('i');

        for ($offset = 0; $offset <= 7; $offset++) {
            $candidate = clone $now;
            if ($offset > 0) {
                $candidate->modify("+{$offset} day");
            }

            $daybit = 1 << ((int) $candidate->format('N') - 1);
            if (!($this->settings->days & $daybit)) {
                continue;
            }

            // On day 0 (today) the window has already passed if we're at/after endtime.
            if ($offset === 0 && $minutes >= $this->settings->endtime) {
                continue;
            }

            $candidate->setTime(
                intdiv($this->settings->starttime, 60),
                $this->settings->starttime % 60,
                0
            );

            if ($candidate->getTimestamp() >= $timestamp) {
                return $candidate->getTimestamp();
            }
        }

        return null;
    }

    /**
     * Convert a unix timestamp to a DateTime in the current user's timezone.
     * @param int $timestamp
     * @return DateTime
     */
    protected function to_user_datetime($timestamp)
    {
        $date = new DateTime('@' . $timestamp);
        $date->setTimezone(core_date::get_user_timezone_object());

        return $date;
    }

    /**
     * Format a minutes-since-midnight value as a localised HH:MM string.
     * @param int $minutes
     * @return string
     */
    protected function format_time($minutes)
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Format the configured days bitmask as a human-readable list of weekday names.
     * @return string
     */
    protected function format_days()
    {
        $daynames = [
            1 => get_string('monday', 'calendar'),
            2 => get_string('tuesday', 'calendar'),
            4 => get_string('wednesday', 'calendar'),
            8 => get_string('thursday', 'calendar'),
            16 => get_string('friday', 'calendar'),
            32 => get_string('saturday', 'calendar'),
            64 => get_string('sunday', 'calendar'),
        ];

        if (($this->settings->days & 127) === 127) {
            return get_string('everyday', 'quizaccess_timewindow');
        }

        $names = [];
        foreach ($daynames as $bit => $name) {
            if ($this->settings->days & $bit) {
                $names[] = $name;
            }
        }

        return implode(', ', $names);
    }

    /**
     * Add any fields that this rule requires to the quiz settings form. This
     * method is called from {@link mod_quiz_mod_form::definition()}, while the
     * security seciton is being built.
     * @param mod_quiz_mod_form $quizform the quiz settings form that is being built.
     * @param MoodleQuickForm $mform the wrapped MoodleQuickForm.
     */
    public static function add_settings_form_fields(
        mod_quiz_mod_form $quizform,
        MoodleQuickForm $mform
    ) {
        $mform->addElement('selectyesno', 'timewindowenabled', get_string('timewindowenabled', 'quizaccess_timewindow'));
        $mform->addHelpButton('timewindowenabled', 'timewindowenabled', 'quizaccess_timewindow');

        $hours = [];
        for ($h = 0; $h <= 23; $h++) {
            $hours[$h] = sprintf('%02d', $h);
        }
        $minutes = [];
        for ($m = 0; $m <= 55; $m += 5) {
            $minutes[$m] = sprintf('%02d', $m);
        }

        $starttimegroup = [
            $mform->createElement('select', 'timewindowstarthour', '', $hours),
            $mform->createElement('static', 'timewindowstartsep', '', ':'),
            $mform->createElement('select', 'timewindowstartminute', '', $minutes),
        ];
        $mform->addGroup($starttimegroup, 'timewindowstartgroup', get_string('timewindowstarttime', 'quizaccess_timewindow'), [' '], false);
        $mform->addHelpButton('timewindowstartgroup', 'timewindowstarttime', 'quizaccess_timewindow');
        $mform->hideIf('timewindowstartgroup', 'timewindowenabled', 'eq', 0);

        $endtimegroup = [
            $mform->createElement('select', 'timewindowendhour', '', $hours),
            $mform->createElement('static', 'timewindowendsep', '', ':'),
            $mform->createElement('select', 'timewindowendminute', '', $minutes),
        ];
        $mform->addGroup($endtimegroup, 'timewindowendgroup', get_string('timewindowendtime', 'quizaccess_timewindow'), [' '], false);
        $mform->addHelpButton('timewindowendgroup', 'timewindowendtime', 'quizaccess_timewindow');
        $mform->hideIf('timewindowendgroup', 'timewindowenabled', 'eq', 0);

        $dayfields = [
            'timewindowday1' => get_string('monday', 'calendar'),
            'timewindowday2' => get_string('tuesday', 'calendar'),
            'timewindowday4' => get_string('wednesday', 'calendar'),
            'timewindowday8' => get_string('thursday', 'calendar'),
            'timewindowday16' => get_string('friday', 'calendar'),
            'timewindowday32' => get_string('saturday', 'calendar'),
            'timewindowday64' => get_string('sunday', 'calendar'),
        ];
        $daygroup = [];
        foreach ($dayfields as $name => $label) {
            $daygroup[] = $mform->createElement('advcheckbox', $name, '', $label);
            $mform->setDefault($name, 1);
        }
        $mform->addGroup($daygroup, 'timewindowdaysgroup', get_string('timewindowdays', 'quizaccess_timewindow'), [' '], false);
        $mform->addHelpButton('timewindowdaysgroup', 'timewindowdays', 'quizaccess_timewindow');
        $mform->hideIf('timewindowdaysgroup', 'timewindowenabled', 'eq', 0);
    }

    /**
     * Validate the data from any form fields added using {@link add_settings_form_fields()}.
     * @param array $errors the errors found so far.
     * @param array $data the submitted form data.
     * @param array $files information about any uploaded files.
     * @param mod_quiz_mod_form $quizform the quiz form object.
     * @return array $errors the updated $errors array.
     */
    public static function validate_settings_form_fields(
        array $errors,
        array $data,
        $files,
        mod_quiz_mod_form $quizform
    ) {
        if (empty($data['timewindowenabled'])) {
            return $errors;
        }

        $starttime = $data['timewindowstarthour'] * 60 + $data['timewindowstartminute'];
        $endtime = $data['timewindowendhour'] * 60 + $data['timewindowendminute'];

        if ($endtime <= $starttime) {
            $errors['timewindowendgroup'] = get_string('timewindowendtimebeforestart', 'quizaccess_timewindow');
        }

        return $errors;
    }

    /**
     * Save any submitted settings when the quiz settings form is submitted. This
     * is called from {@link quiz_after_add_or_update()} in lib.php.
     * @param object $quiz the data from the quiz form, including $quiz->id
     *      which is the id of the quiz being saved.
     */
    public static function save_settings($quiz)
    {
        global $DB;

        if (empty($quiz->timewindowenabled)) {
            $DB->delete_records('quizaccess_timewindow', ['quizid' => $quiz->id]);
            return;
        }

        $record = $DB->get_record('quizaccess_timewindow', ['quizid' => $quiz->id]);
        if (!$record) {
            $record = new stdClass();
            $record->quizid = $quiz->id;
        }

        $record->enabled = 1;
        $record->starttime = $quiz->timewindowstarthour * 60 + $quiz->timewindowstartminute;
        $record->endtime = $quiz->timewindowendhour * 60 + $quiz->timewindowendminute;

        $days = 0;
        foreach ([1, 2, 4, 8, 16, 32, 64] as $bit) {
            if (!empty($quiz->{'timewindowday' . $bit})) {
                $days |= $bit;
            }
        }
        $record->days = $days;

        if (!empty($record->id)) {
            $DB->update_record('quizaccess_timewindow', $record);
        } else {
            $DB->insert_record('quizaccess_timewindow', $record);
        }
    }

    /**
     * Delete any rule-specific settings when the quiz is deleted. This is called
     * from {@link quiz_delete_instance()} in lib.php.
     * @param object $quiz the data from the database, including $quiz->id
     *      which is the id of the quiz being deleted.
     * @since Moodle 2.7.1, 2.6.4, 2.5.7
     */
    public static function delete_settings($quiz)
    {
        global $DB;

        $DB->delete_records('quizaccess_timewindow', ['quizid' => $quiz->id]);
    }

    /**
     * Return the bits of SQL needed to load all the settings from all the access
     * plugins in one DB query. The easiest way to understand what you need to do
     * here is probalby to read the code of {@link quiz_access_manager::load_settings()}.
     * @param int $quizid the id of the quiz we are loading settings for. This
     *     can also be accessed as quiz.id in the SQL. (quiz is a table alisas for {quiz}.)
     * @return array with three elements: fields, joins, params.
     */
    public static function get_settings_sql($quizid)
    {
        return [
            'timewindow.enabled AS timewindowenabled, ' .
                'timewindow.starttime AS timewindowstarttime, ' .
                'timewindow.endtime AS timewindowendtime, ' .
                'timewindow.days AS timewindowdays',
            'LEFT JOIN {quizaccess_timewindow} timewindow ON timewindow.quizid = quiz.id',
            []
        ];
    }
}
