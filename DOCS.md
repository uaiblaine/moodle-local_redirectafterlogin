# Redirection après connexion - Plugin Moodle

## 🎯 Présentation du plugin

Le plugin **Redirection après connexion** est un outil puissant destiné aux administrateurs Moodle qui souhaitent personnaliser le parcours des utilisateurs immédiatement après leur authentification sur la plateforme. Ce plugin offre un contrôle précis sur la navigation post-connexion, permettant de guider automatiquement les utilisateurs vers les pages les plus pertinentes selon leur profil, leur appartenance à des cohortes, ou le contexte de formation.

Conçu pour les établissements de formation, les organismes de e-learning et les entreprises utilisant Moodle, ce plugin répond à un besoin fréquent : éviter que les utilisateurs ne se retrouvent sur un tableau de bord générique après connexion, et les orienter directement vers l'espace de travail qui leur est destiné. Que vous souhaitiez rediriger tous les apprenants vers un cours spécifique, ou personnaliser la destination selon les groupes d'utilisateurs (cohorte), ce plugin s'adapte à vos besoins.

La valeur ajoutée principale réside dans sa flexibilité : vous pouvez configurer une redirection globale par défaut, tout en définissant des exceptions précises pour certaines cohortes. De plus, le plugin intègre une fonctionnalité avancée de redirection vers des sections spécifiques de cours, particulièrement utile pour les formations structurées en sous-cours.

Depuis la version 2026091001, le plugin permet également de définir une page d'accueil permanente personnalisée par cohorte, remplaçant la page d'accueil du site pour les membres de cette cohorte.

## ✨ Fonctionnalités principales

