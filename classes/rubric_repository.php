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
 * Rubric definition and snapshot storage.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_digiuni_rubricator;

defined('MOODLE_INTERNAL') || die();

/**
 * Reads rubric definitions and stores per-user snapshots.
 */
class rubric_repository {
    /** @var string Table name. */
    private const TABLE = 'local_digiuni_rubricator';

    /** @var string Expert evaluation mode (counted). */
    public const MODE_EXPERT = 'expert';

    /** @var string Author self-assessment mode (not counted). */
    public const MODE_SELF = 'self';

    /** @var int Maximum accepted comment length. */
    private const MAX_COMMENT_LENGTH = 5000;

    /**
     * Loads the current definition for a course type.
     *
     * @param int $typeid Course type id.
     * @return array
     */
    public static function load_definition(int $typeid): array {
        $path = __DIR__ . '/../data/criteries_' . $typeid . '.json';
        if (!is_readable($path)) {
            throw new \moodle_exception('missingcriteria', 'local_digiuni_rubricator', '', $typeid);
        }

        try {
            $definition = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \moodle_exception('missingcriteria', 'local_digiuni_rubricator', '', $typeid);
        }

        if (!is_array($definition) || !isset($definition['criterias']) || !is_array($definition['criterias'])) {
            throw new \moodle_exception('missingcriteria', 'local_digiuni_rubricator', '', $typeid);
        }

        return $definition;
    }

