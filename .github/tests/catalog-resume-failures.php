<?php
declare(strict_types=1);
// Exercise the real page transactions on a disposable database, with no Woo connection.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_resume_failures(PDO $db,PDO $peer,string $dir,array $pages,callable $state):void{
    foreach([$db,$peer] as $connection)verify(!$connection->inTransaction()
        &&$connection->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test','Disposable resume fixture only');
    verify($db->query('SELECT CONNECTION_ID()')->fetchColumn()!==$peer->query('SELECT CONNECTION_ID()')->fetchColumn()
        &&count($pages)===27&&$pages[0][2]['total']===253&&count($pages[26][2]['rows'])===3
        &&count(array_unique(array_column([...$pages[0][2]['rows'],...$pages[1][2]['rows']],'id')))===2*FV_CAT_PAGE,
        'Independent observer and full paged fixture');
    $accepted=$state();
    $snapshot=static fn()=>[$db->query('SELECT * FROM fv_catalog_import WHERE id=1')->fetch(PDO::FETCH_ASSOC),
        $db->query('SELECT * FROM fv_catalog_stage ORDER BY source_id')->fetchAll(PDO::FETCH_ASSOC)];
    $restart=static function()use($peer,$dir,$snapshot,$state,$accepted):void{
        fv_cat_start($peer,$dir);
        [$cursor,$rows]=$snapshot();
        verify($cursor['phase']==='products'&&(int)$cursor['page']===1&&(int)$cursor['parent_cursor']===0
            &&$cursor['expected']===null&&$cursor['finished_at']===null&&$cursor['error_code']===null
            &&$rows===[]&&$state()===$accepted,'Explicit start clears only staging and progress');
    };
    $restart();
    foreach(['fetch'=>'woo_network','total'=>'source_count_changed','repeat'=>'catalog_storage',
        'duplicate'=>'catalog_storage','variants'=>'incomplete_variation_list'] as $case=>$error){
        $stop=$case==='variants'?26:1;
        $calls=0;
        $fetch=static function(array $keys,?int $parent,int $page)use($pages,$case,$stop,&$calls):array{
            $index=$calls++;
            verify($index<=$stop,'Unexpected retry');
            [$target,$number,$response]=$pages[$index];
            verify($keys===[]&&$parent===$target&&$page===$number,'Expected simulated request');
            if($index!==$stop)return $response;
            switch($case){
                case 'fetch':throw new RuntimeException('woo_network');
                case 'total':$response['total']++;break; // Page count and size remain valid.
                case 'repeat':return $pages[0][2];
                case 'duplicate':
                    // The duplicate exists only after inserting the first row of this same page.
                    $response['rows'][FV_CAT_PAGE-1]['id']=$response['rows'][0]['id'];
                    break;
                case 'variants':array_pop($response['rows']);break;
            }
            return $response;
        };
        for($i=0;$i<$stop;$i++)$status=fv_cat_step($peer,$dir,[],$fetch);
        [$cursor,$rows]=$snapshot();
        verify($calls===$stop&&$status['phase']===($stop===1?'products':'variations')
            &&count($rows)===($stop===1?FV_CAT_PAGE:253)&&$state()===$accepted,'Valid prefix before '.$case);
        $failed=fv_cat_step($peer,$dir,[],$fetch);
        $cursor['phase']='failed';$cursor['error_code']=$error;$cursor['finished_at']=$failed['finished_at'];
        verify($calls===$stop+1&&!$peer->inTransaction()&&$failed['phase']==='failed'&&$failed['error_code']===$error
            &&$failed['finished_at']!==null
            &&$snapshot()===[$cursor,$rows]&&$state()===$accepted,'Failure preserves cursor and staged rows: '.$case);
        verify(fv_cat_step($db,$dir,[],$fetch)===$failed&&$calls===$stop+1
            &&$snapshot()===[$cursor,$rows]&&$state()===$accepted,'Failed import cannot retry implicitly: '.$case);
        $restart();
    }
    echo "AS-01 resume: 5 failures preserved cursor, stage and catalogue; no implicit retries, 5 clean restarts\n";
}
