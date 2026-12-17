<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/FakeSheets.php';
use App\Services\BackupService;
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function rrmdir($d){foreach(glob($d.'/*')?:[] as $f)is_dir($f)?rrmdir($f):unlink($f);@rmdir($d);}
$tmp=sys_get_temp_dir().'/tokotest-'.bin2hex(random_bytes(4)); mkdir($tmp);
$s=new FakeSheets;
$s->data['Products']=[['product_id'=>'P1','category_id'=>'C','sku'=>'S','barcode'=>'','product_name'=>'Kopi, "Hitam"','unit'=>'pcs','average_cost'=>'1000','last_purchase_price'=>'1000','selling_price'=>'2000','stock'=>'5','minimum_stock'=>'1','allow_decimal_quantity'=>'FALSE','is_active'=>'TRUE','created_at'=>'','updated_at'=>'']];
$s->data['_KoneksiTest']=[];

$b=new BackupService($s,$tmp);
$r=$b->run(3);
t('cadangan dibuat di subfolder bertanda waktu',is_dir($r['path'])&&preg_match('/\d{8}-\d{6}$/',$r['path'])===1);
t('semua sheet skema ada sebagai CSV',count(glob($r['path'].'/*.csv'))===count(array_filter(array_keys($s->data),fn($n)=>$n[0]!=='_')));
t('sheet uji (_) dilewati',!file_exists($r['path'].'/_KoneksiTest.csv'));
$rows=array_map('str_getcsv',file($r['path'].'/Products.csv',FILE_IGNORE_NEW_LINES));
t('CSV: header + 1 baris, koma dan tanda kutip tetap utuh',count($rows)===2&&$rows[0][0]==='product_id'&&$rows[1][4]==='Kopi, "Hitam"');
$m=json_decode(file_get_contents($r['path'].'/manifest.json'),true);
t('manifest: jumlah baris per sheet',$m['rows']['Products']===1&&$m['rows']['Users']===0);
t('izin berkas 0600, folder 0700',(fileperms($r['path'])&0777)===0700&&(fileperms($r['path'].'/Products.csv')&0777)===0600);
t('zip dibuat dan berisi CSV',$r['zip']===null||(class_exists(ZipArchive::class)&&($z=new ZipArchive)&&$z->open($r['zip'])===true&&$z->locateName(basename($r['path']).'/Products.csv')!==false));
// retensi: buat folder lama palsu
foreach(['20200101-000000','20200102-000000','20200103-000000'] as $d){mkdir("$tmp/$d");file_put_contents("$tmp/$d.zip",'x');}
mkdir("$tmp/catatan-saya"); 
sleep(1); $r2=$b->run(2);
$left=array_map('basename',array_filter(glob("$tmp/*",GLOB_ONLYDIR),fn($d)=>preg_match('/\d{8}-\d{6}$/',$d)));
t('retensi: hanya 2 terbaru tersisa, yang lama dihapus',count($left)===2&&in_array(basename($r['path']),$left,true)&&in_array(basename($r2['path']),$left,true)&&$r2["removed"]===3);
t('retensi: zip lama ikut dihapus, folder lain tidak disentuh',!file_exists("$tmp/20200101-000000.zip")&&is_dir("$tmp/catatan-saya"));
t('keep < 1 ditolak',(function()use($b){try{$b->run(0);return false;}catch(RuntimeException $e){return true;}})());
// gagal di tengah -> tidak ada cadangan setengah jadi
class BrokenSheets extends FakeSheets { public function getSheetData(string $n): array { if($n==='Sales') throw new RuntimeException('koneksi putus'); return parent::getSheetData($n); } }
$before=count(glob("$tmp/*",GLOB_ONLYDIR)); sleep(1);
try{(new BackupService(new BrokenSheets,$tmp))->run(5);$thrown=false;}catch(RuntimeException $e){$thrown=str_contains($e->getMessage(),'koneksi putus');}
t('gagal di tengah: galat dilempar, folder setengah jadi dihapus',$thrown&&count(glob("$tmp/*",GLOB_ONLYDIR))===$before);
rrmdir($tmp);
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
