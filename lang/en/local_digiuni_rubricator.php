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
 * English strings.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action'] = 'Action';
$string['answer'] = 'Answer';
$string['belowthreshold'] = 'Below threshold {$a}';
$string['criterion'] = 'Criterion';
$string['date'] = 'Date';
$string['number'] = 'No.';
$string['points'] = 'Points';
$string['assignexperts'] = 'Assign experts';
$string['assignexperts_help'] = 'Select up to two users with the teacher (non-editing) role. They will be enrolled in the course as teacher.';
$string['assignexpertsheading'] = 'Assign experts';
$string['assignauthor'] = 'Assign author';
$string['author'] = 'Author';
$string['authorassigned'] = 'The author has been assigned and the course is awaiting metadata.';
$string['authorcannotchange'] = 'The author cannot be changed at this stage.';
$string['authoreditingroles'] = 'The author already has editing access. Remove the editing roles first.';
$string['authorheading'] = 'Course author';
$string['authorinheritediting'] = 'The author has inherited editing rights (category/system). Choose another author or remove the inherited rights.';
$string['average'] = 'Average score';
$string['checkdescription'] = 'Review description';
$string['comment'] = 'Comment';
$string['complete'] = 'complete';
$string['course'] = 'Course';
$string['coursecard'] = 'Course card';
$string['coursesempty'] = 'No courses found.';
$string['critical'] = 'Critical criteria: {$a}';
$string['currentexperts'] = 'Current experts';
$string['evaluator'] = 'Evaluator';
$string['expertiserejected'] = 'The request for expert review has been rejected.';
$string['expertsubmitted'] = 'The course has been submitted for expert review.';
$string['expertassigned'] = 'Experts updated.';
$string['expertauthor'] = 'The course author cannot be an expert.';
$string['expertnotteacher'] = 'The selected user does not have the teacher (non-editing) role.';
$string['experts'] = 'Experts';
$string['expertslocked'] = 'The expert list is locked after the course is finalized.';
$string['expertprogress'] = 'Expert progress';
$string['fillmetadata'] = 'Fill in metadata';
$string['finalresult'] = 'Result';
$string['heading'] = 'Course self-assessment rubric';
$string['invalidexpert'] = 'Invalid expert user.';
$string['invalidpayload'] = 'Invalid assessment data.';
$string['invalidrole'] = 'Role not found: {$a}.';
$string['invalidsitecourse'] = 'The front page cannot be used in the workflow.';
$string['invalidstatus'] = 'This action is not allowed in the current status.';
$string['invaliduser'] = 'Invalid user.';
$string['manualenrolmissing'] = 'Manual enrolment is not available.';
$string['manageheading'] = 'Course management';
$string['manageintro'] = 'Courses, authors, metadata statuses and expert review.';
$string['managecourses'] = 'Course management';
$string['maxscore'] = 'Maximum';
$string['metadataapprovedmsg'] = 'Metadata approved. The author now has editing access to the course.';
$string['metadataheading'] = 'Course metadata';
$string['metadata_locked'] = 'Metadata cannot be edited in the current status.';
$string['metadataonreview'] = 'Description on review';
$string['metadatareason'] = 'Rejection reason: {$a}';
$string['metadatarejectedmsg'] = 'Metadata rejected.';
$string['metadatasaved'] = 'Metadata saved.';
$string['metadatasubmitted'] = 'Description submitted for review.';
$string['missingcriteria'] = 'The criteria file for course type {$a} is missing or invalid.';
$string['mode_expert'] = 'Expert evaluation';
$string['mode_expert_note'] = 'This evaluation counts towards the course result.';
$string['mode_self'] = 'Author self-assessment';
$string['myassignments'] = 'My assignments';
$string['noassignments'] = 'You have no expert assignments.';
$string['noexperts'] = '—';
$string['notevaluator'] = 'You are not allowed to evaluate this course.';
$string['notauthor'] = 'Only the course author can perform this action.';
$string['notcoursecreator'] = 'The selected user does not have the coursecreator role.';
$string['notstarted'] = 'not started';
$string['noworkflow'] = 'The course is not in the workflow.';
$string['of'] = 'of';
$string['opencard'] = 'Open card';
$string['outcome_open'] = 'Open';
$string['outcome_rejected'] = 'Rejected';
$string['partial'] = 'partial';
$string['passscore'] = 'Pass';
$string['payloadtoolarge'] = 'The assessment data is too large.';
$string['pluginname'] = 'DigiUni rubricator';
$string['privacy:metadata'] = 'The DigiUni rubricator plugin stores course self-assessment snapshots, course workflow, expert assignments and generated expert accounts.';
$string['privacy:metadata:local_digiuni_rubr_course'] = 'Course workflow records: author, reviewer, status and rejection reason.';
$string['privacy:metadata:local_digiuni_rubr_course:authorid'] = 'The course author.';
$string['privacy:metadata:local_digiuni_rubr_course:rejectionreason'] = 'A rejection reason that may mention the author or reviewer.';
$string['privacy:metadata:local_digiuni_rubr_course:reviewedby'] = 'The manager who reviewed the metadata.';
$string['privacy:metadata:local_digiuni_rubr_expert'] = 'Experts assigned to courses.';
$string['privacy:metadata:local_digiuni_rubr_expert:courseid'] = 'The course the expert is assigned to.';
$string['privacy:metadata:local_digiuni_rubr_expert:timemodified'] = 'The time the assignment was modified.';
$string['privacy:metadata:local_digiuni_rubr_expert:userid'] = 'The assigned expert.';
$string['privacy:metadata:local_digiuni_rubricator'] = 'Course rubric evaluation snapshots.';
$string['privacy:metadata:local_digiuni_rubricator:courseid'] = 'The course being assessed.';
$string['privacy:metadata:local_digiuni_rubricator:mode'] = 'Whether the snapshot is an expert evaluation or an author self-assessment.';
$string['privacy:metadata:local_digiuni_rubricator:score'] = 'The full JSON snapshot of criteria and answers.';
$string['privacy:metadata:local_digiuni_rubricator:timemodified'] = 'The time the snapshot was last modified.';
$string['privacy:metadata:local_digiuni_rubricator:userid'] = 'The user who submitted the evaluation.';
$string['privacy:path'] = 'Course rubric self-assessment';
$string['privacy:path:experts'] = 'Expert assignments';
$string['privacy:path:workflow'] = 'Course workflow';
$string['ratings'] = 'Ratings';
$string['reject'] = 'Reject';
$string['rejectexpertise'] = 'Reject expert review';
$string['rejectreason'] = 'Rejection reason';
$string['removeediting'] = 'Remove course-level editing rights from the author';
$string['role'] = 'Role';
$string['saveexperts'] = 'Save experts';
$string['savemetadata'] = 'Save';
$string['score'] = 'Score';
$string['selectauthor'] = 'Author';
$string['selectauthor_help'] = 'Users with the coursecreator role.';
$string['selectexperts'] = 'Experts (up to 2)';
$string['selfassessment'] = 'Self-assessment';
$string['selfassessmentnote'] = 'Self-assessment does not affect official ratings and is not counted.';
$string['selfnotcounted'] = 'Self-assessment (not counted)';
$string['snapshotheading'] = 'Course evaluation';
$string['snapshotmissing'] = 'Evaluation snapshot not found.';
$string['status'] = 'Status';
$string['status_in_progress'] = 'Author filling the course';
$string['status_in_review'] = 'Under expert review';
$string['status_metadata_review'] = 'Metadata on review';
$string['status_none'] = '—';
$string['status_pending_metadata'] = 'Awaiting metadata';
$string['status_ready_for_experts'] = 'Ready for expert assignment';
$string['status_reviewed'] = 'Evaluated';
$string['status_revision'] = 'Needs revision';
$string['submit_metadata'] = 'Submit description for review';
$string['submitexpertise'] = 'Submit for expert review';
$string['toomanyexperts'] = 'You can assign at most 2 experts.';
$string['viewsnapshot'] = 'Open evaluation';
$string['approve'] = 'Approve';
$string['coursepage'] = 'Course page';
$string['rejectedstage_metadata'] = 'Metadata';
$string['rejectedstage_expertise'] = 'Expert review';
$string['continue'] = 'Continue';
$string['evaluate'] = 'Evaluate';
$string['invalidaction'] = 'Invalid action.';
$string['progress'] = 'Progress';

