# Documentation Technique - Redirect After Login

## Architecture du code

### Structure des fichiers et dossiers

```
local/redirectafterlogin/
├── classes/
│   ├── hook_callbacks.php      # Gestion des hooks before_http_headers et after_config
│   ├── observer.php            # Observateur des événements user_loggedin et cohort_member_changed
│   ├── rules.php               # Résolution partagée des règles de cohorte (nouveau)
│   └── privacy/
│       └── provider.php        # Provider de confidentialité (null_provider)
├── db/
│   ├── access.php              # Définition des capacités (capabilities)
│   ├── caches.php              # Définition du cache MUC cohortrules (nouveau)
│   ├── events.php              # Déclaration des observateurs d'événements
│   ├── hooks.php               # Déclaration des callbacks de hooks
│   ├── install.xml             # Définition du schéma de base de données
│   └── upgrade.php             # Scripts de mise à niveau de la base de données
├── lang/
│   ├── en/
│   │   └── local_redirectafterlogin.php  # Chaînes de langue anglaises
│   └── fr/
│       └── local_redirectafterlogin.php  # Chaînes de langue françaises
├── course_settings.php         # Page de configuration par cours
├── mapping.php                 # Page de gestion des mappings par cohorte
├── settings.php                # Page de configuration globale du plugin
├── lib.php                     # Fonctions utilitaires et extension de navigation
├── version.php                 # Informations de version du plugin
├── composer.json               # Configuration Composer pour l'autoload PSR-4
└── README.md                   # Documentation README
```

### Composants principaux

| Fichier | Rôle | Namespace/Classe |
|---------|------|------------------|
| `classes/observer.php` | Intercepte la connexion utilisateur et les changements de cohorte | `\local_redirectafterlogin\observer` |
| `classes/hook_callbacks.php` | Intercepte l'affichage des pages cours et surcharge la page d'accueil | `\local_redirectafterlogin\hook_callbacks` |
| `classes/rules.php` | Résolution partagée des règles de cohorte (login URL et home URL) | `\local_redirectafterlogin\rules` |
| `classes/privacy/provider.php` | Déclare l'absence de données personnelles | `\local_redirectafterlogin\privacy\provider` |
| `db/access.php` | Définit les capacités du plugin | `$capabilities` |
| `db/caches.php` | Définit le cache MUC `cohortrules` | `$definitions` |
| `mapping.php` | Interface de gestion des redirections par cohorte | Formulaire Moodle |
| `course_settings.php` | Interface de configuration par cours | Formulaire Moodle |
| `settings.php` | Configuration globale du plugin | Admin setting page |

## Versionnement

Extrait de `version.php` :

```php
$plugin->component = 'local_redirectafterlogin';
$plugin->version   = 2026091001;
$plugin->requires  = 2022112800; // Moodle 4.1 minimum
$plugin->supported = [401, 501];
```

- **Version actuelle** : 2026091001 (format YYYYMMDDXX)
- **Moodle requis** : 4.1 (build 2022112800)
- **Moodle supporté** : 4.1 à 5.1

## Compilation JS/CSS

Ce plugin n'utilise pas de fichiers JavaScript ou CSS compilés. Toutes les interfaces utilisent les composants standards de Moodle (formslib, output renderer).

## Services Web (API externes)

Ce plugin n'expose pas de services web externes. Toutes les fonctionnalités sont accessibles via l'interface d'administration Moodle.

## Événements Moodle

### Événement observé : `user_loggedin`

Défini dans `db/events.php` :

```php
$observers = [
    [
        'eventname' => '\\core\\event\\user_loggedin',
        'callback'  => '\\local_redirectafterlogin\\observer::user_loggedin',
        'priority'  => 1000,
    ],
];
```

**Rôle** : Intercepte chaque connexion utilisateur pour appliquer les règles de redirection.

**Méthode** : `\local_redirectafterlogin\observer::user_loggedin()`

**Logique** :
1. Vérifie si le plugin est activé
2. Purge le cache de l'utilisateur (les appartenances aux cohortes peuvent avoir changé)
3. Applique la surcharge de page d'accueil immédiatement (car `after_config` ne s'exécute pas pour un utilisateur encore anonyme)
4. Applique l'URL de connexion via `rules::get_login_url()`
5. Une URL de connexion nulle laisse `$SESSION->wantsurl` inchangé (l'utilisateur va à sa page d'accueil)

