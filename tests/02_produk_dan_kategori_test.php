<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/FakeSheets.php';
use App\Repositories\{CategoryRepository,ProductRepository}; use App\Services\{ProductService,CategoryService,AuditLogger,ValidationException};
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function bad(callable $f,string $field=''): bool { try{$f();return false;}catch(ValidationException $e){return $field===''||isset($e->errors[$field]);} }
$s=new FakeSheets; $audit=new AuditLogger($s);
$cats=new CategoryService(new CategoryRepository($s),new ProductRepository($s),$audit);
$prods=new ProductService(new ProductRepository($s),new CategoryRepository($s),$audit);
t('parseMoney 15.000',ProductService::parseMoney('15.000')===15000);
t('parseMoney Rp 2500',ProductService::parseMoney('Rp 2500')===2500);
t('parseMoney negatif ditolak',ProductService::parseMoney('-5')===null);
t('parseMoney pecahan ditolak',ProductService::parseMoney('12,5')===null);
t('parseMoney huruf ditolak',ProductService::parseMoney('abc')===null);
t('parseQty 2,5 desimal',ProductService::parseQuantity('2,5',true)===2.5);
t('parseQty desimal ditolak jika tidak boleh',ProductService::parseQuantity('2,5',false)===null);
t('parseQty kosong=0',ProductService::parseQuantity('',false)===0);

