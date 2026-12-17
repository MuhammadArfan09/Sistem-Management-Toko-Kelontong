<?php
require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/FakeSheets.php';
use App\Repositories\{ProductRepository,SalesRepository,SettingsRepository,StockMovementRepository,UserRepository,CustomerRepository,ReceivableRepository};
use App\Services\{SalesService,ReceivableService,CustomerService,AuditLogger,ValidationException};
use App\Core\Permissions;
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function bad(callable $f,string $k=''): bool { try{$f();return false;}catch(ValidationException $e){ if($k==='') return true; foreach(array_keys($e->errors) as $x) if(str_contains($x,$k)) return true; return false; } }
$s=new FakeSheets; $a=new AuditLogger($s);
$s->data['Users']=[['user_id'=>'U-OWN','full_name'=>'Ibu','username'=>'ibu','password_hash'=>'x','role'=>'owner','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>''],['user_id'=>'U-KSR','full_name'=>'Arfan','username'=>'arfan','password_hash'=>'x','role'=>'cashier','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>'']];
$s->data['Settings']=[['setting_id'=>'1','setting_key'=>'invoice_prefix','setting_value'=>'INV','updated_at'=>'']];
$mk=fn($id,$name,$stock,$price)=>['product_id'=>$id,'category_id'=>'C','sku'=>$id,'barcode'=>'','product_name'=>$name,'unit'=>'pcs','average_cost'=>'1000','last_purchase_price'=>'1000','selling_price'=>$price,'stock'=>$stock,'minimum_stock'=>'1','allow_decimal_quantity'=>'FALSE','is_active'=>'TRUE','created_at'=>'','updated_at'=>''];
$s->data['Products']=[$mk('P1','Mie','50','3500')];
$cs=new CustomerService(new CustomerRepository($s),$a);
$sales=new SalesService(new ProductRepository($s),new SalesRepository($s),new StockMovementRepository($s),new SettingsRepository($s),new UserRepository($s),$a,new CustomerRepository($s),new ReceivableRepository($s));
$rs=new ReceivableService(new ReceivableRepository($s),new SalesRepository($s),new CustomerRepository($s),new UserRepository($s),$a);
$owner=['user_id'=>'U-OWN','role'=>'owner']; $ksr=['user_id'=>'U-KSR','role'=>'cashier'];
$k=fn()=>bin2hex(random_bytes(16));
$items=fn($q)=>[['product_id'=>'P1','quantity'=>(string)$q]];
$bon=fn($key,$q,$extra=[])=>array_merge(['idempotency_key'=>$key,'items'=>$items($q),'credit'=>true,'payment_method'=>'cash'],$extra);
$sid=fn($key)=>strtoupper(substr(hash('sha256',$key),0,12));

// ---- pelanggan
$c1=$cs->save(null,['customer_name'=>'  Bu   Siti ','phone'=>'0812-3456'],'U-KSR');
t('pelanggan dibuat, spasi dirapikan',$cs->find($c1)['customer_name']==='Bu Siti');
t('nama+HP sama ditolak',bad(fn()=>$cs->save(null,['customer_name'=>'bu siti','phone'=>'08123456'],'U-OWN'),'customer_name'));
$c2=$cs->save(null,['customer_name'=>'Bu Siti','phone'=>'0899-111222'],'U-OWN'); t('nama sama HP beda diizinkan',$c2!==$c1);
t('nama pendek ditolak',bad(fn()=>$cs->save(null,['customer_name'=>'A'],'U-OWN'),'customer_name'));
t('HP tidak valid ditolak',bad(fn()=>$cs->save(null,['customer_name'=>'Budi','phone'=>'abc'],'U-OWN'),'phone'));
$cs->save($c2,['customer_name'=>'Bu Siti B','phone'=>'0899-111222'],'U-OWN'); t('ubah pelanggan',$cs->find($c2)['customer_name']==='Bu Siti B');
t('audit customer.*',count(array_filter($s->data['Audit_Logs'],fn($r)=>str_starts_with($r['action'],'customer.')))===3);

