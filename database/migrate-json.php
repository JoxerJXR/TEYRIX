<?php
/* Run from CLI: php database/migrate-json.php. Idempotent; never deletes source JSON. */
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only.\n");}
require_once __DIR__.'/../api/v1/db.php';$pdo=teyrix_db();if(!$pdo){fwrite(STDERR,"MySQL connection unavailable. Configure data/db-config.php first.\n");exit(1);}
$dir=dirname(__DIR__).'/data';$files=glob($dir.'/*.json');$pdo->beginTransaction();$count=0;
try{
 $put=$pdo->prepare('INSERT INTO legacy_json_records(dataset,record_key,payload,payload_sha,imported_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE payload=VALUES(payload),payload_sha=VALUES(payload_sha),imported_at=VALUES(imported_at)');
 foreach($files as $file){$name=basename($file,'.json');$raw=file_get_contents($file);$data=json_decode($raw,true);if(!is_array($data)){fwrite(STDERR,"Skip invalid JSON: ".$name."\n");continue;}
  foreach($data as $key=>$value){$recordKey=is_array($value)&&isset($value['id'])?(string)$value['id']:(is_string($key)?$key:(string)$key);$payload=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$put->execute(array($name,$recordKey,$payload,hash('sha256',$payload)));$count++;}
 }
 /* Preserve user login credentials and identifiers in the normalized account table. */
 $usersFile=$dir.'/users.json';if(is_file($usersFile)){$users=json_decode(file_get_contents($usersFile),true);if(is_array($users)){$u=$pdo->prepare('INSERT INTO users(id,username,email,password_hash,role,display_name,bio,website,avatar,created_at) VALUES(?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE email=VALUES(email),password_hash=VALUES(password_hash),role=VALUES(role),display_name=VALUES(display_name),bio=VALUES(bio),website=VALUES(website),avatar=VALUES(avatar)');$st=$pdo->prepare('INSERT IGNORE INTO user_stats(user_id,xp,level,updated_at) VALUES(?,0,1,NOW())');foreach($users as $x){if(empty($x['id'])||empty($x['username'])||empty($x['email'])||empty($x['password_hash']))continue;$u->execute(array($x['id'],$x['username'],$x['email'],$x['password_hash'],isset($x['role'])?$x['role']:'user',isset($x['display_name'])?$x['display_name']:$x['username'],isset($x['bio'])?$x['bio']:'',isset($x['website'])?$x['website']:'',isset($x['avatar'])?$x['avatar']:'',date('Y-m-d H:i:s',strtotime(isset($x['created_at'])?$x['created_at']:'now'))));$st->execute(array($x['id']));}}}
 /* Restore XP for lessons completed before the MySQL migration. */
 $progressFile=$dir.'/progress.json';if(is_file($progressFile)){$progress=json_decode(file_get_contents($progressFile),true);if(is_array($progress))foreach($progress as $uid=>$entry){if(empty($entry['completed'])||!is_array($entry['completed']))continue;foreach($entry['completed'] as $lessonId=>$completedAt){$xp=$pdo->prepare("INSERT IGNORE INTO xp_events(user_id,event_key,xp,reference_id,created_at) VALUES(?,'lesson_complete',50,?,NOW())");$xp->execute(array($uid,(string)$lessonId));if($xp->rowCount()){$st=$pdo->prepare('UPDATE user_stats SET xp=xp+50,updated_at=NOW() WHERE user_id=?');$st->execute(array($uid));}}}}
 $pdo->exec('UPDATE user_stats SET level=FLOOR(SQRT(xp/100))+1');
 $pdo->commit();echo "Imported or refreshed ".$count." JSON records. Source JSON files were not changed.\n";
}catch(Exception $e){$pdo->rollBack();fwrite(STDERR,"Migration failed: ".$e->getMessage()."\n");exit(1);}