### Événement observé : `cohort_member_added`

Défini dans `db/events.php` :

```php
[
    'eventname' => '\\core\\event\\cohort_member_added',
    'callback'  => '\\local_redirectafterlogin\\observer::cohort_member_changed',
],
```

**Rôle** : Invalide le cache de l'utilisateur lorsqu'il est ajouté à une cohorte.

**Méthode** : `\local_redirectafterlogin\observer::cohort_member_changed()`

### Événement observé : `cohort_member_removed`

Défini dans `db/events.php` :

```php
[
    'eventname' => '\\core\\event\\cohort_member_removed',
    'callback'  => '\\local_redirectafterlogin\\observer::cohort_member_changed',
],
```

**Rôle** : Invalide le cache de l'utilisateur lorsqu'il est retiré d'une cohorte.

**Méthode** : `\local_redirectafterlogin\observer::cohort_member_changed()`

## Hooks Moodle

### Hook : `before_http_headers`

Défini dans `db/hooks.php` :

```php
$callbacks = [
    [
        'hook' => core\hook\output\before_http_headers::class,
        'callback' => \local_redirectafterlogin\hook_callbacks::class . '::before_http_headers',
    ],
];
```

**Rôle** : Intercepte l'affichage des pages de cours pour rediriger vers une section spécifique.

**Méthode** : `\local_redirectafterlogin\hook_callbacks::before_http_headers()`

**Logique** :
1. Vérifie que la page est `course/view.php`
2. Vérifie si le plugin est activé
3. Vérifie les exclusions admin/manager
4. Vérifie que la table `local_redirectafterlogin_map` existe (garde-fou contre les installations incomplètes)
5. Recherche un mapping pour le sous-cours actuel
6. Redirige vers `course/section.php` avec l'ID de section approprié

### Hook : `after_config` (nouveau)

Défini dans `db/hooks.php` :

```php
$callbacks = [
    [
        'hook' => core\hook\after_config::class,
        'callback' => \local_redirectafterlogin\hook_callbacks::class . '::after_config',
    ],
];
```

**Rôle** : Surcharge `$CFG->defaulthomepage` en mémoire pour chaque requête, permettant au cœur Moodle de résoudre la page d'accueil personnalisée de la cohorte.

**Méthode** : `\local_redirectafterlogin\hook_callbacks::after_config()`

**Logique** :
1. Vérifie que le script n'est pas en CLI, ni pendant l'installation ou la mise à jour
2. Vérifie si le plugin est activé
3. Vérifie que l'utilisateur est connecté et n'est pas un invité
4. Gère le paramètre d'échappatoire `?nohomeredirect=1` (suspend la page d'accueil personnalisée pour la session)
5. Appelle `rules::get_home_url()` pour obtenir l'URL de page d'accueil de la cohorte
6. Surcharge `$CFG->defaulthomepage` avec l'URL locale (uniquement en mémoire, pas d'écriture en base)

**Compatibilité** : Le hook `after_config` est disponible depuis Moodle 4.3. Pour les versions antérieures, la fonction legacy `local_redirectafterlogin_after_config()` dans `lib.php` est appelée. Le cœur Moodle ignore la fonction legacy lorsque le hook est déclaré, évitant ainsi une double exécution.

## Tâches programmées

Ce plugin n'utilise pas de tâches programmées (scheduled tasks).

## Structure de la base de données

### Table `{prefix}_local_redirectafterlogin_course`

Stocke les paramètres de redirection par section pour chaque cours parent.

| Colonne | Type | Null | Défaut | Description |
|---------|------|------|--------|-------------|
| id | BIGINT(10) | NOT NULL | AUTO_INCREMENT | Clé primaire |
| courseid | BIGINT(10) | NOT NULL | - | ID du cours parent |
| enabled | INT(1) | NOT NULL | 0 | Activation de la redirection pour ce cours |
| sectionnum | BIGINT(10) | NOT NULL | 1 | Numéro de section vers laquelle rediriger |

<details>
<summary>Requête SQL CREATE TABLE</summary>

```sql
CREATE TABLE {prefix}_local_redirectafterlogin_course (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    courseid BIGINT(10) NOT NULL,
    enabled INT(1) NOT NULL DEFAULT 0,
    sectionnum BIGINT(10) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY courseid_unique (courseid)
);
```