// ---- bon tanpa uang muka (kasir)
$k1=$k(); $r=$sales->checkout($bon($k1,4,['customer_id'=>$c1,'due_date'=>date('Y-m-d',strtotime('+7 days'))]),$ksr);
t('bon: total 14.000, utang penuh, credit',$r['total']===14000&&$r['outstanding']===14000&&$r['credit']&&!$r['duplicate']);
t('bon: Sales.customer_id terisi',$s->data['Sales'][0]['customer_id']===$c1);
t('bon tanpa DP: tidak ada baris pembayaran',count($s->data['Sale_Payments'] ?? [])===0);
t('bon: Receivables unpaid + id turunan kunci',$s->data['Receivables'][0]['status']==='unpaid'&&$s->data['Receivables'][0]['receivable_id']==='RCV-'.$sid($k1));
t('bon: stok berkurang 50->46',$s->data['Products'][0]['stock']==='46');
$r2=$sales->checkout($bon($k1,4,['customer_id'=>$c1]),$ksr); t('kirim ulang bon: duplikat, tanpa baris ganda',$r2['duplicate']&&$r2['credit']&&$r2['outstanding']===14000&&count($s->data['Sales'])===1&&count($s->data['Receivables'])===1&&$s->data['Products'][0]['stock']==='46');
t('bon tanpa pelanggan ditolak',bad(fn()=>$sales->checkout($bon($k(),1),$ksr),'customer_id'));
t('bon pelanggan tak ada ditolak',bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>'X']),$ksr),'customer_id'));
t('jatuh tempo kemarin ditolak',bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>$c1,'due_date'=>date('Y-m-d',strtotime('-1 day'))]),$ksr),'due_date'));
t('jatuh tempo ngawur ditolak',bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>$c1,'due_date'=>'2026-02-31']),$ksr),'due_date'));
t('uang muka = total ditolak',bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>$c1,'down_payment'=>'3500']),$ksr),'down_payment'));
t('uang muka > total ditolak',bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>$c1,'down_payment'=>'9999']),$ksr),'down_payment'));
t('uang muka negatif/huruf ditolak',bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>$c1,'down_payment'=>'-5']),$ksr),'down_payment')&&bad(fn()=>$sales->checkout($bon($k(),1,['customer_id'=>$c1,'down_payment'=>'abc']),$ksr),'down_payment'));
t('penolakan tidak mengubah data',$s->data['Products'][0]['stock']==='46'&&count($s->data['Sales'])===1);
t('bon oleh kasir: diskon tetap dilarang',bad(fn()=>$sales->checkout($bon($k(),2,['customer_id'=>$c1,'discount_amount'=>'500']),$ksr),'discount'));

// ---- bon dengan uang muka (owner)
$k2=$k(); $r3=$sales->checkout($bon($k2,10,['customer_id'=>$c2,'down_payment'=>'10.000','payment_method'=>'transfer','discount_amount'=>'1000']),$owner);
t('bon DP: total 34.000 sisa 24.000',$r3['total']===34000&&$r3['outstanding']===24000);
$pay=$s->data['Sale_Payments'][0]; t('DP tercatat transfer 10.000',$pay['amount']==='10000'&&$pay['payment_method']==='transfer'&&$pay['notes']==='received=10000;change=0');
t('status awal partial',end($s->data['Receivables'])['status']==='partial');

// ---- tunai biasa tidak berubah
$r4=$sales->checkout(['idempotency_key'=>$k(),'items'=>$items(1),'payment_method'=>'cash','amount_received'=>'5000'],$ksr);
t('tunai biasa: tanpa piutang, kembalian 1.500',!$r4['credit']&&$r4['outstanding']===0&&$r4['change']===1500&&count($s->data['Receivables'])===2);

// ---- proses putus: Receivables ada tanpa Sales
$k5=$k(); $sfx=$sid($k5);
$s->data['Receivables'][]=['receivable_id'=>"RCV-$sfx",'sale_id'=>"SAL-$sfx",'due_date'=>'','status'=>'unpaid','notes'=>'','created_at'=>'','updated_at'=>''];
try{$sales->checkout($bon($k5,1,['customer_id'=>$c1]),$ksr);$pt=false;}catch(RuntimeException $e){$pt=str_contains($e->getMessage(),'tersimpan sebagian');}
t('tersimpan sebagian (hanya Receivables) ditolak',$pt);
array_pop($s->data['Receivables']);

// ---- ReceivableService
$_SESSION=[]; $saleId1='SAL-'.$sid($k1); $rid1='RCV-'.$sid($k1); $rid2='RCV-'.$sid($k2);
$l=$rs->listing(['status'=>'open']); t('daftar open: 2 bon, total 38.000, 2 pelanggan',count($l['items'])===2&&$l['summary']['outstanding']===38000&&$l['summary']['customers']===2&&$l['summary']['overdue']===0);
t('urut: jatuh tempo lebih dulu',$l['items'][0]['receivable_id']===$rid1);
t('cari nama',count($rs->listing(['status'=>'all','q'=>'siti b'])['items'])===1);
t('filter partial=1, unpaid=1, paid=0',count($rs->listing(['status'=>'partial'])['items'])===1&&count($rs->listing(['status'=>'unpaid'])['items'])===1&&count($rs->listing(['status'=>'paid'])['items'])===0);
t('kasir tanpa izin tidak bisa bayar',bad(fn()=>$rs->pay($rid1,'1000','cash','',$k(),$ksr)));
$s->data['Settings'][]=['setting_id'=>'9','setting_key'=>'cashier_receivable_access','setting_value'=>'TRUE','updated_at'=>''];
\App\Core\Services::useSheets($s); Permissions::refresh($ksr); t('izin kasir aktif lewat Settings',Permissions::canManageReceivables($ksr));
$s->data['Settings'][1]['setting_value']='FALSE'; Permissions::refresh($ksr); t('izin dicabut lewat Settings',!Permissions::canManageReceivables($ksr));
$s->data['Settings'][1]['setting_value']='TRUE'; Permissions::refresh($ksr);

