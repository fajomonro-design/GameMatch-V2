<?php
declare(strict_types=1);
function compatibility_details(array $a,array $b,array $as,array $bs):array {
    $game=$platform=$level=false;
    foreach($a as $x) foreach($b as $y) {
        if((int)$x['game_id'] !== (int)$y['game_id']) continue;
        $game=true;
        if($x['platform'] === $y['platform']) {
            $platform=true;
            if(abs((int)$x['level']-(int)$y['level'])<=1) $level=true;
        }
    }
    return ['Jeu commun'=>$game?20:0,'Plateforme commune'=>$platform?40:0,'Niveau proche'=>$level?10:0,'Créneau commun'=>array_intersect($as,$bs)?30:0];
}
function profile_progress(array $u,int $gameCount):int {
    return (int)round(100*count(array_filter([$u['bio']!=='',$u['age_group']!=='',$u['languages']!=='',count(slots($u))>0,$gameCount>0]))/5);
}
function parse_session_date(string $value):?DateTimeImmutable {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('UTC'));
    return $dt && $dt->format('Y-m-d\TH:i')===$value ? $dt:null;
}
function session_actions(string $op,array $u):never {
    $id=$u['id']; $sid=field('session');
    if(!rate('schedule:'.$id,30,60)) go('sessions','Trop de tentatives.');
    if($op==='session-create') {
        $name=field('title',80);$game=(int)field('game');$platform=field('platform');$cap=(int)field('capacity');$date=parse_session_date(field('starts_at'));
        if(strlen($name)<3||!in_array($platform,PLATFORMS,true)||$cap<2||$cap>20||!$date||$date->getTimestamp()<=time()||$date->getTimestamp()>time()+90*86400||!one('SELECT id FROM games WHERE id=?',[$game])) go('sessions','Vérifie le titre, le jeu, la plateforme, la capacité et la date (90 jours maximum).');
        tx(function()use($id,$name,$game,$platform,$cap,$date){
            $r=one('INSERT INTO game_sessions(owner,game_id,title,description,platform,starts_at,capacity) VALUES(?,?,?,?,?,?,?) RETURNING id',[$id,$game,$name,field('description',500),$platform,$date->format(DateTimeInterface::ATOM),$cap]);
            q('INSERT INTO game_session_members VALUES(?,?)',[$r['id'],$id]);
        });
        go('sessions','Session créée.');
    }
    if(!uuid($sid)||!in_array($op,['session-join','session-leave','session-cancel'],true))go('sessions','Action invalide.');
    $notice='Session indisponible.';
    tx(function()use($op,$id,$sid,$u,&$notice){
        // Le verrou évite deux inscriptions simultanées à la dernière place.
        $s=one('SELECT * FROM game_sessions WHERE id=? FOR UPDATE',[$sid]);
        if(!$s||$s['cancelled']||strtotime($s['starts_at'])<=time())return;
        if($op==='session-cancel'&&$s['owner']===$id){
            q('UPDATE game_sessions SET cancelled=true WHERE id=?',[$sid]);
            foreach(all('SELECT user_id FROM game_session_members WHERE session_id=? AND user_id<>?',[$sid,$id]) as $m)notify($m['user_id'],'Session annulée : '.$s['title']);
            $notice='Session annulée.';return;
        }
        if($op==='session-leave'&&$s['owner']!==$id){q('DELETE FROM game_session_members WHERE session_id=? AND user_id=?',[$sid,$id]);$notice='Inscription retirée.';return;}
        if($op!=='session-join'||!allowed($id,$s['owner']))return;
        if(one('SELECT 1 FROM game_session_members WHERE session_id=? AND user_id=?',[$sid,$id])){$notice='Tu participes déjà.';return;}
        $n=one('SELECT count(*) n FROM game_session_members WHERE session_id=?',[$sid]);
        if((int)$n['n']>=(int)$s['capacity']){$notice='Session complète.';return;}
        q('INSERT INTO game_session_members VALUES(?,?)',[$sid,$id]);notify($s['owner'],$u['username'].' rejoint '.$s['title']);$notice='Inscription confirmée.';
    });go('sessions',$notice);
}
function sessions_page(array $u):void {
    $id=$u['id']; title('Sessions de jeu','Planifie une partie, réserve une place et retrouve tes coéquipiers. Horaires UTC.');
    form('session-create',[],'panel stack');echo '<span class="eyebrow">ORGANISER UNE PARTIE</span><h2>Nouvelle session</h2>';
    input('title','Titre','','text',true,80);echo '<div class="cards two">';selectbox('game','Jeu',gameopts());selectbox('platform','Plateforme',choices(PLATFORMS));input('starts_at','Date et heure UTC','','datetime-local',true);selectbox('capacity','Nombre de places (organisateur compris)',array_combine(range(2,20),range(2,20)),'5');echo '</div>';area('description','Description');btn('Publier la session');echo '</form>';
    echo '<h2>Prochaines parties</h2>';
    $rows=all("SELECT s.*,g.name game_name,u.username,(SELECT count(*) FROM game_session_members WHERE session_id=s.id) members,EXISTS(SELECT 1 FROM game_session_members WHERE session_id=s.id AND user_id=?) joined FROM game_sessions s JOIN games g ON g.id=s.game_id JOIN users u ON u.id=s.owner WHERE NOT s.cancelled AND s.starts_at>now() AND NOT u.suspended AND NOT EXISTS(SELECT 1 FROM blocks WHERE (user_id=? AND target_id=s.owner) OR (target_id=? AND user_id=s.owner)) ORDER BY starts_at LIMIT 100",[$id,$id,$id]);
    if(!$rows)emptybox('Aucune session à venir. Organise la première !');
    foreach($rows as $s){echo '<article class="panel stack"><div class="match-line"><div class="grow"><span class="eyebrow">'.h($s['game_name'].' / '.$s['platform']).'</span><h2>'.h($s['title']).'</h2><p class="muted">'.h(gmdate('d/m/Y H:i',strtotime($s['starts_at'])).' UTC · '.$s['username']).'</p></div><span class="tag">'.h($s['members'].' / '.$s['capacity'].' places').'</span></div><p>'.h($s['description']).'</p><progress value="'.h($s['members']).'" max="'.h($s['capacity']).'"></progress><div class="actions">';
    if($s['owner']===$id)act('session-cancel','Annuler la session',['session'=>$s['id']],'danger');elseif($s['joined'])act('session-leave','Se désinscrire',['session'=>$s['id']]);elseif((int)$s['members']<(int)$s['capacity'])act('session-join','Réserver une place',['session'=>$s['id']],'primary');else echo '<span class="tag">Complet</span>';echo '</div></article>';}
}
function premium_active(array $u):bool { return !empty($u['premium_until']) && strtotime($u['premium_until'])>time(); }
function recovery_code():string { return strtoupper(implode('-',str_split(bin2hex(random_bytes(16)),8))); }
function recovery_hash(string $code):?string {
    $code=strtoupper(str_replace(['-',' '],'',trim($code)));
    return preg_match('/^[A-F0-9]{32}$/D',$code) ? hash('sha256',$code):null;
}
function recovery_actions(string $op,array|false $u):never {
    if($op==='recovery-generate') {
        if(!$u)go('login');$pass=$_POST['password']??'';
        if(!is_string($pass)||!rate('recovery-create:'.$u['id'],5,900)||!password_verify($pass,$u['password_hash']))go('settings','Vérification du mot de passe impossible.');
        $code=recovery_code();q('INSERT INTO recovery_codes(user_id,code_hash) VALUES(?,?) ON CONFLICT(user_id) DO UPDATE SET code_hash=excluded.code_hash,created_at=now()',[$u['id'],recovery_hash($code)]);
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Code de secours</title><link rel="stylesheet" href="/style.css"><main class="auth-wrap"><section class="panel auth stack"><h1>Ton code de secours</h1><p>Conserve-le hors ligne. Il ne sera plus affiché et fonctionne une seule fois. Tout ancien code est invalidé.</p><code class="recovery-code">'.h($code).'</code>'.a('settings','Retour aux paramètres','button primary').'</section></main></html>';exit;
    }
    $email=strtolower(field('email',254));$hash=recovery_hash(field('code',100));$new=$_POST['new_password']??'';$confirm=$_POST['confirm_password']??'';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!$hash||!is_string($new)||strlen($new)<10||strlen($new)>72||$new!==$confirm)go('recover','Informations invalides.');
    if(!rate('recover:'.hash('sha256',$email),5,900))go('recover','Trop de tentatives.');
    $ok=false;tx(function()use($email,$hash,$new,&$ok){
        $r=one('SELECT r.user_id FROM recovery_codes r JOIN users u ON u.id=r.user_id WHERE u.email=? AND r.code_hash=? AND NOT u.suspended FOR UPDATE OF r',[$email,$hash]);
        if(!$r)return;q('DELETE FROM recovery_codes WHERE user_id=?',[$r['user_id']]);q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$r['user_id']]);q('DELETE FROM sessions WHERE user_id=?',[$r['user_id']]);$ok=true;
    });if(!$ok)go('recover','Code ou compte invalide.');logout();go('login','Mot de passe réinitialisé.');
}
function recover_page():void {
    echo '<div class="auth-wrap"><div class="panel auth">'.brand();title('Récupération du compte','Utilise le code de secours généré dans tes paramètres. Aucun e-mail ne sera envoyé.');notice();form('recovery-reset',[],'stack');input('email','Adresse e-mail','','email',true,254);input('code','Code de secours','','text',true,100);input('new_password','Nouveau mot de passe','','password',true,72);input('confirm_password','Confirmer le mot de passe','','password',true,72);btn('Réinitialiser');echo '</form>'.a('login','Retour à la connexion').'</div></div>';
}
