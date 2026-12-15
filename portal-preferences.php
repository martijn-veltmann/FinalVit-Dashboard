<?php
declare(strict_types=1);
// Only UI preferences. No credentials, permissions or business data are accepted.
const FV_PREF_PAGES=["Dashboard","Bestellingen","Business","Finance","Assortiment","Klanten","Voorraad & Logistiek","Omzet & orders","Groei & marktaandeel","Europese prijzen","Prijsbronnen & URL’s","Marketing & Markt","SEO & GEO","Europese Google-posities","Google Analytics & Search Console","Google Ads & Shopping","Meta & Social Media","Nieuwsbrieven & affiliates","Concurrenten monitoring","Website & conversie","Actiecentrum","Strategische voortgang","AI & kansen","Roadmap","Algemeen","Verkoopkanalen","Instellingen","Dagelijkse data","Tracking & Analytics","Gebruikers","AI & Automatisering","Database & archief"];
const FV_PREF_WIDGETS=["success","market","briefing","commerce","chart","seo","tasks","strategy","radar","sources"];
function fv_pref_schema(PDO $db):void{
    $db->exec("CREATE TABLE IF NOT EXISTS fv_user_preferences (user_id BIGINT UNSIGNED PRIMARY KEY, preferences TEXT NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES fv_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function fv_pref_validate(array $patch):array{
    $out=[];
    foreach($patch as $k=>$v){
        switch($k){
        case 'lang': if(!in_array($v,['nl','en','de'],true))throw new InvalidArgumentException('Ongeldige taal');break;
        case 'theme': if(!in_array($v,['light','dark'],true))throw new InvalidArgumentException('Ongeldige weergave');break;
        case 'largeText':case 'reduceMotion':case 'contrast':case 'sidebarCollapsed':
            if(!is_bool($v))throw new InvalidArgumentException('Ongeldige voorkeur');break;
        case 'workspace':
            if(!is_string($v)||!preg_match('/^(all|holomed|finalvit|levertraan|shop-[a-f0-9]{16})$/D',$v))throw new InvalidArgumentException('Ongeldig verkoopkanaal');break;
        case 'orderColumns':
            $allowed=['country','customer_type','checkout_type','attribution','channel','status','total'];
            if(!is_array($v)||!array_is_list($v)||count($v)>count($allowed))throw new InvalidArgumentException('Ongeldige orderkolommen');
            $seen=[];foreach($v as $col){if(!is_string($col)||!in_array($col,$allowed,true)||isset($seen[$col]))throw new InvalidArgumentException('Ongeldige orderkolom');$seen[$col]=true;}break;
        case 'favorites':
            if(!is_array($v)||!array_is_list($v)||count($v)>count(FV_PREF_PAGES))throw new InvalidArgumentException('Ongeldige favorieten');
            $seen=[];foreach($v as $p){if(!is_string($p)||!in_array($p,FV_PREF_PAGES,true)||isset($seen[$p]))throw new InvalidArgumentException('Ongeldige favoriet');$seen[$p]=true;}break;
        case 'layout':
            if(!is_array($v)||!array_is_list($v)||count($v)>count(FV_PREF_WIDGETS))throw new InvalidArgumentException('Ongeldige indeling');
            $seen=[];$clean=[];foreach($v as $w){
                if(!is_array($w)||!is_string($w['id']??null)||!in_array($w['id'],FV_PREF_WIDGETS,true)||isset($seen[$w['id']])||!in_array($w['span']??null,[1,2,3,4],true)||!is_bool($w['hidden']??null))throw new InvalidArgumentException('Ongeldige widget');
                $seen[$w['id']]=true;$clean[]=['id'=>$w['id'],'span'=>$w['span'],'hidden'=>$w['hidden']];
            }$v=$clean;break;
        default:throw new InvalidArgumentException('Onbekende voorkeur');
        }$out[$k]=$v;
    }return $out;
}
function fv_pref_decode(string $json):array{
    $v=json_decode($json,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($v))throw new RuntimeException('Ongeldige voorkeuren');
    return fv_pref_validate($v);
}
function fv_pref_read(PDO $db,int $id):array{
    $q=$db->prepare('SELECT preferences FROM fv_user_preferences WHERE user_id=?');$q->execute([$id]);$v=$q->fetchColumn();
    return is_string($v)?fv_pref_decode($v):[];
}
function fv_pref_patch(PDO $db,int $id,array $patch):array{
    $patch=fv_pref_validate($patch);
    $db->beginTransaction();try{
        $db->prepare("INSERT INTO fv_user_preferences(user_id,preferences) VALUES(?,'{}') ON DUPLICATE KEY UPDATE user_id=user_id")->execute([$id]);
        $q=$db->prepare('SELECT preferences FROM fv_user_preferences WHERE user_id=? FOR UPDATE');$q->execute([$id]);
        $next=array_replace(fv_pref_decode((string)$q->fetchColumn()),$patch);
        $db->prepare('UPDATE fv_user_preferences SET preferences=? WHERE user_id=?')->execute([json_encode((object)$next,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$id]);
        $db->commit();return $next;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
