# Mise à jour GameMatch V4

Archive complète des sources V4. Conserver `.env` et `.git` du projet existant. Voir [le guide V4](docs/V4.md) pour la migration `db/v4.sql`, les tests et la collaboration. Ne pas lancer le script de démonstration en production.

---

# GameMatch V3 — PHP natif | BTS SIO SLAM

Projet BTS SIO : application gaming en PHP 8.3+, HTML/CSS/JavaScript, PostgreSQL (Neon), PDO. Aucun framework, aucune dépendance Composer ou npm pour le développement local. Interface responsive sombre, violet et bleu.

## Installation locale (Windows / VS Code)

1. Décompresser le ZIP et ouvrir le dossier GameMatch-V3-PHP dans VS Code.
2. Vérifier `php -v` puis `php -m`. Activer `pdo_pgsql` dans le php.ini utilisé par la CLI (`php --ini`), par exemple `extension=pdo_pgsql`. L'extension `mbstring` est recommandée.
3. Créer un projet Neon PostgreSQL distinct de toute autre application. Copier sa chaîne de connexion **Postgres**, de préférence l'adresse pooler.
4. Dans PowerShell :

```powershell
Copy-Item .env.example .env
```

Remplacer DATABASE_URL dans `.env` par la chaîne de connexion réelle. Ne jamais publier ce fichier. Le programme utilise host, port, user, password et database de l'URL, et impose `sslmode=require`. La chaîne Neon peut contenir des options supplémentaires : elles ne sont pas reprises dans le DSN PDO. Pour une configuration plus stricte, adapter TLS (verify-full avec CA) à l'environnement.

5. Installer ou mettre à jour les tables et 14 jeux : `php db/setup.php`. Autre méthode : coller `db/schema.sql` dans le SQL Editor de Neon et exécuter. Ne pas utiliser une base existante Next.js sans sauvegarde : les mots de passe de l'ancien projet peuvent utiliser un hachage différent.
6. Lancer `php -S localhost:8000 -t public router.php` depuis la racine du projet. Ouvrir http://localhost:8000 dans Chrome ou Edge, puis effectuer Ctrl+F5 si le CSS ne se charge pas. Le routeur sert explicitement les fichiers statiques depuis public/.
7. Inscrire deux comptes pour tester les interactions. Aucun compte créé par défaut. Pour une démonstration complète, utiliser une base de recette vide et `php db/demo.php --demo` (7 comptes fictifs, mot de passe aléatoire affiché dans le terminal). Ne jamais exécuter ce script sur la base de production.

## Administrateur

