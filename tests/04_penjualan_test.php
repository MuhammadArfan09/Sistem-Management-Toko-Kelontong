<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/FakeSheets.php';
use App\Repositories\{ProductRepository,SalesRepository,SettingsRepository,StockMovementRepository,UserRepository}; use App\Services\{SalesService,AuditLogger,ValidationException};
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function bad(callable $f,string $k=''): bool { try{$f();return false;}catch(ValidationException $e){ if($k==='') return true; foreach(array_keys($e->errors) as $x) if(str_contains($x,$k)) return true; return false; } }
$s=new FakeSheets;
$s->data['Users']=[['user_id'=>'U-OWN','full_name'=>'Ibu','username'=>'ibu','password_hash'=>'x','role'=>'owner','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>''],['user_id'=>'U-KSR','full_name'=>'Arfan','username'=>'arfan','password_hash'=>'x','role'=>'cashier','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>'']];
$s->data['Settings']=[['setting_id'=>'1','setting_key'=>'invoice_prefix','setting_value'=>'INV','updated_at'=>''],['setting_id'=>'2','setting_key'=>'shop_name','setting_value'=>'Toko Fan','updated_at'=>'']];
$mk=fn($id,$name,$dec,$stock,$price,$cost,$act='TRUE')=>['product_id'=>$id,'category_id'=>'C','sku'=>$id,'barcode'=>'','product_name'=>$name,'unit'=>$dec==='TRUE'?'kg':'pcs','average_cost'=>$cost,'last_purchase_price'=>$cost,'selling_price'=>$price,'stock'=>$stock,'minimum_stock'=>'1','allow_decimal_quantity'=>$dec,'is_active'=>$act,'created_at'=>'','updated_at'=>''];
$s->data['Products']=[$mk('P1','Mie',"FALSE",'10','3500','3000'),$mk('P2','Beras',"TRUE",'20.5','13000','11500.5'),$mk('P3','Lama',"FALSE",'5','1000','500','FALSE'),$mk('P4','Gula',"TRUE",'1','15000','12000')];
$svc=new SalesService(new ProductRepository($s),new SalesRepository($s),new StockMovementRepository($s),new SettingsRepository($s),new UserRepository($s),new AuditLogger($s),new App\Repositories\CustomerRepository($s),new App\Repositories\ReceivableRepository($s));
$owner=['user_id'=>'U-OWN','role'=>'owner']; $ksr=['user_id'=>'U-KSR','role'=>'cashier'];
$k=fn()=>bin2hex(random_bytes(16));
$base=fn($key,$items,$extra=[])=>array_merge(['idempotency_key'=>$key,'items'=>$items,'payment_method'=>'cash','amount_received'=>'100.000','discount_amount'=>''],$extra);

