# GameMatch V3 — Dossier technique

## Architecture et flux
Le navigateur envoie une requête HTTP à `api/index.php`. En développement, `router.php` sert les fichiers publics et transmet les pages PHP. Sur Vercel, le runtime PHP communautaire exécute le même contrôleur. `src/core.php` fournit PDO, les fonctions de session et la validation ; `src/actions.php` traite les formulaires POST ; `src/views.php` rend le HTML. `src/upgrade.php` regroupe le calendrier, le calcul détaillé, le Premium et la récupération. PostgreSQL conserve les données indépendamment du cycle de vie des fonctions serverless.

```mermaid
flowchart LR
 A[Navigateur] --> B[Routeur / Vercel]
 B --> C[Contrôleur PHP]
 C --> D[Actions et contrôle accès]
 C --> E[Vues HTML]
 D --> F[PDO]
 F --> G[(PostgreSQL Neon)]
 E --> A
```

## Modèle relationnel
- `users` : identité, hash de mot de passe, profil, créneaux, rôle, suspension, échéance Premium.
- `games`, `user_games` : association N–N entre utilisateur et jeu, clé composée avec plateforme.
- `friends` : demande orientée et statut ; index unique sur la paire non orientée.
- `favorites`, `blocks` : association N–N orientée, clé composée.
- `messages` : expéditeur, destinataire, contenu, horodatage.
- `teams`, `team_members` : propriétaire, jeu, membres ; suppression en cascade.
- `game_sessions`, `game_session_members` : organisateur, jeu, date UTC, capacité, participants.
- `notifications`, `reports`, `audit_logs` : événements, modération et traçabilité.
- `sessions`, `login_attempts`, `recovery_codes` : jetons hachés, limitation de tentatives et secours.

Les clés étrangères garantissent l'intégrité référentielle ; les contraintes et index empêchent notamment les doublons. Les opérations multi-tables importantes sont transactionnelles. L'inscription à une session verrouille la ligne de la session avant de compter les places.

## Matchmaking
Pour deux joueurs, comparer chaque paire de jeux. Un jeu commun vaut 20 points ; le même jeu sur la même plateforme vaut 40 points supplémentaires ; un écart de niveau d'au plus 1 sur cette plateforme vaut 10 points ; au moins un créneau commun vaut 30 points. Chaque critère est booléen et n'est compté qu'une fois. Exclure les comptes suspendus et les blocages réciproques. Le score est calculé en PHP côté serveur, pas sur le navigateur. Les filtres de recherche portent sur un même enregistrement de jeu et plateforme. Limite actuelle : 300 profils les plus récents, pas de recherche à très grande échelle.

## Sécurité
- Requêtes PDO paramétrées, échappement HTML, politique CSP, contrôle de rôle côté serveur, CSRF sur toutes les actions POST.
- Mots de passe hachés ; jetons de session aléatoires de 256 bits stockés sous forme de hash ; cookies HttpOnly, SameSite et Secure sous HTTPS.
- Code de secours de 128 bits stocké sous forme de hash, usage unique ; réinitialisation et modification du mot de passe révoquent les sessions.
- Seuls les amis peuvent échanger des messages ; blocage bilatéral pour la recherche et les messages.
- Premium géré par échéance serveur et activé uniquement par administrateur. Aucun prélèvement.
- Limites : anti-abus par compte/e-mail, pas de protection distribuée par IP, pas de vérification email, pas d'audit professionnel, pas de test de charge, politique RGPD et mentions légales à compléter. Le code de secours doit être généré avant la perte du mot de passe ; aucun service d'envoi d'e-mail n'est configuré.

## Évolutions à prévoir
Envoi d'e-mail de vérification et récupération, abonnement Stripe avec webhooks signés et annulation, avatars hébergés, invitations privées et gestion avancée des équipes, pagination SQL, recherche indexée, messagerie actualisée automatiquement, consentement et rétention des données, tests d'intégration automatisés sur PostgreSQL et tests de charge.
