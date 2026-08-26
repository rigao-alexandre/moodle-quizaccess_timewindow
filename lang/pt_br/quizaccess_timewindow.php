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
 * Strings (pt_br) for the quizaccess_timewindow plugin.
 *
 * @package quizaccess
 * @subpackage timewindow
 * @copyright 2026 Alexandre Paes Rigão <rigao.com.br>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Janela de horário';

$string['timewindowenabled'] = 'Restringir novas tentativas a uma janela diária de horário';
$string['timewindowenabled_help'] = 'Quando habilitado, os alunos só podem iniciar uma nova tentativa dentro da janela de horário configurada, nos dias da semana selecionados. Isso se soma às datas de abertura/encerramento do próprio questionário e se repete todos os dias em que o questionário estiver disponível. Não afeta uma tentativa que já esteja em andamento.';

$string['timewindowstarttime'] = 'Horário de início da janela';
$string['timewindowstarttime_help'] = 'O horário do dia (no fuso horário de cada aluno) em que a janela abre.';

$string['timewindowendtime'] = 'Horário de término da janela';
$string['timewindowendtime_help'] = 'O horário do dia (no fuso horário de cada aluno) em que a janela fecha. Deve ser posterior ao horário de início - uma janela que cruza a meia-noite ainda não é suportada.';

$string['timewindowdays'] = 'Dias da semana';
$string['timewindowdays_help'] = 'Os dias da semana em que esta janela se aplica. Todos os dias vêm marcados por padrão.';

$string['timewindowendtimebeforestart'] = 'O horário de término deve ser posterior ao horário de início. Uma janela que cruza a meia-noite ainda não é suportada.';

$string['everyday'] = 'todos os dias';

$string['privacy:metadata'] = 'O plugin Janela de horário armazena apenas configurações em nível de questionário (se a regra está habilitada, o horário de início/término configurado e os dias da semana permitidos) - não armazena nenhum dado pessoal.';

$string['windowdescription'] = 'Disponível das {$a->starttime} às {$a->endtime}, {$a->days}.';
$string['notinwindow'] = 'Novas tentativas só são permitidas das {$a->starttime} às {$a->endtime}, {$a->days}.';
$string['notinwindowwithnext'] = 'Novas tentativas só são permitidas das {$a->starttime} às {$a->endtime}, {$a->days}. A janela abre novamente em {$a->next}.';