// 1. penjualan tunai 2 produk (desimal)
$key=$k(); $r=$svc->checkout($base($key,[['product_id'=>'P1','quantity'=>'3'],['product_id'=>'P2','quantity'=>'1,5']]),$ksr);
// Mie 3x3500=10500 ; Beras 1.5x13000=19500 ; total 30000
t('total dihitung backend 30.000',$r['total']===30000 && $r['change']===70000 && !$r['duplicate']);
t('nomor nota INV-yyyymmdd-0001',$r['invoice_number']==='INV-'.date('Ymd').'-0001');
t('stok Mie 10->7',$s->data['Products'][0]['stock']==='7');
t('stok Beras 20.5->19',$s->data['Products'][1]['stock']==='19');
$sale=$s->data['Sales'][0]; t('Sales: subtotal/total/status/kasir',$sale['subtotal']==='30000'&&$sale['total_amount']==='30000'&&$sale['status']==='completed'&&$sale['cashier_id']==='U-KSR'&&$sale['idempotency_key']===$key);
$it=$s->data['Sale_Items']; t('2 item, snapshot harga & modal',count($it)===2 && $it[0]['selling_price']==='3500' && $it[0]['cost_price']==='3000' && $it[1]['cost_price']==='11500.5' && $it[1]['quantity']==='1.5' && $it[0]['product_name_snapshot']==='Mie');
t('pembayaran: amount=total, notes diterima/kembali',$s->data['Sale_Payments'][0]['amount']==='30000'&&$s->data['Sale_Payments'][0]['notes']==='received=100000;change=70000'&&$s->data['Sale_Payments'][0]['payment_method']==='cash');
$mv=$s->data['Stock_Movements']; t('2 movement OUT negatif, referensi sale, before/after',count($mv)===2&&$mv[0]['movement_type']==='OUT'&&$mv[0]['quantity']==='-3'&&$mv[0]['stock_before']==='10'&&$mv[0]['stock_after']==='7'&&$mv[0]['reference_type']==='sale'&&$mv[0]['reference_id']===$r['sale_id']&&$mv[1]['quantity']==='-1.5');
// 2. idempotensi
$r2=$svc->checkout($base($key,[['product_id'=>'P1','quantity'=>'3'],['product_id'=>'P2','quantity'=>'1,5']]),$ksr);
t('kirim ulang kunci sama: transaksi sama, duplicate=true',$r2['duplicate']&&$r2['sale_id']===$r['sale_id']&&$r2['change']===70000);
t('kirim ulang tidak menggandakan data/stok',count($s->data['Sales'])===1&&count($s->data['Sale_Items'])===2&&count($s->data['Stock_Movements'])===2&&$s->data['Products'][0]['stock']==='7');
// 3. status
t('status by key ditemukan',$svc->statusByKey($key,$ksr)==['found'=>true,'sale_id'=>$r['sale_id']]);
t('status by key tak ada',$svc->statusByKey($k(),$ksr)==['found'=>false]);
t('status: kasir lain/ bukan pemilik tak melihat',$svc->statusByKey($key,['user_id'=>'U-X','role'=>'cashier'])==['found'=>false]);
// 4. validasi
t('stok tak cukup ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'8']]),$ksr),'item:P1'));
t('stok tak cukup: tidak ada yang berubah',$s->data['Products'][0]['stock']==='7'&&count($s->data['Sales'])===1);
t('jumlah 0 ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'0']]),$ksr)));
t('jumlah negatif ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'-1']]),$ksr)));
t('desimal ditolak untuk produk non-desimal',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'1,5']]),$ksr)));
t('produk nonaktif ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P3','quantity'=>'1']]),$ksr)));
t('produk tak dikenal ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'XXX','quantity'=>'1']]),$ksr)));
t('keranjang kosong ditolak',bad(fn()=>$svc->checkout($base($k(),[]),$ksr)));
t('kunci tak valid ditolak',bad(fn()=>$svc->checkout($base('pendek',[['product_id'=>'P1','quantity'=>'1']]),$ksr)));
t('uang kurang ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'1']],['amount_received'=>'3000']),$ksr),'amount_received'));
t('metode tak dikenal ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'1']],['payment_method'=>'kredit']),$ksr),'payment_method'));
t('kasir tak boleh diskon',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'2']],['discount_amount'=>'1000']),$ksr),'discount_amount'));
t('semua ditolak: data tetap utuh',count($s->data['Sales'])===1&&count($s->data['Stock_Movements'])===2);
// 5. baris produk sama digabung; stok dicek total gabungan
t('baris produk sama digabung lalu dicek stok (4+4 > 7)',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'4'],['product_id'=>'P1','quantity'=>'4']]),$ksr),'item:P1'));
$r3=$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'2'],['product_id'=>'P1','quantity'=>'1']]),$ksr);
t('gabungan 2+1=3 diterima sebagai 1 baris item',$r3['total']===10500 && count(array_filter($s->data['Sale_Items'],fn($i)=>$i['sale_id']===$r3['sale_id']))===1);
t('nota urut 0002',$r3['invoice_number']==='INV-'.date('Ymd').'-0002');
// 6. diskon owner, transfer
$r4=$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'2']],['payment_method'=>'transfer','amount_received'=>'','discount_amount'=>'1.000']),$owner);
t('owner diskon 1.000 dari 7.000 = 6.000, transfer tanpa kembalian',$r4['total']===6000&&$r4['change']===0&&end($s->data['Sales'])['discount_amount']==='1000'&&end($s->data['Sale_Payments'])['payment_method']==='transfer');
t('diskon > subtotal ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'1']],['discount_amount'=>'9999']),$owner),'discount_amount'));
t('diskon = subtotal (total 0) ditolak',bad(fn()=>$svc->checkout($base($k(),[['product_id'=>'P1','quantity'=>'1']],['discount_amount'=>'3500']),$owner),'discount_amount'));
// 7. pembulatan: 0.333 kg x 13000 = 4329
$r5=$svc->checkout($base($k(),[['product_id'=>'P2','quantity'=>'0,333']]),$owner); t('0,333 x 13.000 = 4.329',$r5['total']===4329);
$r6=$svc->checkout($base($k(),[['product_id'=>'P4','quantity'=>'0,001']],['amount_received'=>'1000']),$owner); t('0,001 x 15.000 = 15 (dibulatkan)',$r6['total']===15);
// 8. stok habis tepat
$s->data['Products'][3]['stock']='1'; $r7=$svc->checkout($base($k(),[['product_id'=>'P4','quantity'=>'1']],['amount_received'=>'15000']),$owner);
t('jual seluruh stok => stok 0, kembalian 0',$s->data['Products'][3]['stock']==='0'&&$r7['change']===0);
t('stok tak pernah negatif',array_reduce($s->data['Products'],fn($c,$p)=>$c&&(float)$p['stock']>=0,true));
// 9. proses putus di tengah (sebagian tersimpan) -> kirim ulang ditolak, bukan ganda
$k9=$k(); $sfx=strtoupper(substr(hash('sha256',$k9),0,12));
$s->data['Sale_Items'][]=['sale_item_id'=>"SIT-$sfx-1",'sale_id'=>"SAL-$sfx",'product_id'=>'P1','product_name_snapshot'=>'Mie','unit_snapshot'=>'pcs','quantity'=>'1','selling_price'=>'3500','cost_price'=>'3000','subtotal'=>'3500'];
$before=$s->data['Products'][0]['stock'];
try{$svc->checkout($base($k9,[['product_id'=>'P1','quantity'=>'1']]),$ksr);$pt=false;}catch(RuntimeException $e){$pt=str_contains($e->getMessage(),'tersimpan sebagian');}
t('tersimpan sebagian: dikirim ulang ditolak tanpa ubah stok',$pt && $s->data['Products'][0]['stock']===$before);
// 10. nota & riwayat
$rc=$svc->receipt($r['sale_id'],$ksr); t('nota: item, pembayaran, kasir, toko',count($rc['items'])===2&&$rc['payment']['received']===100000&&$rc['payment']['change']===70000&&$rc['cashier_name']==='Arfan'&&$rc['shop']['shop_name']==='Toko Fan');
t('nota transaksi orang lain: kasir ditolak',bad(fn()=>$svc->receipt($r4['sale_id'],$ksr)));
t('nota: owner boleh semua',$svc->receipt($r4['sale_id'],$owner)!==null);
t('nota tak ada => null',$svc->receipt('SAL-NOPE',$owner)===null);
$h=$svc->history([],$ksr); t('riwayat kasir hanya miliknya (2 transaksi)',$h['total']===2);
$h=$svc->history([],$owner); t('riwayat owner semua + ringkasan omzet',$h['total']===count($s->data['Sales'])&&$h['summary']['revenue']===30000+10500+6000+4329+15+15000);
$h=$svc->history(['from'=>'2000-01-01','to'=>'2000-01-02'],$owner); t('filter tanggal kosong',$h['total']===0);
$h=$svc->history(['q'=>'0002'],$owner); t('cari nomor nota',$h['total']===1);
$pp=$svc->posProducts(); t('POS: hanya produk aktif, tanpa modal',count($pp)===3 && !isset($pp[0]['average_cost']) && !isset($pp[0]['cost']));
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