</details>

### Table `{prefix}_local_redirectafterlogin_map`

Stocke les mappings de redirection par section pour chaque sous-cours lié.

| Colonne | Type | Null | Défaut | Description |
|---------|------|------|--------|-------------|
| id | BIGINT(10) | NOT NULL | AUTO_INCREMENT | Clé primaire |
| courseid | BIGINT(10) | NOT NULL | - | ID du cours parent |
| subcourseid | BIGINT(10) | NOT NULL | - | ID du sous-cours enfant |
| sectionnum | BIGINT(10) | NOT NULL | 1 | Numéro de section vers laquelle rediriger |

<details>
<summary>Requête SQL CREATE TABLE</summary>

```sql
CREATE TABLE {prefix}_local_redirectafterlogin_map (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    courseid BIGINT(10) NOT NULL,
    subcourseid BIGINT(10) NOT NULL,
    sectionnum BIGINT(10) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY courseid_subcourseid_unique (courseid, subcourseid)
);
```

</details>

### Table `{prefix}_local_redirectafterlogin_coh` (nouvelle)

Stocke les règles de redirection par cohorte (URL de connexion et page d'accueil permanente).

| Colonne | Type | Null | Défaut | Description |
|---------|------|------|--------|-------------|
| id | BIGINT(10) | NOT NULL | AUTO_INCREMENT | Clé primaire |
| cohortid | BIGINT(10) | NOT NULL | - | ID de la cohorte concernée |
| loginurl | VARCHAR(1333) | NULL | NULL | URL de redirection après connexion (une seule fois) |
| homeurl | VARCHAR(1333) | NULL | NULL | Chemin local de la page d'accueil permanente |
| sortorder | BIGINT(10) | NOT NULL | 0 | Priorité de la règle (plus bas = priorité plus haute) |

<details>
<summary>Requête SQL CREATE TABLE</summary>

```sql
CREATE TABLE {prefix}_local_redirectafterlogin_coh (
    id BIGINT(10) NOT NULL AUTO_INCREMENT,
    cohortid BIGINT(10) NOT NULL,
    loginurl VARCHAR(1333) DEFAULT NULL,
    homeurl VARCHAR(1333) DEFAULT NULL,
    sortorder BIGINT(10) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY cohortid_unique (cohortid),
    KEY sortorder (sortorder)
);
```

</details>

## Configuration stockée

Les paramètres suivants sont stockés dans la table `{prefix}_config_plugins` :

| Nom | Type | Description |
|-----|------|-------------|
| `local_redirectafterlogin/enableplugin` | checkbox | Activation globale du plugin |
| `local_redirectafterlogin/redirecturl` | text | URL de redirection globale (fallback) |
| `local_redirectafterlogin/includeadmin` | checkbox | Inclusion des administrateurs |
| `local_redirectafterlogin/includemanager` | checkbox | Inclusion des gestionnaires |
| `local_redirectafterlogin/cohortmappings` | text (JSON) | Ancien stockage JSON des mappings (conservé pour rétrocompatibilité) |
| `local_redirectafterlogin/cohortmappingsmigrated` | int | Indicateur de migration vers la table `local_redirectafterlogin_coh` |
| `local_redirectafterlogin/version` | int | Version du plugin (utilisée pour vérifier la disponibilité des tables) |

## Capabilities

### `local/redirectafterlogin:manage`

Définie dans `db/access.php` :

```php
$capabilities = [
    'local/redirectafterlogin:manage' => [
        'riskbitmask'  => RISK_CONFIG | RISK_PERSONAL,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager' => CAP_ALLOW,
        ],
    ],
];
```

**Description** : Permet de configurer les paramètres globaux de redirection et les correspondances de redirection par cohorte.

**Risque** : `RISK_CONFIG | RISK_PERSONAL` - Cette capacité permet de modifier la configuration du site et d'accéder à des informations personnelles (mappings de cohortes).

**Niveau de contexte** : `CONTEXT_SYSTEM` - La capacité s'applique au niveau du système entier.

**Rôles par défaut** :
- **Manager** : `CAP_ALLOW` - Les gestionnaires peuvent configurer le plugin sans être administrateurs du site

**Utilisation** :
- Page de configuration globale (`settings.php`) : Vérifie `has_capability($managecap, context_system::instance())`
- Page de mapping des cohortes (`mapping.php`) : Utilise `admin_externalpage_setup('local_redirectafterlogin_mapping')` qui applique automatiquement la capacité

## Dépendances techniques

### Dépendances PHP

- PHP 7.4+ (selon version Moodle)
- Extensions Moodle standard requises

### Dépendances Moodle

- Moodle 4.1 minimum (build 2022112800)
- Plugin `subcourse` optionnel (pour la fonctionnalité de redirection par section)
- Plugin `cohort` requis (pour la fonctionnalité de redirection par cohorte)

### Autoload Composer

Le plugin utilise l'autoload PSR-4 défini dans `composer.json` :

```json
{
    "autoload": {
        "psr-4": {
            "local_redirectafterlogin\\": "classes/"
        }
    }
}
```

## Confidentialité (GDPR)

Le plugin implémente `\core_privacy\local\metadata\null_provider` dans `classes/privacy/provider.php`, déclarant qu'aucune donnée personnelle n'est stockée.

```php
class provider implements \core_privacy\local\metadata\null_provider {
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
```

## Cache MUC

### Définition `cohortrules`

Défini dans `db/caches.php` :

```php
$definitions = [
    'cohortrules' => [
        'mode' => cache_store::MODE_APPLICATION,
        'simplekeys' => true,
        'simpledata' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 2,
    ],
];
```

**Rôle** : Met en cache la règle résolue par utilisateur pour éviter une requête base de données à chaque requête (le hook `after_config` s'exécute à chaque page du site).

**Clé** : ID de l'utilisateur (entier)

**Données** : Tableau avec les clés `loginurl` et `homeurl` (chaque valeur peut être null)

**Invalidation** :
- Ciblée : Via les observateurs `cohort_member_added` et `cohort_member_removed` (appelle `rules::purge_user($userid)`)
- Complète : À chaque enregistrement dans `mapping.php` (appelle `rules::purge_all()`)

## Points d'extension

### lib.php - Extension de la navigation

La fonction `local_redirectafterlogin_extend_settings_navigation()` ajoute un lien vers les paramètres de redirection par section dans le menu d'administration des cours :

```php
function local_redirectafterlogin_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    // Ajoute un lien "Règles de redirection par section" dans le menu du cours
}
```

**Conditions d'affichage** :
- Contexte de type COURSE
- Capacité `moodle/course:update` requise

### lib.php - Fonction legacy pour after_config

Pour la compatibilité avec Moodle < 4.3 :

```php
function local_redirectafterlogin_after_config() {
    \local_redirectafterlogin\hook_callbacks::after_config();
}
```

Le cœur Moodle ignore cette fonction lorsque le hook `after_config` est déclaré dans `db/hooks.php`, évitant ainsi une double exécution.

### settings.php - Création dynamique de la catégorie

Depuis la version 2025040307, le fichier `settings.php` crée dynamiquement la catégorie `localplugins` si elle n'existe pas, permettant aux gestionnaires sans `moodle/site:config` d'accéder aux pages du plugin :

```php
if (!$ADMIN->locate('localplugins')) {
    $ADMIN->add('modules', new admin_category('localplugins', new lang_string('localplugins')));
}
```

## Classe rules.php

La classe `\local_redirectafterlogin\rules` centralise la résolution des règles de cohorte.

### Constantes

| Constante | Valeur | Description |
|-----------|--------|-------------|
| `TABLE` | `'local_redirectafterlogin_coh'` | Nom de la table des règles |
| `TABLEVERSION` | `2026091001` | Version du plugin ayant introduit la table |
| `ESCAPEPARAM` | `'nohomeredirect'` | Paramètre URL pour suspendre la page d'accueil personnalisée |

### Méthodes publiques

| Méthode | Description |
|---------|-------------|
| `get_all()` | Retourne toutes les règles configurées, triées par priorité |
| `get_for_user(\stdClass $user)` | Résout les URLs (loginurl et homeurl) pour un utilisateur donné, en utilisant le cache |
| `is_excluded(\stdClass $user)` | Vérifie si l'utilisateur est exclu (admin/manager selon configuration) |
| `get_login_url(\stdClass $user)` | Retourne l'URL de connexion pour l'utilisateur (règle de cohorte ou fallback global) |
| `get_home_url(\stdClass $user)` | Retourne l'URL de page d'accueil permanente pour l'utilisateur (chemin local) |
| `normalise_local_url(?string $url)` | Normalise une URL en chemin local (requis par `PARAM_LOCALURL` du cœur) |
| `points_at_site_root(string $url)` | Vérifie si une URL pointe vers la racine du site (boucle de redirection) |
| `purge_user(int $userid)` | Invalide le cache pour un utilisateur spécifique |
| `purge_all()` | Invalide tout le cache des règles |

## Fichiers de langue

### Chaînes ajoutées (version 2026091001)

**lang/en/local_redirectafterlogin.php** :
```php
$string['loginurl'] = 'Redirect URL after login';
$string['homeurl'] = 'Permanent home page URL';
$string['invalidhomeurl'] = 'The home page must be a page on this site, entered as a path starting with / or as a full URL on this site.';
$string['homeurlloop'] = 'The home page cannot be the site front page, because it would redirect to itself.';
$string['missingcohort'] = 'Deleted cohort (ID {$a})';
$string['rulepriority'] = 'Rule priority';
$string['rulepriority_desc'] = 'When a user belongs to several mapped cohorts, the first rule in this list that defines a value wins. Each URL is resolved separately, so one cohort can supply the login redirect and another the home page.';
$string['mappinghelp'] = 'The login redirect is applied once, immediately after the user signs in. Leave it empty to fall back to the site wide setting, or enter / to send the user to their home page. The permanent home page replaces the site home page for members of the cohort, so the logo and the Home link lead there instead, while the Dashboard and My courses pages stay reachable. Append ?nohomeredirect=1 to any URL to suspend the custom home page for the rest of your session, which restores the site wide behaviour; combine it with Moodle\'s own redirect=0 to reach the site front page itself.';
```

**lang/fr/local_redirectafterlogin.php** :
```php
$string['loginurl'] = 'URL de redirection après connexion';
$string['homeurl'] = 'URL de la page d\'accueil permanente';
$string['invalidhomeurl'] = 'La page d\'accueil doit être une page de ce site, saisie sous forme de chemin commençant par / ou d\'URL complète sur ce site.';
$string['homeurlloop'] = 'La page d\'accueil ne peut pas être la page d\'accueil du site, car elle se redirigerait vers elle-même.';
$string['missingcohort'] = 'Cohorte supprimée (ID {$a})';
$string['rulepriority'] = 'Priorité des règles';
$string['rulepriority_desc'] = 'Lorsqu\'un utilisateur appartient à plusieurs cohortes configurées, la première règle de cette liste qui définit une valeur l\'emporte. Chaque URL est résolue séparément : une cohorte peut donc fournir la redirection après connexion et une autre la page d\'accueil.';
$string['mappinghelp'] = 'La redirection après connexion s\'applique une seule fois, juste après l\'authentification. Laissez-la vide pour utiliser le réglage global, ou saisissez / pour envoyer l\'utilisateur vers sa page d\'accueil. La page d\'accueil permanente remplace la page d\'accueil du site pour les membres de la cohorte : le logo et le lien Accueil y mènent désormais, tandis que le tableau de bord et Mes cours restent accessibles. Ajoutez ?nohomeredirect=1 à n\'importe quelle URL pour suspendre la page d\'accueil personnalisée pendant le reste de votre session, ce qui rétablit le comportement global du site ; combinez-le avec le paramètre redirect=0 de Moodle pour atteindre la page d\'accueil du site elle-même.';
```

## Migration depuis les versions antérieures

### Migration du JSON vers la table (version 2026091001)

Lors de la mise à jour vers la version 2026091001, le script `db/upgrade.php` migre automatiquement les anciennes règles stockées dans le blob JSON `cohortmappings` vers la nouvelle table `local_redirectafterlogin_coh` :

1. Lecture de l'ancien JSON depuis `config_plugins`
2. Insertion de chaque règle dans la nouvelle table avec :
   - `loginurl` : l'URL provenant du JSON
   - `homeurl` : null (à configurer manuellement)
   - `sortorder` : index séquentiel (0, 1, 2...)
3. Conservation du blob JSON original (pas de suppression) pour permettre un retour arrière
4. Définition de `cohortmappingsmigrated = 1` pour indiquer que la migration a eu lieu