# local_digiuni_rubricator

Course self-assessment rubric and course review workflow for Moodle 5.1.

## Pages

- `/local/digiuni_rubricator/manage.php` — course management table (managers/admins).
- `/local/digiuni_rubricator/card.php?id=<courseid>` — course card: author, status, experts, progress,
  approve/reject metadata, reject expert review.
- `/local/digiuni_rubricator/assign.php?id=<courseid>` — generate and manage anonymous expert accounts
  (credentials, password reset, recreation).
- `/local/digiuni_rubricator/metadata.php?id=<courseid>` — author's metadata form (course custom fields).
- `/local/digiuni_rubricator/my.php` — expert's assigned courses.
- `/local/digiuni_rubricator/snapshot.php?courseid=&userid=&mode=` — read-only evaluation snapshot.
- `/local/digiuni_rubricator/index.php?id=<courseid>` — rubricator (expert or author self-assessment).

Managers get the course management link in Site administration → Local plugins and in the top navigation
(primary navigation); users with expert assignments get “My assignments” there as well (direct URL:
`/local/digiuni_rubricator/my.php`). Course authors see workflow notices and action buttons on the course
page, and assigned experts also get an “Evaluate / Continue” button on the course page.

## Workflow

Only managers create course skeletons using standard Moodle course creation. The manager then assigns
an author (a user with the `coursecreator` role) in the course card. Starting the workflow hides the
course and enrols the author as `teacher` (non-editing); course-level editing roles are removed when
requested, and inherited editing rights are rejected.

Statuses (`local_digiuni_rubr_course.status`):

- `pending_metadata` — author assigned, metadata not submitted.
- `metadata_review` — author submitted metadata; manager reviews.
- `in_progress` — metadata approved; author has editing access and fills the course.
- `revision` — rejected metadata or expert review; `rejectedstage` is `metadata` or `expertise`.
- `ready_for_experts` — author submitted for expert review.
- `in_review` — at least one expert assigned; evaluation in progress.
- `reviewed` — exactly two experts completed; `outcome` is `open` or `rejected`.

Metadata fields are course custom fields added by `local_digiuni_coursemeta`. The plugin itself only
manages author, statuses, access, expert assignment and evaluation. The author fills metadata in
`metadata.php`; the manager reviews it on the course page or in the course card. Approving metadata
grants the author `editingteacher`; the course stays hidden until finalization. The author can edit
course content, but `moodle/course:visibility` is prohibited for `editingteacher` in that course context,
so the author cannot change Course visibility; only finalization opens or rejects the course (managers
and site admins keep their own visibility permissions). Metadata fields should not be locked: locked
custom fields are editable only by users with `moodle/course:changelockedcustomfields`.

Expert assignment is fully anonymized: manual selection of real `teacher` users is not available. The
Manual accounts authentication plugin (`auth/manual`) must be enabled. When the manager clicks
**Generate experts**, the plugin creates two manual-auth accounts
(`firstname = Expert`, `lastname = 6 random digits`, `username = expert<digits>`), with synthetic email
`<username>@example.com`, `emailstop = 1` and `maildisplay = 0`, enrols them as non-editing teachers and
assigns them as experts. Login and 12-character
passwords are shown only once in the manager session; passwords are stored only as Moodle hashes.
The manager can reset a password (keeping progress) or recreate an expert (deleting the old generated
user, assignment and expert snapshot). After the configured lifetime (`expertaccountlifetime` setting,
default 30 days) from account creation, the scheduled task suspends the generated accounts; completed
evaluations remain valid. Accounts cannot be reset or recreated after the course is finalized.
The lifetime is configured in Site administration → Plugins → Local plugins → DigiUni rubricator;
the scheduled task `suspend_expert_accounts` requires working Moodle cron.

Finalization happens only when exactly two experts are assigned and both complete all current criteria.
The average of their scores is compared with `pass` from the course type JSON: if average ≥ `pass`, the
course is opened (`course.visible = 1`), otherwise it is automatically rejected (`course.visible = 0`).
Critical criteria are displayed in the card but do not veto the average rule.

The author may always open the rubricator as a self-assessment (`mode=self`); it is private and never
counted in ratings or finalization.

## Access

- `local/digiuni_rubricator:managecourses` — manager archetype, system context; site admins always.
  Required for `manage.php`, `card.php`, `assign.php` manager actions, metadata approval/rejection and
  the course-page manager notice. Enrolment/role-mutating helpers also enforce this capability and
  allow only `teacher`/`editingteacher` role changes.
