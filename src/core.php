<?php
declare(strict_types=1);
require_once __DIR__.'/upgrade.php';
const PLATFORMS=['PC','PS5','PS4','Xbox Series','Xbox One','Switch','Mobile'];
const STYLES=['Détente','Compétitif','Coopération','Découverte'];
const LEVELS=[1=>'Débutant',2=>'Intermédiaire',3=>'Confirmé',4=>'Avancé',5=>'Expert'];
const SLOTS=['Lun–Ven 00–06','Lun–Ven 06–12','Lun–Ven 12–18','Lun–Ven 18–24','Sam–Dim 00–06','Sam–Dim 06–12','Sam–Dim 12–18','Sam–Dim 18–24'];
const AGES=['','16–17','18–24','25–34','35+'];
const REASONS=['Spam','Harcèlement','Faux profil','Lien suspect','Autre'];
function db(): PDO { static $pdo; if($pdo)return $pdo; $url=getenv('DATABASE_URL'); if(!$url&&is_file(__DIR__.'/../.env')){$env=parse_ini_file(__DIR__.'/../.env',false,INI_SCANNER_RAW);$url=trim($env['DATABASE_URL']??'', '"');} $p=parse_url($url?:''); if(!$p||!isset($p['host'],$p['user'],$p['path']))throw new RuntimeException('DATABASE_URL non configurée'); $host=$p['host'];$port=(int)($p['port']??5432);$name=rawurldecode(ltrim($p['path'],'/'));if(!preg_match('/^[a-zA-Z0-9.-]+$/',$host)||!preg_match('/^[a-zA-Z0-9_-]+$/',$name))throw new RuntimeException('Configuration invalide');$pdo=new PDO("pgsql:host=$host;port=$port;dbname=$name;sslmode=require;connect_timeout=8",rawurldecode($p['user']),rawurldecode($p['pass']??''),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);return $pdo; }
function q(string $sql,array $args=[]):PDOStatement {$s=db()->prepare($sql);foreach(array_values($args) as $i=>$v)$s->bindValue($i+1,$v,is_bool($v)?PDO::PARAM_BOOL:(is_int($v)?PDO::PARAM_INT:($v===null?PDO::PARAM_NULL:PDO::PARAM_STR)));$s->execute();return $s;}
function one(string $sql,array $a=[]):array|false{return q($sql,$a)->fetch();} function all(string $sql,array $a=[]):array{return q($sql,$a)->fetchAll();}
function tx(callable $fn):void{db()->beginTransaction();try{$fn();db()->commit();}catch(Throwable $e){db()->rollBack();throw $e;}}
function h(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field(string $k,int $max=200):string{$v=$_POST[$k]??'';return is_string($v)?trim(function_exists('mb_substr')?mb_substr($v,0,$max):substr($v,0,$max)):'';}
function get(string $k):string{$v=$_GET[$k]??'';return is_string($v)?substr($v,0,200):'';}
function uuid(string $s):bool{return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$s);}
function url(string $p='',array $a=[]):string{return '/'.($p||$a?'?'.http_build_query(['p'=>$p]+$a):'');}
function go(string $p='',string $notice='',array $a=[]):never{if($notice!=='')$a['notice']=$notice;header('Location: '.url($p,$a),true,303);exit;}
function cookie(string $key,string $value,int $expires):void{setcookie($key,$value,['expires'=>$expires,'path'=>'/','secure'=>getenv('VERCEL')==='1'||(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);}
function token(string $name):string{$v=$_COOKIE[$name]??'';return is_string($v)&&preg_match('/^[a-f0-9]{64}$/D',$v)?$v:'';}
function current_user():array|false{$t=token('gm_session');if(!$t)return false;return one("SELECT u.*,array_to_json(u.availability)::text AS slots_json FROM sessions s JOIN users u ON u.id=s.user_id WHERE s.token_hash=? AND s.expires_at>now() AND NOT u.suspended",[hash('sha256',$t)]);}
function start_session(string $id):void{$old=token('gm_session');if($old)q('DELETE FROM sessions WHERE token_hash=?',[hash('sha256',$old)]);$t=bin2hex(random_bytes(32));q("INSERT INTO sessions VALUES(?,?,now()+interval '7 days')",[hash('sha256',$t),$id]);cookie('gm_session',$t,time()+604800);cookie('gm_csrf',bin2hex(random_bytes(32)),time()+604800);}
function logout():void{$t=token('gm_session');if($t)q('DELETE FROM sessions WHERE token_hash=?',[hash('sha256',$t)]);cookie('gm_session','',time()-3600);cookie('gm_csrf','',time()-3600);}
function rate(string $key,int $max,int $seconds):bool{$r=one("INSERT INTO login_attempts VALUES(?,1,now()+CAST(? AS int)*interval '1 second') ON CONFLICT(key) DO UPDATE SET attempts=CASE WHEN login_attempts.reset_at<=now() THEN 1 ELSE login_attempts.attempts+1 END,reset_at=CASE WHEN login_attempts.reset_at<=now() THEN excluded.reset_at ELSE login_attempts.reset_at END RETURNING attempts",[$key,$seconds]);return (int)$r['attempts']<=$max;}
function allowed(string $me,string $target):bool{return uuid($target)&&$me!==$target&&(bool)one('SELECT id FROM users WHERE id=? AND NOT suspended AND NOT EXISTS(SELECT 1 FROM blocks WHERE (user_id=? AND target_id=?) OR (user_id=? AND target_id=?))',[$target,$me,$target,$target,$me]);}
function notify(string $id,string $body):void{q('INSERT INTO notifications(user_id,body) VALUES(?,?)',[$id,$body]);}
function mygames(string $id):array{return all('SELECT ug.*,g.name,g.emoji FROM user_games ug JOIN games g ON g.id=ug.game_id WHERE ug.user_id=? ORDER BY g.name',[$id]);}
function games():array{return all('SELECT * FROM games ORDER BY name');}
function slots(array $u):array{return json_decode($u['slots_json']??'[]',true)?:[];}
function compatibility(array $a,array $b,array $as,array $bs):int{return array_sum(compatibility_details($a,$b,$as,$bs));}
function players(array $u):array{$id=$u['id'];$own=mygames($id);$rows=all("SELECT u.id,u.username,u.bio,u.style,u.age_group,u.languages,array_to_json(u.availability)::text slots_json,COALESCE((SELECT json_agg(json_build_object('game_id',ug.game_id,'name',g.name,'platform',ug.platform,'level',ug.level,'emoji',g.emoji)) FROM user_games ug JOIN games g ON g.id=ug.game_id WHERE ug.user_id=u.id),'[]'::json)::text games_json FROM users u WHERE u.id<>? AND NOT u.suspended AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.user_id=? AND b.target_id=u.id) OR (b.target_id=? AND b.user_id=u.id)) ORDER BY u.created_at DESC LIMIT 300",[$id,$id,$id]);foreach($rows as &$p){$p['games']=json_decode($p['games_json'],true)?:[];$p['criteria']=compatibility_details($own,$p['games'],slots($u),slots($p));$p['score']=array_sum($p['criteria']);}unset($p);usort($rows,fn($a,$b)=>$b['score']<=>$a['score']);return $rows;}
function friends(string $id):array{return all('SELECT f.*,u.id,u.username FROM friends f JOIN users u ON u.id=CASE WHEN f.sender=? THEN f.receiver ELSE f.sender END WHERE (f.sender=? OR f.receiver=?) AND NOT u.suspended AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.user_id=? AND b.target_id=u.id) OR (b.target_id=? AND b.user_id=u.id)) ORDER BY f.created_at DESC',[$id,$id,$id,$id,$id]);}
function isfriend(string $id,string $t):bool{return (bool)one("SELECT 1 FROM friends WHERE status='accepted' AND ((sender=? AND receiver=?) OR (sender=? AND receiver=?))",[$id,$t,$t,$id]);}