$c1=$cats->save(null,'  Sembako  ','Beras dll','USR-1');
t('kategori dibuat',$cats->find($c1)['category_name']==='Sembako');
t('kategori duplikat (beda huruf) ditolak',bad(fn()=>$cats->save(null,'sembako','','USR-1'),'category_name'));
t('kategori nama 1 huruf ditolak',bad(fn()=>$cats->save(null,'A','','USR-1'),'category_name'));
$c2=$cats->save(null,'Minuman','','USR-1');
$base=['product_name'=>'Beras Premium 5kg','category_id'=>$c1,'sku'=>'brs-5kg','barcode'=>'899123456','unit'=>'kg','average_cost'=>'60.000','selling_price'=>'65.000','minimum_stock'=>'5','allow_decimal_quantity'=>true];
$p1=$prods->save(null,$base,'USR-1'); $p=$prods->find($p1);
t('produk dibuat, SKU uppercase',$p['sku']==='BRS-5KG');
t('stok awal 0, aktif',$p['stock']==='0' && $p['is_active']==='TRUE');
t('harga tersimpan integer',$p['selling_price']==='65000' && $p['average_cost']==='60000' && $p['last_purchase_price']==='60000');
t('SKU duplikat ditolak (beda huruf)',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'BRS-5KG','barcode'=>'']),'USR-1'),'sku'));
t('barcode duplikat ditolak',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'X1']),'USR-1'),'barcode'));
t('harga negatif ditolak',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'X2','barcode'=>'','selling_price'=>'-1']),'USR-1'),'selling_price'));
t('kategori tak ada ditolak',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'X3','barcode'=>'','category_id'=>'CAT-NOPE']),'USR-1'),'category_id'));
t('stok minimum desimal ditolak jika non-desimal',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'X4','barcode'=>'','allow_decimal_quantity'=>false,'minimum_stock'=>'1,5']),'USR-1'),'minimum_stock'));
t('nama kosong ditolak',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'X5','barcode'=>'','product_name'=>' ']),'USR-1'),'product_name'));
// edit
$n0=count($s->data['Audit_Logs']);
$prods->save($p1,array_merge($base,['selling_price'=>'67.000']),'USR-1');
t('harga jual berubah',$prods->find($p1)['selling_price']==='67000');
$last=end($s->data['Audit_Logs']);
t('audit price_change tercatat',$last['action']==='product.price_change' && str_contains($last['new_value'],'67000') && str_contains($last['old_value'],'65000'));
$n1=count($s->data['Audit_Logs']);
$prods->save($p1,array_merge($base,['selling_price'=>'67.000']),'USR-1');
t('simpan tanpa perubahan: tidak ada audit/ubah',count($s->data['Audit_Logs'])===$n1);
$prods->save($p1,array_merge($base,['selling_price'=>'67000','product_name'=>'Beras Premium 5 Kg']),'USR-1');
t('ubah nama => audit product.update',end($s->data['Audit_Logs'])['action']==='product.update');
t('edit SKU sendiri tidak dianggap duplikat',!bad(fn()=>$prods->save($p1,array_merge($base,['selling_price'=>'67000','product_name'=>'Beras Premium 5 Kg']),'USR-1')));
// stok pecahan blokir mematikan desimal
$s->data['Products'][0]['stock']='2.5';
t('matikan desimal saat stok pecahan ditolak',bad(fn()=>$prods->save($p1,array_merge($base,['selling_price'=>'67000','product_name'=>'Beras Premium 5 Kg','allow_decimal_quantity'=>false,'minimum_stock'=>'5']),'USR-1'),'allow_decimal_quantity'));
$s->data['Products'][0]['stock']='0';
// stok tidak diubah oleh save
$s->data['Products'][0]['stock']='12';
$prods->save($p1,array_merge($base,['selling_price'=>'67000','product_name'=>'Beras Premium 5 Kg']),'USR-1');
t('save tidak mengubah stok',$prods->find($p1)['stock']==='12');
// status stok
t('status available',ProductService::stockStatus(['stock'=>'12','minimum_stock'=>'5'])==='available');
t('status low (sama dengan minimum)',ProductService::stockStatus(['stock'=>'5','minimum_stock'=>'5'])==='low');
t('status out',ProductService::stockStatus(['stock'=>'0','minimum_stock'=>'0'])==='out');
// list
$p2=$prods->save(null,array_merge($base,['product_name'=>'Teh Botol','category_id'=>$c2,'sku'=>'TB1','barcode'=>'','unit'=>'botol','minimum_stock'=>'10','allow_decimal_quantity'=>false]),'USR-1');
$s->data['Products'][1]['stock']='3';
$r=$prods->listProducts([],true); t('list: 2 produk urut nama',$r['total']===2 && $r['items'][0]['product_name']==='Beras Premium 5 Kg');
$r=$prods->listProducts(['q'=>'teh'],true); t('cari nama',$r['total']===1);
$r=$prods->listProducts(['q'=>'brs-5'],true); t('cari SKU',$r['total']===1);
$r=$prods->listProducts(['q'=>'899123'],true); t('cari barcode',$r['total']===1);
$r=$prods->listProducts(['category_id'=>$c2],true); t('filter kategori',$r['total']===1);
$r=$prods->listProducts(['stock'=>'low'],true); t('filter stok rendah',$r['total']===1 && $r['items'][0]['product_name']==='Teh Botol');
$r=$prods->listProducts([],false); t('kasir: kolom modal dibuang',!isset($r['items'][0]['average_cost']) && !isset($r['items'][0]['last_purchase_price']));
// nonaktif
t('kategori dipakai tidak bisa dinonaktifkan',bad(fn()=>$cats->setActive($c2,false,'USR-1')));
$prods->setActive($p2,false,'USR-1');
t('produk nonaktif tidak di list aktif',$prods->listProducts([],true)['total']===1);
t('produk nonaktif muncul di filter nonaktif',$prods->listProducts(['status'=>'inactive'],true)['total']===1);
t('produk tidak dihapus (baris tetap ada)',count($s->data['Products'])===2);
$cats->setActive($c2,false,'USR-1'); t('kategori kosong bisa dinonaktifkan',$cats->find($c2)['is_active']==='FALSE');
t('aktifkan produk di kategori nonaktif ditolak',bad(fn()=>$prods->setActive($p2,true,'USR-1')));
t('produk baru di kategori nonaktif ditolak',bad(fn()=>$prods->save(null,array_merge($base,['sku'=>'Z9','barcode'=>'','category_id'=>$c2]),'USR-1'),'category_id'));
// paging
for($i=0;$i<25;$i++) $prods->save(null,array_merge($base,['product_name'=>"Item $i",'sku'=>"IT$i",'barcode'=>'']),'USR-1');
$r=$prods->listProducts(['page'=>2],true); t('paging: 26 produk aktif -> 2 halaman, hal 2 berisi 6',$r['pages']===2 && count($r['items'])===6);
$r=$prods->listProducts(['page'=>99],true); t('halaman di luar batas dijepit',$r['page']===2);
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
