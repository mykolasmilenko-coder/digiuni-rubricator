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

- `1` — Academic (16 criteria, max 75, pass 45);
- `2` — Module / MOOC (14 criteria, max 69, pass 41; criteria 12 and 14 excluded);
- `3` — Micro (currently the same 14-criteria set as Module / MOOC; replace
  `criteries_3.json` when a dedicated Micro rubric is defined).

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

`classes/course_type.php` reads the course custom field `coursetype` (provided by
`local_digiuni_coursemeta` through the core customfield API):

- select option order: `1 = Академічний`, `2 = Модуль (MOOC)`, `3 = Micro`;
- the option index is used directly as the course type id and as the suffix of
  `data/criteries_<course_type_id>.json`;
- if the field or value is missing, or `local_digiuni_coursemeta` is not installed yet,
  the type falls back to `1` (Academic); unknown values also map to `1`.

The labels used on the page come from `course_type::get_type_name()`:
`Академічний курс`, `Модуль (MOOC)`, `Мікрокурс`.
