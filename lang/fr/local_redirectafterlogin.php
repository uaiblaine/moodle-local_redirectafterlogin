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
 * French strings of local_redirectafterlogin.
 *
 * @package     local_redirectafterlogin
 * @category    string
 * @copyright   2025 E-learning Touch' <contact@elearningtouch.com>
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addmappings'] = 'Ajouter une règle de cohorte';
$string['allcohortsassigned'] = 'Toutes les cohortes ont déjà une règle.';
$string['applytoall'] = 'Appliquer à tous';
$string['applytoall_label'] = 'Même section pour tous les cours';
$string['applytoall_label_help'] = 'Enregistre les réglages et envoie les visiteurs de chaque cours lié que vous pouvez modifier vers la section choisie ici.

* Un cours sans section de ce numéro garde son propre choix.

**Exemple :** choisissez « Section 1 » et cliquez sur « Appliquer à tous » pour ouvrir la première section de chaque cours lié.';
$string['cachedef_cohortrules'] = 'Destination après connexion et page d\'accueil applicables à chaque utilisateur';
$string['cannotmapcourse'] = 'Seules les personnes qui peuvent modifier ce cours peuvent changer l\'endroit où il s\'ouvre.';
$string['cannotswitch'] = 'Seules les personnes qui peuvent modifier chaque cours lié configuré ici peuvent activer ou désactiver cette option.';
$string['changedmeanwhile'] = 'Non enregistré, car quelqu\'un d\'autre a modifié ces éléments pendant que cette page était ouverte : {$a}. Vos autres modifications ont été enregistrées. Vérifiez les valeurs affichées maintenant et modifiez-les de nouveau si nécessaire.';
$string['cohortredirectmappings'] = 'Règles par cohorte';
$string['coursesectionrules'] = 'Sections des cours liés';
$string['deleterule_confirm'] = 'Supprimer la règle de la cohorte « {$a} » ? Ses membres suivront le réglage du site dès leur prochaine connexion.';
$string['duplicatecohort'] = 'Cette cohorte est déjà choisie dans une autre nouvelle règle.';
$string['enableplugin'] = 'Activer les redirections';
$string['enableplugin_desc'] = 'Active ou désactive toutes les redirections du plugin : la destination après connexion, les pages d\'accueil des cohortes et les sections des cours liés. Désactivé, les réglages et les règles sont conservés et rien n\'est redirigé.';
$string['enablesectionredirect'] = 'Ouvrir les cours liés sur une section';
$string['enablesectionredirect_help'] = 'Envoie les personnes qui ouvrent un cours lié par une activité sous-cours de ce cours vers la section choisie ci-dessous pour ce cours, au lieu de la page du cours.

* Les personnes qui peuvent modifier le cours lié, ainsi que les administrateurs et gestionnaires exemptés par les réglages du site, voient toujours la page du cours.
* Un lien vers une section précise du cours lié est suivi tel quel.
* La section choisie reste la même quand le cours lié est réordonné. Si elle est supprimée, les visiteurs voient la page du cours jusqu\'à ce que vous en choisissiez une autre.

**Exemple :** un cours parcours lie trois cours ; activez cette option et choisissez « Section 1 » pour chacun, et les apprenants arrivent sur la première leçon.

Rien ne se passe tant que « Activer les redirections » est désactivé dans l\'administration du site.';
$string['existingmappings'] = 'Règles de cohorte existantes';
$string['hiddencohort'] = 'Une cohorte que vous ne pouvez pas voir';
$string['hiddencourse'] = 'Un cours que vous ne pouvez pas voir (ID {$a})';
$string['homeurl'] = 'Page d\'accueil';
$string['homeurl_help'] = 'Une page de ce site qui remplace la page d\'accueil du site pour les membres de la cohorte : le logo, le lien « Accueil » et l\'adresse du site y mènent.

