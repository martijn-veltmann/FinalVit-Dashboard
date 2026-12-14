<?php
declare(strict_types=1);
require_once __DIR__.'/portal-meta-social.php';

const FV_META_CENTRAL_TYPES = [
    'facebook'=>'Facebook Insights', 'instagram'=>'Instagram Insights',
    'ads'=>'Meta Ads', 'catalog'=>'Meta Catalogus', 'pixel'=>'Meta Pixel & Tracking',
];

function fv_central_channel(string $dir,array $actor,string $channel): void
{
    fv_meta_admin($actor);
    if (!in_array($channel,array_column(fv_channels_load($dir),'id'),true)) throw new InvalidArgumentException('Onbekend verkoopkanaal.');
}

function fv_central_type(string $type): string
{
    return FV_META_CENTRAL_TYPES[$type]??throw new InvalidArgumentException('Onbekend Meta-bedrijfsmiddel.');
}

function fv_central_get(string $dir,string $channel): array
{
    return fv_meta_read($dir,'central')[$channel]??[];
}

function fv_central_configure(string $dir,array $actor,string $channel,string $business,string $token): void
{
    fv_central_channel($dir,$actor,$channel);
    $business=fv_social_id($business);
    $token=trim($token)===''?'':fv_meta_token($token);
    fv_meta_locked($dir,static function(array $channels)use($dir,$channel,$business,$token):void {
        $old=$channels[$channel]??[];
        if ($token==='' && (!isset($old['token']) || $business!==($old['business']??null))) throw new InvalidArgumentException('Vul het centrale token in.');
        $token=$token===''?$old['token']:$token;
        if ($business===($old['business']??null) && $token===($old['token']??null)) return;
        $record=['business'=>$business,'token'=>$token,'inventory'=>[],'assets'=>[]];
        if ($business===($old['business']??null)) {
            $record['assets']=$old['assets']??[];
            foreach ($record['assets'] as &$items) {
                foreach ($items as &$item) unset($item['check']);
                unset($item);
            }
            unset($items);
        }
        $channels[$channel]=$record;
        fv_meta_write($dir,$channels,'central');
    },'central');
}

function fv_central_http(string $path,array $query,string $token): array
{
    if (!preg_match('~\A(?:me|act_[1-9][0-9]{0,20}|[1-9][0-9]{0,20})(?:/(?:accounts|adaccounts|owned_instagram_accounts|owned_product_catalogs|owned_pixels|insights))?\z~',$path)) {
        throw new InvalidArgumentException('Ongeldige Meta-bron.');
    }
    return fv_meta_graph_request(FV_META_GRAPH.$path,$query,$token);
}

function fv_central_list(string $path,array $query,string $token,callable $http): array
{
    $rows=[]; $after=null;
    for ($i=0;$i<3;$i++) {
        $params=$query+['limit'=>50];
        if ($after!==null) $params['after']=$after;
        $result=$http($path,$params,$token);
        if (!is_array($result['data']??null) || !array_is_list($result['data'])) throw new RuntimeException('Ongeldig Meta-lijstantwoord.');
        array_push($rows,...$result['data']);
        if (empty($result['paging']['next'])) return [$rows,false];
        $cursor=$result['paging']['cursors']['after']??null;
        if (!is_string($cursor)||$cursor===''||strlen($cursor)>2048||$cursor===$after) return [$rows,true];
        $after=$cursor;
    }
    return [$rows,true];
}

function fv_central_discover(string $dir,array $actor,string $channel,string $type,?callable $http=null): array
{
    fv_central_channel($dir,$actor,$channel);
    fv_central_type($type);
    $http??='fv_central_http';
    return fv_meta_locked($dir,static function(array $channels)use($dir,$channel,$type,$http):array {
        $record=$channels[$channel]??[];
        if (!isset($record['token'],$record['business'])) throw new InvalidArgumentException('Sla eerst het centrale Meta-token en bedrijfsportfolio-ID op.');
        $business=$record['business'];
        [$path,$fields]=match($type) {
            'facebook'=>['me/accounts','id,name'],
            'instagram'=>[$business.'/owned_instagram_accounts','id,username'],
            'ads'=>['me/adaccounts','id,account_id,name'],
            'catalog'=>[$business.'/owned_product_catalogs','id,name'],
            'pixel'=>[$business.'/owned_pixels','id,name'],
        };
        if ($type==='instagram') {
            try {[$rows,$partial]=fv_central_list($path,['fields'=>$fields],$record['token'],$http);}
            catch (FVMetaApiException $error) {
                if ($error->httpStatus!==400 || $error->apiCode!==100) throw $error;
                $rows=[];$partial=true;
            }
            if (!$rows) {
                [$pages,$limited]=fv_central_list('me/accounts',['fields'=>'id,instagram_business_account{id,username}'],$record['token'],$http);
                foreach ($pages as $page) if (is_array($page['instagram_business_account']??null)) $rows[]=$page['instagram_business_account'];
                $partial=$partial||$limited;
            }
        } else [$rows,$partial]=fv_central_list($path,['fields'=>$fields],$record['token'],$http);
        $items=[];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            try {
                $id=$type==='ads'?fv_meta_account((string)($row['account_id']??$row['id']??'')):fv_social_id((string)($row['id']??''));
            } catch (InvalidArgumentException $e) {continue;}
            $name=$row['name']??$row['username']??$id;
            $items[$id]=['id'=>$id,'name'=>is_string($name)?substr($name,0,180):$id];
        }
        $record['inventory'][$type]=['items'=>array_values($items),'partial'=>$partial,'checked_at'=>gmdate('c')];
        $channels[$channel]=$record;
        fv_meta_write($dir,$channels,'central');
        return $record['inventory'][$type];
    },'central');
}

