# EduConnect - Plateforme Universitaire Interactive

## Description

EduConnect est une application web complète développée en PHP natif, HTML5, CSS3 et JavaScript, conçue pour faciliter la communication et la gestion académique entre étudiants et enseignants d'une université.

## Fonctionnalités Principales

### Pour les Étudiants
- **Tableau de bord personnalisé** avec statistiques et activités récentes
- **Consultation des cours** par année, semestre, matière et type (CM, TD, TP)
- **Consultation des notes** par session (Contrôle Continu, Session Normale, Session de Rattrapage)
- **Emploi du temps interactif** avec vue calendrier
- **Forum de discussion** par filière avec partage de fichiers
- **Partage de fichiers** entre étudiants de la même filière
- **Notifications automatiques** pour nouveaux cours, notes et horaires
- **Profil utilisateur** avec statistiques personnelles
- **Paramètres personnalisables** (notifications, confidentialité, sécurité)

### Pour les Enseignants
- **Tableau de bord enseignant** avec statistiques de publication
- **Gestion des cours** (publication, modification, suppression)
- **Gestion des notes** (upload, publication automatique aux étudiants)
- **Gestion des emplois du temps** (création, modification d'horaires)
- **Forum de discussion** avec les étudiants de la filière
- **Partage de fichiers** avec les étudiants
- **Notifications automatiques** lors des publications
- **Profil enseignant** avec statistiques détaillées
- **Paramètres avancés** pour la gestion du compte

### Fonctionnalités Innovantes
- **Système de notifications automatiques** en temps réel
- **Interface responsive** adaptée à tous les appareils
- **Système de vérification** des comptes par l'administration
- **Export des données** (notes, emplois du temps) en CSV
- **Sécurité avancée** avec hachage des mots de passe
- **Gestion des fichiers** avec types MIME et tailles
- **Interface moderne** avec Bootstrap 5 et Font Awesome

## Structure du Projet

```
educonnect/
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── main.js
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   └── database.php
├── includes/
│   └── functions.php
├── student/
│   ├── dashboard.php
│   ├── courses.php
│   ├── grades.php
│   ├── schedule.php
│   ├── forum.php
│   ├── files.php
│   ├── profile.php
│   └── settings.php
├── teacher/
│   ├── dashboard.php
│   ├── courses.php
│   ├── grades.php
│   ├── schedule.php
│   ├── forum.php
│   ├── files.php
│   ├── profile.php
│   └── settings.php
├── admin/
│   ├── index.php
│   └── verify_user.php
├── ajax/
│   ├── mark_notification_read.php
│   ├── delete_course.php
│   ├── delete_grades.php
│   ├── delete_shared_file.php
│   ├── delete_schedule.php
│   └── get_notifications.php
├── export/
│   ├── grades.php
│   └── schedule.php
├── uploads/
│   ├── courses/
│   ├── grades/
│   ├── shared_files/
│   ├── forum/
│   └── payment_receipts/
├── index.php
├── download.php
└── README.md
```

## Installation

### Prérequis
- **WAMP/XAMPP** avec PHP 7.4+ et MySQL 5.7+
- **Navigateur web** moderne (Chrome, Firefox, Safari, Edge)

### Étapes d'installation

1. **Télécharger le projet**
   ```bash
   # Extraire le fichier ZIP dans le dossier www de WAMP
   ```

2. **Configurer la base de données**
   - Ouvrir phpMyAdmin
   - Créer une nouvelle base de données nommée `educonnect`
   - Importer le fichier SQL (les tables seront créées automatiquement)

3. **Configurer la connexion**
   - Modifier le fichier `config/database.php` si nécessaire
   - Vérifier les paramètres de connexion MySQL

4. **Créer les dossiers d'upload**
   ```bash
   mkdir uploads/courses
   mkdir uploads/grades
   mkdir uploads/shared_files
   mkdir uploads/forum
   mkdir uploads/payment_receipts
   ```

5. **Démarrer WAMP**
   - Lancer WAMP Server
   - Accéder à `http://localhost/educonnect`

## Configuration

### Base de données
Le fichier `config/database.php` contient la configuration de connexion :
```php
$host = 'localhost';
$dbname = 'educonnect';
$username = 'root';
$password = '';
```

### Filières disponibles
- Informatique
- Mathématiques
- Physique
- Chimie
- Biologie
- Économie
- Droit
- Lettres

## Utilisation

### Première connexion
1. **Inscription** : Créer un compte étudiant ou enseignant
2. **Vérification** : Attendre la vérification par l'administration
3. **Connexion** : Se connecter avec les identifiants

### Pour les étudiants
1. Consulter le tableau de bord pour voir les activités récentes
2. Naviguer dans les cours par filière et semestre
3. Consulter les notes par session
4. Participer au forum de la filière
5. Partager des fichiers avec les autres étudiants

### Pour les enseignants
1. Publier des cours avec fichiers joints
2. Uploader et publier les notes des étudiants
3. Gérer l'emploi du temps de la filière
4. Interagir avec les étudiants via le forum
5. Partager des ressources pédagogiques

## Sécurité

- **Hachage des mots de passe** avec `password_hash()`
- **Validation des entrées** avec `sanitizeInput()`
- **Protection CSRF** avec tokens de session
- **Vérification des permissions** pour chaque action
- **Upload sécurisé** avec validation des types de fichiers

## Technologies Utilisées

- **Backend** : PHP 7.4+ (natif)
- **Frontend** : HTML5, CSS3, JavaScript (ES6+)
- **Framework CSS** : Bootstrap 5.3.0
- **Icônes** : Font Awesome 6.0.0
- **Base de données** : MySQL 5.7+
- **Serveur** : Apache (WAMP/XAMPP)

## Fonctionnalités Avancées

### Système de notifications
- Notifications automatiques lors de nouvelles publications
- Notifications push dans le navigateur
- Historique des notifications avec marquage lu/non lu

### Gestion des fichiers
- Upload sécurisé avec validation des types
- Prévisualisation des fichiers
- Gestion des tailles et formats
- Téléchargement avec contrôle d'accès

### Interface responsive
- Design adaptatif pour mobile, tablette et desktop
- Navigation intuitive avec menus contextuels
- Animations et transitions fluides

## Support et Maintenance

### Logs et débogage
- Messages d'erreur détaillés en mode développement
- Logs des actions utilisateur
- Monitoring des performances

### Sauvegarde
- Export des données utilisateur
- Sauvegarde automatique de la base de données
- Gestion des versions

## Contribution

Ce projet est développé pour une utilisation universitaire. Pour toute modification ou amélioration :

1. Tester les modifications en local
2. Vérifier la compatibilité avec les navigateurs
3. Documenter les changements
4. Sauvegarder avant déploiement

## Licence

Projet développé pour usage éducatif et universitaire.

---

**EduConnect** - Révolutionnant l'expérience éducative numérique