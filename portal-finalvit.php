<?php
declare(strict_types=1);
require_once __DIR__.'/portal-finalvit-access.php';
require_once __DIR__.'/portal-inventory.php';

// Only the channel decision is stored here. Never copy or mutate a stock balance.
function fv_web_install(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS fv_web_decisions (
        scope_id VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        product_id VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        version BIGINT UNSIGNED NOT NULL, state VARCHAR(16) NOT NULL,
        selection LONGTEXT NOT NULL, position INT UNSIGNED NOT NULL,
        source_revision CHAR(64) CHARACTER SET ascii NOT NULL,
        actor BIGINT UNSIGNED NOT NULL, changed_at DATETIME NOT NULL,
        PRIMARY KEY(scope_id,product_id,version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function fv_web_history(PDO $db): array {
    $q=fv_cat_query($db,'SELECT product_id,version,state,selection,position,source_revision,changed_at
        FROM fv_web_decisions WHERE scope_id=? ORDER BY product_id,version DESC',[FV_WEB_SCOPE]);
    $rows=[];
    foreach ($q as $r) {
        $id=$r['product_id'];
        if (count($rows[$id]??[])>=10) continue;
        $rows[$id][]=[
            'version'=>(int)$r['version'],'state'=>$r['state'],'units'=>fv_cat_decode($r['selection']),
            'position'=>(int)$r['position'],'source'=>$r['source_revision'],'at'=>$r['changed_at']
        ];
    }
    return $rows;
}

function fv_web_stock(array $unit,?array $free,array $registry): array {
    $rules=$unit['rules'];
    $attributes=[];
    foreach (($unit['attributes']??[]) as $attr) if (is_string($attr['option']??null)) $attributes[]=$attr['option'];
    $checked=($free['status']??'')==='observed';
    return [
        'id'=>$unit['id'],'sku'=>$unit['sku']??'','name'=>implode(' / ',$attributes),
        'physical'=>$unit['quantity'],'asOf'=>$unit['provenance']['as_of'],'source'=>$unit['provenance']['source'],
        'free'=>$checked?$free['quantity']:null,'freeAsOf'=>$free['as_of']??null,'freeState'=>$free['status']??'unknown',
        'groupLimit'=>$rules['group:websites']['ceiling']??null,'channelLimit'=>$rules['channel:finalvit']['ceiling']??null,
        'threshold'=>$rules['channel:finalvit']['threshold']??null,
        'ceiling'=>fv_inv_ceiling($unit['quantity'],$rules,'channel:finalvit',$registry),
        'reserved'=>null,'available'=>null
    ];
}

function fv_web_rows(PDO $db,array $groups,?string $only=null): array {
    $scopes=fv_inv_scope_registry($groups);
    if (($scopes['channel:finalvit']??null)!=='group:websites') throw new RuntimeException('channel_missing');
    $history=fv_web_history($db);
    $plans=$db->query('SELECT product_id,channels FROM fv_catalog_plans')->fetchAll(PDO::FETCH_KEY_PAIR);
    // AS-01 drafts are internal even when their channel plan is missing or stale.
    // Check ownership in bulk, independently of the denormalized display flags.
    $drafts=array_fill_keys($db->query('SELECT product_id FROM fv_catalog_native_drafts')->fetchAll(PDO::FETCH_COLUMN),true);
    $free=fv_inv_free_read($db);
    $units=[];$versions=[];
    foreach (fv_inv_read($db) as $uid=>$u) {
        $id=$u['product_id'];
        if ($only!==null && $only!==$id) continue;
        $units[$id][]=fv_web_stock($u,$free[$uid]??null,$scopes);
        $versions[$id][]=[$uid,$u['provenance']['revision'],$u['rule_revision'],$free[$uid]['revision']??null,$u['languages']??[]];
    }
    $titles=[];$refs=[];$texts=[];$sources=[];
    foreach ($db->query("SELECT product_id,unit_id,kind,locale,source_id,payload FROM fv_catalog_records
        WHERE active=1 AND locale IN ('nl','en') ORDER BY source_id") as $r) {
        $id=$r['product_id'];$lang=$r['locale'];
        if ($only!==null && $id!==$only) continue;
        // Re-importing the same payload preserves approval. A changed record or
        // language binding requires review, even if its display title is identical.
        $sources[$id][]=hash('sha256',fv_cat_json($r));
        if ($r['kind']==='product') $titles[$id][$lang][]=fv_cat_text_plain(fv_cat_decode($r['payload'])['name']??'');
        if ($r['unit_id']!==null) $refs[$id][$r['unit_id']][$lang][]=(string)$r['source_id'];
    }
    foreach ($db->query("SELECT product_id,locale,channel_id,fields,state,source_hash,updated_at FROM fv_catalog_texts
        WHERE channel_id IN ('','finalvit') AND locale IN ('nl','en') ORDER BY channel_id,locale") as $r) {
        $id=$r['product_id'];
        if ($only!==null && $id!==$only) continue;
        $texts[$id][]=hash('sha256',fv_cat_json($r));
        if ($r['state']==='approved' && count($titles[$id][$r['locale']]??[])===1) {
            $name=fv_cat_decode($r['fields'])['title']??'';
            if (is_string($name) && trim($name)!=='') $titles[$id][$r['locale']]=[$name];
        }
    }
    $out=[];
    foreach (fv_inv_products($db) as $id=>$p) {
        if ($only!==null && $only!==$id) continue;
        if (isset($drafts[$id]) || in_array('native_draft',$p['flags']??[],true)) continue;
        // The catalogue's implicit "finalvit" fallback is never an explicit release.
        $planned=isset($plans[$id]) && in_array('finalvit',fv_cat_decode($plans[$id]),true);
        if (!in_array('finalvit',$p['channels'],true)) continue;
        $items=$units[$id]??[];$problems=[];$labels=[];
        if (!$planned) $problems[]='plan';
        if ($p['lifecycle']['state']!=='active') $problems[]='inactive';
        if (!$items) $problems[]='units';
        if (!empty($p['flags'])) $problems[]='identity';
        foreach (['nl','en'] as $lang) {
            $labels[$lang]=count($titles[$id][$lang]??[])===1?trim($titles[$id][$lang][0]):'';
            if ($labels[$lang]==='') $problems[]='title_'.$lang;
        }
        foreach ($items as &$item) {
            $identity=$refs[$id][$item['id']]??[];
            $item['linked']=count($identity['nl']??[])===1 && count($identity['en']??[])===1;
        }
        unset($item);
        $source=hash('sha256',fv_cat_json([FV_WEB_SCOPE,$id,$p['lifecycle_revision'],$planned,$items,
            $versions[$id]??[],$refs[$id]??[],$texts[$id]??[],$labels,$problems,$sources[$id]??[]]));
        $events=$history[$id]??[];
        $latest=$events[0]??null;
        $state=$latest['state']??'none';
        $selected=$latest['units']??[];
        if ($latest && $state!=='withdrawn' && !hash_equals($latest['source'],$source)) $state='changed';
        $eligible=array_column(array_filter($items,static fn($u)=>$u['linked']),'id');
        if (array_diff($selected,$eligible)) $problems[]='translation';
        $out[$id]=[
            'id'=>$id,'name'=>$p['name'],'brand'=>$p['brand']??'','titles'=>$labels,'type'=>$p['type'],
            'planned'=>$planned,'problems'=>$problems,'units'=>$items,'state'=>$state,
            'selected'=>$selected,'position'=>$latest['position']??100,'version'=>$latest['version']??0,
            'source'=>$source,'history'=>array_map(static fn($v)=>array_intersect_key($v,array_flip(['version','state','at'])), $events)
        ];
    }
    return $out;
}

function fv_web_read(PDO $db,array $groups,array $rights): array {
    fv_web_permit($rights,'view');
    $db->beginTransaction();
    try {
        $rows=fv_web_rows($db,$groups);
        $db->commit();
        return ['target'=>'new.finalvit.com','rights'=>$rights,'products'=>array_values($rows)];
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}

function fv_web_change(PDO $db,array $actor,array $groups,array $rights,array $input,callable $recheck): int {
    fv_cat_admin($actor);
    $action=$input['action']??null;
    if (!in_array($action,['edit','withdraw'],true)) throw new InvalidArgumentException('action');
    fv_web_permit($rights,$action);
    $id=$input['id']??null;
    $keys=['action','id','version','source'];
    if ($action==='edit') $keys=array_merge($keys,['units','position']);
    if (array_diff(array_keys($input),$keys) || !fv_cat_id($id) || !is_int($input['version']??null)
        || !is_string($input['source']??null)) throw new InvalidArgumentException('fields');
    $db->beginTransaction();
    try {
        // Coordinate with the existing master-first lock order. No stock/plan writes.
        if (!fv_cat_query($db,'SELECT id FROM fv_catalog_master WHERE id=? AND active=1 FOR UPDATE',[$id])->fetchColumn()) {
            throw new RuntimeException('conflict');
        }
        $row=fv_web_rows($db,$groups,$id)[$id]??null;
        if (!$row || $row['version']!==$input['version'] || !hash_equals($row['source'],$input['source'])) {
            throw new RuntimeException('conflict');
        }
        $selection=[];$position=$row['position'];$state='withdrawn';
        if ($action==='edit') {
            $selection=$input['units']??null;$position=$input['position']??null;
            if (!is_array($selection) || !array_is_list($selection) || !$selection || count($selection)>500
                || !is_int($position) || $position<1 || $position>9999) throw new InvalidArgumentException('selection');
            foreach ($selection as $uid) if (!fv_cat_id($uid)) throw new InvalidArgumentException('unit');
            if (count(array_unique($selection))!==count($selection)
                || array_diff($selection,array_column($row['units'],'id'))) throw new InvalidArgumentException('unit');
            if (in_array('inactive',$row['problems'],true)) throw new RuntimeException('conflict');
            sort($selection,SORT_STRING);
            $state='draft';
        } elseif (!in_array($row['state'],['draft','changed'],true)) {
            throw new RuntimeException('conflict');
        }
        $user=fv_cat_query($db,'SELECT id,role,must_change,active FROM fv_users WHERE id=? FOR UPDATE',[(int)$actor['id']])->fetch(PDO::FETCH_ASSOC);
        if (!$user || (int)$user['active']!==1 || $user['role']!=='admin' || (int)$user['must_change']!==0) {
            throw new RuntimeException('forbidden');
        }
        fv_web_permit($recheck($user),$action);
        $next=$row['version']+1;
        fv_cat_query($db,'INSERT INTO fv_web_decisions
            (scope_id,product_id,version,state,selection,position,source_revision,actor,changed_at)
            VALUES(?,?,?,?,?,?,?,?,?)',
            [FV_WEB_SCOPE,$id,$next,$state,fv_cat_json($selection),$position,$row['source'],(int)$actor['id'],fv_cat_now()]);
        $db->commit();
        return $next;
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}
