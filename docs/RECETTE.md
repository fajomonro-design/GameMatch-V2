# GameMatch V3 — Cahier de recette BTS SIO SLAM

## Contexte
Application web de recherche de partenaires de jeux. Acteurs : visiteur, joueur, joueur Premium, administrateur. Les données de démonstration doivent rester dans une base de recette séparée de la production. Le barème du cahier des charges d'origine reste 20/40/10/30.

## Préparation
- Configurer une base Neon de test, installer `php db/setup.php`, puis `php db/demo.php --demo` (base vide).
- Conserver le mot de passe temporaire affiché dans le terminal. Les adresses `pilot@example.test`, `shadow@example.test`, `nova@example.test`, `admin@example.test` sont fictives. Utiliser deux navigateurs ou une fenêtre privée pour jouer les différents rôles.
- Lancer `php -S localhost:8000 -t public router.php`.
- Les tests ci-dessous sont à réaliser sur votre environnement ; ne pas les déclarer réussis avant exécution.

| ID | Action | Résultat attendu |
|---|---|---|
| R01 | Ouvrir la page d'accueil, puis réduire la fenêtre à 375 px | CSS présent, navigation lisible, aucun débordement horizontal majeur |
| R02 | Visiter `/?p=dashboard` sans connexion | Redirection vers connexion |
| R03 | Inscrire un utilisateur, puis tenter le même pseudo avec une casse différente | Création du premier compte, rejet du doublon |
| R04 | Entrer un mauvais mot de passe, puis le bon | Refus générique puis connexion |
| R05 | Compléter profil, jeux, créneaux, actualiser | Données persistantes et progression actualisée |
| R06 | Connexion PilotDemo et recherche ShadowDemo | 100 %, détail 20 + 40 + 10 + 30 |
| R07 | Filtrer sur Fortnite et PS5 | GhostDemo apparaît, les autres profils sont exclus |
| R08 | Accepter la demande de NovaDemo depuis PilotDemo | Contact accepté, notification pour NovaDemo |
| R09 | Envoyer un message entre PilotDemo et ShadowDemo | Message visible chez les deux après actualisation |
| R10 | Essayer de lire un fil d'un non-ami via URL | Aucun message privé visible |
| R11 | Créer une équipe, rejoindre puis quitter depuis un autre compte | Membres mis à jour |
| R12 | Rejoindre la session Minecraft depuis PilotDemo | Compteur augmente, organisateur notifié |
| R13 | Créer une session à 2 places, rejoindre depuis deux comptes concurrents | Une seule inscription supplémentaire est possible |
| R14 | Essayer d'annuler la session d'un autre joueur | Refus, pas de modification |
| R15 | Annuler sa propre session | Disparition de la liste à venir, notification aux inscrits |
| R16 | Ajouter puis retirer un favori | Liste mise à jour |
| R17 | Bloquer un ami | Profil et conversation indisponibles, relation retirée |
| R18 | Signaler un profil, ouvrir administration avec AdminDemo, clôturer | Signalement enregistré puis clôturé |
| R19 | Accéder à `/?p=admin` comme joueur | HTTP 403 |
| R20 | Activer Premium 30 jours pour PilotDemo depuis AdminDemo | Filtres 50/70/90 et statistiques disponibles |
| R21 | Retirer Premium, tenter manuellement `min_score=90` | Filtre Premium non appliqué |
| R22 | Modifier mot de passe | Anciennes sessions invalidées, nouveau mot de passe nécessaire |
| R23 | Générer un code de secours, se déconnecter, réinitialiser, réutiliser le code | Premier usage réussi, deuxième refusé |
| R24 | Envoyer un POST sans CSRF | HTTP 403 |
| R25 | Entrer du HTML/script dans une biographie | Le texte est affiché sans exécution |
| R26 | Supprimer un compte de test | Compte et relations dépendantes supprimés, session invalidée |

## Présentation orale (8–10 minutes)
1. Problème utilisateur et objectif : trouver un partenaire compatible (1 min).
2. Architecture PHP/PDO/Neon et rôle de Vercel (1 min).
3. Démonstration profil, recherche, score détaillé (2 min).
4. Interaction entre deux comptes : amis, messages, session de jeu (2 min).
5. Administration et protection des données : signalement, rôles, mots de passe hachés (2 min).
6. Limites, tests réalisés et perspectives (1 min).

Conserver des captures de vos propres essais, le résultat de `php tests/match.php` et `php tests/upgrade.php`, et la liste des anomalies réellement rencontrées. Ne pas présenter les scénarios non exécutés comme validés.
