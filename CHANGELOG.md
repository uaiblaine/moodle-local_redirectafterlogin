## [2026091001] - 2026-09-10

### Added

- **Page d'accueil permanente par cohorte** : Une cohorte peut désormais définir une page d'accueil personnalisée qui remplace durablement la page d'accueil du site pour ses membres. Le logo, le nœud de navigation « Accueil » et la racine du site mènent tous à cette page, tandis que le tableau de bord (`/my/`) et Mes cours (`/my/courses.php`) restent accessibles normalement, sans boucle de redirection.
  - Implémentation dans `classes/hook_callbacks.php::after_config()` : le callback surcharge `$CFG->defaulthomepage` en mémoire, uniquement pour la requête en cours, avec le chemin local de la cohorte. Aucune écriture en base, le réglage global du site reste inchangé pour les autres utilisateurs.
  - Le mécanisme s'appuie sur `get_home_page()` du cœur, qui accepte un chemin local dans `$CFG->defaulthomepage` et retourne alors `HOMEPAGE_URL` ; `index.php` et `core_login_get_return_url()` suivent automatiquement. Ni `my/index.php` ni `my/courses.php` ne traitent `HOMEPAGE_URL`, d'où l'absence de boucle.
  - Déclaration du hook `\core\hook\after_config` dans `db/hooks.php`, avec le callback historique `local_redirectafterlogin_after_config()` dans `lib.php` pour les versions antérieures à Moodle 4.3. Le cœur ignore le callback historique lorsque le hook est déclaré, les deux ne peuvent donc pas s'exécuter en double.

- **Table `local_redirectafterlogin_coh`** : Les règles de cohorte quittent le blob JSON `cohortmappings` de `config_plugins` pour une table dédiée (`cohortid`, `loginurl`, `homeurl`, `sortorder`), chaque cohorte portant désormais deux URLs indépendantes et une priorité explicite. Création dans `db/install.xml` et étape de migration dans `db/upgrade.php` qui reprend l'ancien JSON dans `loginurl` (le blob est conservé pour permettre un retour arrière).

- **Classe `classes/rules.php`** : Résolution partagée des règles (appartenance aux cohortes, priorité, exclusions administrateur/gestionnaire, normalisation des URLs), utilisée à la fois par l'observateur de connexion et par la surcharge de page d'accueil, afin que les deux appliquent exactement les mêmes règles.

- **Cache MUC `cohortrules`** : Définition dans `db/caches.php`. La règle résolue est mise en cache par utilisateur, le callback `after_config` s'exécutant à chaque requête du site. Invalidation ciblée via les observateurs `cohort_member_added` et `cohort_member_removed` déclarés dans `db/events.php`, et purge complète à chaque enregistrement dans `mapping.php`.

- **Échappatoire `?nohomeredirect=1`** : Suspend la page d'accueil personnalisée pour le reste de la session et rétablit le comportement global du site ; `?nohomeredirect=0` la réactive. À combiner avec le paramètre `redirect=0` du cœur pour atteindre la page d'accueil du site elle-même, la branche `HOMEPAGE_URL` de `index.php` n'ayant pas d'échappatoire propre.

### Changed

- **Page de mapping des cohortes** : `mapping.php` gère maintenant les deux URLs par cohorte, permet de modifier les règles existantes directement dans le formulaire, et propose un réordonnancement (monter/descendre) reflétant la priorité appliquée.

- **Observateur de connexion** : `classes/observer.php::user_loggedin()` s'appuie sur `rules` au lieu de relire le JSON, et applique la surcharge de page d'accueil dès la requête de connexion, `after_config` ne s'étant pas déclenché pour un utilisateur encore anonyme. Une URL de connexion vide retombe sur le réglage global ; la valeur `/` envoie explicitement l'utilisateur vers sa page d'accueil.

- **Versions supportées** : `version.php` déclare `supported = [401, 501]`, le mécanisme de page d'accueil du cœur étant identique de Moodle 4.5 à 5.1.

### Fixed

- **Priorité indéfinie entre cohortes** : Un utilisateur appartenant à plusieurs cohortes configurées recevait auparavant une règle arbitraire, `classes/observer.php` parcourant un `get_fieldset_sql()` sans tri. La colonne `sortorder` rend l'ordre explicite et configurable, chaque URL étant résolue séparément.

- **Suppression sans jeton CSRF** : Le lien de suppression de `mapping.php` ne vérifiait pas `sesskey`. Les actions de suppression et de réordonnancement passent désormais par `require_sesskey()`.

