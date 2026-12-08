<?php
declare(strict_types=1);
require __DIR__.'/../src/core.php';
function check(bool $ok,string $label):void{if(!$ok){fwrite(STDERR,"ECHEC : $label\n");exit(1);}echo "OK : $label\n";}
$a=[['game_id'=>1,'platform'=>'PC','level'=>3]];
$b=[['game_id'=>1,'platform'=>'PC','level'=>4]];
check(compatibility_details($a,$b,['soir'],['soir'])===['Jeu commun'=>20,'Plateforme commune'=>40,'Niveau proche'=>10,'Créneau commun'=>30],'Détail du score 100');
check(compatibility([],[],['soir'],['soir'])===30,'Créneau commun sans jeu');
check(compatibility($a,[['game_id'=>1,'platform'=>'PS5','level'=>3]],[],[])===20,'Pas de bonus de niveau sur autre plateforme');
check(parse_session_date('2028-02-29T18:30')?->format('c')==='2028-02-29T18:30:00+00:00','Date UTC valide');
check(parse_session_date('2027-02-29T18:30')===null,'Date impossible refusée');
check(parse_session_date('invalid')===null,'Date invalide refusée');
check(profile_progress(['bio'=>'x','age_group'=>'','languages'=>'fr','slots_json'=>'[]'],1)===60,'Progression profil');
check(premium_active(['premium_until'=>gmdate('c',time()+60)])&&!premium_active(['premium_until'=>gmdate('c',time()-60)]),'Expiration Premium');
$c=recovery_code();check(recovery_hash($c)===recovery_hash(strtolower(str_replace('-','',$c))),'Normalisation du code de secours');
check(recovery_hash('bad')===null,'Code de secours invalide');
check(recovery_code()!==$c,'Code aléatoire renouvelé');
