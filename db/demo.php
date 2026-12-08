<?php
/** Données fictives réservées à une base de recette vide. */
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../src/core.php';
if(($argv[1]??'')!=='--demo'){fwrite(STDERR,"Usage : php db/demo.php --demo (base de test vide uniquement)\n");exit(1);}
if((int)one('SELECT count(*) n FROM users')['n']!==0){fwrite(STDERR,"Refus : la base contient déjà des utilisateurs. Utilise une base Neon de recette vide.\n");exit(1);}
$password='GM-'.bin2hex(random_bytes(10));$hash=password_hash($password,PASSWORD_DEFAULT);
$profiles=[
 ['PilotDemo','pilot','Détente','PC','Minecraft',3,'Je cherche des amis pour de la survie et du build.'],
 ['ShadowDemo','shadow','Compétitif','PC','Minecraft',4,'Survie, UHC et mini-jeux. Disponible le soir.'],
 ['NovaDemo','nova','Coopération','PC','Minecraft',3,'Parties chill, exploration et coopération.'],
 ['GhostDemo','ghost','Compétitif','PS5','Fortnite',4,'Squad et parties classées.'],
 ['PixelDemo','pixel','Détente','Switch','Minecraft',2,'Construction et aventure.'],
 ['RocketDemo','rocket','Compétitif','PC','Rocket League',4,'Duo classé et entraînement.'],
 ['AdminDemo','admin','Détente','PC','Minecraft',3,'Compte administrateur de démonstration.']
];
tx(function()use($profiles,$hash){
 $ids=[];foreach($profiles as [$name,$email,$style,$platform,$game,$level,$bio]){
  $r=one("INSERT INTO users(username,email,password_hash,bio,age_group,style,availability,role) VALUES(?,?,?,?,?,?,ARRAY['Lun–Ven 18–24','Sam–Dim 12–18'],?) RETURNING id",[$name,$email.'@example.test',$hash,$bio,'18–24',$style,$email==='admin'?'admin':'user']);$ids[$email]=$r['id'];
  q('INSERT INTO user_games(user_id,game_id,platform,level) SELECT ?,id,?,? FROM games WHERE name=?',[$r['id'],$platform,$level,$game]);
 }
 q("INSERT INTO friends(sender,receiver,status) VALUES(?,?,'accepted'),(?,?,'pending')",[$ids['pilot'],$ids['shadow'],$ids['nova'],$ids['pilot']]);
 q('INSERT INTO favorites VALUES(?,?)',[$ids['pilot'],$ids['nova']]);
 q('INSERT INTO messages(sender,receiver,body) VALUES(?,?,?),(?,?,?)',[$ids['shadow'],$ids['pilot'],'Salut ! On fait une survie ce week-end ?',$ids['pilot'],$ids['shadow'],'Avec plaisir !']);
 notify($ids['pilot'],'NovaDemo souhaite t’ajouter.');
 $team=one("INSERT INTO teams(owner,name,description,game_id) SELECT ?,'Pixel Squad','Équipe de survie et construction',id FROM games WHERE name='Minecraft' RETURNING id",[$ids['shadow']]);
 q('INSERT INTO team_members VALUES(?,?),(?,?)',[$team['id'],$ids['shadow'],$team['id'],$ids['pilot']]);
 $s=one("INSERT INTO game_sessions(owner,game_id,title,description,platform,starts_at,capacity) SELECT ?,id,'Survie entre amis','Prévoir 2 heures de jeu.','PC',now()+interval '2 days',5 FROM games WHERE name='Minecraft' RETURNING id",[$ids['shadow']]);
 q('INSERT INTO game_session_members VALUES(?,?)',[$s['id'],$ids['shadow']]);
 q("INSERT INTO reports(reporter,target,reason,detail) VALUES(?,?,'Autre','Signalement fictif pour la recette administrative.')",[$ids['pilot'],$ids['ghost']]);
});
echo "Données fictives installées.\nJoueur : pilot@example.test\nAdmin : admin@example.test\nMot de passe temporaire commun : $password\nNe jamais utiliser ces comptes en production.\n";
