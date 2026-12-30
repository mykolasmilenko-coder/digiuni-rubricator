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
 * Ukrainian strings.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action'] = 'Дія';
$string['answer'] = 'Відповідь';
$string['belowthreshold'] = 'Нижче порогу {$a}';
$string['criterion'] = 'Критерій';
$string['date'] = 'Дата';
$string['number'] = '№';
$string['points'] = 'Бали';
$string['assignexperts'] = 'Призначити експертів';
$string['assignexperts_help'] = 'Виберіть до двох користувачів із роллю teacher (Non-editing teacher). Їх буде зараховано на курс як teacher.';
$string['assignexpertsheading'] = 'Призначення експертів';
$string['assignauthor'] = 'Призначити автора';
$string['author'] = 'Автор';
$string['authorassigned'] = 'Автора призначено, курс очікує метаданих.';
$string['authorcannotchange'] = 'На цьому етапі автора змінити неможливо.';
$string['authoreditingroles'] = 'Автор уже має права редагування. Спочатку зніміть ролі редагування.';
$string['authorheading'] = 'Автор курсу';
$string['authorinheritediting'] = 'Автор має успадковані права редагування (категорія/система). Виберіть іншого автора або зніміть успадковані права.';
$string['average'] = 'Середній бал';
$string['checkdescription'] = 'Перевірити опис';
$string['comment'] = 'Коментар';
$string['complete'] = 'завершено';
$string['course'] = 'Курс';
$string['coursecard'] = 'Картка курсу';
$string['coursesempty'] = 'Курси не знайдено.';
$string['critical'] = 'Критичних критеріїв: {$a}';
$string['currentexperts'] = 'Поточні експерти';
$string['evaluator'] = 'Оцінювач';
$string['expertiserejected'] = 'Запит на експертизу відхилено.';
$string['expertsubmitted'] = 'Курс надіслано на експертизу.';
$string['expertassigned'] = 'Експертів оновлено.';
$string['expertauthor'] = 'Автор курсу не може бути експертом.';
$string['expertnotteacher'] = 'Вибраний користувач не має ролі teacher (Non-editing teacher).';
$string['experts'] = 'Експерти';
$string['expertslocked'] = 'Список експертів заблоковано після завершення оцінювання.';
$string['expertprogress'] = 'Прогрес експертів';
$string['fillmetadata'] = 'Заповнити метадані';
$string['finalresult'] = 'Результат';
$string['heading'] = 'Самоперевірка курсу за рубрикатором';
$string['invalidexpert'] = 'Некоректний користувач-експерт.';
$string['invalidpayload'] = 'Некоректні дані оцінювання.';
$string['invalidrole'] = 'Роль не знайдено: {$a}.';
$string['invalidsitecourse'] = 'Головну сторінку не можна використовувати у workflow.';
$string['invalidstatus'] = 'Ця дія недоступна в поточному статусі.';
$string['invaliduser'] = 'Некоректний користувач.';
$string['manualenrolmissing'] = 'Ручний запис на курс недоступний.';
$string['manageheading'] = 'Управління курсами';
$string['manageintro'] = 'Курси, автори, статуси метаданих та експертиза.';
$string['managecourses'] = 'Управління курсами';
$string['maxscore'] = 'Максимум';
$string['metadataapprovedmsg'] = 'Метадані схвалено. Автор отримав доступ до редагування курсу.';
$string['metadataheading'] = 'Метадані курсу';
$string['metadata_locked'] = 'Редагування метаданих недоступне в поточному статусі.';
$string['metadataonreview'] = 'Опис на перевірці';
$string['metadatareason'] = 'Причина відхилення: {$a}';
$string['metadatarejectedmsg'] = 'Метадані відхилено.';
$string['metadatasaved'] = 'Метадані збережено.';
$string['metadatasubmitted'] = 'Опис надіслано на перевірку.';
$string['missingcriteria'] = 'Файл критеріїв для типу курсу {$a} відсутній або некоректний.';
$string['mode_expert'] = 'Експертна оцінка';
$string['mode_expert_note'] = 'Ця оцінка враховується в підсумковому рейтингу курсу.';
$string['mode_self'] = 'Самооцінка автора';
$string['myassignments'] = 'Мої призначення';
$string['noassignments'] = 'У вас немає призначень як експерта.';
$string['noexperts'] = '—';
$string['notevaluator'] = 'Вам не дозволено оцінювати цей курс.';
$string['notauthor'] = 'Цю дію може виконати лише автор курсу.';
$string['notcoursecreator'] = 'Вибраний користувач не має ролі coursecreator.';
$string['notstarted'] = 'не розпочато';
$string['noworkflow'] = 'Курс не перебуває у workflow.';
$string['of'] = 'з';
$string['opencard'] = 'Відкрити картку';
$string['outcome_open'] = 'Відкрито';
$string['outcome_rejected'] = 'Відхилено';
$string['partial'] = 'частково';
$string['passscore'] = 'Поріг';
$string['payloadtoolarge'] = 'Дані оцінювання завеликі.';
$string['pluginname'] = 'Рубрикатор DigiUni';
$string['privacy:metadata'] = 'Плагін рубрикатора DigiUni зберігає знімки оцінювання курсів, workflow курсів, призначення експертів і згенеровані облікові записи експертів.';
$string['privacy:metadata:local_digiuni_rubr_course'] = 'Записи workflow курсу: автор, перевіряльник, статус і причина відхилення.';
$string['privacy:metadata:local_digiuni_rubr_course:authorid'] = 'Автор курсу.';
$string['privacy:metadata:local_digiuni_rubr_course:rejectionreason'] = 'Причина відхилення, яка може згадувати автора або перевіряльника.';
$string['privacy:metadata:local_digiuni_rubr_course:reviewedby'] = 'Менеджер, який перевіряв метадані.';
$string['privacy:metadata:local_digiuni_rubr_expert'] = 'Експерти, призначені на курси.';
$string['privacy:metadata:local_digiuni_rubr_expert:courseid'] = 'Курс, на який призначено експерта.';
$string['privacy:metadata:local_digiuni_rubr_expert:timemodified'] = 'Час останньої зміни призначення.';
$string['privacy:metadata:local_digiuni_rubr_expert:userid'] = 'Призначений експерт.';
$string['privacy:metadata:local_digiuni_rubricator'] = 'Знімки оцінювання курсів за рубрикатором.';
$string['privacy:metadata:local_digiuni_rubricator:courseid'] = 'Курс, який оцінюється.';
$string['privacy:metadata:local_digiuni_rubricator:mode'] = 'Чи є знімок експертною оцінкою або самооцінкою автора.';
$string['privacy:metadata:local_digiuni_rubricator:score'] = 'Повний JSON-знімок критеріїв і відповідей.';
$string['privacy:metadata:local_digiuni_rubricator:timemodified'] = 'Час останньої зміни знімка.';
$string['privacy:metadata:local_digiuni_rubricator:userid'] = 'Користувач, який надіслав оцінювання.';
$string['privacy:path'] = 'Самоперевірка курсу за рубрикатором';
$string['privacy:path:experts'] = 'Призначення експертів';
$string['privacy:path:workflow'] = 'Workflow курсу';
$string['ratings'] = 'Оцінки';
$string['reject'] = 'Відхилити';
$string['rejectexpertise'] = 'Відхилити експертизу';
$string['rejectreason'] = 'Причина відхилення';
$string['removeediting'] = 'Зняти права редагування курсу з автора';
$string['role'] = 'Роль';
$string['saveexperts'] = 'Зберегти експертів';
$string['savemetadata'] = 'Зберегти';
$string['score'] = 'Бал';
$string['selectauthor'] = 'Автор';
$string['selectauthor_help'] = 'Користувачі з роллю coursecreator.';
$string['selectexperts'] = 'Експерти (до 2)';
$string['selfassessment'] = 'Самооцінка';
$string['selfassessmentnote'] = 'Самооцінка не впливає на офіційні оцінки та не враховується.';
$string['selfnotcounted'] = 'Самооцінка (не враховується)';
$string['snapshotheading'] = 'Оцінка курсу';
$string['snapshotmissing'] = 'Знімок оцінки не знайдено.';
$string['status'] = 'Статус';
$string['status_in_progress'] = 'Наповнюється автором';
$string['status_in_review'] = 'На експертизі';
$string['status_metadata_review'] = 'Метадані на перевірці';
$string['status_none'] = '—';
$string['status_pending_metadata'] = 'Очікує метаданих';
$string['status_ready_for_experts'] = 'Готово до призначення';
$string['status_reviewed'] = 'Оцінено';
$string['status_revision'] = 'На доопрацюванні';
$string['submit_metadata'] = 'Надіслати опис на перевірку';
$string['submitexpertise'] = 'Надіслати на експертизу';
$string['toomanyexperts'] = 'Можна призначити не більше 2 експертів.';
$string['viewsnapshot'] = 'Відкрити оцінку';
$string['approve'] = 'Схвалити';
$string['coursepage'] = 'Сторінка курсу';
$string['rejectedstage_metadata'] = 'Метадані';
$string['rejectedstage_expertise'] = 'Експертиза';
$string['continue'] = 'Продовжити';
$string['evaluate'] = 'Оцінити';
$string['invalidaction'] = 'Некоректна дія.';
$string['progress'] = 'Прогрес';

