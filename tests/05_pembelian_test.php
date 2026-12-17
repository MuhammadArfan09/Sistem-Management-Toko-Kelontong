<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/FakeSheets.php';
use App\Repositories\{ProductRepository,PurchaseRepository,SupplierRepository,StockMovementRepository,UserRepository}; use App\Services\{PurchaseService,SupplierService,AuditLogger,ValidationException};
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function bad(callable $f,string $k=''): bool { try{$f();return false;}catch(ValidationException $e){ if($k==='') return true; foreach(array_keys($e->errors) as $x) if(str_contains($x,$k)) return true; return false; } }
$s=new FakeSheets; $a=new AuditLogger($s);
$s->data['Users']=[['user_id'=>'U1','full_name'=>'Ibu','username'=>'ibu','password_hash'=>'x','role'=>'owner','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>'']];
$mk=fn($id,$name,$dec,$stock,$avg,$act='TRUE')=>['product_id'=>$id,'category_id'=>'C','sku'=>$id,'barcode'=>'','product_name'=>$name,'unit'=>$dec==='TRUE'?'kg':'pcs','average_cost'=>$avg,'last_purchase_price'=>$avg,'selling_price'=>'9999','stock'=>$stock,'minimum_stock'=>'1','allow_decimal_quantity'=>$dec,'is_active'=>$act,'created_at'=>'','updated_at'=>''];
$s->data['Products']=[$mk('P1','Mie','FALSE','10','5000'),$mk('P2','Beras','TRUE','0','0'),$mk('P3','Lama','FALSE','5','100','FALSE'),$mk('P4','Gula','TRUE','2.5','12000')];
$sup=new SupplierService(new SupplierRepository($s),$a);
$pur=new PurchaseService(new ProductRepository($s),new PurchaseRepository($s),new SupplierRepository($s),new StockMovementRepository($s),new UserRepository($s),$a);

// pemasok
$sid=$sup->save(null,['supplier_name'=>'  CV  Maju  Jaya ','phone'=>'0812-3456','address'=>'Pasar','notes'=>''],'U1');
t('pemasok dibuat, spasi dirapikan',$sup->find($sid)['supplier_name']==='CV Maju Jaya');
t('nama pemasok duplikat (beda huruf) ditolak',bad(fn()=>$sup->save(null,['supplier_name'=>'cv maju jaya'],'U1'),'supplier_name'));
t('telepon salah ditolak',bad(fn()=>$sup->save(null,['supplier_name'=>'PT Lain','phone'=>'abc'],'U1'),'phone'));
t('nama 1 huruf ditolak',bad(fn()=>$sup->save(null,['supplier_name'=>'A'],'U1'),'supplier_name'));
$sup->save($sid,['supplier_name'=>'CV Maju Jaya','phone'=>'08991234','address'=>'Pasar','notes'=>''],'U1');
t('ubah pemasok + audit',$sup->find($sid)['phone']==='08991234' && end($s->data['Audit_Logs'])['action']==='supplier.update');
t('edit nama sendiri tidak dianggap duplikat',!bad(fn()=>$sup->save($sid,['supplier_name'=>'CV Maju Jaya','phone'=>'08991234'],'U1')));

$k=fn()=>bin2hex(random_bytes(16)); $today=date('Y-m-d');
$base=fn($key,$items,$x=[])=>array_merge(['idempotency_key'=>$key,'supplier_id'=>$sid,'purchase_date'=>$today,'notes'=>'','items'=>$items],$x);

// contoh persis dari spesifikasi: stok 10 @5000 + beli 10 @6000 => 5500
$key=$k(); $r=$pur->create($base($key,[['product_id'=>'P1','quantity'=>'10','price'=>'6.000']]),'U1');
$p=$s->data['Products'][0];
t('SPEK: modal rata-rata 10@5.000 + 10@6.000 = 5.500',(float)$p['average_cost']===5500.0);
t('stok 10 -> 20, harga beli terakhir 6000',$p['stock']==='20' && $p['last_purchase_price']==='6000');
t('total 60.000, nomor PBL-..-0001',$r['total']===60000 && $r['purchase_number']==='PBL-'.date('Ymd').'-0001' && !$r['duplicate']);
$pr=$s->data['Purchases'][0]; t('Purchases lengkap',$pr['status']==='completed'&&$pr['supplier_id']===$sid&&$pr['total_amount']==='60000'&&$pr['purchase_date']===$today&&$pr['idempotency_key']===$key&&$pr['user_id']==='U1');
$it=$s->data['Purchase_Items'][0]; t('Purchase_Items snapshot',$it['product_name_snapshot']==='Mie'&&$it['unit_snapshot']==='pcs'&&$it['quantity']==='10'&&$it['purchase_price']==='6000'&&$it['subtotal']==='60000');
$mv=end($s->data['Stock_Movements']); t('movement IN positif, before/after, referensi purchase',$mv['movement_type']==='IN'&&$mv['quantity']==='10'&&$mv['stock_before']==='10'&&$mv['stock_after']==='20'&&$mv['reference_type']==='purchase'&&$mv['reference_id']===$r['purchase_id']);
t('audit purchase.create',end($s->data['Audit_Logs'])['action']==='purchase.create');
// idempotensi
$r2=$pur->create($base($key,[['product_id'=>'P1','quantity'=>'10','price'=>'6.000']]),'U1');
t('kirim ulang: duplicate, tidak menggandakan stok/baris',$r2['duplicate']&&$r2['purchase_id']===$r['purchase_id']&&$s->data['Products'][0]['stock']==='20'&&count($s->data['Purchases'])===1&&count($s->data['Purchase_Items'])===1&&count($s->data['Stock_Movements'])===1);
// stok nol -> pakai harga baru ; desimal
$pur->create($base($k(),[['product_id'=>'P2','quantity'=>'25,5','price'=>'11.000']]),'U1');
$p=$s->data['Products'][1]; t('stok 0: modal = harga beli baru 11.000, stok 25,5',(float)$p['average_cost']===11000.0&&$p['stock']==='25.5');
t('subtotal desimal 25,5x11.000=280.500',end($s->data['Purchase_Items'])['subtotal']==='280500');
// pembulatan modal rata-rata: 2.5@12000 + 1@13000 = 38000/3.5 = 10857.142.. -> 12285.71
$pur->create($base($k(),[['product_id'=>'P4','quantity'=>'1','price'=>'13.000']]),'U1');
t('modal rata-rata dibulatkan 2 desimal (12.285,71)',(float)$s->data['Products'][3]['average_cost']===round((2.5*12000+13000)/3.5,2));
// dua baris produk sama dalam satu pembelian: dihitung berurutan
$before=(float)$s->data['Products'][0]['average_cost']; // 5500, stok 20
$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'10','price'=>'7.000'],['product_id'=>'P1','quantity'=>'10','price'=>'9.000']]),'U1');
// (20*5500+10*7000)/30=6000 ; (30*6000+10*9000)/40=6750
t('dua baris produk sama: rata-rata berurutan = 6.750, stok 40',(float)$s->data['Products'][0]['average_cost']===6750.0&&$s->data['Products'][0]['stock']==='40');
$mvs=array_values(array_filter($s->data['Stock_Movements'],fn($m)=>$m['product_id']==='P1'&&$m['reference_type']==='purchase'));
t('movement baris kedua: before 30 -> after 40',end($mvs)['stock_before']==='30'&&end($mvs)['stock_after']==='40');
// validasi (tidak ada yang tertulis)
$n=[count($s->data['Purchases']),count($s->data['Stock_Movements']),$s->data['Products'][0]['stock']];
t('pemasok kosong ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'100']],['supplier_id'=>'']),'U1'),'supplier_id'));
t('pemasok tak ada ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'100']],['supplier_id'=>'SUP-NOPE']),'U1'),'supplier_id'));
t('tanggal masa depan ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'100']],['purchase_date'=>date('Y-m-d',strtotime('+2 days'))]),'U1'),'purchase_date'));
t('tanggal ngawur ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'100']],['purchase_date'=>'2026-02-31']),'U1'),'purchase_date'));
t('tanpa baris ditolak',bad(fn()=>$pur->create($base($k(),[]),'U1')));
t('produk tak dikenal ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'XX','quantity'=>'1','price'=>'100']]),'U1'),'item:0'));
t('produk nonaktif ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P3','quantity'=>'1','price'=>'100']]),'U1'),'item:0'));
t('jumlah 0 ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'0','price'=>'100']]),'U1'),'item:0'));
t('jumlah desimal utk produk non-desimal ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1,5','price'=>'100']]),'U1'),'item:0'));
t('harga 0 ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'0']]),'U1'),'item:0'));
t('harga negatif/huruf ditolak',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'-5']]),'U1'),'item:0'));
t('baris ke-2 salah: error di item:1, baris 1 valid tidak tersimpan',bad(fn()=>$pur->create($base($k(),[['product_id'=>'P1','quantity'=>'1','price'=>'100'],['product_id'=>'P1','quantity'=>'x','price'=>'100']]),'U1'),'item:1'));
t('kunci tak valid ditolak',bad(fn()=>$pur->create($base('x',[['product_id'=>'P1','quantity'=>'1','price'=>'100']]),'U1')));
t('semua penolakan: data tidak berubah',[count($s->data['Purchases']),count($s->data['Stock_Movements']),$s->data['Products'][0]['stock']]===$n);
// tersimpan sebagian
$k9=$k(); $sfx=strtoupper(substr(hash('sha256',$k9),0,12));
$s->data['Purchase_Items'][]=['purchase_item_id'=>"PIT-$sfx-1",'purchase_id'=>"PUR-$sfx",'product_id'=>'P1','product_name_snapshot'=>'Mie','unit_snapshot'=>'pcs','quantity'=>'1','purchase_price'=>'100','subtotal'=>'100'];
try{$pur->create($base($k9,[['product_id'=>'P1','quantity'=>'1','price'=>'100']]),'U1');$pt=false;}catch(RuntimeException $e){$pt=str_contains($e->getMessage(),'tersimpan sebagian');}
t('tersimpan sebagian: kirim ulang ditolak, stok tetap',$pt&&$s->data['Products'][0]['stock']==='40');
// detail & riwayat
$d=$pur->detail($r['purchase_id']); t('detail: item, pemasok, pencatat',count($d['items'])===1&&$d['supplier_name']==='CV Maju Jaya'&&$d['user_name']==='Ibu');
t('detail tak ada => null',$pur->detail('PUR-NOPE')===null);
$h=$pur->history([]); t('riwayat bulan ini: 4 pembelian, total benar',$h['total']===4&&$h['summary']['amount']===60000+280500+13000+(10*7000+10*9000));
t('filter pemasok lain => kosong',$pur->history(['supplier_id'=>'SUP-X'])['total']===0);
t('filter tanggal lampau => kosong',$pur->history(['from'=>'2000-01-01','to'=>'2000-01-02'])['total']===0);
$po=$pur->productOptions(); t('opsi produk: hanya aktif (3)',count($po)===3);
t('weightedAverage: stok 0 => harga baru',PurchaseService::weightedAverage(0,999,5,6000)===6000.0);
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
