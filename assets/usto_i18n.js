/* USTO Learning v2 — Bilingual FR / EN Internationalization Engine */
(function () {
  if (window.__USTO_I18N_INIT__) return;
  window.__USTO_I18N_INIT__ = true;

  const LANG_KEY = 'usto_lang';
  const SUPPORTED = ['fr', 'en'];

  function getSavedLang() {
    try {
      const v = String(localStorage.getItem(LANG_KEY) || 'fr').toLowerCase();
      return SUPPORTED.includes(v) ? v : 'fr';
    } catch {
      return 'fr';
    }
  }

  let currentLang = getSavedLang();
  document.documentElement.lang = currentLang;

  // Exact French -> English UI Dictionary (across Auth, Student, Teacher, Admin & Shared UI)
  const DICT = {
    // Document Titles
    'Connexion - USTO Learning': 'Sign In - USTO Learning',
    'Inscription - USTO Learning': 'Register - USTO Learning',
    'Espace Étudiant - USTO Learning': 'Student Portal - USTO Learning',
    'Espace Administrateur - USTO Learning': 'Admin Console - USTO Learning',
    'Tableau de bord Enseignant - USTO Learning': 'Teacher Dashboard - USTO Learning',
    'USTO Learning – Tableau de bord enseignant': 'USTO Learning – Teacher Dashboard',
    'Mes Cours & Modules - USTO Learning': 'My Courses & Modules - USTO Learning',
    'USTO Learning – Mes Cours & Modules': 'USTO Learning – My Courses & Modules',
    'Calendrier Académique - USTO Learning': 'Academic Calendar - USTO Learning',
    'USTO Learning – Calendrier académique': 'USTO Learning – Academic Calendar',
    'Emplois du temps - USTO Learning': 'Timetables - USTO Learning',
    'USTO Learning – Emplois du temps': 'USTO Learning – Timetables',
    'Annonces - USTO Learning': 'Announcements - USTO Learning',
    'USTO Learning – Annonces': 'USTO Learning – Announcements',

    // Language Switcher
    'Langue de la plateforme': 'Platform language',
    'Choisir entre Français (FR) et Anglais (EN)': 'Choose between French (FR) and English (EN)',
    'Langue': 'Language',
    'Français': 'French',
    'Anglais': 'English',

    // Common Brand & Auth
    'Apprendre • Partager • Réussir': 'Learn • Share • Succeed',
    'Bienvenue sur votre plateforme': 'Welcome to your',
    "d'apprentissage USTO Learning.": 'USTO Learning platform.',
    'Connectez-vous pour accéder à vos': 'Sign in to access your',
    'cours et ressources pédagogiques.': 'courses and learning resources.',
    "Créez votre compte pour accéder à toutes les fonctionnalités de la plateforme et profiter d'une expérience d'apprentissage interactive et flexible.": 'Create your account to access all platform features and enjoy an interactive, flexible learning experience.',
    "Aucun compte administrateur n'est encore configuré dans la base. Créez le premier compte Super Administrateur sécurisé pour démarrer.": 'No administrator account is configured yet. Create the first secure Super Administrator account to get started.',
    'Connexion': 'Sign In',
    'Connectez-vous à votre espace personnel': 'Sign in to your personal workspace',
    'Inscription': 'Sign Up',
    'Choisissez votre profil et remplissez le formulaire': 'Choose your profile and fill in the form',
    'Cours en ligne': 'Online courses',
    'Espace éducatif': 'Learning hub',
    'Apprentissage': 'Learning',
    'Accès aux cours': 'Course access',
    'Suivi progression': 'Progress tracking',
    'Ressources': 'Resources',
    'Étudiant': 'Student',
    'Enseignant': 'Teacher',
    'Admin': 'Admin',
    'Administrateur': 'Administrator',
    'Super Administrateur': 'Super Administrator',
    'Administrateur secondaire': 'Secondary Administrator',
    'Administration USTO': 'USTO Administration',
    'Espace Étudiant': 'Student Portal',
    'Espace Enseignant': 'Teacher Portal',
    'USTO Learning · Espace Étudiant': 'USTO Learning · Student Portal',
    'Matricule du bac': 'Baccalaureate ID',
    'Matricule BAC': 'Baccalaureate ID',
    'Matricule enseignant': 'Teacher ID',
    'Identifiant administrateur': 'Administrator username',
    'Identifiant': 'Username',
    'Mot de passe': 'Password',
    'Confirmer le mot de passe': 'Confirm password',
    'Se connecter': 'Sign in',
    "S'inscrire": 'Sign up',
    "Vous n'avez pas de compte ?": "Don't have an account?",
    'Déjà un compte ?': 'Already have an account?',
    'Identifiant ou mot de passe incorrect.': 'Invalid username or password.',
    'Nom': 'Last name',
    'Prénom': 'First name',
    'Date de naissance': 'Date of birth',
    'Lieu de naissance': 'Place of birth',
    'Spécialité (optionnel)': 'Specialty (optional)',
    'Email': 'Email',
    'Adresse e-mail': 'Email address',
    'E-mail': 'Email',
    'Initialisation du Super Administrateur': 'Super Administrator Setup',
    'Créer le Super Administrateur': 'Create Super Administrator',
    'E-mail institutionnel': 'Institutional email',
    'Identifiant (ex. admin)': 'Username (e.g. admin)',
    'Mot de passe fort (8+ car.)': 'Strong password (8+ chars)',
    'Confirmer mot de passe': 'Confirm password',
    'Envoi en cours...': 'Sending...',
    'Le mot de passe doit contenir au moins 8 caractères.': 'Password must contain at least 8 characters.',
    'Les deux mots de passe ne correspondent pas.': 'Passwords do not match.',

    // Sidebar & Topbar Navigation
    'Tableau de bord': 'Dashboard',
    'Tableau de bord administrateur': 'Administrator Dashboard',
    'Explorer les modules': 'Explore Modules',
    'Mes Ressources': 'My Resources',
    'Mes Modules & Cours': 'My Modules & Courses',
    'Mes Cours & Modules': 'My Courses & Modules',
    'Calendrier': 'Calendar',
    'Calendrier Académique': 'Academic Calendar',
    'Mon Calendrier': 'My Calendar',
    'Emploi du temps': 'Timetable',
    'Emplois du temps': 'Timetables',
    'Emplois du temps (PDF)': 'Timetables (PDF)',
    'Emplois du temps PDF': 'PDF Timetables',
    'Emplois du temps PDF disponibles': 'Available PDF Timetables',
    'Annonces': 'Announcements',
    'Gestion des étudiants': 'Student Management',
    'Gestion des enseignants': 'Teacher Management',
    "Demandes d'inscription": 'Registration Requests',
    'Gestion des administrateurs': 'Admin Management',
    'Spécialités et modules': 'Specialties & Modules',
    'Spécialités & Modules': 'Specialties & Modules',
    'Gestion des cours': 'Course Management',
    'Statistiques': 'Statistics',
    'Statistiques de la plateforme': 'Platform Statistics',
    'Journal des activités': 'Activity Logs',
    'Sécurité et paramètres': 'Security & Settings',
    'Sécurité & paramètres': 'Security & Settings',
    'Mon profil': 'My Profile',
    'Mon profil administrateur': 'My Administrator Profile',
    'Profil & Paramètres': 'Profile & Settings',
    'Profil, Paramètres & Sécurité': 'Profile, Settings & Security',
    'Paramètres': 'Settings',
    'Déconnexion': 'Sign Out',
    'Menu': 'Menu',
    'Ouvrir le menu': 'Open menu',
    'Effacer la recherche': 'Clear search',
    'Mode Clair / Sombre': 'Light / Dark Mode',
    'Activer / désactiver le son des notifications': 'Toggle notification sound',
    'Demandes en attente': 'Pending requests',
    "Voir les annonces de l'administration": 'View administration announcements',

    // Search Placeholders
    'Rechercher...': 'Search...',
    'Rechercher un cours, un module, un enseignant...': 'Search a course, module, or teacher...',
    'Rechercher un module, une spécialité ou un enseignant...': 'Search a module, specialty, or teacher...',
    'Rechercher une ressource, un cours ou un TP...': 'Search a resource, course, or assignment...',
    'Rechercher un emploi du temps par spécialité, année ou fichier PDF...': 'Search a timetable by specialty, year, or PDF file...',
    'Rechercher une annonce, un module, un auteur...': 'Search an announcement, module, or author...',
    'Rechercher un module, cours, TP ou étudiant...': 'Search a module, course, assignment, or student...',
    'Rechercher par spécialité, année, titre ou fichier PDF...': 'Search by specialty, year, title, or PDF file...',
    'Rechercher dans mes annonces...': 'Search my announcements...',
    'Rechercher un étudiant (nom, e-mail, matricule BAC)...': 'Search a student (name, email, Baccalaureate ID)...',
    'Rechercher un enseignant (nom, e-mail, ID)...': 'Search a teacher (name, email, ID)...',
    'Rechercher une demande (nom, e-mail, matricule)...': 'Search a request (name, email, ID)...',
    'Rechercher un administrateur...': 'Search an administrator...',
    'Rechercher une faculté, département, spécialité ou module...': 'Search a faculty, department, specialty, or module...',
    'Rechercher un cours, module, enseignant ou fichier...': 'Search a course, module, teacher, or file...',
    'Rechercher un emploi du temps PDF...': 'Search a PDF timetable...',
    'Rechercher une annonce...': 'Search an announcement...',
    'Filtrer le journal (admin, action, cible, détails)...': 'Filter logs (admin, action, target, details)...',

    // Student Dashboard & Sections
    'Retrouvez rapidement uniquement les modules auxquels vous êtes inscrit': 'Quickly find only the modules you are enrolled in',
    'Modules inscrits': 'Enrolled modules',
    'Cours accessibles': 'Accessible courses',
    'Événements à venir': 'Upcoming events',
    'Mes modules inscrits': 'My enrolled modules',
    "Explorer d'autres modules →": 'Explore more modules →',
    'Calendrier →': 'Calendar →',
    'Prochains événements': 'Upcoming events',
    'Derniers cours de mes modules': 'Latest lessons in my modules',
    'Toutes mes ressources →': 'All my resources →',
    'Filtrez par faculté, département, système et spécialité puis cliquez sur « Inscrire » pour accéder à un module': 'Filter by faculty, department, system, and specialty then click "Enroll" to access a module',
    'Catalogue des modules': 'Module catalog',
    'Réinitialiser les filtres': 'Reset filters',
    'Réinitialiser': 'Reset',
    'Supports de cours de vos modules inscrits': 'Course materials from your enrolled modules',
    'Examens, tests, devoirs et événements': 'Exams, quizzes, assignments, and events',
    'Consultez et téléchargez les emplois du temps PDF par année, spécialité et semestre (Impair / Pair)': 'View and download PDF timetables by year, specialty, and semester (Odd / Even)',
    'Emplois disponibles': 'Available timetables',
    'Semestre Impair': 'Odd Semester',
    'Semestre Pair': 'Even Semester',
    'Spécialités': 'Specialties',
    'Tous': 'All',
    'Toutes': 'All',
    "Annonces de l'administration et de vos enseignants": 'Announcements from administration and your teachers',
    'Total annonces': 'Total announcements',
    'Prioritaires / Épinglées': 'Priority / Pinned',
    'Liées à un module': 'Module-related',
    'Épinglées': 'Pinned',
    'Importantes / Urgentes': 'Important / Urgent',
    'Mes modules': 'My modules',
    "Informations de votre compte étudiant et préférences d'affichage": 'Your student account info and display preferences',
    "Paramètres de l'interface": 'Interface settings',
    'Mode sombre': 'Dark mode',
    "Adapter l'apparence de votre espace étudiant": 'Adapt your student workspace appearance',
    "Adapter les couleurs de l'espace enseignant": 'Adapt teacher workspace colors',
    'Sons de notification': 'Notification sounds',
    'Son des notifications': 'Notification sound',
    'Jouer un signal sonore lors des alertes et actions importantes': 'Play a sound alert for important notifications and actions',
    'Alerte sonore lors des nouvelles annonces': 'Audio alert for new announcements',
    'Sécurité': 'Security',
    'Modifiez votre mot de passe ci-dessous. Votre mot de passe actuel est vérifié avant toute mise à jour, et vos autres sessions actives seront déconnectées automatiquement.': 'Update your password below. Your current password is verified before any update, and your other active sessions will be signed out automatically.',
    'Sécurité — Modifier mon mot de passe': 'Security — Change my password',
    'Pour votre sécurité, saisissez votre mot de passe actuel. Après modification, vos autres sessions actives seront automatiquement déconnectées.': 'For your security, enter your current password. After changing it, your other active sessions will be automatically signed out.',
    'Mot de passe actuel': 'Current password',
    'Nouveau mot de passe': 'New password',
    'Confirmer le nouveau mot de passe': 'Confirm new password',
    'Saisissez votre mot de passe actuel': 'Enter your current password',
    'Minimum 8 caractères sécurisés': 'Minimum 8 secure characters',
    'Confirmez votre nouveau mot de passe': 'Confirm your new password',
    'Retapez le nouveau mot de passe': 'Re-enter your new password',
    'Confirmer le nouveau mot de passe': 'Confirm new password',
    'Mettre à jour mon mot de passe': 'Update my password',
    'Mettre à jour le mot de passe': 'Update password',
    '8 caractères minimum': 'At least 8 characters',
    '1 lettre majuscule (A-Z)': '1 uppercase letter (A-Z)',
    '1 lettre minuscule (a-z)': '1 lowercase letter (a-z)',
    '1 chiffre (0-9)': '1 number (0-9)',
    '1 caractère spécial (!@#$...)': '1 special character (!@#$...)',

    // Academic Hierarchy & Filters
    'Faculté': 'Faculty',
    'Département': 'Department',
    'Système': 'System',
    'Année': 'Year',
    'Spécialité': 'Specialty',
    'Modules': 'Modules',
    'Facultés': 'Faculties',
    'Départements': 'Departments',
    'Semestre': 'Semester',
    'Inscrit': 'Enrolled',
    'Inscrire': 'Enroll',
    'Désinscrire': 'Unenroll',
    'Ouvrir': 'Open',
    'Accès libre sans clé': 'Open access (no key required)',
    'Clé requise': 'Key required',
    "Inscription au module": 'Module Enrollment',
    'Nom du module': 'Module name',
    "Clé d'inscription": 'Enrollment key',
    "Saisissez la clé donnée par l'enseignant": 'Enter the key provided by the teacher',
    'Créé par :': 'Created by:',

    // Student Resources / Quiz / TP
    'Cours': 'Courses',
    'Devoirs / TP': 'Assignments / Labs',
    'Quiz / QCM': 'Quizzes / MCQs',
    'Étudiants inscrits': 'Enrolled students',
    'Valider mes réponses': 'Submit answers',
    'Remettre un devoir': 'Submit assignment',
    'Déposer mon TP': 'Submit my lab work',
    'Aperçu': 'Preview',
    'Aperçu PDF': 'PDF Preview',
    'Aperçu du support': 'Material Preview',
    'Télécharger': 'Download',
    'Télécharger PDF': 'Download PDF',
    'Télécharger le fichier': 'Download file',

    // Teacher Portal
    'Bienvenue sur votre espace enseignant': 'Welcome to your teacher workspace',
    'Supports publiés': 'Published materials',
    'Annonces admin': 'Admin announcements',
    'Mes modules récents': 'My recent modules',
    'Gérer mes modules': 'Manage my modules',
    "Annonces de l'administration": 'Administration announcements',
    'Tout voir': 'View all',
    'Voir le calendrier': 'View calendar',
    'Aucun module créé pour le moment. Cliquez sur « Gérer mes modules ».': 'No modules created yet. Click "Manage my modules".',
    'Aucune annonce administrative.': 'No administrative announcements.',
    'Aucun événement à venir.': 'No upcoming events.',
    'Gérez vos modules, cours, devoirs/TP, quiz QCM et la liste des étudiants inscrits': 'Manage your modules, courses, assignments, MCQ quizzes, and enrolled students',
    'Sélectionnez une spécialité': 'Select a specialty',
    'Mes modules (spécialité)': 'My modules (specialty)',
    'Créer module': 'Create module',
    'Créer un module': 'Create a module',
    'Modifier le module': 'Edit module',
    'Sélectionnez ou créez un module': 'Select or create a module',
    'Modifier module': 'Edit module',
    'Supprimer module': 'Delete module',
    'Titre du cours': 'Course title',
    'Fichier (PDF, Word, PPT, MP4 ou MP3)': 'File (PDF, Word, PPT, MP4 or MP3)',
    'Déposer le cours': 'Upload course',
    'Titre du Devoir / TP': 'Assignment / Lab title',
    'Consignes (optionnel)': 'Instructions (optional)',
    'Date limite': 'Deadline',
    'Publier TP': 'Publish assignment',
    'Évaluations QCM du module': 'Module MCQ assessments',
    'Les étudiants inscrits répondent en ligne et obtiennent leur note immédiatement.': 'Enrolled students take the quiz online and receive their score immediately.',
    'Créer un Quiz / QCM': 'Create a Quiz / MCQ',
    'Titre du module': 'Module title',
    '(optionnelle)': '(optional)',
    'Si vous définissez une clé, les étudiants devront la saisir pour s\'inscrire à ce module. Laissez vide pour un module en accès libre.': 'If you set a key, students must enter it to enroll in this module. Leave empty for open access.',
    'Titre du Quiz': 'Quiz title',
    'Durée en minutes (0 = illimitée)': 'Duration in minutes (0 = unlimited)',
    'Ajouter une question': 'Add a question',
    'Publier le Quiz': 'Publish Quiz',
    'Nom & Prénom': 'Full Name',
    'Matricule': 'ID',
    'Inscrit le': 'Enrolled on',
    'Action': 'Action',
    'Actions': 'Actions',
    'Fichier remis': 'Submitted file',
    'Date': 'Date',

    // Calendar
    'Gérez vos devoirs, examens et événements': 'Manage your assignments, exams, and events',
    'Mois': 'Month',
    'Semaine': 'Week',
    'Jour': 'Day',
    "Aujourd'hui": 'Today',
    'Ajouter un Événement': 'Add Event',
    'Nouvel événement': 'New event',
    'Modifier l\'événement': 'Edit event',
    'Voir tout': 'View all',
    'Légende': 'Legend',
    'Test': 'Test',
    'Examen': 'Exam',
    'Devoir': 'Assignment',
    'Événement': 'Event',
    'Astuce': 'Tip',
    'Cliquez sur un événement pour le modifier ou double-cliquez sur une date pour en créer un nouveau.': 'Click an event to edit it or double-click a date to create a new one.',
    'Titre': 'Title',
    'Type': 'Type',
    'Début': 'Start',
    'Fin': 'End',
    'Lieu': 'Location',
    'Module concerné (optionnel)': 'Related module (optional)',
    'Tous les étudiants (Événement général)': 'All students (General event)',
    'Notes': 'Notes',
    'Ajoutez vos notes ici...': 'Add your notes here...',
    'Journée': 'All day',

    // Calendar Month & Day names
    'Janvier': 'January', 'Février': 'February', 'Mars': 'March', 'Avril': 'April',
    'Mai': 'May', 'Juin': 'June', 'Juillet': 'July', 'Août': 'August',
    'Septembre': 'September', 'Octobre': 'October', 'Novembre': 'November', 'Décembre': 'December',
    'Jan.': 'Jan', 'Fév.': 'Feb', 'Avr.': 'Apr', 'Juil.': 'Jul', 'Sept.': 'Sep', 'Oct.': 'Oct', 'Nov.': 'Nov', 'Déc.': 'Dec',
    'Dim': 'Sun', 'Lun': 'Mon', 'Mar': 'Tue', 'Mer': 'Wed', 'Jeu': 'Thu', 'Ven': 'Fri', 'Sam': 'Sat',
    'Dimanche': 'Sunday', 'Lundi': 'Monday', 'Mardi': 'Tuesday', 'Mercredi': 'Wednesday',
    'Jeudi': 'Thursday', 'Vendredi': 'Friday', 'Samedi': 'Saturday',

    // Announcements Page (Teacher & Admin)
    'Publiez des annonces pour vos étudiants et consultez celles de l\'administration': 'Publish announcements for your students and read administration updates',
    'Mes publications': 'My posts',
    'Mes annonces': 'My announcements',
    'Administration': 'Administration',
    'Nouvelle annonce': 'New announcement',
    "Modifier l'annonce": 'Edit announcement',
    'Normale': 'Normal',
    'Importante': 'Important',
    'Urgente': 'Urgent',
    'Tous les modules': 'All modules',
    'Destinataires / Module concerné': 'Audience / Related module',
    'Tous les étudiants (Annonce générale)': 'All students (General announcement)',
    'Importance': 'Priority',
    'Contenu': 'Content',
    'Rédigez votre annonce...': 'Write your announcement...',
    'Épingler en haut de la liste': 'Pin to top of list',
    'Publier': 'Publish',
    'Inscrits au module': 'Enrolled in module',
    'Tous les étudiants': 'All students',

    // Timetables
    'Consultez, prévisualisez et téléchargez les emplois du temps PDF par année, spécialité et semestre (Impair / Pair)': 'View, preview, and download PDF timetables by year, specialty, and semester (Odd / Even)',
    'Emplois publiés': 'Published timetables',
    'Déposez un emploi du temps PDF pour chaque année selon la spécialité et le semestre (Impair / Pair)': 'Upload a PDF timetable for each academic year by specialty and semester (Odd / Even)',
    'Déposer / Mettre à jour un emploi du temps PDF': 'Upload / Update a PDF timetable',
    'Semestre Impair (S1 / S3 / S5)': 'Odd Semester (S1 / S3 / S5)',
    'Semestre Pair (S2 / S4 / S6)': 'Even Semester (S2 / S4 / S6)',
    'Titre personnalisé (optionnel)': 'Custom title (optional)',
    'Fichier PDF (max 30 Mo)': 'PDF file (max 30 MB)',
    'Publier le PDF': 'Publish PDF',
    'Emplois du temps publiés': 'Published timetables',
    'Toutes les années': 'All years',
    'Tous les semestres': 'All semesters',
    'Spécialité & Parcours': 'Specialty & Track',
    'Titre & Fichier PDF': 'Title & PDF File',
    'Mis à jour': 'Updated',

    // Admin Console
    'Supervision globale des utilisateurs, facultés, cours et sécurité': 'Global oversight of users, faculties, courses, and security',
    'Étudiants activés': 'Active students',
    'Enseignants activés': 'Active teachers',
    'Cours publiés': 'Published courses',
    'Comptes récents': 'Recent accounts',
    'Gérer les étudiants →': 'Manage students →',
    'Utilisateur': 'User',
    'Rôle': 'Role',
    'Statut': 'Status',
    'Ajout': 'Added',
    'Détails': 'Details',
    'Activités récentes': 'Recent activity',
    'Journal complet →': 'Full log →',
    'Examiner →': 'Review →',
    'Actions rapides': 'Quick actions',
    'Valider inscriptions': 'Validate registrations',
    'Administrateurs': 'Administrators',
    'Consulter, filtrer, ajouter, modifier, activer/désactiver et réinitialiser les mots de passe': 'View, filter, add, edit, activate/deactivate, and reset passwords',
    'Comptes étudiants': 'Student accounts',
    'Nouvel étudiant': 'New student',
    'Comptes enseignants': 'Teacher accounts',
    'Nouvel enseignant': 'New teacher',
    'Actualiser': 'Refresh',
    'Tous les statuts': 'All statuses',
    'Activés': 'Active',
    'En attente': 'Pending',
    'Désactivés': 'Disabled',
    'Refusés': 'Rejected',
    'Activé': 'Active',
    'Désactivé': 'Disabled',
    'Refusé': 'Rejected',
    'Toutes les spécialités': 'All specialties',
    'Naissance': 'Birth',
    'ID enseignant': 'Teacher ID',
    'Examinez chaque dossier complet puis acceptez, refusez ou gérez les comptes inscrits': 'Review each complete application then approve, reject, or manage registered accounts',
    'Total dossiers': 'Total applications',
    'Acceptés / Actifs': 'Approved / Active',
    'Refusés / Désactivés': 'Rejected / Disabled',
    "Dossiers d'inscription": 'Registration files',
    'Étudiants et enseignants': 'Students & teachers',
    'Étudiants': 'Students',
    'Enseignants': 'Teachers',
    'Candidat': 'Applicant',
    'Spécialité / Infos': 'Specialty / Info',
    'Statut & Décision': 'Status & Decision',
    'Créez des administrateurs secondaires et attribuez leurs permissions vérifiées côté serveur': 'Create secondary administrators and assign server-verified permissions',
    "Équipe d'administration": 'Administration team',
    'Nouvel administrateur secondaire': 'New secondary administrator',
    'Niveau': 'Level',
    'Permissions accordées': 'Granted permissions',
    'Tout cocher': 'Select all',
    'Tout décocher': 'Deselect all',
    'Contrôle du nombre maximal (0 = illimité)': 'Maximum count control (0 = unlimited)',
    'Max facultés': 'Max faculties',
    'Max départements / faculté': 'Max departments / faculty',
    'Max spécialités / année': 'Max specialties / year',
    'Appliquer': 'Apply',
    'Arborescence académique': 'Academic structure',
    'Ajouter une faculté': 'Add faculty',
    "Supervisez les supports pédagogiques, filtrez par spécialité/enseignant et activez ou désactivez l'accès étudiant": 'Oversee teaching materials, filter by specialty/teacher, and enable or disable student access',
    'Cours déposés': 'Uploaded courses',
    'Cours actifs': 'Active courses',
    'Cours désactivés': 'Disabled courses',
    'Catalogue des cours déposés': 'Uploaded courses catalog',
    'Tous les enseignants': 'All teachers',
    'Actifs': 'Active',
    'Cours & Fichier': 'Course & File',
    'Parcours académique': 'Academic track',
    'Module & Enseignant': 'Module & Teacher',
    'Métadonnées': 'Metadata',
    'Publiez et modérez les annonces destinées aux étudiants et aux enseignants': 'Publish and moderate announcements for students and teachers',
    'Annonces publiées': 'Published announcements',
    'Visibles étudiants': 'Visible to students',
    'Visibles enseignants': 'Visible to teachers',
    'Tous les destinataires': 'All audiences',
    'Toutes importances': 'All priorities',
    'Annonce': 'Announcement',
    'Destinataires': 'Audience',
    'Les étudiants': 'Students',
    'Les enseignants': 'Teachers',
    'Étudiants et enseignants': 'Students & teachers',
    'Indicateurs calculés en temps réel depuis la base MySQL usto_learning_v2': 'Real-time metrics calculated from the usto_learning_v2 MySQL database',
    'Étudiants (actifs / total)': 'Students (active / total)',
    'Enseignants (actifs / total)': 'Teachers (active / total)',
    'Modules & Cours actifs': 'Active Modules & Courses',
    'Inscriptions modules & Quiz': 'Module enrollments & Quizzes',
    'Répartition par spécialité': 'Distribution by specialty',
    'Synthèse des contenus': 'Content summary',
    'Facultés / Départements / Spécialités': 'Faculties / Departments / Specialties',
    'Structure hiérarchique active': 'Active hierarchical structure',
    'Cours actifs / désactivés': 'Active / disabled courses',
    'Visibilité des supports pédagogiques': 'Visibility of teaching materials',
    'Devoirs TP / Quiz chronométrés': 'Assignments / Timed quizzes',
    'Évaluations créées par les enseignants': 'Assessments created by teachers',
    'Emplois du temps PDF / Annonces': 'PDF Timetables / Announcements',
    'Publications officielles': 'Official publications',
    'Administrateurs (Super / Secondaires)': 'Administrators (Super / Secondary)',
    "Comptes d'administration enregistrés": 'Registered admin accounts',
    'Historique horodaté en lecture seule des opérations administratives et tentatives bloquées': 'Read-only timestamped history of admin actions and blocked attempts',
    "Traces d'audit (lecture seule)": 'Audit trail (read-only)',
    'Tous les résultats': 'All results',
    'Succès': 'Success',
    'Refusé / Bloqué': 'Denied / Blocked',
    'Erreur': 'Error',
    'Toutes les actions': 'All actions',
    '50 derniers': 'Last 50',
    '100 derniers': 'Last 100',
    '200 derniers': 'Last 200',
    'Date & Heure': 'Date & Time',
    'Cible': 'Target',
    'Résultat': 'Result',
    'Détails & IP': 'Details & IP',
    'Mot de passe personnel, préférences et état de durcissement de la plateforme': 'Personal password, preferences, and platform security status',
    'Préférences & Architecture': 'Preferences & Architecture',
    "Notifications d'inscription": 'Registration notifications',
    'Afficher le compteur des demandes en attente': 'Show pending registration badge count',
    'Base de données connectée': 'Connected database',
    'Protection brute-force & CSRF': 'Brute-force & CSRF protection',
    '5 échecs max / 15 min · Jeton session obligatoire': '5 max failures / 15 min · Mandatory session token',
    'Validation réelle des fichiers': 'Real file validation',
    'Inspection MIME + exécution bloquée dans uploads/': 'MIME inspection + execution blocked in uploads/',
    'Activée': 'Enabled',
    'Vos autres sessions actives seront automatiquement déconnectées après la mise à jour.': 'Your other active sessions will be automatically signed out after updating.',
    "Informations de session, niveau d'accès et permissions attribuées": 'Session info, access level, and assigned permissions',
    "Identité et niveau d'accès": 'Identity & access level',
    'Nom complet': 'Full name',
    "Niveau d'administration": 'Administration level',
    'Dernière modification du mot de passe': 'Last password change',
    'Permissions actives sur votre compte': 'Active permissions on your account',
    'Changer mon mot de passe': 'Change my password',

    // Modals, Buttons & Dialogs
    'Confirmation': 'Confirmation',
    'Information': 'Information',
    'Saisie requise': 'Input required',
    'Confirmer la déconnexion': 'Confirm sign out',
    'Voulez-vous vraiment vous déconnecter et quitter votre espace USTO Learning ?': 'Are you sure you want to sign out and leave your USTO Learning workspace?',
    'Voulez-vous vraiment quitter votre espace administrateur ?': 'Are you sure you want to leave your administrator workspace?',
    'Oui, me déconnecter': 'Yes, sign out',
    'Annuler': 'Cancel',
    'Confirmer': 'Confirm',
    'Fermer': 'Close',
    'Valider': 'Validate',
    'Enregistrer': 'Save',
    'Supprimer': 'Delete',
    'Modifier': 'Edit',
    'Détails du compte': 'Account details',
    "Examen de la demande d'inscription": 'Registration Request Review',
    'Réinitialiser le mot de passe': 'Reset password',
    'Nouvel utilisateur': 'New user',
    'Ajouter un département': 'Add department',
    'Ajouter une spécialité': 'Add specialty',
    'Modifier le titre du module': 'Edit module title',

    // Common Empty / Loading / Status Strings
    'Chargement...': 'Loading...',
    'Chargement des emplois du temps...': 'Loading timetables...',
    'Non définie': 'Not set',
    'Aucun cours déposé dans ce module pour le moment.': 'No courses uploaded in this module yet.',
    'Aucun devoir ou TP publié pour ce module.': 'No assignments or labs published for this module.',
    'Aucun quiz / QCM créé pour ce module.': 'No quizzes / MCQs created for this module.',
    'Aucun étudiant inscrit à ce module pour le moment.': 'No students enrolled in this module yet.',
    'Aucune remise étudiante pour le moment.': 'No student submissions yet.',
    'Aucun étudiant n’a encore passé ce quiz.': 'No student has taken this quiz yet.',
    'Aucun emploi du temps PDF trouvé pour cette sélection.': 'No PDF timetable found for this selection.',
    'Aucune annonce trouvée pour ce filtre.': 'No announcements found for this filter.',
    "Aucune annonce de l'administration pour le moment.": 'No administration announcements at the moment.',
    'Aucune annonce disponible pour cette sélection.': 'No announcements available for this selection.',
    'Aucun module dans cette spécialité.': 'No modules in this specialty.',
    'Aucune spécialité dans cette année.': 'No specialties in this year.',
    'Aucune spécialité sélectionnée.': 'No specialty selected.',
    'Aucune faculté': 'No faculty',
    'Aucun département': 'No department',
    'Aucun système': 'No system',
    'Aucune année': 'No year',
    'Veuillez remplir tous les champs.': 'Please fill in all fields.',
    'La confirmation ne correspond pas au nouveau mot de passe.': 'Password confirmation does not match the new password.',
    'Le nouveau mot de passe ne respecte pas tous les critères de sécurité.': 'The new password does not meet all security requirements.',
    'Mot de passe mis à jour.': 'Password updated.',
    'Mot de passe enseignant mis à jour.': 'Teacher password updated.',
    "Vous n'avez pas la permission d'accéder à cette rubrique.": 'You do not have permission to access this section.',
    'Limites de contrôle enregistrées.': 'Control limits saved.',

    // Admin Permissions Catalog Labels
    'Gérer les étudiants': 'Manage students',
    'Gérer les enseignants': 'Manage teachers',
    "Valider les demandes d'inscription": 'Validate registration requests',
    'Gérer facultés, spécialités et modules': 'Manage faculties, specialties & modules',
    'Gérer et modérer les cours': 'Manage & moderate courses',
    'Publier les emplois du temps PDF': 'Publish PDF timetables',
    'Publier et gérer les annonces': 'Publish & manage announcements',
    'Consulter les statistiques globales': 'View global statistics',
    'Consulter le journal des activités': 'View activity logs',
    'Réinitialiser les mots de passe utilisateurs': 'Reset user passwords',
  };

  // Dynamic Regex Translators (French -> English)
  const MONTHS_FR = {
    janvier: 'January', février: 'February', mars: 'March', avril: 'April',
    mai: 'May', juin: 'June', juillet: 'July', août: 'August',
    septembre: 'September', octobre: 'October', novembre: 'November', décembre: 'December'
  };
  const MONTHS_SHORT_FR = {
    'jan.': 'Jan', 'fév.': 'Feb', 'mars': 'Mar', 'avr.': 'Apr', 'mai': 'May', 'juin': 'Jun',
    'juil.': 'Jul', 'août': 'Aug', 'sept.': 'Sep', 'oct.': 'Oct', 'nov.': 'Nov', 'déc.': 'Dec'
  };
  const DAYS_FR = {
    dimanche: 'Sunday', lundi: 'Monday', mardi: 'Tuesday', mercredi: 'Wednesday',
    jeudi: 'Thursday', vendredi: 'Friday', samedi: 'Saturday'
  };

  function translateDynamicFrToEn(str) {
    const s = String(str || '').trim();
    if (!s) return null;

    if (DICT[s]) return DICT[s];

    // Full weekday + date: e.g. "jeudi 26 novembre 2026"
    let m = s.match(/^(dimanche|lundi|mardi|mercredi|jeudi|vendredi|samedi)\s+(\d{1,2})\s+(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)\s+(\d{4})$/i);
    if (m) {
      const day = DAYS_FR[m[1].toLowerCase()] || m[1];
      const mon = MONTHS_FR[m[3].toLowerCase()] || m[3];
      return `${day}, ${mon} ${m[2]}, ${m[4]}`;
    }

    // Calendar month header: e.g. "Novembre 2026"
    m = s.match(/^(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)\s+(\d{4})$/i);
    if (m) {
      const mon = MONTHS_FR[m[1].toLowerCase()] || m[1];
      return `${mon} ${m[2]}`;
    }

    // Counters
    if ((m = s.match(/^(\d+)\s+module\(s\)$/i))) return `${m[1]} module(s)`;
    if ((m = s.match(/^(\d+)\s+modules?$/i))) return `${m[1]} ${Number(m[1]) <= 1 ? 'module' : 'modules'}`;
    if ((m = s.match(/^(\d+)\s+emplois?$/i))) return `${m[1]} ${Number(m[1]) <= 1 ? 'timetable' : 'timetables'}`;
    if ((m = s.match(/^(\d+)\s+inscrits?\s+au\s+total$/i))) return `${m[1]} registered total`;
    if ((m = s.match(/^(\d+)\s+administrateur\(s\)$/i))) return `${m[1]} administrator(s)`;
    if ((m = s.match(/^(\d+)\s+spécialités?\s*·\s*(\d+)\s+modules?$/i))) return `${m[1]} specialties · ${m[2]} modules`;
    if ((m = s.match(/^(\d+)\s+spécialité\(s\)$/i))) return `${m[1]} specialty(ies)`;

    // Common dynamic prefixes
    if ((m = s.match(/^Bienvenue,\s*(.+)$/))) return `Welcome, ${m[1]}`;
    if ((m = s.match(/^Créé par\s*:\s*(.+)$/))) return `Created by: ${m[1]}`;
    if ((m = s.match(/^Module\s*:\s*(.+)$/))) return `Module: ${m[1]}`;
    if ((m = s.match(/^Modifié le\s+(.+)$/))) return `Updated on ${m[1]}`;
    if ((m = s.match(/^Publiée? le\s+(\d{1,2})\s+(Jan\.|Fév\.|Mars|Avr\.|Mai|Juin|Juil\.|Août|Sept\.|Oct\.|Nov\.|Déc\.)\s+(\d{4})\s+à\s+(.+)$/i))) {
      const mon = MONTHS_SHORT_FR[m[2].toLowerCase()] || m[2];
      return `Published on ${mon} ${m[1]}, ${m[3]} at ${m[4]}`;
    }
    if ((m = s.match(/^(Super Administrateur|Administrateur secondaire)\s*·\s*Supervision des services autorisés$/))) {
      const lvl = DICT[m[1]] || m[1];
      return `${lvl} · Authorized services supervision`;
    }
    if ((m = s.match(/^Supprimer le module\s+"(.+)"\s+et tous ses cours\s*\?$/))) {
      return `Delete module "${m[1]}" and all its courses?`;
    }

    return null;
  }

  window.ustoGetLang = function () {
    return currentLang;
  };

  window.ustoT = function (text) {
    const raw = String(text ?? '');
    if (currentLang === 'fr') return raw;
    const trimmed = raw.trim();
    const translated = translateDynamicFrToEn(trimmed);
    if (!translated) return raw;
    const lead = raw.match(/^\s*/)[0];
    const trail = raw.match(/\s*$/)[0];
    return lead + translated + trail;
  };

  const origTextMap = new WeakMap();
  const lastAppliedTextMap = new WeakMap();
  const origAttrMap = new WeakMap();
  const lastAppliedAttrMap = new WeakMap();
  let origTitle = null;
  let lastAppliedTitle = null;
  let isTranslating = false;
  let observer = null;

  function translateTextNode(node) {
    if (!node || !node.parentElement) return;
    const tag = node.parentElement.tagName;
    if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE' || tag === 'PRE') return;
    if (node.parentElement.closest('.usto-lang-switch, .usto-auth-lang')) return;

    const cur = node.nodeValue;
    if (!cur || !cur.trim()) return;

    if (!origTextMap.has(node) || (lastAppliedTextMap.get(node) !== cur && DICT[cur.trim()] !== undefined)) {
      origTextMap.set(node, cur);
    } else if (lastAppliedTextMap.has(node) && lastAppliedTextMap.get(node) !== cur) {
      // External JS overwrote the text node with fresh content
      origTextMap.set(node, cur);
    }

    const baseFr = origTextMap.get(node);
    if (currentLang === 'fr') {
      if (baseFr && node.nodeValue !== baseFr) {
        node.nodeValue = baseFr;
        lastAppliedTextMap.set(node, baseFr);
      }
      return;
    }

    const trimmed = baseFr.trim();
    const tr = translateDynamicFrToEn(trimmed);
    if (tr) {
      const lead = baseFr.match(/^\s*/)[0];
      const trail = baseFr.match(/\s*$/)[0];
      const next = lead + tr + trail;
      if (node.nodeValue !== next) {
        node.nodeValue = next;
      }
      lastAppliedTextMap.set(node, next);
    }
  }

  const TRANS_ATTRS = ['placeholder', 'title', 'aria-label'];
  function translateElementAttrs(el) {
    if (!el || el.nodeType !== 1) return;
    if (el.closest('.usto-lang-switch, .usto-auth-lang')) return;

    let origMap = origAttrMap.get(el);
    let lastMap = lastAppliedAttrMap.get(el);
    if (!origMap) {
      origMap = {};
      origAttrMap.set(el, origMap);
    }
    if (!lastMap) {
      lastMap = {};
      lastAppliedAttrMap.set(el, lastMap);
    }

    TRANS_ATTRS.forEach(attr => {
      if (!el.hasAttribute(attr)) return;
      const cur = el.getAttribute(attr);
      if (!cur || !cur.trim()) return;

      if (!(attr in origMap) || (lastMap[attr] !== cur)) {
        origMap[attr] = cur;
      }

      const baseFr = origMap[attr];
      if (currentLang === 'fr') {
        if (baseFr && cur !== baseFr) {
          el.setAttribute(attr, baseFr);
          lastMap[attr] = baseFr;
        }
        return;
      }

      const tr = translateDynamicFrToEn(baseFr.trim());
      if (tr && cur !== tr) {
        el.setAttribute(attr, tr);
        lastMap[attr] = tr;
      }
    });
  }

  function applyDocumentTitle() {
    if (!origTitle || (lastAppliedTitle !== document.title && DICT[document.title])) {
      origTitle = document.title;
    }
    if (currentLang === 'fr') {
      if (origTitle && document.title !== origTitle) {
        document.title = origTitle;
        lastAppliedTitle = origTitle;
      }
    } else if (origTitle) {
      const tr = translateDynamicFrToEn(origTitle.trim());
      if (tr) {
        document.title = tr;
        lastAppliedTitle = tr;
      }
    }
  }

  function applyTreeTranslation(root) {
    if (!root) return;
    isTranslating = true;
    try {
      applyDocumentTitle();
      if (root.nodeType === 3) {
        translateTextNode(root);
      } else if (root.nodeType === 1) {
        translateElementAttrs(root);
        root.querySelectorAll('[placeholder],[title],[aria-label]').forEach(translateElementAttrs);
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        let n;
        while ((n = walker.nextNode())) {
          translateTextNode(n);
        }
      }
    } finally {
      if (observer) observer.takeRecords();
      isTranslating = false;
    }
  }

  function syncLangUI() {
    document.querySelectorAll('[data-usto-lang]').forEach(btn => {
      const active = btn.getAttribute('data-usto-lang') === currentLang;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-usto-lang-select]').forEach(sel => {
      sel.value = currentLang;
    });
  }

  function ensureAuthLangFloatingWidget() {
    if (document.querySelector('.topbar') || document.getElementById('ustoAuthLangBox')) return;
    const box = document.createElement('div');
    box.id = 'ustoAuthLangBox';
    box.className = 'usto-auth-lang';
    box.innerHTML = `
      <span class="usto-lang-switch" role="group" aria-label="Language">
        <i class="fa-solid fa-globe usto-lang-ico"></i>
        <button type="button" class="usto-lang-btn" data-usto-lang="fr" title="Français">FR</button>
        <button type="button" class="usto-lang-btn" data-usto-lang="en" title="English">EN</button>
      </span>
    `;
    document.body.appendChild(box);
  }

  function ensureAdminSettingsLangRow() {
    const settingsSec = document.getElementById('settings');
    if (!settingsSec || document.getElementById('ustoAdminLangRow')) return;
    const firstPanel = settingsSec.querySelector('.panel');
    const header = firstPanel?.querySelector('.panel-header');
    if (!firstPanel || !header) return;
    const row = document.createElement('div');
    row.className = 'settings-row';
    row.id = 'ustoAdminLangRow';
    row.innerHTML = `
      <div>
        <strong>Langue de la plateforme</strong>
        <small>Choisir entre Français (FR) et Anglais (EN)</small>
      </div>
      <div class="usto-lang-switch" role="group" aria-label="Language">
        <i class="fa-solid fa-globe usto-lang-ico"></i>
        <button type="button" class="usto-lang-btn" data-usto-lang="fr">FR</button>
        <button type="button" class="usto-lang-btn" data-usto-lang="en">EN</button>
      </div>
    `;
    header.insertAdjacentElement('afterend', row);
  }

  window.ustoSetLang = function (lang) {
    const next = String(lang || '').toLowerCase() === 'en' ? 'en' : 'fr';
    currentLang = next;
    document.documentElement.lang = next;
    try { localStorage.setItem(LANG_KEY, next); } catch {}
    syncLangUI();
    applyTreeTranslation(document.body);
    try {
      window.dispatchEvent(new CustomEvent('usto:langchange', { detail: { lang: next } }));
    } catch {}
    return next;
  };

  window.ustoSyncLangUI = syncLangUI;

  document.addEventListener('click', e => {
    const btn = e.target && e.target.closest ? e.target.closest('[data-usto-lang]') : null;
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    window.ustoSetLang(btn.getAttribute('data-usto-lang'));
  });

  document.addEventListener('change', e => {
    const sel = e.target && e.target.closest ? e.target.closest('[data-usto-lang-select]') : null;
    if (!sel) return;
    window.ustoSetLang(sel.value);
  });

  function startObserver() {
    if (observer || !document.body) return;
    observer = new MutationObserver(mutations => {
      if (isTranslating || currentLang === 'fr') return;
      for (const m of mutations) {
        if (m.type === 'characterData') {
          isTranslating = true;
          try { translateTextNode(m.target); } finally {
            observer.takeRecords();
            isTranslating = false;
          }
        } else if (m.type === 'attributes') {
          isTranslating = true;
          try { translateElementAttrs(m.target); } finally {
            observer.takeRecords();
            isTranslating = false;
          }
        } else if (m.type === 'childList') {
          m.addedNodes.forEach(node => {
            if (node.nodeType === 1 || node.nodeType === 3) applyTreeTranslation(node);
          });
        }
      }
    });
    observer.observe(document.body, {
      childList: true,
      subtree: true,
      characterData: true,
      attributes: true,
      attributeFilter: TRANS_ATTRS
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    ensureAuthLangFloatingWidget();
    ensureAdminSettingsLangRow();
    syncLangUI();
    if (currentLang === 'en') {
      applyTreeTranslation(document.body);
    }
    startObserver();
  });
})();