- **Cohortes déjà mappées non modifiables** : Les cohortes possédant une règle étaient retirées de la liste déroulante sans autre moyen de les éditer, rendant le nouveau champ de page d'accueil inaccessible pour les règles existantes. Elles sont maintenant éditables sur place.

- **Garde-fous sur les URLs** : Une page d'accueil pointant vers la racine du site (`/` ou `/index.php`) est refusée, car elle se redirigerait indéfiniment vers elle-même ; une URL externe est également refusée, le cœur résolvant la page d'accueil via `PARAM_LOCALURL`. Contrôles appliqués à la saisie dans `mapping.php` et de nouveau à la résolution dans `rules`.

## [2026091001] - 2026-09-10

### Added

- **Page d'accueil permanente par cohorte** : Une cohorte peut désormais définir une page d'accueil personnalisée qui remplace durablement la page d'accueil du site pour ses membres. Le logo, le nœud de navigation « Accueil » et la racine du site mènent tous à cette page, tandis que le tableau de bord (`/my/`) et Mes cours (`/my/courses.php`) restent accessibles normalement, sans boucle de redirection.
  - Implémentation dans `classes/hook_callbacks.php::after_config()` : le callback surcharge `$CFG->defaulthomepage` en mémoire, uniquement pour la requête en cours, avec le chemin local de la cohorte. Aucune écriture en base, le réglage global du site reste inchangé pour les autres utilisateurs.
  - Le mécanisme s'appuie sur `get_home_page()` du cœur, qui accepte un chemin local dans `$CFG->defaulthomepage` et retourne alors `HOMEPAGE_URL` ; `index.php` et `core_login_get_return_url()` suivent automatiquement. Ni `my/index.php` ni `my/courses.php` ne traitent `HOMEPAGE_URL`, d'où l'absence de boucle.
  - Déclaration du hook `\core\hook\after_config` dans `db/hooks.php`, avec le callback historique `local_redirectafterlogin_after_config()` dans `lib.php` pour les versions antérieures à Moodle 4.3. Le cœur ignore le callback historique lorsque le hook est déclaré, les deux ne peuvent donc pas s'exécuter en double.

- **Table `local_redirectafterlogin_coh`** : Les règles de cohorte quittent le blob JSON `cohortmappings` de `config_plugins` pour une table dédiée (`cohortid`, `loginurl`, `homeurl`, `sortorder`), chaque cohorte portant désormais deux URLs indépendantes et une priorité explicite. Création dans `db/install.xml` et étape de migration dans `db/upgrade.php` qui reprend l'ancien JSON dans `loginurl` (le blob est conservé pour permettre un retour arrière).

- **Classe `classes/rules.php`** : Résolution partagée des règles (appartenance aux cohortes, priorité, exclusions administrateur/gestionnaire, normalisation des URLs), utilisée à la fois par l'observateur de connexion et par la surcharge de page d'accueil, afin que les deux appliquent exactement les mêmes règles.

- **Cache MUC `cohortrules`** : Définition dans `db/caches.php`. La règle résolue est mise en cache par utilisateur, le callback `after_config` s'exécutant à chaque requête du site. Invalidation ciblée via les observateurs `cohort_member_added` et `cohort_member_removed` déclarés dans `db/events.php`, et purge complète à chaque enregistrement dans `mapping.php`.

- **Échappatoire `?nohomeredirect=1`** : Suspend la page d'accueil personnalisée pour le reste de la session et rétablit le comportement global du site ; `?nohomeredirect=0` la réactive. À combiner avec le paramètre `redirect=0` du cœur pour atteindre la page d'accueil du site elle-même, la branche `HOMEPAGE_URL` de `index.php` n'ayant pas d'échappatoire propre.

### Changed

- **Page de mapping des cohortes** : `mapping.php` gère maintenant les deux URLs par cohorte, permet de modifier les règles existantes directement dans le formulaire, et propose un réordonnancement (monter/descendre) reflétant la priorité appliquée.

- **Observateur de connexion** : `classes/observer.php::user_loggedin()` s'appuie sur `rules` au lieu de relire le JSON, et applique la surcharge de page d'accueil dès la requête de connexion, `after_config` ne s'étant pas déclenché pour un utilisateur encore anonyme. Une URL de connexion vide retombe sur le réglage global ; la valeur `/` envoie explicitement l'utilisateur vers sa page d'accueil.

