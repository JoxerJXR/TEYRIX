<?php
/* TEYRIX PDO bootstrap. Keep credentials in data/db-config.php, never commit them. */
function teyrix_db(){
 static $pdo=null;if($pdo instanceof PDO)return $pdo;
 $file=dirname(__DIR__,2).'/data/db-config.php';
 if(!is_file($file))return null;
 $cfg=require $file;if(!is_array($cfg))return null;
 $host=isset($cfg['host'])?$cfg['host']:'localhost';$name=isset($cfg['database'])?$cfg['database']:'';$user=isset($cfg['username'])?$cfg['username']:'';$pass=isset($cfg['password'])?$cfg['password']:'';
 if($name===''||$user==='')return null;
 $dsn='mysql:host='.$host.';dbname='.$name.';charset=utf8mb4';
 try{$pdo=new PDO($dsn,$user,$pass,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false));return $pdo;}catch(Exception $e){error_log('TEYRIX MySQL connection failed: '.$e->getMessage());return null;}
}
function teyrix_db_json($data,$status){http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function teyrix_db_user(){return isset($_SESSION['teyrix_user']['id'])?$_SESSION['teyrix_user']:null;}
function teyrix_db_level($xp){return max(1,(int)floor(sqrt(max(0,(int)$xp)/100))+1);}
function teyrix_db_award($pdo,$uid,$key,$xp,$ref){
 $q=$pdo->prepare('INSERT IGNORE INTO xp_events(user_id,event_key,xp,reference_id,created_at) VALUES(?,?,?,?,NOW())');$q->execute(array($uid,$key,(int)$xp,(string)$ref));
 if(!$q->rowCount())return false;
 $q=$pdo->prepare('INSERT INTO user_stats(user_id,xp,level,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE xp=xp+VALUES(xp),level=VALUES(level),updated_at=NOW()');
 $q->execute(array($uid,(int)$xp,1));$q=$pdo->prepare('SELECT xp FROM user_stats WHERE user_id=?');$q->execute(array($uid));$total=(int)$q->fetchColumn();$level=teyrix_db_level($total);$q=$pdo->prepare('UPDATE user_stats SET level=? WHERE user_id=?');$q->execute(array($level,$uid));
 return array('xp'=>$total,'level'=>$level,'gained'=>(int)$xp);
}