- Rubricator: only an assigned expert (`mode=expert`) or the recorded author (`mode=self`). Other users
  and guests are rejected. After finalization expert snapshots are read-only.
- `manage.php` lists all courses except `SITEID`; a course without a workflow record shows status “—” and
  action “Assign author”.

**Role note:** if authors with the `coursecreator` role must not create courses themselves, remove
`moodle/course:create` from that role at site level (or use a dedicated author role). The plugin does
not change core role capabilities automatically.

## Storage

- `local_digiuni_rubricator` — snapshots: `userid`, `courseid`, `mode` (`expert`/`self`), `score` TEXT
  (full JSON snapshot), `timemodified`; unique `(userid, courseid, mode)`.
- `local_digiuni_rubr_course` — workflow: `courseid` (unique), `authorid`, `status`, `rejectedstage`,
  `rejectionreason`, `reviewedby`, `timereviewed`, `outcome`, `timefinalized`, timestamps.
- `local_digiuni_rubr_expert` — assigned experts: `courseid`, `userid`; unique `(courseid, userid)`.
- `local_digiuni_rubr_account` — generated anonymous expert accounts: `courseid`, `userid`, `slot` (1/2),
  `timecreated`, `timemodified`, `timesuspended`; unique `(courseid, slot)` and `userid`.

The client sends only `order => {variant, comment}`; the server rebuilds the snapshot, validates variants
and recomputes `evaluation.score`.

### Criteria files

`data/criteries_<course_type_id>.json`

- `1` — Academic (16 criteria, max 75, pass 45);
- `2` — Module / MOOC (14 criteria, max 69, pass 41; criteria 12 and 14 excluded);
- `3` — Micro (currently the same 14-criteria set as Module / MOOC; replace `criteries_3.json` when a
  dedicated Micro rubric is defined).

Schema:

```json
{
  "version": "0.1.0",
  "type": 1,
  "pass": 45,
  "criterias": [
    {
      "order": 1,
      "name": "…",
      "min": 0,
      "threshold": 2,
      "max": 3,
      "k": 1,
      "variants": {"0": "…", "3": ["paragraph 1", "paragraph 2"]}
    }
  ]
}
```

`max` is the highest variant index; points = `variant × k`. `threshold` is the per-criterion critical
floor. `variants` keys may be sparse.

### Course type

`classes/course_type.php` reads the course custom field `coursetype` (provided by
`local_digiuni_coursemeta` through the core customfield API):

- select option order: `1 = Академічний`, `2 = Модуль (MOOC)`, `3 = Micro`;
- the option index is used directly as the course type id and as the suffix of
  `data/criteries_<course_type_id>.json`;
- if the field or value is missing, or `local_digiuni_coursemeta` is not installed yet, the type falls
  back to `1` (Academic); unknown values also map to `1`.

The labels used on the page come from `course_type::get_type_name()`:
`Академічний курс`, `Модуль (MOOC)`, `Мікрокурс`.

## Privacy

`classes/privacy/provider.php` covers all four tables: snapshots (including `mode`), workflow author /
reviewer references, expert assignments and generated expert accounts. Course and user deletion hooks
also clean up workflow data and generated accounts.

## Upgrade

Version `2026122200` adds the workflow/expert tables, the snapshot `mode` column and replaces the unique
snapshot index with `(userid, courseid, mode)`. Existing snapshots are migrated as `mode = self`.

Version `2026122900` (`0.2.1`) applies the `moodle/course:visibility` prohibition for `editingteacher`
to existing workflow courses.

Version `2026123000` (`0.3.0`) adds `local_digiuni_rubr_account` and removes legacy manual expert
assignments and expert snapshots for courses at the expert stage. Courses that already passed
`ready_for_experts` (`in_review`, `reviewed`, or `revision` at the expertise stage) are reset to
`ready_for_experts` and hidden again. Published courses without a workflow record and real Moodle users
are not touched.

Version `2026123001` (`0.3.1`) sets the synthetic email `<username>@example.com` for generated expert
accounts that were created with an empty email, because Moodle requires a non-empty email to consider
the profile complete.

Version `2026123002` (`0.3.2`) migrates the old saved default `expertaccountlifetime = 7` to `30` days.
Custom non-7 values are left unchanged.