- **Redirection globale après connexion** : Définissez une URL de destination unique pour tous les utilisateurs après leur authentification (page d'accueil, tableau de bord, cours spécifique, etc.)

- **Redirection par cohorte** : Associez des URLs de redirection différentes à chaque cohorte d'utilisateurs, permettant une personnalisation fine selon les groupes (par promotion, par département, par niveau de formation)

- **Page d'accueil permanente par cohorte** : Définissez une page d'accueil personnalisée qui remplace durablement la page d'accueil du site pour les membres d'une cohorte. Le logo, le lien de navigation « Accueil » et la racine du site mènent tous à cette page, tandis que le tableau de bord et « Mes cours » restent accessibles normalement

- **Exclusion des rôles spécifiques** : Choisissez si les administrateurs et/ou les gestionnaires du site doivent être inclus ou exclus des règles de redirection

- **Redirection vers des sections de cours** : Pour les cours utilisant des sous-cours, forcez la redirection automatique vers une section spécifique (par défaut la section 1) lorsque l'utilisateur accède au sous-cours

- **Priorité des règles configurable** : Le plugin applique intelligemment les règles selon un ordre de priorité que vous pouvez configurer. Lorsqu'un utilisateur appartient à plusieurs cohortes configurées, la première règle définissant une valeur l'emporte

- **Support multilingue** : Interface disponible en français et en anglais

- **Respect de la vie privée** : Le plugin ne stocke aucune donnée personnelle des utilisateurs

- **Délégation de configuration** : Les gestionnaires de cours peuvent configurer les redirections sans nécessiter les droits d'administrateur du site

- **Échappatoire de session** : Paramètre URL permettant de suspendre temporairement la page d'accueil personnalisée pour retrouver le comportement standard du site

## 📋 Prérequis et Installation

### Prérequis techniques

- **Version Moodle** : 4.1 minimum (build 2022112800)
- **Version PHP** : Conforme aux exigences de votre version Moodle
- **Droits d'administration** : Accès complet à l'administration du site Moodle

### Étapes d'installation

1. **Téléchargement** : Récupérez les fichiers du plugin depuis votre source de distribution

2. **Copie des fichiers** : Placez le dossier du plugin dans le répertoire suivant de votre installation Moodle :
   ```
   /local/redirectafterlogin/
   ```

3. **Accès à l'administration** : Connectez-vous en tant qu'administrateur du site Moodle

4. **Notification d'installation** : Rendez-vous dans **Administration du site > Notifications**

5. **Validation** : Moodle détectera automatiquement le nouveau plugin et procédera à son installation. Suivez les instructions à l'écran pour valider l'installation de la base de données

6. **Vérification** : Une fois l'installation terminée, le plugin apparaîtra dans **Administration du site > Plugins > Plugins locaux**

## ⚙️ Configuration (Administrateur)

Après installation, accédez aux paramètres du plugin via : **Administration du site > Plugins > Plugins locaux > Redirection après connexion**

### Paramètres disponibles

| Paramètre | Description | Valeur par défaut |
|-----------|-------------|-------------------|
| **Activer la redirection** | Cochez cette case pour activer le plugin. Si décochée, aucune redirection ne sera effectuée. | Activé |
| **URL de redirection après connexion** | Saisissez le chemin de l'URL (relatif ou absolu) vers laquelle les utilisateurs seront redirigés. Exemples : `/my/`, `/course/view.php?id=28`, `https://exemple.com/page` | `/my/` |
| **Appliquer la redirection aux administrateurs** | Si coché, les administrateurs du site seront également soumis aux règles de redirection. | Non |
| **Appliquer la redirection aux gestionnaires** | Si coché, les gestionnaires du site seront également soumis aux règles de redirection. | Non |

### Page de configuration des cohortes

Une sous-page intitulée **"Redirections spécifiques aux cohortes"** est accessible depuis les paramètres du plugin. Elle permet de :

- **Configurer deux URLs par cohorte** :
  - **URL de redirection après connexion** : Destination unique appliquée immédiatement après l'authentification. Laissez vide pour utiliser le réglage global, ou saisissez `/` pour envoyer l'utilisateur vers sa page d'accueil
  - **URL de la page d'accueil permanente** : Remplace la page d'accueil du site pour les membres de la cohorte. Le logo et le lien « Accueil » mènent désormais à cette page. Doit être une page locale du site (chemin commençant par `/`)

- **Gérer les règles existantes** : Modifiez directement les URLs des cohortes déjà configurées dans le formulaire

- **Réordonner les règles** : Utilisez les flèches haut/bas pour modifier la priorité des règles. Lorsqu'un utilisateur appartient à plusieurs cohortes configurées, la première règle définissant une valeur l'emporte

- **Visualiser toutes les redirections** : Tableau affichant toutes les cohortes configurées avec leurs deux URLs et les actions disponibles

- **Supprimer des règles** : Icône de suppression pour retirer une configuration de cohorte

**Important** : 
- Les cohortes déjà configurées n'apparaissent pas dans la liste déroulante d'ajout pour éviter les doublons, mais restent modifiables dans la section « Règles existantes »
- La page d'accueil permanente ne peut pas pointer vers la racine du site (`/` ou `/index.php`) car cela créerait une boucle de redirection infinie
- Les URLs externes sont refusées pour la page d'accueil permanente (le cœur Moodle nécessite une URL locale)

### Page de configuration par cours

Pour chaque cours disposant d'activités de type "sous-cours", une page de configuration spécifique est accessible depuis le menu d'administration du cours : **Règles de redirection par section**

Cette page permet de :
- Activer ou désactiver la redirection vers la section 1 pour les sous-cours liés
- Sélectionner manuellement le numéro de section pour chaque sous-cours
- Appliquer un numéro de section à tous les sous-cours en une seule action

## 🎬 Scénario d'utilisation

### Scénario 1 : Formation par promotions

**Contexte** : Un organisme de formation gère trois promotions d'apprenants (Promo 2024, Promo 2025, Promo 2026), chacune avec son propre espace de cours.

**Besoin** : Chaque promotion doit être redirigée vers son cours dédié après connexion, sans intervention manuelle.

**Configuration** :
1. Créez trois cohortes dans Moodle (une par promotion)
2. Inscrivez les apprenants dans leur cohorte respective
3. Dans les paramètres du plugin, accédez à **Redirections spécifiques aux cohortes**
4. Configurez chaque cohorte :
   - Promo 2024 → URL de connexion : `/course/view.php?id=10`
   - Promo 2025 → URL de connexion : `/course/view.php?id=11`
   - Promo 2026 → URL de connexion : `/course/view.php?id=12`

**Résultat** : Lorsqu'un apprenant se connecte, il est automatiquement dirigé vers le cours de sa promotion.

### Scénario 2 : Portail entreprise avec page d'accueil personnalisée

**Contexte** : Une entreprise utilise Moodle comme portail de formation. Les employés doivent accéder à un tableau de bord personnalisé qui devient leur page d'accueil permanente, tandis que les administrateurs doivent conserver l'accès au tableau de bord Moodle standard.

**Configuration** :
1. Créez une cohorte « Employés » et inscrivez-y tous les employés
2. Dans **Redirections spécifiques aux cohortes**, configurez la cohorte :
   - URL de redirection après connexion : `/my/courses.php` (ou laissez vide pour le réglage global)
   - URL de la page d'accueil permanente : `/local/entreprise/tableau-bord.php`
3. Décochez l'option "Appliquer la redirection aux administrateurs"

**Résultat** : 
- Après connexion, les employés sont redirigés vers « Mes cours »
- Leur page d'accueil permanente est désormais le tableau de bord entreprise (le logo et le lien « Accueil » y mènent)
- Le tableau de bord Moodle (`/my/`) et « Mes cours » restent accessibles normalement
- Les administrateurs accèdent directement à l'interface Moodle standard

### Scénario 3 : Cours structuré en sous-cours

**Contexte** : Un cours principal contient plusieurs sous-cours, chacun représentant un module de formation. Vous souhaitez que les apprenants accèdent toujours au premier module lorsqu'ils ouvrent un sous-cours.

**Configuration** :
1. Dans le cours principal, accédez à **Règles de redirection par section**
2. Cochez "Forcer la redirection vers la section 1 pour les sous-cours"
3. Enregistrez les paramètres

**Résultat** : Lorsqu'un utilisateur accède à un sous-cours sans préciser de section, il est automatiquement redirigé vers la section 1.

### Scénario 4 : Priorité entre cohortes multiples

**Contexte** : Un utilisateur appartient à deux cohortes configurées : « Tous les employés » (priorité basse) et « Managers » (priorité haute). Chaque cohorte définit une URL de connexion différente.

**Configuration** :
1. Configurez les deux cohortes dans **Redirections spécifiques aux cohortes**
2. Utilisez les flèches de réordonnancement pour placer « Managers » en première position
3. Définissez des URLs différentes pour chaque cohorte

**Résultat** : Lorsque l'utilisateur se connecte, c'est la règle « Managers » (première dans la liste) qui s'applique, car c'est la première à définir une valeur.

## 🛠️ Guide d'utilisation Administrateur

### Installation et activation du plugin

1. Vérifiez que votre version Moodle est 4.1 ou supérieure
2. Copiez les fichiers du plugin dans le dossier `/local/redirectafterlogin/`
3. Accédez à **Administration du site > Notifications**
4. Validez l'installation des tables de base de données
5. Le plugin est maintenant actif par défaut

### Configuration globale du plugin

1. Naviguez vers **Administration du site > Plugins > Plugins locaux > Redirection après connexion**
2. Cochez la case "Activer la redirection" pour permettre au plugin de fonctionner
3. Saisissez l'URL de redirection par défaut dans le champ prévu
4. Ajustez les options d'exclusion pour administrateurs et gestionnaires selon vos besoins
5. Cliquez sur "Enregistrer les modifications"

### Gestion des redirections par cohorte

1. Depuis les paramètres du plugin, cliquez sur **"Redirections spécifiques aux cohortes"**
2. **Pour ajouter une nouvelle cohorte** :
   - Sélectionnez une cohorte dans la liste déroulante
   - Saisissez l'URL de redirection après connexion (ou laissez vide pour le réglage global)
   - Saisissez l'URL de la page d'accueil permanente (optionnel, doit être une page locale du site)
   - Cliquez sur "Ajouter une autre redirection" pour configurer plusieurs cohortes
3. **Pour modifier une cohorte existante** :
   - Les cohortes déjà configurées apparaissent dans la section « Règles existantes »
   - Modifiez directement les URLs dans les champs correspondants
4. **Pour réordonner les règles** :
   - Utilisez les icônes flèche haut / flèche bas pour modifier la priorité
   - La première règle dans la liste a la priorité la plus élevée
5. Validez avec le bouton "Enregistrer les modifications"
6. Consultez le tableau des redirections existantes pour vérifier votre configuration

### Gestion des permissions

Le plugin utilise les capacités standard de Moodle :
- **Configuration du plugin** : Requis pour accéder aux paramètres du plugin et gérer les redirections par cohorte (administrateurs et gestionnaires)
- **Mise à jour du cours** : Requis pour configurer les règles de redirection par section dans un cours

### Maintenance et mises à jour

- **Sauvegarde** : Avant toute mise à jour, sauvegardez votre base de données Moodle
- **Désactivation temporaire** : Décochez "Activer la redirection" pour suspendre temporairement le plugin sans le désinstaller
- **Suppression** : Pour désinstaller, supprimez le dossier du plugin puis exécutez les notifications Moodle pour nettoyer la base de données
- **Invalidation du cache** : Le cache des règles est automatiquement invalidé lors de la modification des cohortes. Pour forcer une purge manuelle, allez dans **Administration du site > Développement > Purger tous les caches**

## 📖 Guide d'utilisation (Enseignant/Formateur)

### 1. Accéder aux paramètres de redirection par cours

Si vous êtes enseignant ou gestionnaire d'un cours contenant des activités de type "sous-cours", vous pouvez configurer des règles de redirection spécifiques :

1. Connectez-vous à Moodle avec vos identifiants
2. Accédez au cours que vous souhaitez configurer
3. Dans le menu d'administration du cours (généralement dans la colonne de gauche ou via l'engrenage), recherchez l'option **"Règles de redirection par section"**
4. Cliquez sur ce lien pour accéder à la page de configuration