function fv_central_assign(string $dir,array $actor,string $channel,string $type,string $id,string $language): void
{
    fv_central_channel($dir,$actor,$channel);
    fv_central_type($type);
    $id=$type==='ads'?fv_meta_account($id):fv_social_id($id);
    if (!in_array($language,['nl','en','de','other','all'],true)) throw new InvalidArgumentException('Kies een taal.');
    if (!in_array($type,['facebook','instagram'],true)) $language='all';
    fv_meta_locked($dir,static function(array $channels)use($dir,$channel,$type,$id,$language):void {
        $record=$channels[$channel]??[];
        if (!isset($record['token'])) throw new InvalidArgumentException('Configureer eerst Meta Central.');
        $items=$record['assets'][$type]??[];
        if (count($items)>=8 && !isset($items[$id])) throw new InvalidArgumentException('Maximaal acht accounts per dienst.');
        $name=$items[$id]['name']??$id;
        foreach ($record['inventory'][$type]['items']??[] as $candidate) {
            if ($candidate['id']===$id) {$name=$candidate['name'];break;}
        }
        $items[$id]=array_replace($items[$id]??[],['id'=>$id,'name'=>$name,'language'=>$language]);
        $record['assets'][$type]=$items;
        $channels[$channel]=$record;
        fv_meta_write($dir,$channels,'central');
    },'central');
}

function fv_central_unassign(string $dir,array $actor,string $channel,string $type,string $id): void
{
    fv_central_channel($dir,$actor,$channel);
    fv_central_type($type);
    $id=$type==='ads'?fv_meta_account($id):fv_social_id($id);
    fv_meta_locked($dir,static function(array $channels)use($dir,$channel,$type,$id):void {
        if (!isset($channels[$channel]['assets'][$type][$id])) return;
        unset($channels[$channel]['assets'][$type][$id]);
        if ($type==='ads' && ($channels[$channel]['active_ads']??null)===$id) unset($channels[$channel]['active_ads']);
        fv_meta_write($dir,$channels,'central');
    },'central');
}

// Explicit opt-in; the old Meta Ads configuration is never rewritten.
function fv_central_activate_ads(string $dir,array $actor,string $channel,?string $id): void
{
    fv_central_channel($dir,$actor,$channel);
    $id=$id===null?null:fv_meta_account($id);
    fv_meta_locked($dir,static function(array $channels)use($dir,$channel,$id):void {
        $record=$channels[$channel]??[];
        if (!isset($record['token'])) throw new InvalidArgumentException('Configureer eerst Meta Central.');
        if ($id===null) unset($record['active_ads']);
        else {
            $item=$record['assets']['ads'][$id]??[];
            if (($item['check']['state']??null)!=='success' || empty($item['report'])) throw new InvalidArgumentException('Synchroniseer dit advertentieaccount eerst succesvol.');
            $record['active_ads']=$id;
        }
        $channels[$channel]=$record;
        fv_meta_write($dir,$channels,'central');
    },'central');
}

function fv_central_active_ads(array $record): ?array
{
    $id=$record['active_ads']??null;
    if (!is_string($id) || !isset($record['assets']['ads'][$id])) return null;
    $copy=$record;
    $copy['assets']['ads']=[$id=>$record['assets']['ads'][$id]];
    $status=fv_central_status($copy,'ads');
    $status['report']=$status['accounts'][0]['report'];
    $status['property']=$id;
    return $status;
}

function fv_central_page_token(string $id,string $token,callable $http): string
{
    [$rows]=fv_central_list('me/accounts',['fields'=>'id,access_token'],$token,$http);
    foreach ($rows as $row) {
        if ((string)($row['id']??'')===$id && is_string($row['access_token']??null)) return fv_meta_token($row['access_token']);
    }
    throw new FVMetaApiException(403,200);
}

