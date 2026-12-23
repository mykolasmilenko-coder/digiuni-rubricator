/**
 * DigiUni course rubric self-assessment.
 *
 * Adapted from the standalone template: criteria come from the server boot
 * JSON, and state is persisted through ajax.php instead of localStorage.
 *
 * @package local_digiuni_rubricator
 * @copyright 2026 DigiUni
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    const bootnode = document.getElementById('rubricator-boot');
    if (!bootnode) {
        return;
    }

    const BOOT = JSON.parse(bootnode.textContent);
    const RUBRIC = BOOT.criteria;
    const PASS = BOOT.pass;
    const TYPE_NAME = BOOT.typename;
    const $ = id => document.getElementById(id);

    function el(tag, attrs, ...children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([key, value]) => {
            if (value == null || value === false) {
                return;
            }
            if (key === 'class') {
                node.className = value;
            } else if (key.startsWith('on')) {
                node.addEventListener(key.slice(2), value);
            } else {
                node.setAttribute(key, value === true ? '' : value);
            }
        });
        function add(child) {
            if (child == null || child === false) {
                return;
            }
            if (Array.isArray(child)) {
                child.forEach(add);
            } else {
                node.append(child.nodeType ? child : document.createTextNode(String(child)));
            }
        }
        children.forEach(add);
        return node;
    }

    function fresh() {
        return {type: BOOT.type, answers: {}, skipped: {}, notes: {}, active: 0, reach: 0};
    }

    let S = fresh();

    function has(order) {
        return S.answers[order] !== undefined;
    }

    function byId(order) {
        return RUBRIC.find(c => c.order === order);
    }

    function maxOf(criterion) {
        return criterion.max * criterion.k;
    }

    function maxTotal() {
        return RUBRIC.reduce((sum, criterion) => sum + maxOf(criterion), 0);
    }

    function total() {
        return RUBRIC.reduce((sum, criterion) => sum + (has(criterion.order) ? S.answers[criterion.order] * criterion.k : 0), 0);
    }

    function criticalIds() {
        return RUBRIC.filter(c => has(c.order) && S.answers[c.order] < c.threshold).map(c => c.order);
    }

    function missingIds() {
        return RUBRIC.filter(c => !has(c.order)).map(c => c.order);
    }

    function firstPending() {
        return RUBRIC.find(c => !has(c.order) && !S.skipped[c.order])?.order || 99;
    }

    function nextTarget(order) {
        if (S.reach === 99) {
            return 99;
        }
        const index = RUBRIC.findIndex(c => c.order === order);
        return RUBRIC[index + 1]?.order || 99;
    }

    function prevTarget(order) {
        const previous = RUBRIC.filter(c => c.order < order);
        return previous.length ? previous[previous.length - 1].order : 0;
    }

    function variantLines(criterion, variant) {
        const value = criterion.variants[variant];
        return Array.isArray(value) ? value : [value];
    }

    function avail(criterion) {
        return Object.keys(criterion.variants)
            .map(Number)
            .sort((a, b) => a - b)
            .map(variant => ({p: variant, lines: variantLines(criterion, variant)}));
    }

    function pl(n) {
        const a = n % 100;
        const b = n % 10;
        return a >= 11 && a <= 14 ? 'балів' : b === 1 ? 'бал' : b >= 2 && b <= 4 ? 'бали' : 'балів';
    }

    function ids(values) {
        return values.map(value => '№' + value).join(', ');
    }

    // Load saved evaluations from the boot data.
    RUBRIC.forEach(criterion => {
        const evaluation = criterion.evaluation;
        if (evaluation && Number.isInteger(evaluation.variant)) {
            S.answers[criterion.order] = evaluation.variant;
        }
        if (evaluation && typeof evaluation.comment === 'string') {
            S.notes[criterion.order] = evaluation.comment;
        }
    });
    S.active = firstPending();
    const answeredOrders = Object.keys(S.answers).map(Number);
    const maxAnswered = answeredOrders.length ? Math.max(...answeredOrders) : 0;
    S.reach = S.active === 99 ? 99 : Math.max(maxAnswered, S.active);

    let saving = false;
    let dirty = false;
    let saveTimer = null;

    function setStatus(text) {
        const node = $('storageNote');
        if (node) {
            node.textContent = text;
        }
    }

    function scheduleSave() {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(save, 700);
    }

    function buildAnswers() {
        const answers = {};
        RUBRIC.forEach(criterion => {
            const order = criterion.order;
            const answer = S.answers[order];
            const note = S.notes[order];
            if (answer !== undefined || (note && note.trim())) {
                answers[order] = {
                    variant: answer === undefined ? null : answer,
                    comment: note || '',
                };
            }
        });
        return answers;
    }

    function save() {
        if (saving) {
            dirty = true;
            return;
        }
        saving = true;
        setStatus('Зберігається…');

        const body = new URLSearchParams({
            courseid: String(BOOT.courseid),
            sesskey: BOOT.sesskey,
            answers: JSON.stringify(buildAnswers()),
        });

        fetch(BOOT.ajaxurl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
            body: body,
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (!data || !data.ok) {
                    throw new Error(data && data.error ? data.error : 'save failed');
                }
                if (data.finalized) {
                    setStatus('Оцінку завершено. Завантаження…');
                    setTimeout(() => window.location.reload(), 800);
                    return;
                }
                setStatus('Збережено на сервері.');
            })
            .catch(() => setStatus('Не вдалося зберегти. Перевірте з’єднання.'))
            .finally(() => {
                saving = false;
                if (dirty) {
                    dirty = false;
                    save();
                }
            });
    }

    function renderBar() {
        const score = total();
        const max = maxTotal();
        const evaluated = RUBRIC.filter(c => has(c.order)).length;

        $('sum').textContent = score;
        $('max').textContent = max;
        $('fill').style.width = Math.min(100, score / max * 100) + '%';
        $('mark').style.left = PASS / max * 100 + '%';
        $('passlbl').textContent = 'Поріг: ' + PASS + ' ' + pl(PASS);
        $('prog').textContent = 'Оцінено ' + evaluated + ' з ' + RUBRIC.length;
        $('scorePercent').textContent = Math.round(score / max * 100) + '%';
        $('scaleMax').textContent = max + ' балів';
        $('scoreMeter').setAttribute('aria-valuemax', max);
        $('scoreMeter').setAttribute('aria-valuenow', score);
        $('scoreMeter').setAttribute('aria-valuetext', score + ' з ' + max + ' балів, поріг ' + PASS);
        $('completionPercent').textContent = Math.round(evaluated / RUBRIC.length * 100) + '%';
        $('completionFill').style.width = evaluated / RUBRIC.length * 100 + '%';
        $('completionMeter').setAttribute('aria-valuemax', RUBRIC.length);
        $('completionMeter').setAttribute('aria-valuenow', evaluated);

        if (score < PASS) {
            $('scoreHint').textContent = 'До порогу потрібно ще ' + (PASS - score) + ' ' + pl(PASS - score) + '.';
        } else if (criticalIds().length) {
            $('scoreHint').textContent = 'Поріг балів досягнуто, але є критично низькі критерії.';
        } else if (missingIds().length) {
            $('scoreHint').textContent = 'Поріг балів досягнуто. Оцініть решту критеріїв.';
        } else {
            $('scoreHint').textContent = 'Поріг досягнуто. Усі критерії оцінено.';
        }

        const critical = criticalIds();
        const box = $('crit');
        box.replaceChildren();
        if (critical.length) {
            box.append(el('span', {class: 'ct'}, 'Нижче порогу:'));
            critical.forEach(order => box.append(el('button', {
                type: 'button',
                class: 'pill',
                title: byId(order).name,
                'aria-label': 'Критично низький критерій ' + order + ': ' + byId(order).name,
                onclick: () => go(order),
            }, '№' + order)));
        } else {
            box.append(el('span', {class: evaluated ? 'none' : 'idle'},
                evaluated ? 'Критично низьких немає' : 'Оберіть дескриптор для першого критерію'));
        }

        const strip = $('strip');
        strip.replaceChildren();
        RUBRIC.forEach(criterion => {
            let cls = 'sq';
            let status = 'не оцінено';
            if (has(criterion.order)) {
                const bad = S.answers[criterion.order] < criterion.threshold;
                cls += bad ? ' bad' : ' ok';
                status = S.answers[criterion.order] + ' ' + pl(S.answers[criterion.order]) + (bad ? ', критично низько' : '');
            } else if (S.skipped[criterion.order]) {
                cls += ' skip';
                status = 'пропущено';
            }
            if (S.active === criterion.order) {
                cls += ' cur';
            }
            strip.append(el('button', {
                type: 'button',
                class: cls,
                title: criterion.name,
                'aria-label': 'Критерій ' + criterion.order + ': ' + criterion.name + ' (' + status + ')',
                'aria-current': S.active === criterion.order ? 'step' : null,
                onclick: () => go(criterion.order),
            }, criterion.order));
        });

        $('btnSummary').disabled = false;
    }

    function renderIntro() {
        const section = el('section', {class: 'turn', id: 'turn-0'});
        section.append(el('div', {class: 'bubble'},
            el('h2', {class: 'intro-title', tabindex: '-1'}, 'Почнімо з вашого курсу'),
            el('p', null, 'Для кожного критерію оберіть дескриптор, який найточніше описує ваш курс зараз. Бали рахуються з урахуванням ваги критерію.'),
            el('p', null, 'Критерії нижче мінімального порогу позначаються окремо. Ви можете пройти перевірку до кінця, залишити нотатки й повернутися до будь-якої відповіді.'),
            el('p', {class: 'qline'}, 'Тип навчального контенту'),
            el('div', {class: 'ans'}, el('div', {class: 'ahead'},
                el('strong', null, TYPE_NAME),
                el('span', {class: 'aw'}, 'Максимум ' + maxTotal() + ' · поріг ' + PASS)
            ))
        ));
        return section;
    }

    function feedback(criterion, box) {
        box.replaceChildren();
        box.className = 'fb';
        if (!has(criterion.order)) {
            return;
        }
        const points = S.answers[criterion.order];
        const weighted = points * criterion.k;
        const maximum = maxOf(criterion);
        box.classList.add(points < criterion.threshold ? 'bad' : 'ok');
        box.append(el('p', null, el('strong', null,
            points < criterion.threshold
                ? 'Нижче мінімального порогу: ' + points + ' ' + pl(points) + ' при порозі ' + criterion.threshold + '.'
                : 'Зараховано: ' + points + ' × ' + criterion.k + ' = ' + weighted + ' з ' + maximum + '.'
        )));
        if (points < criterion.threshold) {
            box.append(el('p', null, 'Зараховано ' + weighted + ' з ' + maximum + '. Продовжуйте перевірку та поверніться до цього критерію пізніше. Поки є оцінка нижче порогу, загальну оцінку курсу не визначають.'));
        } else if (points === criterion.max) {
            box.append(el('p', null, 'Це найвищий рівень за критерієм.'));
        }
    }

    function choose(criterion, points) {
        S.answers[criterion.order] = points;
        delete S.skipped[criterion.order];
        save();

        const section = $('turn-' + criterion.order);
        section.querySelectorAll('.opt').forEach(label => label.classList.toggle('sel', label.querySelector('input').checked));
        feedback(criterion, section.querySelector('.fb'));
        section.querySelector('[data-role=next]').disabled = false;
        section.querySelector('[data-role=skip]')?.remove();
        renderBar();
    }

    function renderActive(criterion) {
        const section = el('section', {class: 'turn active', id: 'turn-' + criterion.order, 'aria-label': 'Критерій ' + criterion.order});
        const meta = el('div', {class: 'meta'},
            el('span', {class: 'chip'}, 'Вага K=' + criterion.k),
            el('span', {class: 'chip'}, 'Мін. поріг: ' + criterion.threshold + ' ' + pl(criterion.threshold))
        );
        (criterion.notes || []).forEach(note => meta.append(el('span', {class: 'chip note'}, note)));

        section.append(el('div', {class: 'bubble'},
            el('h2', {class: 'ctitle', tabindex: '-1'}, el('span', {class: 'num'}, '№' + criterion.order + ' / '), criterion.name),
            criterion.sub ? el('p', {class: 'csub'}, criterion.sub) : null,
            meta,
            el('p', {class: 'ask'}, 'Який дескриптор найточніше описує ваш курс на сьогодні?')
        ));

        const levels = avail(criterion);
        const fieldset = el('fieldset', {class: 'opts'}, el('legend', {class: 'sr'}, 'Дескриптори критерію ' + criterion.order + ': ' + criterion.name));
        levels.forEach(level => {
            const id = 'o-' + criterion.order + '-' + level.p;
            const selected = S.answers[criterion.order] === level.p;
            fieldset.append(el('label', {class: 'opt' + (selected ? ' sel' : ''), for: id},
                el('input', {type: 'radio', name: 'crit-' + criterion.order, id: id, value: level.p, checked: selected, onchange: () => choose(criterion, level.p)}),
                el('div', {class: 'pts'},
                    el('span', {class: 'pn'}, level.p),
                    el('span', {class: 'pu'}, pl(level.p)),
                    el('span', {class: 'pw'}, '×' + criterion.k + ' = ' + level.p * criterion.k)
                ),
                el('div', {class: 'otext'}, level.lines.map(line => el('p', null, line))),
                el('span', {class: 'dot', 'aria-hidden': 'true'})
            ));
        });
        section.append(fieldset);

        if (levels.length < 4) {
            const values = levels.map(level => level.p);
            const list = values.length > 1 ? values.slice(0, -1).join(', ') + ' і ' + values[values.length - 1] : String(values[0]);
            section.append(el('p', {class: 'scalenote'}, 'Для цього критерію в рубрикаторі передбачено лише рівні: ' + list + '.'));
        }

        const feedbackBox = el('div', {class: 'fb', 'aria-live': 'polite'});
        feedback(criterion, feedbackBox);
        section.append(feedbackBox);

        const textarea = el('textarea', {class: 'note', id: 'note-' + criterion.order, placeholder: 'Що варто доопрацювати або перевірити'});
        textarea.value = S.notes[criterion.order] || '';
        textarea.addEventListener('input', () => {
            if (textarea.value) {
                S.notes[criterion.order] = textarea.value;
            } else {
                delete S.notes[criterion.order];
            }
            scheduleSave();
        });
        section.append(el('label', {class: 'notelbl', for: 'note-' + criterion.order}, 'Нотатка для себе · необов’язково'), textarea);

        const next = nextTarget(criterion.order);
        const actions = el('div', {class: 'actions'});
        if (S.reach !== 99) {
            actions.append(el('button', {type: 'button', class: 'btn', onclick: () => go(prevTarget(criterion.order))}, 'Назад'));
        }
        if (!has(criterion.order)) {
            actions.append(el('button', {type: 'button', class: 'btn link', 'data-role': 'skip', onclick: () => {
                S.skipped[criterion.order] = true;
                go(nextTarget(criterion.order));
            }}, 'Пропустити'));
        }
        actions.append(el('span', {class: 'sp'}));
        actions.append(el('button', {type: 'button', class: 'btn primary', 'data-role': 'next', disabled: !has(criterion.order), onclick: () => go(next)},
            S.reach === 99 || next === 99 ? 'До підсумку' : 'Далі →'));
        section.append(actions);

        return section;
    }

    function renderCompact(criterion) {
        const points = S.answers[criterion.order];
        const section = el('section', {class: 'turn done', id: 'turn-' + criterion.order});
        section.append(el('p', {class: 'qline'}, el('span', {class: 'num'}, '№' + criterion.order + ' · '), criterion.name));

        if (has(criterion.order)) {
            const bad = points < criterion.threshold;
            section.append(el('div', {class: 'ans' + (bad ? ' bad' : '')},
                el('div', {class: 'ahead'},
                    el('strong', null, points + ' ' + pl(points)),
                    el('span', {class: 'aw'}, '×' + criterion.k + ' = ' + points * criterion.k),
                    bad ? el('span', {class: 'flag'}, 'Нижче порогу ' + criterion.threshold) : null
                ),
                el('p', {class: 'aex'}, variantLines(criterion, points)[0]),
                S.notes[criterion.order] ? el('p', {class: 'anote'}, 'Нотатка: ' + S.notes[criterion.order]) : null,
                el('button', {type: 'button', class: 'btn link sm', onclick: () => go(criterion.order)}, 'Змінити відповідь')
            ));
        } else {
            section.append(el('div', {class: 'ans empty'},
                el('strong', null, S.skipped[criterion.order] ? 'Пропущено' : 'Ще не оцінено'),
                el('div', null, el('button', {type: 'button', class: 'btn link sm', onclick: () => go(criterion.order)}, 'Оцінити'))
            ));
        }

        return section;
    }

    function buildReport() {
        const lines = [
            'Самоперевірка за рубрикатором DigiUni',
            'Тип: ' + TYPE_NAME,
            'Дата: ' + new Date().toLocaleDateString('uk-UA'),
            'Сума: ' + total() + ' з ' + maxTotal() + ' (поріг публікації: ' + PASS + ')',
            'Критично низькі критерії: ' + (criticalIds().length ? ids(criticalIds()) : 'немає'),
        ];
        if (missingIds().length) {
            lines.push('Без відповіді: ' + ids(missingIds()));
        }
        lines.push('');
        RUBRIC.forEach(criterion => {
            const points = S.answers[criterion.order];
            lines.push(criterion.order + '. ' + criterion.name + ': ' + (has(criterion.order)
                ? points + ' × ' + criterion.k + ' = ' + points * criterion.k + ' з ' + maxOf(criterion)
                    + (points < criterion.threshold ? ' — КРИТИЧНО НИЗЬКО (мін. ' + criterion.threshold + ')' : '')
                : 'без відповіді'));
            if (S.notes[criterion.order]) {
                lines.push('   Нотатка: ' + S.notes[criterion.order]);
            }
        });
        return lines.join('\n');
    }

    function copyReport(button, area) {
        const text = buildReport();
        function done(ok) {
            button.textContent = ok ? 'Звіт скопійовано' : 'Скопіюйте текст нижче';
            if (!ok) {
                area.value = text;
                area.hidden = false;
                area.focus();
                area.select();
            }
            setTimeout(() => {
                button.textContent = 'Скопіювати звіт';
            }, 2600);
        }
        function fallback() {
            let ok = false;
            try {
                const temporary = el('textarea', {style: 'position:fixed;opacity:0'});
                temporary.value = text;
                document.body.append(temporary);
                temporary.select();
                ok = document.execCommand('copy');
                temporary.remove();
            } catch (e) {
                ok = false;
            }
            done(ok);
        }
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(() => done(true), fallback);
        } else {
            fallback();
        }
    }

    function downloadReport() {
        const url = URL.createObjectURL(new Blob([buildReport()], {type: 'text/plain;charset=utf-8'}));
        const link = el('a', {href: url, download: 'digiuni-selfcheck.txt'});
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function renderSummary() {
        const score = total();
        const max = maxTotal();
        const critical = criticalIds();
        const missing = missingIds();
        let state;
        let title;
        const reasons = [];

        if (missing.length) {
            state = 'warn';
            title = 'Оцінено не всі критерії';
            reasons.push('Без відповіді: ' + ids(missing) + '. Сума поки неповна.');
        }
        if (critical.length) {
            reasons.push('Критично низькі критерії: ' + critical.map(id => '№' + id + ' «' + byId(id).name + '»').join('; ') + '.');
        }
        if (score < PASS && !missing.length) {
            reasons.push('Сума ' + score + ' менша за поріг ' + PASS + ': бракує ' + (PASS - score) + ' ' + pl(PASS - score) + '.');
        }
        if (!missing.length) {
            state = critical.length || score < PASS ? 'bad' : 'ok';
            title = state === 'ok' ? 'Вимоги для публікації виконано' : 'Поки нижче вимог для публікації';
        }
        if (state === 'ok') {
            reasons.push('Сума ' + score + ' не менша за поріг ' + PASS + ', критично низьких критеріїв немає.');
        }

        const section = el('section', {class: 'turn active', id: 'turn-99', 'aria-label': 'Підсумок'});
        const card = el('div', {class: 'sum-card'});
        card.append(
            el('h2', {tabindex: '-1'}, 'Підсумок самоперевірки: ' + TYPE_NAME.toLowerCase()),
            el('div', {class: 'big'}, score, ' ', el('small', null, 'з ' + max + ' · ' + Math.round(score / max * 100) + '%')),
            el('div', {class: 'verdict ' + state}, el('h3', null, title), el('ul', null, reasons.map(reason => el('li', null, reason))))
        );

        const tbody = el('tbody');
        RUBRIC.forEach(criterion => {
            const points = S.answers[criterion.order];
            const answered = has(criterion.order);
            const bad = answered && points < criterion.threshold;
            tbody.append(el('tr', {class: bad ? 'crit-row' : ''},
                el('td', null, criterion.order),
                el('td', null, criterion.name, S.notes[criterion.order] ? el('div', {class: 'tn'}, 'Нотатка: ' + S.notes[criterion.order]) : null),
                el('td', null, answered ? points + ' ' + pl(points) + (bad ? ' (нижче ' + criterion.threshold + ')' : '') : (S.skipped[criterion.order] ? 'пропущено' : '—')),
                el('td', null, 'K=' + criterion.k),
                el('td', null, answered ? points * criterion.k + ' з ' + maxOf(criterion) : '— з ' + maxOf(criterion)),
                el('td', null, el('button', {type: 'button', class: 'btn link sm', onclick: () => go(criterion.order)}, answered ? 'Змінити' : 'Оцінити'))
            ));
        });

        card.append(el('div', {class: 'tablewrap', tabindex: '0', 'aria-label': 'Таблиця результатів, прокручується горизонтально'},
            el('table', null,
                el('thead', null, el('tr', null, ['№', 'Критерій', 'Рівень', 'Вага', 'Бали', ''].map(text => el('th', {scope: 'col'}, text)))),
                tbody
            )
        ));

        const report = el('textarea', {class: 'report', readonly: true, hidden: true, 'aria-label': 'Звіт для копіювання'});
        const copy = el('button', {type: 'button', class: 'btn primary'}, 'Скопіювати звіт');
        copy.addEventListener('click', () => copyReport(copy, report));
        const resetBox = el('div', null, el('button', {type: 'button', class: 'btn', onclick: openReset}, 'Пройти заново'));
        card.append(
            el('div', {class: 'actions'},
                copy,
                el('button', {type: 'button', class: 'btn', onclick: downloadReport}, 'Завантажити .txt'),
                resetBox
            ),
            report,
            el('p', {class: 'fine'}, 'Це самоперевірка курсу за рубрикатором DigiUni. Результат зберігається для подальшого опрацювання.')
        );
        section.append(card);
        return section;
    }

    function render(scroll) {
        renderBar();
        const thread = $('thread');
        thread.replaceChildren(renderIntro());
        RUBRIC.forEach(criterion => {
            if (criterion.order <= S.reach) {
                thread.append(criterion.order === S.active ? renderActive(criterion) : renderCompact(criterion));
            }
        });
        if (S.reach === 99) {
            thread.append(renderSummary());
        }
        if (scroll) {
            const section = $('turn-' + S.active);
            const heading = section?.querySelector('h2');
            requestAnimationFrame(() => {
                if (heading) {
                    heading.focus({preventScroll: true});
                }
                section?.scrollIntoView({
                    behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'start',
                });
            });
        }
    }

    function go(order) {
        S.active = order;
        S.reach = order === 99 ? 99 : Math.max(S.reach, order);
        render(true);
    }

    let resetOpener = null;

    function openReset(event) {
        resetOpener = event.currentTarget;
        $('resetDialog').showModal();
        $('resetCancel').focus();
    }

    function closeReset() {
        $('resetDialog').close();
    }

    $('resetClose').addEventListener('click', closeReset);
    $('resetCancel').addEventListener('click', closeReset);
    $('resetDialog').addEventListener('close', () => {
        if (resetOpener?.isConnected) {
            resetOpener.focus();
        }
        resetOpener = null;
    });
    $('resetDialog').addEventListener('click', event => {
        if (event.target !== $('resetDialog')) {
            return;
        }
        const rect = event.target.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
            closeReset();
        }
    });
    $('resetConfirm').addEventListener('click', () => {
        $('resetDialog').close();
        resetOpener = null;
        S = fresh();
        S.active = firstPending();
        S.reach = S.active === 99 ? 99 : Math.max(S.reach, S.active);
        save();
        render(true);
    });
    $('btnSummary').addEventListener('click', () => go(99));

    S.reach = Math.max(S.reach, S.active);
    render(false);
})();
