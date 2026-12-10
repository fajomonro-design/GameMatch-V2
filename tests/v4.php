<?php
declare(strict_types=1);
require __DIR__.'/../src/v4.php';
function test(bool $ok,string $label):void{if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a90sAAAAASUVORK5CYII=');
test(v4_image_info($png)['mime']==='image/png','PNG valide');
test(v4_image_info('not an image')===null,'texte refusé');
test(v4_image_info('<svg xmlns="http://www.w3.org/2000/svg"/>')===null,'SVG refusé');
test(v4_image_info(str_repeat('x',V4_IMAGE_MAX+1))===null,'taille excessive refusée');
test(v4_image_info('')===null,'image vide refusée');
test(!str_contains(v4_placeholder('<script>'),'<script>'),'placeholder échappé');
$r=v4_rank_matches([['username'=>'A','score'=>90,'games'=>[['game_id'=>1]]],['username'=>'B','score'=>90,'games'=>[['game_id'=>1],['game_id'=>2]]],['username'=>'C','score'=>100,'games'=>[]]],[['game_id'=>1],['game_id'=>2]]);
test(array_column($r,'username')===['C','B','A'],'score puis nombre de jeux communs');
test($r[1]['common_count']===2,'comptage des jeux distincts');