### 2. Activer la redirection vers les sections

Une fois sur la page de configuration :

1. Cochez la case **"Forcer la redirection vers la section 1 pour les sous-cours"** pour activer la fonctionnalité
2. Cette option garantit que les utilisateurs accédant à un sous-cours sans section spécifiée seront dirigés vers la première section

### 3. Configurer les sections pour chaque sous-cours

La page affiche la liste des sous-cours liés à votre cours principal :

1. Pour chaque sous-cours listé, un menu déroulant vous permet de sélectionner le numéro de section vers lequel rediriger les utilisateurs
2. Par défaut, la section 1 est sélectionnée
3. Vous pouvez choisir une section différente selon vos besoins pédagogiques

### 4. Appliquer une section à tous les sous-cours

Pour gagner du temps lors de la configuration :

1. Utilisez le menu déroulant **"Appliquer une section à tous les sous-cours"**
2. Sélectionnez le numéro de section souhaité
3. Cliquez sur le bouton **"Appliquer à tous"**
4. Cette action appliquera le même numéro de section à l'ensemble des sous-cours listés

### 5. Enregistrer vos modifications

1. Après avoir configuré vos règles, cliquez sur le bouton **"Enregistrer les modifications"** en bas de page
2. Un message de confirmation apparaîtra pour valider l'enregistrement
3. Les règles sont immédiatement actives pour tous les utilisateurs du cours