Après avoir créé ton compte, dans le SQL Editor Neon (remplace l'adresse) :

```sql
UPDATE users SET role='admin' WHERE email='ton-adresse@example.com';
```

Recharge le site. L'onglet Administration apparaît. Les actions administratives sont contrôlées côté serveur.

## Déploiement Vercel

PHP n'est pas un runtime officiel Vercel. Le fichier `vercel.json` utilise le runtime communautaire `vercel-php@0.9.0` (PHP 8.5), documenté à https://github.com/vercel-community/php . Il faut vérifier que ce runtime reste disponible et que PDO PostgreSQL fonctionne au déploiement. Le projet est conçu pour lui, mais le déploiement n'a pas été testé ici.

- Créer un dépôt GitHub privé ou public sans `.env`. Envoyer **le contenu** du dossier GameMatch-V3-PHP (le fichier vercel.json doit être à la racine).
- Dans Vercel, importer le dépôt, sélectionner le preset Other, ne pas ajouter de commande de build personnalisée. Le fichier vercel.json définit `public` comme dossier de sortie.
- Ajouter `DATABASE_URL` dans Settings > Environment Variables pour Production et Preview selon les besoins (utiliser une base de test séparée en Preview).
- Installer le schéma dans Neon avant d'utiliser le site. Déployer, puis tester l'accueil, CSS, inscription, connexion et l'accès à la base. Si le runtime ne fonctionne pas, envisager un hébergement PHP classique ou le runtime conteneur Vercel si disponible pour ton compte.
- Les sessions sont en base de données, pas dans les fichiers temporaires du serveur.

## Mise à niveau depuis GameMatch PHP V2

Sauvegarde ton ancienne base et ton `.env`. Décompresse la V3 dans un nouveau dossier, recopie uniquement ton `.env`, puis exécute `php db/setup.php`. Le schéma ajoute les nouvelles tables et la colonne Premium sans supprimer les anciens comptes. Teste d’abord sur une copie de la base. N’utilise pas `db/demo.php` sur ta base existante.

## Fonctions

Accueil, inscription, connexion, profil, catalogue, disponibilité UTC, recherche multicritère, matchmaking 20/40/10/30, amis, favoris, blocage, signalements, messages entre amis (actualisation manuelle), équipes publiques, notifications internes, administration, suppression du compte. L'algorithme reprend les règles du projet précédent : même jeu 20, même jeu et plateforme 40, niveau similaire sur cette plateforme 10, créneau commun 30. La recherche est limitée aux 300 profils les plus récents pour cette version.

## Limites / avant mise en production

La V3 ajoute des sessions de jeu avec capacité et réservation transactionnelle, les critères détaillés du matchmaking, la progression du profil, le changement de mot de passe avec révocation des sessions, un code de secours à usage unique et un Premium activable 30 jours par l'administrateur (filtre de score et statistiques). Il n'y a pas de paiement réel. Le code de secours doit être généré avant la perte du mot de passe. Pas de vérification email ni de récupération par email, Stripe non intégré, pas d'upload avatar (initiales), pas de temps réel ni d'invitations privées d'équipe. Mentions légales et confidentialité à rédiger. Prévoir tests d'intégration, protection anti-abus globale/IP, surveillance, sauvegardes, gestion de la rétention (sessions et tentatives expirées), tests de charge, pagination et revue sécurité avant ouverture publique. Les créneaux sont exprimés en UTC. Les statistiques de la page publique sont fictives et identifiées comme telles.

Sécurité de base : password_hash/password_verify, requêtes paramétrées, jetons de session aléatoires hachés, cookies HttpOnly/SameSite, contrôle CSRF, contrôle de rôle, vérification des relations pour les messages, échappement HTML et CSP. Ceci n'est pas une garantie de sécurité complète.

## Tests

`php tests/match.php` : cinq cas de compatibilité.
`php tests/upgrade.php` : onze cas supplémentaires (score, dates, profil, Premium et code de secours).
Le dossier `docs/` contient le dossier technique et le cahier de recette (26 scénarios avec résultats attendus, à exécuter sur votre environnement).
`php -l api/index.php` : syntaxe PHP (répéter pour src/core.php, src/actions.php, src/views.php).

Scénario manuel après configuration Neon : créer A et B, ajouter le même jeu/plateforme/niveau et créneau, vérifier 100 %, envoyer une demande depuis A et accepter depuis B, envoyer un message, bloquer B et vérifier la disparition du profil. Depuis un compte non administrateur, vérifier que l'URL `/?p=admin` retourne 403 ; créer un signalement depuis un autre compte et le clôturer avec un admin.

## Arborescence

- `api/index.php` : contrôleur frontal (Vercel)
- `src/core.php` : connexion PDO, authentification, matchmaking, requêtes
- `src/actions.php` : traitement POST et autorisations
- `src/views.php` : pages PHP / HTML
- `public/` : CSS, JavaScript et icône
- `db/` : schéma PostgreSQL, installation CLI
- `tests/` : tests unitaires
- `router.php` : serveur local PHP

Vérifications effectuées dans l’environnement de création : PHP 8.4, syntaxe des 10 fichiers PHP, 16 tests unitaires, réponses HTTP 200 pour accueil/connexion/inscription/récupération/règles et fichiers publics, redirection 303 du tableau de bord sans session et refus 403 d’un POST sans CSRF. Aucun pilote PDO PostgreSQL ni identifiants Neon disponibles ici : les opérations en base et le déploiement restent à tester. Le runtime Vercel communautaire annonce le support PDO PostgreSQL dans sa documentation ; il n'est pas garanti que le déploiement réussisse sans ajustement.

Rendu de l’accueil vérifié à 1440 px et 390 px dans Chromium à partir du HTML retourné et du CSS embarqué pour ce test (la navigation directe de Chromium vers localhost est bloquée dans cet environnement). Aucun débordement horizontal constaté pour cette page.
