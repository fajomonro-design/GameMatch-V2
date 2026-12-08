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
 $u=current_user();$public=in_array($p,['','login','register','rules','recover'],true);if(!$public&&!$u)go('login');if($u&&in_array($p,['','login','register'],true))go('dashboard');if($p==='admin'&&$u['role']!=='admin'){http_response_code(403);exit('Accès interdit.');}
 ob_start();echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>GameMatch V3 — Find your squad</title><link rel="stylesheet" href="/style.css"><link rel="icon" href="/icon.svg"><script src="/app.js" defer></script></head><body>';if($public)publicpage($p);else shell($u,$p);echo '</body></html>';ob_end_flush();
}catch(Throwable $e){if(ob_get_level())ob_end_clean();error_log('GameMatch: '.get_class($e).' / '.$e->getCode());http_response_code(500);echo '<!doctype html><html lang="fr"><meta charset="utf-8"><link rel="stylesheet" href="/style.css"><div class="auth-wrap"><div class="panel auth"><h1>Service indisponible</h1><p>Vérifie la configuration PostgreSQL, DATABASE_URL et le schéma SQL. Réessaie ensuite.</p><a class="button primary" href="/">Retour</a></div></div></html>';}