function fv_central_report(string $type,array $item,string $token,callable $http): array
{
    $id=$item['id'];
    if (in_array($type,['facebook','instagram'],true)) {
        $credential=$type==='facebook'?fv_central_page_token($id,$token,$http):$token;
        $reader=static function(string $service,string $account,string $resource,array $query,string $credential)use($http):array {
            if ($service==='instagram' && $resource==='') $query['fields']='id,username,followers_count';
            return $http($account.$resource,$query,$credential);
        };
        return fv_social_report($type,['account'=>$id,'token'=>$credential],$reader);
    }
    if ($type==='ads') {
        $account=$http('act_'.$id,['fields'=>'account_id,currency,timezone_name'],$token);
        if ((string)($account['account_id']??'')!==$id) throw new RuntimeException('Meta bevestigt het advertentieaccount niet.');
        return fv_meta_report(['account'=>$id,'token'=>$token],$account,
            static fn($account,$path,$query,$credential)=>$http('act_'.$account.$path,$query,$credential));
    }
    $fields=$type==='catalog'?'id,name,product_count,feed_count':'id,name';
    $account=$http($id,['fields'=>$fields],$token);
    if ((string)($account['id']??'')!==$id) throw new RuntimeException('Meta bevestigt het bedrijfsmiddel niet.');
    $report=['synced_at'=>gmdate('c'),'name'=>is_string($account['name']??null)?substr($account['name'],0,180):$id];
    if ($type==='catalog') {
        $report['product_count']=fv_social_metric($account['product_count']??null);
        $report['feed_count']=fv_social_metric($account['feed_count']??null);
    } else {
        // Metadata access is not proof of correct conversion measurement.
        try {
            $tracking=$http($id,['fields'=>'id,last_fired_time'],$token);
            if ((string)($tracking['id']??'')===$id && is_string($tracking['last_fired_time']??null)) {
                $time=strtotime($tracking['last_fired_time']);
                if ($time!==false) $report['last_fired_at']=gmdate('c',$time);
            }
        } catch (FVMetaApiException $e) {
            if ($e->httpStatus!==400 || $e->apiCode!==100) throw $e;
        }
        $report['last_fired_at']??=null;
    }
    return $report;
}

function fv_central_check(string $dir,array $actor,string $channel,string $type,string $id,bool $sync=false,?callable $http=null): bool
{
    fv_central_channel($dir,$actor,$channel);
    fv_central_type($type);
    $id=$type==='ads'?fv_meta_account($id):fv_social_id($id);
    $http??='fv_central_http';
    return fv_meta_locked($dir,static function(array $channels)use($dir,$channel,$type,$id,$sync,$http):bool {
        $record=$channels[$channel]??[];
        $item=$record['assets'][$type][$id]??null;
        if (!$item || !isset($record['token'])) throw new InvalidArgumentException('Wijs eerst een bedrijfsmiddel toe.');
        $previous=$item['check']??[];
        try {
            $report=fv_central_report($type,$item,$record['token'],$http);
            if ($sync) {
                $old=$item['report']??[];
                if (isset($report['followers'],$old['followers'],$old['synced_at'])) {
                    $report['followers_change']=$report['followers']-$old['followers'];
                    $report['followers_since']=$old['synced_at'];
                }
                $item['report']=$report;
            }
            $item['check']=fv_connection_attempt($previous,'success');
        } catch (Throwable $e) {
            $access=$e instanceof FVMetaApiException && $e->needsAccess();
            $message=$e instanceof FVMetaApiException?$e->getMessage():'Meta-controle mislukt. Probeer opnieuw.';
            if ($access) $message.=' Controleer de tokenrechten en de toewijzing van dit bedrijfsmiddel.';
            $item['check']=fv_connection_attempt($previous,$access?'required':'error',$message);
        }
        $record['assets'][$type][$id]=$item;
        $channels[$channel]=$record;
        fv_meta_write($dir,$channels,'central');
        return $item['check']['state']==='success';
    },'central');
}

function fv_central_public(array $record,string $type): array
{
    $accounts=[];
    foreach ($record['assets'][$type]??[] as $item) {
        $status=fv_connection_status($item['check']??null,null,null,'Nog niet gecontroleerd.');
        $accounts[]=['id'=>$item['id'],'name'=>$item['name'],'language'=>$item['language'],
            'report'=>$item['report']??null]+$status;
    }
    return $accounts;
}

function fv_central_status(array $record,string $type): array
{
    $accounts=fv_central_public($record,$type);
    $states=array_column($accounts,'state');
    $state=!$accounts?'disconnected':(in_array('error',$states,true)?'error':(in_array('required',$states,true)?'required':'success'));
    $checked=array_values(array_filter(array_column($accounts,'checked_at')));
    $success=array_values(array_filter(array_column($accounts,'last_success_at')));
    return ['state'=>$state,'checked_at'=>$checked?max($checked):null,'last_success_at'=>$accounts && count($success)===count($accounts)?min($success):null,
        'message'=>!$accounts?'Wijs een bedrijfsmiddel toe via Meta Central.':'',
        'property'=>'','can_test'=>!empty($accounts),'can_sync'=>!empty($accounts),'central'=>true,
        'report'=>null,'accounts'=>$accounts];
}
