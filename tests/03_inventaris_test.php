<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/FakeSheets.php';
use App\Repositories\{CategoryRepository,ProductRepository,StockMovementRepository,UserRepository}; use App\Services\{ProductService,InventoryService,AuditLogger,ValidationException};
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function bad(callable $f,string $field=''): bool { try{$f();return false;}catch(ValidationException $e){return $field===''||isset($e->errors[$field]);} }
$s=new FakeSheets; $a=new AuditLogger($s);
$s->data['Users'][]=['user_id'=>'USR-1','full_name'=>'Ibu','username'=>'ibu','password_hash'=>'x','role'=>'owner','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>''];
$s->data['Categories'][]=['category_id'=>'CAT-1','category_name'=>'Sembako','description'=>'','is_active'=>'TRUE','created_at'=>'','updated_at'=>''];
$mk=fn($id,$name,$dec,$stock,$min)=>['product_id'=>$id,'category_id'=>'CAT-1','sku'=>$id,'barcode'=>'','product_name'=>$name,'unit'=>'kg','average_cost'=>'1000','last_purchase_price'=>'1000','selling_price'=>'2000','stock'=>$stock,'minimum_stock'=>$min,'allow_decimal_quantity'=>$dec,'is_active'=>'TRUE','created_at'=>'','updated_at'=>''];
$s->data['Products']=[$mk('P1','Beras','TRUE','0','5'),$mk('P2','Mie','FALSE','10','5'),$mk('P3','Gula','TRUE','3','5')];
$inv=new InventoryService(new ProductRepository($s),new StockMovementRepository($s),new UserRepository($s),$a);
$sm=$inv->summary(); t('ringkasan: 3 jenis, 1 habis, 1 rendah(3<=5), 1 tersedia',$sm==['types'=>3,'available'=>1,'low'=>1,'out'=>1]);
$r=$inv->adjust('P1','25,5','initial','','USR-1');
t('stok awal 0 -> 25,5',$r==['before'=>0,'after'=>25.5,'delta'=>25.5]);
$p=$s->data['Products'][0]; t('stok produk terupdate',$p['stock']==='25.5');
$m=end($s->data['Stock_Movements']);
t('movement ADJUSTMENT tercatat lengkap',$m['movement_type']==='ADJUSTMENT'&&$m['quantity']==='25.5'&&$m['stock_before']==='0'&&$m['stock_after']==='25.5'&&$m['reference_type']==='manual'&&$m['user_id']==='USR-1'&&$m['notes']==='Stok awal');
t('audit inventory.adjust tercatat',end($s->data['Audit_Logs'])['action']==='inventory.adjust');
$r=$inv->adjust('P1','20','damaged','2 kantong bocor','USR-1');
t('kurangi: delta negatif -5.5',$r['delta']==-5.5 && $s->data['Products'][0]['stock']==='20');
t('catatan menyatu dengan alasan',str_contains(end($s->data['Stock_Movements'])['notes'],'rusak')&&str_contains(end($s->data['Stock_Movements'])['notes'],'bocor'));
t('stok sama ditolak',bad(fn()=>$inv->adjust('P1','20','opname','','USR-1'),'new_stock'));
t('negatif ditolak',bad(fn()=>$inv->adjust('P1','-1','opname','','USR-1'),'new_stock'));
t('huruf ditolak',bad(fn()=>$inv->adjust('P1','abc','opname','','USR-1'),'new_stock'));
t('kosong ditolak',bad(fn()=>$inv->adjust('P1','','opname','','USR-1'),'new_stock'));
t('desimal ditolak utk produk non-desimal',bad(fn()=>$inv->adjust('P2','2,5','opname','','USR-1'),'new_stock'));
t('alasan kosong ditolak',bad(fn()=>$inv->adjust('P2','8','','','USR-1'),'reason'));
t('alasan tak dikenal ditolak',bad(fn()=>$inv->adjust('P2','8','hack','','USR-1'),'reason'));
t('"Lainnya" tanpa catatan ditolak',bad(fn()=>$inv->adjust('P2','8','other','','USR-1'),'note'));
t('produk tak ada ditolak',bad(fn()=>$inv->adjust('NOPE','8','opname','','USR-1')));
$n=count($s->data['Stock_Movements']); try{$inv->adjust('P2','-3','opname','','USR-1');}catch(ValidationException $e){}
t('input gagal tidak menulis movement',count($s->data['Stock_Movements'])===$n && $s->data['Products'][1]['stock']==='10');
$inv->adjust('P2','0','lost','','USR-1'); t('stok boleh jadi 0',$s->data['Products'][1]['stock']==='0');
$inv->adjust('P2','7','other','dihitung ulang gudang','USR-1');
$h=$inv->movements([]); t('riwayat: 4 catatan, terbaru di atas, nama produk & user terisi',$h['total']===4 && $h['items'][0]['product_name']==='Mie' && $h['items'][0]['user_name']==='Ibu');
$h=$inv->movements(['product_id'=>'P1']); t('filter produk',$h['total']===2);
$h=$inv->movements(['type'=>'IN']); t('filter jenis kosong',$h['total']===0);
// konsistensi: setiap stock_after movement terakhir == stok produk
foreach(['P1','P2'] as $pid){ $last=null; foreach($s->data['Stock_Movements'] as $m) if($m['product_id']===$pid) $last=$m; $pr=array_values(array_filter($s->data['Products'],fn($x)=>$x['product_id']===$pid))[0]; t("konsistensi $pid: stock_after terakhir = stok produk",(float)$last['stock_after']===(float)$pr['stock']); }
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
