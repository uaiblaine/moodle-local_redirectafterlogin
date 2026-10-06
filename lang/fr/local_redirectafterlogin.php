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
 * Strings for component 'local_redirectafterlogin', language 'fr'
 *
 * @package    local_redirectafterlogin
 * @category   string
 * @copyright  Samar Al Khalil <155988552+Sam-elearning@users.noreply.github.com> (Coder)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
$string['addmappings'] = 'Ajouter une autre redirection';
$string['allcohortsassigned'] = 'Toutes les cohortes ont déjà une redirection assignée.';
$string['backtosettings'] = 'Retour aux paramètres du plugin';
$string['cohortredirectmappings'] = 'Redirections spécifiques aux cohortes';
$string['redirectafterlogin:manage'] = 'Configurer les paramètres de redirection après connexion et les correspondances de cohortes';
$string['cohortredirects'] = 'Redirections spécifiques aux cohortes';
$string['cohortredirects_desc'] = 'Saisissez une correspondance cohorte => URL par ligne, exemple : 5 => /course/view.php?id=10';
$string['delete'] = 'Supprimer';
$string['enableplugin'] = 'Activer la redirection';
$string['enableplugin_desc'] = 'Si décoché, le plugin n\’effectuera aucune redirection après la connexion.';
$string['existingmappings'] = 'Redirections de cohortes existantes';
$string['includeadmin'] = 'Appliquer la redirection aux administrateurs';
$string['includeadmin_desc'] = 'Si cette option est cochée, la redirection s\'appliquera également aux utilisateurs ayant le rôle d\'administrateur du site.';
$string['includemanager'] = 'Appliquer la redirection aux gestionnaires';
$string['includemanager_desc'] = 'Si cette option est cochée, la redirection s\'appliquera également aux utilisateurs ayant le rôle de gestionnaire du site.';
$string['invalidurl'] = 'Veuillez saisir une URL valide (absolue ou chemin relatif commençant par /).';
$string['pluginname'] = 'Redirection après connexion';
$string['privacy:metadata'] = 'Le plugin Redirection après connexion n\'enregistre aucune donnée personnelle';
$string['redirecturl'] = 'URL de redirection après connexion';
$string['redirecturl_desc'] = 'Saisissez le chemin de l\'URL (relatif ou absolu) vers lequel les utilisateurs seront redirigés après leur connexion. Exemple : /course/view.php?id=28 ou https://example.com/pageperso';
$string['coursesectionrules'] = 'Règles de redirection par section';
$string['enablesectionredirect'] = 'Forcer la redirection vers la section 1 pour les sous-cours';
$string['enablesectionredirect_desc'] = 'Lorsqu\'elle est activée, les utilisateurs visitant un sous-cours lié (sans section spécifique) seront automatiquement redirigés vers la section 1.';
$string['linkedsubcourses'] = 'Sous-cours liés';
$string['nosubcourses'] = 'Aucune activité sous-cours trouvée dans ce cours.';
$string['sectionnum'] = 'Numéro de section vers laquelle
  rediriger';
$string['applytoall'] = 'Appliquer à tous';
$string['applytoall_label'] = 'Appliquer la section à tous les sous-cours';
$string['loginurl'] = 'URL de redirection après connexion';
$string['homeurl'] = 'URL de la page d\'accueil permanente';
$string['invalidhomeurl'] = 'La page d\'accueil doit être une page de ce site, saisie sous forme de chemin commençant par / ou d\'URL complète sur ce site.';
$string['homeurlloop'] = 'La page d\'accueil ne peut pas être la page d\'accueil du site, car elle se redirigerait vers elle-même.';
$string['missingcohort'] = 'Cohorte supprimée (ID {$a})';
$string['rulepriority'] = 'Priorité des règles';
$string['rulepriority_desc'] = 'Lorsqu\'un utilisateur appartient à plusieurs cohortes configurées, la première règle de cette liste qui définit une valeur l\'emporte. Chaque URL est résolue séparément : une cohorte peut donc fournir la redirection après connexion et une autre la page d\'accueil.';
$string['mappinghelp'] = 'La redirection après connexion s\'applique une seule fois, juste après l\'authentification. Laissez-la vide pour utiliser le réglage global, ou saisissez / pour envoyer l\'utilisateur vers sa page d\'accueil. La page d\'accueil permanente remplace la page d\'accueil du site pour les membres de la cohorte : le logo et le lien Accueil y mènent désormais, tandis que le tableau de bord et Mes cours restent accessibles. Ajoutez ?nohomeredirect=1 à n\'importe quelle URL pour suspendre la page d\'accueil personnalisée pendant le reste de votre session, ce qui rétablit le comportement global du site ; combinez-le avec le paramètre redirect=0 de Moodle pour atteindre la page d\'accueil du site elle-même.';
