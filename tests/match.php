<?php
require __DIR__.'/../src/core.php';
$a=[['game_id'=>1,'platform'=>'PC','level'=>3]];
$cases=[[$a,$a,['soir'],['soir'],100],[$a,$a,[],[],70],[$a,[['game_id'=>1,'platform'=>'PS5','level'=>3]],[],[],20],[$a,[['game_id'=>2,'platform'=>'PC','level'=>3]],[],[],0],[$a,[['game_id'=>1,'platform'=>'PC','level'=>5]],['soir'],['soir'],90]];
foreach($cases as $i=>[$a,$b,$x,$y,$expected]){if(compatibility($a,$b,$x,$y)!==$expected){fwrite(STDERR,'Test '.($i+1)." échoué\n");exit(1);}echo 'Test '.($i+1)." OK\n";}
