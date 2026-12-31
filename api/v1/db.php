<?php
/* TEYRIX PDO bootstrap. Keep credentials in data/db-config.php, never commit them. */
function teyrix_db(){
 static $pdo=null;if($pdo instanceof PDO)return $pdo;
 $file=dirname(__DIR__,2).'/data/db-config.php';
 if(!is_file($file)||!class_exists('PDO')||!in_array('mysql',PDO::getAvailableDrivers(),true))return null;
 $cfg=require $file;if(!is_array($cfg))return null;
 $host=isset($cfg['host'])?$cfg['host']:'localhost';$name=isset($cfg['database'])?$cfg['database']:'';$user=isset($cfg['username'])?$cfg['username']:'';$pass=isset($cfg['password'])?$cfg['password']:'';
 if($name===''||$user==='')return null;
 $dsn='mysql:host='.$host.';dbname='.$name.';charset=utf8mb4';
 try{$pdo=new PDO($dsn,$user,$pass,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false));return $pdo;}catch(Exception $e){error_log('TEYRIX MySQL connection failed: '.$e->getMessage());return null;}
}
function teyrix_db_json($data,$status){http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');$json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_PARTIAL_OUTPUT_ON_ERROR);if($json===false||$json===''){$json='{"error":"Не удалось сформировать JSON-ответ сервера."}';}echo $json;exit;}
function teyrix_db_user(){return isset($_SESSION['teyrix_user']['id'])?$_SESSION['teyrix_user']:null;}
function teyrix_db_level($xp){return min(666,max(1,(int)floor(sqrt(max(0,(int)$xp)/100))+1));}
function teyrix_db_award($pdo,$uid,$key,$xp,$ref){
 $q=$pdo->prepare('INSERT IGNORE INTO xp_events(user_id,event_key,xp,reference_id,created_at) VALUES(?,?,?,?,NOW())');$q->execute(array($uid,$key,(int)$xp,(string)$ref));
 if(!$q->rowCount())return false;
 $q=$pdo->prepare('INSERT INTO user_stats(user_id,xp,level,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE xp=xp+VALUES(xp),level=VALUES(level),updated_at=NOW()');
 $q->execute(array($uid,(int)$xp,1));$q=$pdo->prepare('SELECT xp FROM user_stats WHERE user_id=?');$q->execute(array($uid));$total=(int)$q->fetchColumn();$level=teyrix_db_level($total);$q=$pdo->prepare('UPDATE user_stats SET level=? WHERE user_id=?');$q->execute(array($level,$uid));
 return array('xp'=>$total,'level'=>$level,'gained'=>(int)$xp);
}

function teyrix_db_check_achievements($pdo,$uid){
 $q=$pdo->prepare("SELECT COUNT(*) FROM xp_events WHERE user_id=? AND event_key='lesson_complete'");$q->execute(array($uid));$lessons=(int)$q->fetchColumn();$q=$pdo->prepare("SELECT COUNT(*) FROM xp_events WHERE user_id=? AND event_key='showcase_work'");$q->execute(array($uid));$works=(int)$q->fetchColumn();$q=$pdo->prepare("SELECT COUNT(*) FROM xp_events WHERE user_id=? AND event_key='showcase_comment'");$q->execute(array($uid));$comments=(int)$q->fetchColumn();
 $q=$pdo->prepare("SELECT level FROM user_stats WHERE user_id=?");$q->execute(array($uid));$level=(int)$q->fetchColumn();
 $q=$pdo->prepare("SELECT id,rule_key,threshold,xp_reward,title FROM achievements WHERE active=1");$q->execute();$all=$q->fetchAll();
 foreach($all as $a){$value=$a['rule_key']==='lessons'?$lessons:($a['rule_key']==='works'?$works:($a['rule_key']==='comments'?$comments:($a['rule_key']==='level'?$level:0)));if($value<(int)$a['threshold'])continue;
  $q=$pdo->prepare("INSERT IGNORE INTO user_achievements(user_id,achievement_id,earned_at) VALUES(?,?,NOW())");$q->execute(array($uid,$a['id']));
  if($q->rowCount()){if((int)$a['xp_reward']>0)teyrix_db_award($pdo,$uid,'achievement_reward',(int)$a['xp_reward'],$a['id']);$n=$pdo->prepare("INSERT INTO notifications(user_id,kind,title,body,url,created_at) VALUES(?,?,?,?,?,NOW())");$n->execute(array($uid,'achievement','Новое достижение: '.$a['title'],'Вы открыли новое достижение TEYRIX.','/profile.php'));}
 }
}
