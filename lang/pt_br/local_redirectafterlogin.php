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
 * Brazilian Portuguese strings of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @category    string
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addmappings'] = 'Adicionar uma regra de coorte';
$string['allcohortsassigned'] = 'Todas as coortes já têm uma regra.';
$string['applytoall'] = 'Aplicar a todos';
$string['applytoall_label'] = 'Mesma seção para todos os cursos';
$string['applytoall_label_help'] = 'Salva as configurações e envia os visitantes de cada curso vinculado que você pode alterar para a seção escolhida aqui.

* Um curso sem seção com esse número mantém a própria escolha.

**Exemplo:** escolha "Seção 1" e clique em "Aplicar a todos" para abrir a primeira seção de cada curso vinculado.';
$string['cachedef_cohortrules'] = 'Destino após o login e página inicial que valem para cada usuário';
$string['cannotmapcourse'] = 'Só quem pode editar este curso pode mudar onde ele abre.';
$string['cannotswitch'] = 'Só quem pode editar todos os cursos vinculados mapeados aqui pode ligar ou desligar esta opção.';
$string['changedmeanwhile'] = 'Não foi salvo, porque outra pessoa alterou estes itens enquanto esta página estava aberta: {$a}. Suas outras alterações foram salvas. Confira os valores mostrados agora e altere de novo, se ainda precisar.';
$string['cohortredirectmappings'] = 'Regras por coorte';
$string['coursesectionrules'] = 'Seções dos cursos vinculados';
$string['deleterule_confirm'] = 'Excluir a regra da coorte "{$a}"? Os membros passam a seguir a configuração do site a partir do próximo login.';
$string['duplicatecohort'] = 'Esta coorte já foi escolhida em outra regra nova.';
$string['enableplugin'] = 'Ativar redirecionamentos';
$string['enableplugin_desc'] = 'Liga ou desliga todos os redirecionamentos do plugin: o destino após o login, as páginas iniciais das coortes e as seções dos cursos vinculados. Desligado, as configurações e as regras são mantidas e nada é redirecionado.';
$string['enablesectionredirect'] = 'Abrir os cursos vinculados numa seção';
$string['enablesectionredirect_help'] = 'Envia quem abre um curso vinculado por uma atividade subcurso deste curso para a seção escolhida para aquele curso abaixo, em vez da página do curso.

* Quem pode editar o curso vinculado, e administradores e gestores dispensados pelas configurações do site, continuam vendo a página do curso.
* Um link para uma seção específica do curso vinculado é seguido como está.
* A seção escolhida continua a mesma quando o curso vinculado é reordenado. Se ela for excluída, os visitantes veem a página do curso até você escolher outra.

**Exemplo:** um curso de trilha vincula três cursos; ative esta opção e escolha "Seção 1" para cada um, e os estudantes chegam direto à primeira aula.

Nada acontece enquanto "Ativar redirecionamentos" estiver desligado na administração do site.';
$string['existingmappings'] = 'Regras de coorte existentes';
$string['hiddencohort'] = 'Uma coorte que você não pode ver';
$string['hiddencourse'] = 'Um curso que você não pode ver (ID {$a})';
$string['homeurl'] = 'Página inicial';
$string['homeurl_help'] = 'Uma página deste site que substitui a página inicial do site para os membros da coorte: o logotipo, o link "Página inicial" e o endereço do site levam até ela.

* O Painel e "Meus cursos" continuam acessíveis.
* Deixe em branco para manter a página inicial do site.
* A página de abertura do site, e as páginas que levam de volta a ela (o curso do site, o Painel ou "Meus cursos" enquanto desativados), são recusadas, porque redirecionariam para si mesmas.

**Exemplo:** /course/view.php?id=12

Abrir a página de abertura do site com ?nohomeredirect=1 (por exemplo /?nohomeredirect=1) suspende esta página inicial pelo resto da sessão; /?nohomeredirect=0 a restaura. O parâmetro só é lido na página de abertura.';
$string['homeurlloop'] = 'A página inicial não pode ser a página de abertura do site nem uma página que leve de volta a ela (o curso do site, ou o Painel ou "Meus cursos" enquanto desativados): redirecionaria para si mesma.';
$string['includeadmin'] = 'Redirecionar administradores';
$string['includeadmin_desc'] = 'Desligado, os administradores do site nunca são redirecionados: ficam com a página que pediram, a página inicial do site e as páginas dos cursos.';
$string['includemanager'] = 'Redirecionar gestores';
$string['includemanager_desc'] = 'Desligado, quem tem um papel do arquétipo gestor atribuído no nível do site nunca é redirecionado.';
$string['invalidurl'] = 'Informe uma página deste site, como um caminho iniciado por / ou como o endereço completo neste site.';
$string['linkedsubcourses'] = 'Cursos vinculados';
$string['loginurl'] = 'Após o login';
$string['loginurl_help'] = 'Uma página deste site aonde os membros da coorte chegam uma vez, logo depois de entrar.

* Deixe em branco para usar a configuração "Redirecionar após o login" do site.
* Informe / para enviar os membros à página inicial deles.
* Quem foi levado à página de login a partir de outra página volta para aquela página.

**Exemplo:** /my/courses.php';
$string['mappinghelp'] = 'Cada coorte pode definir a página aonde os membros chegam após o login e uma página inicial que substitui, para eles, a página inicial do site. Um usuário em várias coortes recebe cada valor da primeira regra da lista de prioridade que o define.';
$string['missingcohort'] = 'Coorte excluída (ID {$a})';
$string['nosubcourses'] = 'Este curso não tem atividade subcurso que vincule outro curso.';
$string['pluginname'] = 'Redirecionar após o login';
$string['privacy:metadata'] = 'O plugin Redirecionar após o login guarda regras sobre coortes e cursos, não sobre pessoas. A regra que vale para um usuário deriva das coortes e dos papéis dele, que os próprios provedores de privacidade do Moodle cobrem.';
$string['redirectafterlogin:manage'] = 'Gerenciar as configurações de redirecionamento e as regras por coorte';
$string['redirecturl'] = 'Redirecionar após o login';
$string['redirecturl_desc'] = 'A página deste site aonde os usuários chegam logo depois de entrar, quando nenhuma regra de coorte define uma. Deixe em branco para que o Moodle os envie à página inicial deles. Quem foi levado à página de login a partir de outra página volta para aquela página. Exemplo: /my/courses.php';
$string['rulepriority'] = 'Prioridade das regras';
$string['rulepriority_desc'] = 'Para um usuário em várias destas coortes, cada valor vem da primeira regra desta lista que o define; assim, uma coorte pode fornecer o destino após o login e outra a página inicial.';
$string['sectionnumber'] = 'Seção {$a}';
$string['sectionoption'] = '{$a->name} (seção {$a->number})';
$string['sectionunavailable'] = 'A seção escolhida antes não está disponível';
$string['subcoursemissing'] = 'A atividade Subcurso (mod_subcourse) não está instalada, então nenhum curso vincula outro.';
