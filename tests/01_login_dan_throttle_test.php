<?php
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Repositories\UserRepository; use App\Services\{AuthService,LoginThrottle};
class FakeUsers extends UserRepository {
  public array $rows=[]; public function __construct(){}
  public function findByUsername(string $u): ?array { foreach($this->rows as $r) if($r['username']===strtolower(trim($u))) return $r; return null; }
  public function findById(string $id): ?array { return null; }
  public function hasActiveOwner(): bool { foreach($this->rows as $r) if($r['role']==='owner'&&$r['is_active']==='TRUE') return true; return false; }
  public function create(array $d): void { $d['_row']=count($this->rows)+2; $this->rows[]=$d; }
  public function update(int $n, array $d): void { foreach($this->rows as &$r) if($r['_row']===$n) $r=array_merge($r,$d); }
}
$ok=0;$fail=0;
function t(string $n,bool $c){global $ok,$fail; $c?$ok++:$fail++; echo ($c?'PASS ':'FAIL ').$n."\n";}
$dir=sys_get_temp_dir().'/thr'.bin2hex(random_bytes(3));
$u=new FakeUsers; $svc=new AuthService($u,new LoginThrottle($dir));
$id=$svc->createUser('Ibu Toko','Owner1','rahasia123','owner');
t('owner dibuat, id USR-',str_starts_with($id,'USR-'));
t('hash bukan plaintext',$u->rows[0]['password_hash']!=='rahasia123' && password_verify('rahasia123',$u->rows[0]['password_hash']));
t('username disimpan lowercase',$u->rows[0]['username']==='owner1');
try{$svc->createUser('X','owner2','rahasia123','owner');t('owner kedua ditolak',false);}catch(InvalidArgumentException $e){t('owner kedua ditolak',true);}
try{$svc->createUser('X','owner1','rahasia123','cashier');t('username duplikat ditolak',false);}catch(InvalidArgumentException $e){t('username duplikat ditolak',true);}
try{$svc->createUser('X','kasir1','pendek','cashier');t('password pendek ditolak',false);}catch(InvalidArgumentException $e){t('password pendek ditolak',true);}
try{$svc->createUser('X','A B','rahasia123','cashier');t('username aneh ditolak',false);}catch(InvalidArgumentException $e){t('username aneh ditolak',true);}
$svc->createUser('Kasir','kasir1','kasirpass1','cashier');
$r=$svc->attempt('OWNER1','rahasia123','1.1.1.1');
t('login benar (case-insensitive)',$r['ok']===true && $r['user']['role']==='owner');
t('last_login_at terisi',$u->rows[0]['last_login_at']!=='');
$r=$svc->attempt('owner1','salah','1.1.1.1'); t('password salah ditolak',$r['ok']===false && $r['message']==='Username atau password salah.');
$r2=$svc->attempt('tidakada','salah','1.1.1.1'); t('username tak ada: pesan sama',$r2['message']===$r['message']);
for($i=0;$i<4;$i++) $svc->attempt('owner1','salah','1.1.1.1');
$r=$svc->attempt('owner1','rahasia123','1.1.1.1'); t('terkunci setelah 5 gagal (walau password benar)',$r['ok']===false && str_contains($r['message'],'Terlalu banyak'));
$r=$svc->attempt('owner1','rahasia123','2.2.2.2'); t('IP lain tidak terkunci',$r['ok']===true);
$u->rows[1]['is_active']='FALSE';
$r=$svc->attempt('kasir1','kasirpass1','3.3.3.3'); t('akun nonaktif ditolak',$r['ok']===false);
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
