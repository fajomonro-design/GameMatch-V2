<?php
declare(strict_types=1);
// Images modestes en base, aucun fichier écrit sur le disque de Vercel.
const V4_IMAGE_MAX=262144;
function v4_image_info(string $bytes): ?array {
    if($bytes==='' || strlen($bytes)>V4_IMAGE_MAX)return null;
    $i=@getimagesizefromstring($bytes);
    if(!$i || !in_array($i['mime']??'', ['image/png','image/jpeg','image/webp'],true) || $i[0]<1 || $i[1]<1 || $i[0]>1024 || $i[1]>1024)return null;
    $mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    if($mime!==$i['mime'])return null;
    return ['mime'=>$mime,'data'=>base64_encode($bytes)];
}
function v4_upload():?array {
    $f=$_FILES['image']??null;
    if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name'])||($f['size']??0)>V4_IMAGE_MAX)return null;
    $bytes=file_get_contents($f['tmp_name'],false,null,0,V4_IMAGE_MAX+1);
    return is_string($bytes)?v4_image_info($bytes):null;
}
function v4_actions(string $op,array $u):never {
    $id=$u['id'];$game=field('target');
    if(!in_array($op,['v4-avatar','v4-avatar-remove','v4-cover','v4-cover-remove'],true)){http_response_code(400);exit('Action inconnue.');}
    $cover=str_starts_with($op,'v4-cover');$page=$cover?'admin':'profile';
    if($cover&&$u['role']!=='admin'){http_response_code(403);exit('Accès interdit.');}
    if($cover&&(!ctype_digit($game)||!one('SELECT id FROM games WHERE id=?',[(int)$game])))go($page,'Jeu introuvable.');
    if(!rate('image:'.$id,10,3600))go($page,'Limite de modifications atteinte.');
    if(str_ends_with($op,'-remove')){
        if($cover)q('DELETE FROM gm_game_images WHERE game_id=?',[(int)$game]);else q('DELETE FROM gm_avatars WHERE user_id=?',[$id]);
    }else{
        $img=v4_upload();if(!$img)go($page,'Image PNG, JPEG ou WebP obligatoire : 256 Kio et 1024 × 1024 maximum.');
        if($cover)q('INSERT INTO gm_game_images(game_id,mime,data) VALUES(?,?,?) ON CONFLICT(game_id) DO UPDATE SET mime=excluded.mime,data=excluded.data',[(int)$game,$img['mime'],$img['data']]);
        else q('INSERT INTO gm_avatars(user_id,mime,data) VALUES(?,?,?) ON CONFLICT(user_id) DO UPDATE SET mime=excluded.mime,data=excluded.data',[$id,$img['mime'],$img['data']]);
    }
    if($cover)q('INSERT INTO audit_logs(actor,action) VALUES(?,?)',[$id,$op.' '.$game]);
    go($page,'Image mise à jour.');
}
function v4_image_form(string $op,array $hidden=[]):void {
    global $csrf;
    echo '<form method="post" action="/" enctype="multipart/form-data" class="stack">';
    foreach(['csrf'=>$csrf,'op'=>$op]+$hidden as $k=>$v)echo '<input type="hidden" name="'.h($k).'" value="'.h($v).'">';
    echo '<label>Image (PNG, JPEG, WebP · 256 Kio max)<input type="file" name="image" accept="image/png,image/jpeg,image/webp" required></label>';btn('Enregistrer l’image');echo '</form>';
}
function v4_avatar_form(array $u):void {echo '<article class="panel stack"><h3>Photo de profil</h3>'.avatar($u['username'],$u['id']);v4_image_form('v4-avatar');act('v4-avatar-remove','Retirer ma photo');echo '</article>';}
function v4_game_image(int $id,string $name):string {return '<span class="avatar v4-cover"><img loading="lazy" class="v4-avatar" alt="'.h($name).'" src="'.h(url('v4-image',['kind'=>'cover','id'=>$id])).'"></span>';}
function v4_cover_form(array $g):void {echo '<div class="match-line">'.v4_game_image((int)$g['id'],$g['name']).'<span>Image du jeu</span></div>';v4_image_form('v4-cover',['target'=>$g['id']]);act('v4-cover-remove','Retirer l’image',['target'=>$g['id']]);}
function v4_placeholder(string $label):string {return '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96"><rect width="96" height="96" rx="18" fill="#5142b6"/><text x="48" y="58" text-anchor="middle" font-size="30" font-family="sans-serif" font-weight="bold" fill="white">'.htmlspecialchars($label,ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</text></svg>';}
function v4_endpoint(string $p,array|false $u):never {
    if(!$u){http_response_code(401);exit;}
    $id=$u['id'];
    if($p==='v4-image'){
        $key=get('id');$kind=get('kind');$row=false;$label='GM';
        if($kind==='avatar'&&uuid($key)&&($key===$id||allowed($id,$key))){$r=one('SELECT username FROM users WHERE id=? AND NOT suspended',[$key]);if($r){$label=strtoupper(substr($r['username'],0,2));$row=one('SELECT mime,data FROM gm_avatars WHERE user_id=?',[$key]);}}
        elseif($kind==='cover'&&ctype_digit($key)){$r=one('SELECT name FROM games WHERE id=?',[(int)$key]);if($r){$label='🎮';$row=one('SELECT mime,data FROM gm_game_images WHERE game_id=?',[(int)$key]);}}
        else{http_response_code(404);exit;}
        if($row&&in_array($row['mime'],['image/png','image/jpeg','image/webp'],true)){$bytes=base64_decode($row['data'],true);if($bytes!==false){header('Content-Type: '.$row['mime']);echo $bytes;exit;}}
        header('Content-Type: image/svg+xml');echo v4_placeholder($label);exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    $out=['alerts'=>(int)one('SELECT count(*) n FROM notifications WHERE user_id=? AND read_at IS NULL',[$id])['n']];
    $peer=get('peer');
    if($peer!==''){
        if(!allowed($id,$peer)||!isfriend($id,$peer)){http_response_code(403);echo json_encode(['error'=>'Conversation indisponible']);exit;}
        $rows=all('SELECT * FROM (SELECT id,sender,body,created_at FROM messages WHERE (sender=? AND receiver=?) OR (sender=? AND receiver=?) ORDER BY id DESC LIMIT 100) m ORDER BY id',[$id,$peer,$peer,$id]);
        $out['messages']=array_map(fn($r)=>['id'=>(string)$r['id'],'own'=>$r['sender']===$id,'body'=>$r['body'],'date'=>substr($r['created_at'],0,16)],$rows);
    }
    echo json_encode($out,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE);exit;
}
function v4_admin_stats():void {
    $r=one("SELECT (SELECT count(*) FROM users WHERE NOT suspended) active,(SELECT count(*) FROM users WHERE suspended) banned,(SELECT count(*) FROM users WHERE premium_until>now()) premium,(SELECT count(*) FROM messages) messages,(SELECT count(*) FROM teams) teams,(SELECT count(*) FROM game_sessions WHERE NOT cancelled AND starts_at>now()) upcoming");
    echo '<div class="cards three">';foreach(['active'=>'Comptes actifs','banned'=>'Comptes suspendus','premium'=>'Premium actifs','messages'=>'Messages','teams'=>'Équipes','upcoming'=>'Parties à venir'] as $k=>$label)echo '<article class="panel v4-kpi"><span class="muted">'.h($label).'</span><h2>'.(int)$r[$k].'</h2></article>';echo '</div>';
    $days=all("SELECT d::date AS day,(SELECT count(*) FROM users WHERE created_at>=d AND created_at<d+interval '1 day') n FROM generate_series(CURRENT_DATE-13,CURRENT_DATE,interval '1 day') d ORDER BY d");
    $max=max(1,...array_map(fn($d)=>(int)$d['n'],$days));echo '<article class="panel stack"><h3>Inscriptions · 14 derniers jours</h3>';foreach($days as $d)echo '<div class="v4-chart-row"><span>'.h(substr($d['day'],5)).'</span><progress max="'.$max.'" value="'.(int)$d['n'].'"></progress><strong>'.(int)$d['n'].'</strong></div>';echo '</article>';
}
function v4_admin_filter():void {echo '<form method="get" class="panel filters"><input type="hidden" name="p" value="admin">';input('q','Pseudo',get('q'));selectbox('role','Rôle',['admin'=>'Administrateur','user'=>'Joueur'],get('role'),true);selectbox('status','État',['active'=>'Actif','banned'=>'Suspendu'],get('status'),true);btn('Rechercher');echo '</form><p class="muted small">100 premiers résultats par date d’inscription.</p>';}
function v4_admin_users():array {
    $where=['1=1'];$args=[];$q=get('q');$role=get('role');$status=get('status');
    if($q!==''){$where[]='strpos(lower(username),lower(?))>0';$args[]=$q;}
    if(in_array($role,['admin','user'],true)){$where[]='role=?';$args[]=$role;}
    if($status==='active')$where[]='NOT suspended';elseif($status==='banned')$where[]='suspended';
    return all('SELECT id,username,role,suspended,premium_until FROM users WHERE '.implode(' AND ',$where).' ORDER BY created_at DESC LIMIT 100',$args);
}
// A score égal, les profils qui partagent davantage de jeux passent devant.
function v4_rank_matches(array $rows,array $own):array {
    $ownIds=array_unique(array_map(fn($g)=>(int)$g['game_id'],$own));
    foreach($rows as &$r){$other=array_unique(array_map(fn($g)=>(int)$g['game_id'],$r['games']??[]));$r['common_count']=count(array_intersect($ownIds,$other));}unset($r);
    usort($rows,fn($a,$b)=>($b['score']<=>$a['score'])?:($b['common_count']<=>$a['common_count'])?:strcmp($a['username'],$b['username']));
    return $rows;
}
function v4_players(array $u):array {return v4_rank_matches(players($u),mygames($u['id']));}
