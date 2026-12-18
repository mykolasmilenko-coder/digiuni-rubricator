# local_digiuni_rubricator

Course self-assessment rubric for Moodle 5.1.

## Entry point

There is intentionally no link/button from Moodle pages. Open the page manually:

```
/local/digiuni_rubricator/index.php?id=<courseid>
```

The course must exist and the current user must be authenticated and have access to it
(`require_login($course, false)`). Guest sessions are rejected.

## Storage

Table `local_digiuni_rubricator` (one row per user + course):

- `userid`, `courseid` — Moodle ids;
- `score` — TEXT with the full JSON snapshot (criteria, answers, `evaluation.score`);
- `timemodified`.

The snapshot is rebuilt server-side on every save: the client sends only
`order => {variant, comment}`; `k`, `max`, `variants` and names come from the JSON files.

## Criteria files

`data/criteries_<course_type_id>.json`

- `1` — academic course (16 criteria, max 75, pass 45);
- `2` — micro course (14 criteria, max 69, pass 41; criteria 12 and 14 excluded).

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

`max` is the highest variant index; points = `variant × k`. `threshold` is the per-criterion
critical floor. `variants` keys may be sparse.

## Course type

`classes/course_type.php` is a stub returning `1`. When the course custom field is defined,
replace its body with a lookup through `\core_course\customfield\course_handler`; expected
values are `1 = academic`, `2 = micro`.
