<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../src/core.php';
tx(fn()=>db()->exec(file_get_contents(__DIR__.'/schema.sql')));
echo "Schéma GameMatch V3 installé / mis à jour.\n";