$string['critical_label'] = 'Critical criteria:';
$string['fillmetadatahint'] = 'Fill in the metadata and submit the description for review.';
$string['notallowed'] = 'You are not allowed to perform this action.';
$string['account'] = 'Account';
$string['accountblocked'] = 'This expert account is blocked; recreate the account to continue.';
$string['credentials_copy'] = 'Copy these credentials now. They will not be shown again.';
$string['credentials_gone'] = 'Credentials have already been shown and cannot be displayed again. Reset the password or recreate the account if they were lost.';
$string['credentials_login'] = 'Login';
$string['credentials_once'] = 'Account credentials';
$string['credentials_password'] = 'Password';
$string['expert'] = 'Expert';
$string['expertaccount_active'] = 'Active';
$string['expertaccount_blocked'] = 'Blocked';
$string['expertaccount_created'] = 'Created';
$string['expertaccount_expires'] = 'Expires';
$string['expertaccount_lastaccess'] = 'Last access';
$string['expertaccount_never'] = 'Never';
$string['expertaccountlifetime'] = 'Expert account lifetime (days)';
$string['expertaccountlifetime_desc'] = 'Number of days from account creation before generated expert accounts are suspended. Default: 30.';
$string['expertaccounts_help'] = 'Two anonymous expert accounts are generated for this course. They are enrolled as non-editing teachers, and their credentials are shown only once. Accounts are suspended {$a} days after creation.';
$string['expertaccountsheading'] = 'Expert accounts';
$string['expertaccountslocked'] = 'The course is finalized; expert accounts are read-only.';
$string['generateexperts'] = 'Generate experts';
$string['generateexperts_confirm'] = 'Generate two anonymous expert accounts? Login and password will be shown only once.';
$string['legacyexpertswarning'] = 'Legacy manually assigned experts were found. They must be removed by the upgrade before anonymous accounts can be generated.';
$string['manualauthdisabled'] = 'Manual authentication (auth/manual) must be enabled to generate expert accounts.';
$string['passwordgenerationfailed'] = 'Could not generate a password that satisfies the site password policy: {$a}';
$string['privacy:metadata:local_digiuni_rubr_account'] = 'Generated anonymous expert accounts and their lifetime.';
$string['privacy:metadata:local_digiuni_rubr_account:courseid'] = 'The course the generated expert account belongs to.';
$string['privacy:metadata:local_digiuni_rubr_account:slot'] = 'The expert slot (1 or 2).';
$string['privacy:metadata:local_digiuni_rubr_account:timecreated'] = 'The time the account was generated.';
$string['privacy:metadata:local_digiuni_rubr_account:timemodified'] = 'The time the account record was modified.';
$string['privacy:metadata:local_digiuni_rubr_account:timesuspended'] = 'The time the account was suspended.';
$string['privacy:metadata:local_digiuni_rubr_account:userid'] = 'The generated expert user.';
$string['privacy:path:expertaccounts'] = 'Anonymous expert accounts';
$string['recreateexpert'] = 'Recreate expert';
$string['recreateexpert_confirm'] = 'Recreate this expert account? The expert evaluation will be deleted.';
$string['resetpassword'] = 'Reset password';
$string['resetpassword_confirm'] = 'Generate a new password? It will be shown only once.';
$string['task_suspend_expert_accounts'] = 'Suspend expired expert accounts';
$string['unknownaccount'] = 'Expert account not found.';
$string['usernamegenerationfailed'] = 'Could not generate a unique expert username.';
$string['manageexperts'] = 'Manage experts';