$kp=$k(); $p1=$rs->pay($rid1,'5.000','cash','cicilan 1; "x"',$kp,$ksr);
t('bayar sebagian: sisa 9.000, partial',$p1['outstanding']===9000&&$p1['status']==='partial'&&!$p1['duplicate']);
t('Receivables.status tersinkron',$s->data['Receivables'][0]['status']==='partial');
t('catatan: titik koma dibersihkan',str_contains(end($s->data['Sale_Payments'])['notes'],'note=cicilan 1  "x"'));
$p1b=$rs->pay($rid1,'5.000','cash','',$kp,$ksr); t('kirim ulang bayar: duplikat, tidak ganda',$p1b['duplicate']&&$p1b['outstanding']===9000&&count($s->data['Sale_Payments'])===3);
t('bayar melebihi sisa ditolak',bad(fn()=>$rs->pay($rid1,'9001','cash','',$k(),$ksr),'amount'));
t('bayar 0/huruf ditolak',bad(fn()=>$rs->pay($rid1,'0','cash','',$k(),$ksr),'amount')&&bad(fn()=>$rs->pay($rid1,'x','cash','',$k(),$ksr),'amount'));
t('metode salah ditolak',bad(fn()=>$rs->pay($rid1,'100','bitcoin','',$k(),$ksr),'method'));
t('kunci buruk ditolak',bad(fn()=>$rs->pay($rid1,'100','cash','','abc',$ksr)));
t('piutang tak ada ditolak',bad(fn()=>$rs->pay('RCV-NOPE','100','cash','',$k(),$ksr)));
$p2=$rs->pay($rid1,'9.000','qris','lunas',$k(),$owner); t('pelunasan: sisa 0, paid',$p2['outstanding']===0&&$p2['status']==='paid'&&$s->data['Receivables'][0]['status']==='paid');
t('sudah lunas tidak bisa dibayar lagi',bad(fn()=>$rs->pay($rid1,'1','cash','',$k(),$owner)));
t('audit receivable.payment x2',count(array_filter($s->data['Audit_Logs'],fn($r)=>$r['action']==='receivable.payment'))===2);
$d=$rs->detail($rid1); t('detail: 2 pembayaran urut, sisa 0, catatan',count($d['history'])===2&&$d['ledger']['outstanding']===0&&$d['history'][0]['note']==='cicilan 1  "x"'&&$d['customer']['customer_id']===$c1);
t('open sekarang 1 bon, 24.000',($x=$rs->listing(['status'=>'open']))&&count($x['items'])===1&&$x['summary']['outstanding']===24000);
t('piutang per pelanggan',$rs->outstandingByCustomer()===[$c2=>24000]);
t('forCustomer',count($rs->forCustomer($c1))===1&&$rs->forCustomer($c1)[0]['status']==='paid');

// ---- jatuh tempo lewat
$s->data['Receivables'][1]['due_date']=date('Y-m-d',strtotime('-3 days'));
$x=$rs->listing(['status'=>'overdue']); t('overdue: 1 bon, 3 hari',count($x['items'])===1&&$x['items'][0]['days_overdue']===3&&$x['summary']['overdue_amount']===24000);
$lg=ReceivableService::ledger(['total_amount'=>'1000','status'=>'completed'],[['amount'=>'1000','payment_type'=>'payment'],['amount'=>'300','payment_type'=>'refund']],['due_date'=>'']);
t('ledger: refund mengurangi => sisa 300 partial',$lg['paid']===700&&$lg['outstanding']===300&&$lg['status']==='partial');
t('ledger: dibatalkan => sisa 0',ReceivableService::ledger(['total_amount'=>'1000','status'=>'cancelled'],[],null)['status']==='cancelled');

// ---- nota & riwayat
$rc=$sales->receipt($saleId1,$ksr); t('nota bon: pelanggan, ledger lunas, 2 pembayaran',$rc['customer']['customer_name']==='Bu Siti'&&$rc['ledger']['status']==='paid'&&count($rc['payments'])===2);
$h=$sales->history(['from'=>date('Y-m-d'),'to'=>date('Y-m-d')],$owner);
$by=[]; foreach($h['items'] as $i) $by[$i['sale_id']]=$i; $sid2='SAL-'.$sid($k2);
t('riwayat: bon lunas=0, bon sisa=24000, nama pelanggan',$by[$saleId1]['credit_outstanding']===0&&$by[$sid2]['credit_outstanding']===24000&&$by[$sid2]['customer_name']==='Bu Siti B');
t('riwayat kasir hanya miliknya (2)',count($sales->history(['from'=>date('Y-m-d'),'to'=>date('Y-m-d')],$ksr)['items'])===2);
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