- **Versions supportées** : `version.php` déclare `supported = [401, 501]`, le mécanisme de page d'accueil du cœur étant identique de Moodle 4.5 à 5.1.

### Fixed

- **Priorité indéfinie entre cohortes** : Un utilisateur appartenant à plusieurs cohortes configurées recevait auparavant une règle arbitraire, `classes/observer.php` parcourant un `get_fieldset_sql()` sans tri. La colonne `sortorder` rend l'ordre explicite et configurable, chaque URL étant résolue séparément.

- **Suppression sans jeton CSRF** : Le lien de suppression de `mapping.php` ne vérifiait pas `sesskey`. Les actions de suppression et de réordonnancement passent désormais par `require_sesskey()`.

- **Cohortes déjà mappées non modifiables** : Les cohortes possédant une règle étaient retirées de la liste déroulante sans autre moyen de les éditer, rendant le nouveau champ de page d'accueil inaccessible pour les règles existantes. Elles sont maintenant éditables sur place.

- **Garde-fous sur les URLs** : Une page d'accueil pointant vers la racine du site (`/` ou `/index.php`) est refusée, car elle se redirigerait indéfiniment vers elle-même ; une URL externe est également refusée, le cœur résolvant la page d'accueil via `PARAM_LOCALURL`. Contrôles appliqués à la saisie dans `mapping.php` et de nouveau à la résolution dans `rules`.

## [2026072001] - 2026-07-24

### Fixed

- **Pages de cours en erreur (dmlreadexception) quand les tables sont absentes** : Sur les environnements où le plugin est enregistré à une version supérieure à l'étape de création des tables (ex. après une restauration partielle de base de données) mais dont les tables `local_redirectafterlogin_course` / `local_redirectafterlogin_map` sont manquantes, le hook `before_http_headers` faisait planter chaque page `course/view.php`.
  - Ajout d'une étape de mise à niveau dans `db/upgrade.php` (`$oldversion < 2026072001`) qui recrée les tables manquantes, protégée par `table_exists` (aucun effet là où elles existent déjà).
  - Ajout d'un garde `table_exists('local_redirectafterlogin_map')` dans `classes/hook_callbacks.php` avant la requête, pour qu'une installation incomplète ne puisse plus bloquer l'affichage des cours.

## [2026072000] - 2026-07-20

### Changed

- **Mise à jour de version** : Passage du numéro de build de `2025040307` à `2026072000` dans `version.php`. Aucun changement fonctionnel, technique ou de base de données. Cette version maintient l'ensemble des fonctionnalités de la version précédente (capability `local/redirectafterlogin:manage`, redirection par cohorte, redirection par section, hook `before_http_headers`, événement `user_loggedin`).

## [2025040307] - 2025-04-03

### Added

- **Nouvelle capability `local/redirectafterlogin:manage`** : Création du fichier `db/access.php` définissant une capacité dédiée avec `riskbitmask` (RISK_CONFIG | RISK_PERSONAL), `captype` (write), `contextlevel` (CONTEXT_SYSTEM), accordée à l'archétype `manager` (CAP_ALLOW). Chaînes de langue ajoutées dans `lang/en/local_redirectafterlogin.php` et `lang/fr/local_redirectafterlogin.php`.

### Changed

- **Gate de permission sur `settings.php`** : Remplacement de la vérification `$hassiteconfig` par `has_capability($managecap, context_system::instance())`. Création dynamique de la catégorie `localplugins` via `$ADMIN->add()` si elle n'existe pas, permettant aux gestionnaires sans `moodle/site:config` d'accéder aux paramètres.

- **Gate de permission sur `mapping.php`** : Remplacement de `require_capability('moodle/site:config', context_system::instance())` par `admin_externalpage_setup('local_redirectafterlogin_mapping')` qui applique automatiquement la capability `local/redirectafterlogin:manage` et hérite de la mise en page admin standard (breadcrumb, navigation).

- **Admin external page** : La page de mapping est maintenant déclarée comme `admin_externalpage` dans `settings.php` avec la capability dédiée, assurant une intégration cohérente dans l'interface d'administration Moodle.

### Fixed

- **Accès des gestionnaires bloqué** : Auparavant, seuls les administrateurs du site pouvaient configurer le plugin car la vérification reposait sur `$hassiteconfig` (qui implique `moodle/site:config`). Les gestionnaires peuvent maintenant configurer les redirections globales et les mappings de cohortes avec la capacité dédiée.

# Changelog

All notable changes to the `local_redirectafterlogin` plugin will be documented in this file.

