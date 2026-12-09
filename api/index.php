<?php
declare(strict_types=1);
require_once __DIR__.'/../src/core.php';
require_once __DIR__.'/../src/actions.php';
require_once __DIR__.'/../src/upgrade.php';
require_once __DIR__.'/../src/views.php';
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$csrf=token('gm_csrf');$p=get('p');$method=$_SERVER['REQUEST_METHOD']??'GET';
try{
 if($method==='POST'){if(!$csrf||!hash_equals($csrf,field('csrf',64))){http_response_code(403);exit('Formulaire expiré. Recharge la page.');}actions(field('op'),current_user());}
 if($method!=='GET'&&$method!=='HEAD'){http_response_code(405);exit('Méthode interdite.');}
 if(!$csrf){$csrf=bin2hex(random_bytes(32));cookie('gm_csrf',$csrf,time()+604800);}
 $u=current_user();$public=in_array($p,['','login','register','rules','recover'],true);if(!$public&&!$u)go('login');if($u&&in_array($p,['','login','register'],true))go('dashboard');
 if($p==='admin'&&($u['role']??null)!=='admin'){
     // Diagnostic temporaire : uniquement dans les logs serveur, jamais dans la page.
     // Aucun mot de passe, jeton, e-mail ou URL de connexion complète.
     try {
         $dbInfo=one('SELECT current_database() AS name, current_schema() AS schema');
         error_log('ADMIN DEBUG: '.json_encode([
             'username'=>$u['username']??null,
             'role'=>$u['role']??null,
             'database_host'=>parse_url((string)getenv('DATABASE_URL'),PHP_URL_HOST)?:null,
             'database'=>$dbInfo['name']??null,
             'schema'=>$dbInfo['schema']??null,
             'environment'=>getenv('VERCEL_ENV')?:'local'
         ],JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE));
     } catch(Throwable $diagnosticError) {
         error_log('ADMIN DEBUG: diagnostic unavailable');
     }
     http_response_code(403);exit('Accès interdit.');
 }
 ob_start();echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>GameMatch V3 — Find your squad</title><link rel="stylesheet" href="/style.css"><link rel="icon" href="/icon.svg"><script src="/app.js" defer></script></head><body>';if($public)publicpage($p);else shell($u,$p);echo '</body></html>';ob_end_flush();
}catch(Throwable $e){if(ob_get_level())ob_end_clean();$message=strtolower($e->getMessage());
 $code=(string)$e->getCode();
 $sqlstate=$e instanceof PDOException ? ($e->errorInfo[0]??$code) : '-';
 $reason=match(true){
  str_contains($message,'could not find driver')=>'PDO_PGSQL_MISSING',
  str_contains($message,'database_url non configur')=>'DATABASE_URL_MISSING_OR_INVALID',
  str_contains($message,'configuration invalide')=>'DATABASE_URL_INVALID',
  str_contains($message,'password authentication failed')||$sqlstate==='28P01'=>'AUTH_FAILED',
  str_contains($message,'does not exist')&&$sqlstate==='42P01'=>'TABLE_MISSING',
  $sqlstate==='42703'=>'COLUMN_MISSING',
  str_contains($message,'could not translate host name')=>'DNS_FAILED',
  str_contains($message,'timeout')||str_contains($message,'timed out')=>'CONNECTION_TIMEOUT',
  str_contains($message,'ssl')||str_contains($message,'tls')=>'SSL_OR_TLS_ERROR',
  $e instanceof PDOException=>'PDO_ERROR',
  default=>'PHP_ERROR'
 };
 error_log('GameMatch diagnostic: reason='.$reason.' class='.get_class($e).' code='.$code.' sqlstate='.$sqlstate.' DATABASE_URL='.(getenv('DATABASE_URL')?'present':'absent').' pdo_pgsql='.(extension_loaded('pdo_pgsql')?'present':'absent').' VERCEL_ENV='.(in_array(getenv('VERCEL_ENV'),['production','preview','development'],true)?getenv('VERCEL_ENV'):'unknown'));http_response_code(500);echo '<!doctype html><html lang="fr"><meta charset="utf-8"><link rel="stylesheet" href="/style.css"><div class="auth-wrap"><div class="panel auth"><h1>Service indisponible</h1><p>Vérifie la configuration PostgreSQL, DATABASE_URL et le schéma SQL. Réessaie ensuite.</p><a class="button primary" href="/">Retour</a></div></div></html>';}
