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
 * Russian strings.
 *
 * @package    local_digiuni_rubricator
 * @copyright  2026 DigiUni
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action'] = 'Действие';
$string['answer'] = 'Ответ';
$string['belowthreshold'] = 'Ниже порога {$a}';
$string['criterion'] = 'Критерий';
$string['date'] = 'Дата';
$string['number'] = '№';
$string['points'] = 'Баллы';
$string['assignexperts'] = 'Назначить экспертов';
$string['assignexperts_help'] = 'Выберите до двух пользователей с ролью teacher (Non-editing teacher). Они будут записаны на курс как teacher.';
$string['assignexpertsheading'] = 'Назначение экспертов';
$string['assignauthor'] = 'Назначить автора';
$string['author'] = 'Автор';
$string['authorassigned'] = 'Автор назначен, курс ожидает заполнения метаданных.';
$string['authorcannotchange'] = 'На этом этапе автора изменить нельзя.';
$string['authoreditingroles'] = 'У автора уже есть права редактирования. Сначала снимите роли редактирования.';
$string['authorheading'] = 'Автор курса';
$string['authorinheritediting'] = 'Автор имеет унаследованные права редактирования (категория/система). Выберите другого автора или снимите унаследованные права.';
$string['average'] = 'Средняя оценка';
$string['checkdescription'] = 'Проверить описание';
$string['comment'] = 'Комментарий';
$string['complete'] = 'завершена';
$string['course'] = 'Курс';
$string['coursecard'] = 'Карточка курса';
$string['coursesempty'] = 'Курсы не найдены.';
$string['critical'] = 'Критических критериев: {$a}';
$string['currentexperts'] = 'Текущие эксперты';
$string['evaluator'] = 'Оценщик';
$string['expertiserejected'] = 'Запрос на экспертизу отклонён.';
$string['expertsubmitted'] = 'Курс отправлен на экспертизу.';
$string['expertassigned'] = 'Эксперты обновлены.';
$string['expertauthor'] = 'Автор курса не может быть экспертом.';
$string['expertnotteacher'] = 'Выбранный пользователь не имеет роли teacher (Non-editing teacher).';
$string['experts'] = 'Эксперты';
$string['expertslocked'] = 'Список экспертов заблокирован после завершения оценки.';
$string['expertprogress'] = 'Прогресс экспертов';
$string['fillmetadata'] = 'Заполнить метаданные';
$string['finalresult'] = 'Результат';
$string['heading'] = 'Самопроверка курса по рубрикатору';
$string['invalidexpert'] = 'Некорректный пользователь-эксперт.';
$string['invalidpayload'] = 'Некорректные данные оценивания.';
$string['invalidrole'] = 'Роль не найдена: {$a}.';
$string['invalidsitecourse'] = 'Главную страницу нельзя использовать в workflow.';
$string['invalidstatus'] = 'Это действие недоступно в текущем статусе.';
$string['invaliduser'] = 'Некорректный пользователь.';
$string['manualenrolmissing'] = 'Ручная запись на курс недоступна.';
$string['manageheading'] = 'Управление курсами';
$string['manageintro'] = 'Курсы, авторы, статусы метаданных и экспертиза.';
$string['managecourses'] = 'Управление курсами';
$string['maxscore'] = 'Максимум';
$string['metadataapprovedmsg'] = 'Метаданные одобрены. Автору открыт доступ к редактированию курса.';
$string['metadataheading'] = 'Метаданные курса';
$string['metadata_locked'] = 'Редактирование метаданных недоступно в текущем статусе.';
$string['metadataonreview'] = 'Описание на проверке';
$string['metadatareason'] = 'Причина отказа: {$a}';
$string['metadatarejectedmsg'] = 'Метаданные отклонены.';
$string['metadatasaved'] = 'Метаданные сохранены.';
$string['metadatasubmitted'] = 'Описание отправлено на проверку.';
$string['missingcriteria'] = 'Файл критериев для типа курса {$a} отсутствует или некорректен.';
$string['mode_expert'] = 'Экспертная оценка';
$string['mode_expert_note'] = 'Эта оценка учитывается в итоговом рейтинге курса.';
$string['mode_self'] = 'Самооценка автора';
$string['myassignments'] = 'Мои назначения';
$string['noassignments'] = 'У вас нет назначений экспертом.';
$string['noexperts'] = '—';
$string['notevaluator'] = 'Вам не разрешено оценивать этот курс.';
$string['notauthor'] = 'Это действие может выполнить только автор курса.';
$string['notcoursecreator'] = 'Выбранный пользователь не имеет роли coursecreator.';
$string['notstarted'] = 'не начата';
$string['noworkflow'] = 'Курс не находится в workflow.';
$string['of'] = 'из';
$string['opencard'] = 'Открыть карточку';
$string['outcome_open'] = 'Открыт';
$string['outcome_rejected'] = 'Отклонён';
$string['partial'] = 'частично';
$string['passscore'] = 'Порог';
$string['payloadtoolarge'] = 'Данные оценивания слишком большие.';
$string['pluginname'] = 'Рубрикатор DigiUni';
$string['privacy:metadata'] = 'Плагин рубрикатора DigiUni хранит снимки оценивания курсов, workflow курсов, назначения экспертов и сгенерированные аккаунты экспертов.';
$string['privacy:metadata:local_digiuni_rubr_course'] = 'Записи workflow курса: автор, проверяющий, статус и причина отказа.';
$string['privacy:metadata:local_digiuni_rubr_course:authorid'] = 'Автор курса.';
$string['privacy:metadata:local_digiuni_rubr_course:rejectionreason'] = 'Причина отказа, которая может упоминать автора или проверяющего.';
$string['privacy:metadata:local_digiuni_rubr_course:reviewedby'] = 'Менеджер, проверявший метаданные.';
$string['privacy:metadata:local_digiuni_rubr_expert'] = 'Эксперты, назначенные на курсы.';
$string['privacy:metadata:local_digiuni_rubr_expert:courseid'] = 'Курс, на который назначен эксперт.';
$string['privacy:metadata:local_digiuni_rubr_expert:timemodified'] = 'Время последнего изменения назначения.';
$string['privacy:metadata:local_digiuni_rubr_expert:userid'] = 'Назначенный эксперт.';
$string['privacy:metadata:local_digiuni_rubricator'] = 'Снимки оценивания курсов по рубрикатору.';
$string['privacy:metadata:local_digiuni_rubricator:courseid'] = 'Оцениваемый курс.';
$string['privacy:metadata:local_digiuni_rubricator:mode'] = 'Является ли снимок экспертной оценкой или самооценкой автора.';
$string['privacy:metadata:local_digiuni_rubricator:score'] = 'Полный JSON-снимок критериев и ответов.';
$string['privacy:metadata:local_digiuni_rubricator:timemodified'] = 'Время последнего изменения снимка.';
$string['privacy:metadata:local_digiuni_rubricator:userid'] = 'Пользователь, отправивший оценивание.';
$string['privacy:path'] = 'Самопроверка курса по рубрикатору';
$string['privacy:path:experts'] = 'Назначения экспертов';
$string['privacy:path:workflow'] = 'Workflow курса';
$string['ratings'] = 'Оценки';
$string['reject'] = 'Отклонить';
$string['rejectexpertise'] = 'Отклонить экспертизу';
$string['rejectreason'] = 'Причина отказа';
$string['removeediting'] = 'Снять права редактирования курса у автора';
$string['role'] = 'Роль';
$string['saveexperts'] = 'Сохранить экспертов';
$string['savemetadata'] = 'Сохранить';
$string['score'] = 'Балл';
$string['selectauthor'] = 'Автор';
$string['selectauthor_help'] = 'Пользователи с ролью coursecreator.';
$string['selectexperts'] = 'Эксперты (до 2)';
$string['selfassessment'] = 'Самооценка';
$string['selfassessmentnote'] = 'Самооценка не влияет на официальные оценки и не учитывается.';
$string['selfnotcounted'] = 'Самооценка (не учитывается)';
$string['snapshotheading'] = 'Оценка курса';
$string['snapshotmissing'] = 'Снимок оценки не найден.';
$string['status'] = 'Статус';
$string['status_in_progress'] = 'Наполняется автором';
$string['status_in_review'] = 'На экспертизе';
$string['status_metadata_review'] = 'Метаданные на проверке';
$string['status_none'] = '—';
$string['status_pending_metadata'] = 'Ожидает метаданных';
$string['status_ready_for_experts'] = 'Готов к назначению';
$string['status_reviewed'] = 'Оценено';
$string['status_revision'] = 'На доработке';
$string['submit_metadata'] = 'Отправить описание на проверку';
$string['submitexpertise'] = 'На экспертизу';
$string['toomanyexperts'] = 'Можно назначить не более 2 экспертов.';
$string['viewsnapshot'] = 'Открыть оценку';
$string['approve'] = 'Одобрить';
$string['coursepage'] = 'Страница курса';
$string['rejectedstage_metadata'] = 'Метаданные';
$string['rejectedstage_expertise'] = 'Экспертиза';
$string['continue'] = 'Продолжить';
$string['evaluate'] = 'Оценить';
$string['invalidaction'] = 'Некорректное действие.';
$string['progress'] = 'Прогресс';