---

## [1.2.1] - 2026-07-20

### Added
- New capability `local/redirectafterlogin:manage`, granted to the `manager` archetype, allowing managers to configure the global redirect settings and the cohort redirect mappings without full site administrator rights.

### Changed
- The plugin settings page and the cohort mapping page are now gated on `local/redirectafterlogin:manage` instead of `moodle/site:config`.
- `mapping.php` uses `admin_externalpage_setup()` so it inherits the standard admin page layout, breadcrumb and navigation.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Plugin versions follow the Moodle convention `YYYYMMDDXX`.

## [2025040306] - 2025-04-03

### Added

- **Redirection globale après connexion** : Implémentation de la redirection vers une URL configurable via `settings.php`. Stockage dans `config_plugins` (clé `local_redirectafterlogin/redirecturl`). Logique dans `classes/observer.php::user_loggedin()` qui intercepte l'événement `\core\event\user_loggedin`.

- **Redirection par cohorte** : Interface de mapping dans `mapping.php` permettant d'associer des URLs à des cohortes. Stockage JSON dans `config_plugins` (clé `local_redirectafterlogin/cohortmappings`). Vérification des appartenances aux cohortes via requête SQL sur `{prefix}_cohort_members`.

- **Exclusion administrateurs/gestionnaires** : Options de configuration `includeadmin` et `includemanager` dans `settings.php`. Vérification via `is_siteadmin()` et `user_has_role_assignment()` avec le rôle manager (ID 1) dans `classes/observer.php` et `classes/hook_callbacks.php`.

- **Redirection par section pour sous-cours** : Deux tables créées dans `db/install.xml` : `local_redirectafterlogin_course` (paramètres par cours) et `local_redirectafterlogin_map` (mappings par sous-cours). Interface dans `course_settings.php` avec formulaire dynamique générant des selects pour chaque sous-cours trouvé via la table `{prefix}_subcourse`.

- **Hook before_http_headers** : Implémentation dans `classes/hook_callbacks.php::before_http_headers()` interceptant la navigation vers `course/view.php`. Redirige vers `course/section.php` avec l'ID de section approprié lorsque aucun paramètre `section` n'est présent dans l'URL.

- **Support multilingue** : Fichiers de langue dans `lang/en/local_redirectafterlogin.php` et `lang/fr/local_redirectafterlogin.php` avec toutes les chaînes traduites (40+ strings).

- **Provider de confidentialité** : Classe `classes/privacy/provider.php` implémentant `\core_privacy\local\metadata\null_provider` déclarant l'absence de stockage de données personnelles.

- **Extension de navigation** : Fonction `local_redirectafterlogin_extend_settings_navigation()` dans `lib.php` ajoutant un lien "Règles de redirection par section" dans le menu d'administration des cours (condition : capacité `moodle/course:update`).

### Changed

- **Structure de la base de données** : Création de deux tables avec index uniques (`courseid_unique` sur `local_redirectafterlogin_course`, `courseid_subcourseid_unique` sur `local_redirectafterlogin_map`) pour garantir l'intégrité des données.

- **Format de stockage des URLs** : Utilisation de `->out(false)` pour stocker les URLs comme chaînes dans `$SESSION->wantsurl`, évitant les erreurs de sérialisation d'objets.

### Fixed

- **Erreur de session lors de l'inscription** : Correction du stockage de `$SESSION->wantsurl` qui était précédemment un objet, maintenant converti en chaîne via `->out(false)` dans `classes/observer.php`.

- **Redirection infinie potentielle** : Vérification que l'URL cible n'est pas déjà `/my/` ou `/` avant d'appliquer la redirection, évitant les boucles de redirection.

- **Sections inexistantes** : Vérification de l'existence de l'enregistrement dans `{prefix}_course_sections` avant de construire l'URL de redirection dans `hook_callbacks.php`.

## [2025040305] - 2025-04-03

### Added

- **Structure initiale de la base de données** : Création des tables `local_redirectafterlogin_course` et `local_redirectafterlogin_map` via `db/install.xml` et `db/upgrade.php`.

- **Système d'événements** : Déclaration de l'observateur `user_loggedin` dans `db/events.php` avec priorité 1000.

- **Système de hooks** : Déclaration du callback `before_http_headers` dans `db/hooks.php`.

- **Autoload PSR-4** : Configuration dans `composer.json` pour le namespace `local_redirectafterlogin\` pointant vers le dossier `classes/`.