$string['critical_label'] = 'Критичних критеріїв:';
$string['fillmetadatahint'] = 'Заповніть метадані та надішліть опис на перевірку.';
$string['notallowed'] = 'Вам не дозволено виконувати цю дію.';
$string['account'] = 'Обліковий запис';
$string['accountblocked'] = 'Цей обліковий запис експерта заблоковано; перестворіть його, щоб продовжити.';
$string['credentials_copy'] = 'Скопіюйте ці дані зараз. Повторно вони не будуть показані.';
$string['credentials_gone'] = 'Дані вже були показані й не можуть бути виведені знову. Якщо вони втрачені, скиньте пароль або перестворіть обліковий запис.';
$string['credentials_login'] = 'Логін';
$string['credentials_once'] = 'Дані облікових записів';
$string['credentials_password'] = 'Пароль';
$string['expert'] = 'Експерт';
$string['expertaccount_active'] = 'Активний';
$string['expertaccount_blocked'] = 'Заблокований';
$string['expertaccount_created'] = 'Створено';
$string['expertaccount_expires'] = 'Спливає';
$string['expertaccount_lastaccess'] = 'Останній вхід';
$string['expertaccount_never'] = 'Ніколи';
$string['expertaccountlifetime'] = 'Термін життя облікового запису експерта (дні)';
$string['expertaccountlifetime_desc'] = 'Кількість днів від створення облікового запису до блокування згенерованих облікових записів експертів. За замовчуванням: 30.';
$string['expertaccounts_help'] = 'Для цього курсу генеруються два анонімні облікові записи експертів. Вони зараховуються як non-editing teacher, а логін і пароль показуються лише один раз. Облікові записи блокуються через {$a} днів після створення.';
$string['expertaccountsheading'] = 'Облікові записи експертів';
$string['expertaccountslocked'] = 'Курс фіналізовано; облікові записи експертів доступні лише для перегляду.';
$string['generateexperts'] = 'Згенерувати експертів';
$string['generateexperts_confirm'] = 'Згенерувати два анонімні облікові записи експертів? Логін і пароль будуть показані лише один раз.';
$string['legacyexpertswarning'] = 'Знайдено старих експертів, призначених вручну. Їх потрібно видалити оновленням, перш ніж генерувати анонімні облікові записи.';
$string['manualauthdisabled'] = 'Для генерації облікових записів експертів має бути увімкнений ручний вхід (auth/manual).';
$string['passwordgenerationfailed'] = 'Не вдалося згенерувати пароль, що відповідає політиці паролів сайту: {$a}';
$string['privacy:metadata:local_digiuni_rubr_account'] = 'Згенеровані анонімні облікові записи експертів та їх термін життя.';
$string['privacy:metadata:local_digiuni_rubr_account:courseid'] = 'Курс, до якого належить згенерований обліковий запис експерта.';
$string['privacy:metadata:local_digiuni_rubr_account:slot'] = 'Слот експерта (1 або 2).';
$string['privacy:metadata:local_digiuni_rubr_account:timecreated'] = 'Час створення облікового запису.';
$string['privacy:metadata:local_digiuni_rubr_account:timemodified'] = 'Час зміни запису облікового запису.';
$string['privacy:metadata:local_digiuni_rubr_account:timesuspended'] = 'Час блокування облікового запису.';
$string['privacy:metadata:local_digiuni_rubr_account:userid'] = 'Згенерований користувач-експерт.';
$string['privacy:path:expertaccounts'] = 'Анонімні облікові записи експертів';
$string['recreateexpert'] = 'Перестворити експерта';
$string['recreateexpert_confirm'] = 'Перестворити обліковий запис експерта? Оцінку експерта буде видалено.';
$string['resetpassword'] = 'Скинути пароль';
$string['resetpassword_confirm'] = 'Згенерувати новий пароль? Він буде показаний лише один раз.';
$string['task_suspend_expert_accounts'] = 'Блокувати прострочені облікові записи експертів';
$string['unknownaccount'] = 'Обліковий запис експерта не знайдено.';
$string['usernamegenerationfailed'] = 'Не вдалося згенерувати унікальний логін експерта.';
$string['manageexperts'] = 'Керування експертами';