* Le tableau de bord et « Mes cours » restent accessibles.
* Laissez vide pour garder la page d\'accueil du site.
* La page d\'accueil du site, et les pages qui y renvoient (le cours du site, le tableau de bord ou « Mes cours » lorsqu\'ils sont désactivés), sont refusées, car elles se redirigeraient vers elles-mêmes.

**Exemple :** /course/view.php?id=12

Ouvrir la page d\'accueil du site avec ?nohomeredirect=1 (par exemple /?nohomeredirect=1) suspend cette page d\'accueil pour le reste de la session ; /?nohomeredirect=0 la rétablit. Le paramètre n\'est lu que sur la page d\'accueil du site.';
$string['homeurlloop'] = 'La page d\'accueil ne peut pas être la page d\'accueil du site, ni une page qui y renvoie (le cours du site, ou le tableau de bord ou « Mes cours » lorsqu\'ils sont désactivés) : elle se redirigerait vers elle-même.';
$string['includeadmin'] = 'Rediriger les administrateurs';
$string['includeadmin_desc'] = 'Désactivé, les administrateurs du site ne sont jamais redirigés : ils gardent la page demandée, la page d\'accueil du site et les pages des cours.';
$string['includemanager'] = 'Rediriger les gestionnaires';
$string['includemanager_desc'] = 'Désactivé, les personnes ayant un rôle de l\'archétype gestionnaire attribué au niveau du site ne sont jamais redirigées.';
$string['invalidurl'] = 'Saisissez une page de ce site, sous forme de chemin commençant par / ou d\'adresse complète sur ce site.';
$string['linkedsubcourses'] = 'Cours liés';
$string['loginurl'] = 'Après la connexion';
$string['loginurl_help'] = 'Une page de ce site où les membres de la cohorte arrivent une fois, juste après leur connexion.

* Laissez vide pour utiliser le réglage « Redirection après connexion » du site.
* Saisissez / pour envoyer les membres vers leur page d\'accueil.
* Les personnes envoyées vers la page de connexion depuis une autre page retournent sur cette page.

**Exemple :** /my/courses.php';
$string['mappinghelp'] = 'Chaque cohorte peut définir la page où ses membres arrivent après la connexion et une page d\'accueil qui remplace pour eux la page d\'accueil du site. Un utilisateur de plusieurs cohortes reçoit chaque valeur de la première règle de la liste de priorité qui la définit.';
$string['missingcohort'] = 'Cohorte supprimée (ID {$a})';
$string['nosubcourses'] = 'Ce cours n\'a aucune activité sous-cours liant un autre cours.';
$string['pluginname'] = 'Redirection après connexion';
$string['privacy:metadata'] = 'Le plugin Redirection après connexion enregistre des règles sur les cohortes et les cours, pas sur les personnes. La règle applicable à un utilisateur découle de ses cohortes et de ses rôles, couverts par les fournisseurs de confidentialité de Moodle.';
$string['redirectafterlogin:manage'] = 'Gérer les réglages de redirection et les règles par cohorte';
$string['redirecturl'] = 'Redirection après connexion';
$string['redirecturl_desc'] = 'La page de ce site où les utilisateurs arrivent juste après leur connexion, quand aucune règle de cohorte n\'en définit une. Laissez vide pour que Moodle les envoie vers leur page d\'accueil. Les personnes envoyées vers la page de connexion depuis une autre page retournent sur cette page. Exemple : /my/courses.php';
$string['rulepriority'] = 'Priorité des règles';
$string['rulepriority_desc'] = 'Pour un utilisateur de plusieurs de ces cohortes, chaque valeur vient de la première règle de cette liste qui la définit : une cohorte peut ainsi fournir la destination après connexion et une autre la page d\'accueil.';
$string['sectionnumber'] = 'Section {$a}';
$string['sectionoption'] = '{$a->name} (section {$a->number})';
$string['sectionunavailable'] = 'La section choisie auparavant n\'est pas disponible';
$string['subcoursemissing'] = 'L\'activité Sous-cours (mod_subcourse) n\'est pas installée : aucun cours n\'en lie un autre.';