### Astuces et recommandations

- **Testez votre configuration** : Après avoir configuré les redirections, connectez-vous avec un compte test pour vérifier que la redirection fonctionne comme attendu
- **Communiquez avec les apprenants** : Informez vos apprenants du fonctionnement des redirections pour éviter toute confusion lors de leur première connexion
- **Vérifiez les sections existantes** : Assurez-vous que les sections que vous sélectionnez existent bien dans chaque sous-cours avant d'enregistrer
- **Utilisez la fonction "Appliquer à tous"** : Si tous vos sous-cours ont la même structure, cette fonction vous fera gagner un temps considérable
- **Échappatoire pour la page d'accueil** : Si vous avez configuré une page d'accueil permanente par cohorte, les utilisateurs peuvent ajouter `?nohomeredirect=1` à n'importe quelle URL pour suspendre temporairement cette fonctionnalité pendant leur session

### Avertissements

- La redirection ne s'applique que si l'URL d'accès au cours ne contient pas déjà un paramètre de section
- Si une section spécifiée est supprimée ou masquée, la redirection peut échouer
- Les administrateurs et gestionnaires peuvent être exclus des redirections selon la configuration globale du plugin
- La page d'accueil permanente ne peut pas pointer vers la racine du site (`/` ou `/index.php`) car cela créerait une boucle de redirection
- Les URLs externes sont refusées pour la page d'accueil permanente

## 🔐 Permissions détaillées

| Permission | Description fonctionnelle | Rôles concernés |
|------------|---------------------------|-----------------|
| **Configuration du plugin** | Permet d'accéder aux paramètres globaux du plugin et de gérer les redirections par cohorte | Administrateur, Gestionnaire |
| **Mise à jour du cours** | Permet de configurer les règles de redirection par section dans un cours spécifique | Gestionnaire de cours, Éditeur, Enseignant |
| **Accès aux cohortes** | Nécessaire pour visualiser et sélectionner les cohortes dans l'interface de mapping | Administrateur, Gestionnaire |

