<?php
declare(strict_types=1);
// Only call with a server-authenticated actor; never accept an actor from request data.
function fv_require_admin_actor(array $actor):void{
    if(($actor['role']??'')!=='admin'||(int)($actor['must_change']??1)!==0||(int)($actor['id']??0)<1)throw new RuntimeException('Geen beheerdersrechten.');
}
function fv_manage_portal_user(PDO $db,array $actor,string $action,array $fields):string{
    fv_require_admin_actor($actor);
    $get=static fn(string $k):string=>is_string($fields[$k]??null)?$fields[$k]:'';
    if($action==='add'){
        $email=fv_email($get('email'));$name=trim($get('name'));
        if($name===''||strlen($name)>120)throw new InvalidArgumentException('Vul de naam in.');
        $role=$get('role')?:'member';
        if(!in_array($role,['admin','member'],true))throw new InvalidArgumentException('Ongeldige gebruikersrol.');
        if($role==='admin'&&$get('confirm_admin')!=='yes')throw new InvalidArgumentException('Bevestig de volledige beheerdersrechten.');
        $hash=fv_password($get('temporary'));
        $db->prepare('INSERT INTO fv_users(email,name,password_hash,role,must_change) VALUES(?,?,?,?,1)')->execute([$email,$name,$hash,$role]);
        return $role==='admin'?'Beheerder toegevoegd. Deel het tijdelijke wachtwoord veilig.':'Medewerker toegevoegd. Deel het tijdelijke wachtwoord veilig.';
    }
    if(!in_array($action,['reset','disable','enable'],true))throw new InvalidArgumentException('Onbekende actie.');
    $id=filter_var($fields['id']??null,FILTER_VALIDATE_INT);
    if(!$id||$id===(int)$actor['id'])throw new InvalidArgumentException('Ongeldig account.');
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT id FROM fv_users WHERE id=? AND role='member' FOR UPDATE");
        $q->execute([$id]);if(!$q->fetch())throw new InvalidArgumentException('Medewerker niet gevonden.');
        if($action==='reset')$db->prepare('UPDATE fv_users SET password_hash=?,must_change=1 WHERE id=?')->execute([fv_password($get('temporary')),$id]);
        else $db->prepare('UPDATE fv_users SET active=? WHERE id=?')->execute([$action==='enable'?1:0,$id]);
        $db->prepare('DELETE FROM fv_sessions WHERE user_id=?')->execute([$id]);$db->commit();
        return 'Account bijgewerkt. Oude sessies zijn ingetrokken.';
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