    /**
     * Returns the stored snapshot for a user, course and mode.
     *
     * @param int $userid User id.
     * @param int $courseid Course id.
     * @param string $mode Evaluation mode (expert or self).
     * @return array|null
     */
    public static function get_snapshot(int $userid, int $courseid, string $mode = self::MODE_SELF): ?array {
        $record = self::get_snapshot_record($userid, $courseid, $mode);
        if (!$record || empty($record->score)) {
            return null;
        }

        try {
            $snapshot = json_decode($record->score, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return null;
        }

        return is_array($snapshot) ? $snapshot : null;
    }

    /**
     * Returns the raw snapshot record (including timemodified).
     *
     * @param int $userid User id.
     * @param int $courseid Course id.
     * @param string $mode Evaluation mode (expert or self).
     * @return \stdClass|null
     */
    public static function get_snapshot_record(int $userid, int $courseid, string $mode = self::MODE_SELF): ?\stdClass {
        global $DB;

        $record = $DB->get_record(self::TABLE, ['userid' => $userid, 'courseid' => $courseid, 'mode' => $mode]);
        return $record ?: null;
    }

    /**
     * Returns whether a snapshot has an answer for every criterion of the given definition.
     *
     * @param array|null $snapshot Saved snapshot.
     * @param array $definition Current criteria definition.
     * @return bool
     */
    public static function is_complete(?array $snapshot, array $definition): bool {
        if (!$snapshot || empty($definition['criterias']) || empty($snapshot['criterias'])) {
            return false;
        }

        $byorder = [];
        foreach ($snapshot['criterias'] as $criterion) {
            if (isset($criterion['order'])) {
                $byorder[(int) $criterion['order']] = $criterion;
            }
        }

        foreach ($definition['criterias'] as $criterion) {
            $order = (int) $criterion['order'];
            $variant = $byorder[$order]['evaluation']['variant'] ?? null;
            if ($variant === null || !array_key_exists((int) $variant, $criterion['variants'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Merges saved answers into the current definition by criterion order.
     *
     * @param array $definition Current definition.
     * @param array|null $saved Saved snapshot.
     * @return array
     */
    public static function merge(array $definition, ?array $saved): array {
        $byorder = [];

        $sametype = $saved && isset($saved['type']) && (int) $saved['type'] === (int) $definition['type'];
        if ($sametype) {
            foreach ($saved['criterias'] ?? [] as $savedcriterion) {
                if (isset($savedcriterion['order'])) {
                    $byorder[(int) $savedcriterion['order']] = $savedcriterion;
                }
            }
        }

        foreach ($definition['criterias'] as &$criterion) {
            $evaluation = $sametype ? ($byorder[(int) $criterion['order']]['evaluation'] ?? null) : null;
            $criterion['evaluation'] = self::normalise_evaluation($criterion, $evaluation);
        }
        unset($criterion);

        $definition['comment'] = $sametype && is_string($saved['comment'] ?? null) ? $saved['comment'] : '';

        return $definition;
    }

    /**
     * Builds a complete snapshot from a definition and submitted answers.
     *
     * @param array $definition Current definition.
     * @param array $answers Map of order => ['variant' => int|null, 'comment' => string].
     * @return array
     */
    public static function apply_answers(array $definition, array $answers): array {
        foreach ($definition['criterias'] as &$criterion) {
            $answer = $answers[(int) $criterion['order']] ?? $answers[(string) $criterion['order']] ?? null;
            $criterion['evaluation'] = self::normalise_evaluation($criterion, $answer);
        }
        unset($criterion);

        $definition['comment'] = '';
        $definition['evaluation'] = ['score' => self::compute_score($definition['criterias'])];

        return $definition;
    }

    /**
     * Computes the total score from criterion evaluations.
     *
     * @param array $criterias Criteria with optional evaluation.
     * @return int
     */
    public static function compute_score(array $criterias): int {
        $score = 0;
        foreach ($criterias as $criterion) {
            $variant = $criterion['evaluation']['variant'] ?? null;
            if ($variant !== null) {
                $score += (int) $variant * (int) $criterion['k'];
            }
        }
        return $score;
    }

    /**
     * Computes the maximum possible score.
     *
     * @param array $criterias Criteria.
     * @return int
     */
    public static function max_score(array $criterias): int {
        $max = 0;
        foreach ($criterias as $criterion) {
            $max += (int) $criterion['max'] * (int) $criterion['k'];
        }
        return $max;
    }

    /**
     * Saves or updates a snapshot for a user, course and mode.
     *
     * @param int $userid User id.
     * @param int $courseid Course id.
     * @param array $snapshot Snapshot to store.
     * @param string $mode Evaluation mode (expert or self).
     */
    public static function save_snapshot(
        int $userid,
        int $courseid,
        array $snapshot,
        string $mode = self::MODE_SELF
    ): void {
        global $DB;

        $json = json_encode(self::normalise_variants($snapshot), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \coding_exception('Unable to encode rubric snapshot');
        }

        $now = time();
        $conditions = ['userid' => $userid, 'courseid' => $courseid, 'mode' => $mode];
        $record = $DB->get_record(self::TABLE, $conditions);
        if ($record) {
            $record->score = $json;
            $record->timemodified = $now;
            $DB->update_record(self::TABLE, $record);
            return;
        }

        $record = (object) [
            'userid' => $userid,
            'courseid' => $courseid,
            'mode' => $mode,
            'score' => $json,
            'timemodified' => $now,
        ];

        try {
            $DB->insert_record(self::TABLE, $record);
        } catch (\dml_write_exception $e) {
            // Another tab inserted the row first; update it instead.
            $record = $DB->get_record(self::TABLE, $conditions);
            if (!$record) {
                throw $e;
            }
            $record->score = $json;
            $record->timemodified = $now;
            $DB->update_record(self::TABLE, $record);
        }
    }

    /**
     * Ensures variants encode as a JSON object, not a list.
     *
     * @param array $snapshot Snapshot.
     * @return array
     */
    public static function normalise_variants(array $snapshot): array {
        foreach ($snapshot['criterias'] as &$criterion) {
            if (isset($criterion['variants']) && is_array($criterion['variants'])) {
                $criterion['variants'] = (object) $criterion['variants'];
            }
        }
        unset($criterion);
        return $snapshot;
    }

    /**
     * Validates and normalises one criterion evaluation.
     *
     * @param array $criterion Criterion definition.
     * @param mixed $evaluation Submitted evaluation.
     * @return array|null
     */
    private static function normalise_evaluation(array $criterion, $evaluation): ?array {
        if (!is_array($evaluation)) {
            return null;
        }

        $variant = $evaluation['variant'] ?? null;
        if ($variant !== null && $variant !== '') {
            $variant = (int) $variant;
            if (!array_key_exists($variant, $criterion['variants'])) {
                $variant = null;
            }
        } else {
            $variant = null;
        }

        $comment = is_string($evaluation['comment'] ?? null) ? trim($evaluation['comment']) : '';
        if (\core_text::strlen($comment) > self::MAX_COMMENT_LENGTH) {
            $comment = \core_text::substr($comment, 0, self::MAX_COMMENT_LENGTH);
        }

        if ($variant === null && $comment === '') {
            return null;
        }

        return ['variant' => $variant, 'comment' => $comment];
    }
}