$string['critical_label'] = 'Критических критериев:';
$string['fillmetadatahint'] = 'Заполните метаданные и отправьте описание на проверку.';
$string['notallowed'] = 'Вам не разрешено выполнять это действие.';
$string['account'] = 'Аккаунт';
$string['accountblocked'] = 'Этот аккаунт эксперта заблокирован; пересоздайте аккаунт, чтобы продолжить.';
$string['credentials_copy'] = 'Скопируйте эти данные сейчас. Повторно они не будут показаны.';
$string['credentials_gone'] = 'Данные уже были показаны и не могут быть выведены снова. Если они утеряны, сбросьте пароль или пересоздайте аккаунт.';
$string['credentials_login'] = 'Логин';
$string['credentials_once'] = 'Данные аккаунтов';
$string['credentials_password'] = 'Пароль';
$string['expert'] = 'Эксперт';
$string['expertaccount_active'] = 'Активен';
$string['expertaccount_blocked'] = 'Заблокирован';
$string['expertaccount_created'] = 'Создан';
$string['expertaccount_expires'] = 'Истекает';
$string['expertaccount_lastaccess'] = 'Последний вход';
$string['expertaccount_never'] = 'Никогда';
$string['expertaccountlifetime'] = 'Срок жизни аккаунта эксперта (дни)';
$string['expertaccountlifetime_desc'] = 'Количество дней от создания аккаунта до блокировки сгенерированных аккаунтов экспертов. По умолчанию: 30.';
$string['expertaccounts_help'] = 'Для этого курса генерируются два анонимных аккаунта экспертов. Они записываются как non-editing teacher, а логин и пароль показываются только один раз. Аккаунты блокируются через {$a} дней после создания.';
$string['expertaccountsheading'] = 'Аккаунты экспертов';
$string['expertaccountslocked'] = 'Курс финализирован; аккаунты экспертов доступны только для просмотра.';
$string['generateexperts'] = 'Сгенерировать экспертов';
$string['generateexperts_confirm'] = 'Сгенерировать два анонимных аккаунта экспертов? Логин и пароль будут показаны только один раз.';
$string['legacyexpertswarning'] = 'Обнаружены старые эксперты, назначенные вручную. Их нужно удалить обновлением, прежде чем генерировать анонимные аккаунты.';
$string['manualauthdisabled'] = 'Для генерации аккаунтов экспертов должен быть включён ручной вход (auth/manual).';
$string['passwordgenerationfailed'] = 'Не удалось сгенерировать пароль, удовлетворяющий политике паролей сайта: {$a}';
$string['privacy:metadata:local_digiuni_rubr_account'] = 'Сгенерированные анонимные аккаунты экспертов и их срок жизни.';
$string['privacy:metadata:local_digiuni_rubr_account:courseid'] = 'Курс, к которому относится сгенерированный аккаунт эксперта.';
$string['privacy:metadata:local_digiuni_rubr_account:slot'] = 'Слот эксперта (1 или 2).';
$string['privacy:metadata:local_digiuni_rubr_account:timecreated'] = 'Время создания аккаунта.';
$string['privacy:metadata:local_digiuni_rubr_account:timemodified'] = 'Время изменения записи аккаунта.';
$string['privacy:metadata:local_digiuni_rubr_account:timesuspended'] = 'Время блокировки аккаунта.';
$string['privacy:metadata:local_digiuni_rubr_account:userid'] = 'Сгенерированный пользователь-эксперт.';
$string['privacy:path:expertaccounts'] = 'Анонимные аккаунты экспертов';
$string['recreateexpert'] = 'Пересоздать эксперта';
$string['recreateexpert_confirm'] = 'Пересоздать аккаунт эксперта? Оценка эксперта будет удалена.';
$string['resetpassword'] = 'Сбросить пароль';
$string['resetpassword_confirm'] = 'Сгенерировать новый пароль? Он будет показан только один раз.';
$string['task_suspend_expert_accounts'] = 'Блокировать просроченные аккаунты экспертов';
$string['unknownaccount'] = 'Аккаунт эксперта не найден.';
$string['usernamegenerationfailed'] = 'Не удалось сгенерировать уникальный логин эксперта.';
$string['manageexperts'] = 'Управление экспертами';
