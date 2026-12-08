<?php
declare(strict_types=1);
require_once __DIR__.'/upgrade.php';
const PLATFORMS=['PC','PS5','PS4','Xbox Series','Xbox One','Switch','Mobile'];
const STYLES=['Détente','Compétitif','Coopération','Découverte'];
const LEVELS=[1=>'Débutant',2=>'Intermédiaire',3=>'Confirmé',4=>'Avancé',5=>'Expert'];
const SLOTS=['Lun–Ven 00–06','Lun–Ven 06–12','Lun–Ven 12–18','Lun–Ven 18–24','Sam–Dim 00–06','Sam–Dim 06–12','Sam–Dim 12–18','Sam–Dim 18–24'];
const AGES=['','16–17','18–24','25–34','35+'];
const REASONS=['Spam','Harcèlement','Faux profil','Lien suspect','Autre'];
function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $url = getenv('DATABASE_URL');
    if (!$url && is_file(__DIR__.'/../.env')) {
        $env = parse_ini_file(__DIR__.'/../.env', false, INI_SCANNER_RAW);
        $url = trim($env['DATABASE_URL'] ?? '', '"');
    }
    $p = parse_url(trim($url ?: ''));
    if (!$p || !isset($p['host'], $p['user'], $p['path']) || !in_array($p['scheme'] ?? '', ['postgresql','postgres'], true)) {
        throw new RuntimeException('DATABASE_URL non configurée');
    }
    $host = strtolower($p['host']);
    $port = (int)($p['port'] ?? 5432);
    $name = rawurldecode(ltrim($p['path'], '/'));
    if (!preg_match('/^[a-zA-Z0-9.-]+$/D', $host) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $name) || $port < 1 || $port > 65535) {
        throw new RuntimeException('Configuration invalide');
    }
    $user = rawurldecode($p['user']);
    $pass = rawurldecode($p['pass'] ?? '');
    $attrs = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
    $dsn = "pgsql:host=$host;port=$port;dbname=$name;sslmode=require;connect_timeout=15";
    $isNeon = str_ends_with($host, '.neon.tech');
    $endpoint = preg_replace('/-pooler$/D', '', explode('.', $host)[0]);
    try {
        $pdo = new PDO($dsn, $user, $pass, $attrs);
    } catch (PDOException $e) {
        gm_db_log($e, 'initial');
        // Neon routes old clients without TLS SNI using its endpoint option.
        if (!$isNeon || !preg_match('/^ep-[a-z0-9-]+$/D', $endpoint) || !str_contains(strtolower($e->getMessage()), 'endpoint id is not specified')) {
            throw $e;
        }
        // Pass a libpq connection option, not a PDO attribute or a modified password.
        // PDO_PGSQL passes the connection string to libpq.
        try {
            $pdo = new PDO($dsn . " options=endpoint=$endpoint", $user, $pass, $attrs);
            error_log('GameMatch DB: endpoint_retry=success');
        } catch (PDOException $retry) {
            gm_db_log($retry, 'endpoint_retry');
            throw $retry;
        }
    }
    return $pdo;
}
function gm_db_log(PDOException $e, string $stage): void {
    $m = strtolower($e->getMessage());
    $state = (string)($e->errorInfo[0] ?? $e->getCode());
    if (!preg_match('/^[A-Z0-9]{5}$/D', $state)) $state = 'unknown';
    $reason = match(true) {
        str_contains($m, 'endpoint id is not specified') => 'NEON_ENDPOINT_MISSING',
        str_contains($m, 'password authentication failed') => 'AUTH_FAILED',
        str_contains($m, 'could not translate host name') || str_contains($m, 'name or service not known') => 'DNS_FAILED',
        str_contains($m, 'connection refused') => 'CONNECTION_REFUSED',
        str_contains($m, 'network is unreachable') => 'NETWORK_UNREACHABLE',
        str_contains($m, 'timeout') || str_contains($m, 'timed out') => 'CONNECTION_TIMEOUT',
        str_contains($m, 'unsupported startup parameter') => 'UNSUPPORTED_STARTUP_PARAMETER',
        str_contains($m, 'invalid connection option') => 'INVALID_CONNECTION_OPTION',
        str_contains($m, 'could not connect to compute') || str_contains($m, "couldn't connect to compute") => 'NEON_COMPUTE_UNAVAILABLE',
        str_contains($m, 'server closed the connection') => 'SERVER_CLOSED_CONNECTION',
        str_contains($m, 'ssl') || str_contains($m, 'tls') || str_contains($m, 'connection is insecure') => 'TLS_ERROR',
        str_contains($m, 'does not exist') && str_contains($m, 'database') => 'DATABASE_NOT_FOUND',
        str_contains($m, 'role') && str_contains($m, 'does not exist') => 'ROLE_NOT_FOUND',
        str_contains($m, 'too many connections') => 'CONNECTION_LIMIT',
        default => 'UNCLASSIFIED_CONNECTION_ERROR'
    };
    // Never log a DSN, database username, password, URL or the raw exception.
    error_log('GameMatch DB: stage='.$stage.' reason='.$reason.' sqlstate='.$state);
}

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