**Notes sur les permissions** :
- Les utilisateurs sans les permissions appropriées ne verront pas les options de configuration du plugin
- Les règles de redirection s'appliquent à tous les utilisateurs, mais seuls les rôles autorisés peuvent les configurer
- Les options d'exclusion (administrateurs/gestionnaires) permettent de contourner les redirections pour certains rôles même s'ils y sont normalement soumis
- Depuis la version 2025040307, les gestionnaires peuvent configurer le plugin sans nécessiter les droits d'administrateur du site grâce à la capacité dédiée

## 📝 Changelog

### Version 2026091001

- **Page d'accueil permanente par cohorte** : Nouvelle fonctionnalité permettant de définir une page d'accueil personnalisée qui remplace durablement la page d'accueil du site pour les membres d'une cohorte. Le logo, le lien de navigation « Accueil » et la racine du site mènent tous à cette page, tandis que le tableau de bord et « Mes cours » restent accessibles normalement, sans boucle de redirection

- **Deux URLs par cohorte** : Chaque cohorte peut maintenant avoir deux URLs indépendantes : une URL de redirection après connexion (appliquée une seule fois) et une URL de page d'accueil permanente (appliquée durablement)

- **Priorité des règles configurable** : Nouvelle interface permettant de réordonner les règles de cohorte via des flèches haut/bas. Lorsqu'un utilisateur appartient à plusieurs cohortes configurées, la première règle définissant une valeur l'emporte

- **Modification des règles existantes** : Les cohortes déjà configurées peuvent maintenant être modifiées directement dans le formulaire, sans avoir à les supprimer et recréer

- **Échappatoire de session** : Ajout du paramètre URL `?nohomeredirect=1` permettant de suspendre la page d'accueil personnalisée pour le reste de la session et de rétablir le comportement global du site. Le paramètre `?nohomeredirect=0` réactive la page d'accueil personnalisée

- **Garde-fous sur les URLs** : Validation renforcée empêchant la configuration d'une page d'accueil pointant vers la racine du site (boucle de redirection) ou vers une URL externe

- **Support Moodle 5.1** : Extension du support jusqu'à Moodle 5.1

### Version 2026072000

- **Mise à jour de version** : Passage à la version 2026072000 sans changements fonctionnels. Cette version maintient toutes les fonctionnalités de la version précédente (2025040307) avec la même stabilité et les mêmes capacités.

### Version 2025040307

- **Nouvelle capacité de gestion** : Ajout d'une capacité dédiée permettant aux gestionnaires de configurer les paramètres de redirection et les correspondances de cohortes sans droits d'administrateur du site
- **Accès simplifié pour les gestionnaires** : Les pages de configuration globale et de mapping des cohortes sont désormais accessibles aux utilisateurs disposant de la capacité de gestion du plugin
- **Navigation améliorée** : La page de mapping des cohortes utilise maintenant la mise en page admin standard avec fil d'Ariane et navigation cohérente

### Version 2025040306

- **Support multilingue** : Interface disponible en français et en anglais avec traduction complète de tous les textes
- **Redirection par cohorte** : Possibilité d'associer des URLs de redirection spécifiques à chaque cohorte d'utilisateurs
- **Redirection globale** : Configuration d'une URL de redirection par défaut pour tous les utilisateurs
- **Exclusion des rôles** : Options pour exclure les administrateurs et/ou les gestionnaires des règles de redirection
- **Redirection par section** : Fonctionnalité de redirection automatique vers une section spécifique pour les sous-cours
- **Interface de gestion** : Page dédiée pour visualiser, ajouter et supprimer les mappings de redirection par cohorte
- **Application en masse** : Fonctionnalité pour appliquer un numéro de section à tous les sous-cours en une seule action
- **Respect de la vie privée** : Le plugin ne stocke aucune donnée personnelle, conforme aux exigences RGPD

### Version 2025040305

- **Création des tables de base de données** : Initialisation des tables pour stocker les configurations de redirection par cours et par sous-cours
- **Système de hooks** : Implémentation du hook before_http_headers pour intercepter la navigation vers les cours
- **Observateur d'événements** : Mise en place de l'observateur pour l'événement user_loggedin

## 📧 Contact

- Email : support@elearningtouch.com
- Site web : https://www.elearningtouch.com/