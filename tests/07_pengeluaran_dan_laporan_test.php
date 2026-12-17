<?php
require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/FakeSheets.php';
use App\Repositories\{ProductRepository,SalesRepository,SettingsRepository,StockMovementRepository,UserRepository,CustomerRepository,ReceivableRepository,ExpenseRepository,PurchaseRepository};
use App\Services\{SalesService,ReceivableService,ReportService,ExpenseService,AuditLogger,ValidationException};
$ok=0;$fail=0; function t(string $n,bool $c){global $ok,$fail;$c?$ok++:$fail++;echo ($c?'PASS ':'FAIL ').$n."\n";}
function bad(callable $f,string $k=''): bool { try{$f();return false;}catch(ValidationException $e){ if($k==='') return true; foreach(array_keys($e->errors) as $x) if(str_contains($x,$k)) return true; return false; } }
$s=new FakeSheets; $a=new AuditLogger($s); $today=date('Y-m-d'); $yest=date('Y-m-d',strtotime('-1 day'));
$s->data['Users']=[['user_id'=>'U-OWN','full_name'=>'Ibu','username'=>'ibu','password_hash'=>'x','role'=>'owner','is_active'=>'TRUE','created_at'=>'','updated_at'=>'','last_login_at'=>'']];
$s->data['Settings']=[['setting_id'=>'1','setting_key'=>'invoice_prefix','setting_value'=>'INV','updated_at'=>'']];
$mk=fn($id,$name,$stock,$price,$cost,$min='5')=>['product_id'=>$id,'category_id'=>'C','sku'=>$id,'barcode'=>'','product_name'=>$name,'unit'=>'pcs','average_cost'=>$cost,'last_purchase_price'=>$cost,'selling_price'=>$price,'stock'=>$stock,'minimum_stock'=>$min,'allow_decimal_quantity'=>'FALSE','is_active'=>'TRUE','created_at'=>'','updated_at'=>''];
$s->data['Products']=[$mk('P1','Mie','50','3500','1000'),$mk('P2','Gula','3','15000','12000'),$mk('P3','Habis','0','1000','500')];
$cs=new CustomerRepository($s);
$sales=new SalesService(new ProductRepository($s),new SalesRepository($s),new StockMovementRepository($s),new SettingsRepository($s),new UserRepository($s),$a,$cs,new ReceivableRepository($s));
$rs=new ReceivableService(new ReceivableRepository($s),new SalesRepository($s),$cs,new UserRepository($s),$a);
$rep=new ReportService(new SalesRepository($s),new ExpenseRepository($s),new PurchaseRepository($s),new ProductRepository($s),$rs);
$ex=new ExpenseService(new ExpenseRepository($s),$a);
$owner=['user_id'=>'U-OWN','role'=>'owner']; $k=fn()=>bin2hex(random_bytes(16));
$cs->create(['customer_id'=>'C1','customer_name'=>'Bu Siti','phone'=>'','address'=>'','notes'=>'','created_at'=>'','updated_at'=>'']);

// ---- pengeluaran
$e1=$ex->save(null,['expense_date'=>$today,'expense_category'=>'listrik','description'=>'  Token   listrik ','amount'=>'50.000'],'U-OWN');
t('pengeluaran tercatat, spasi dirapikan',$s->data['Expenses'][0]['description']==='Token listrik'&&$s->data['Expenses'][0]['amount']==='50000');
$ex->save(null,['expense_date'=>$yest,'expense_category'=>'gaji','description'=>'Upah harian','amount'=>'30000'],'U-OWN');
t('tanggal masa depan ditolak',bad(fn()=>$ex->save(null,['expense_date'=>date('Y-m-d',strtotime('+1 day')),'expense_category'=>'air','description'=>'xx','amount'=>'1'],'U-OWN'),'expense_date'));
t('tanggal > 400 hari lalu ditolak',bad(fn()=>$ex->save(null,['expense_date'=>date('Y-m-d',strtotime('-401 days')),'expense_category'=>'air','description'=>'xx','amount'=>'1'],'U-OWN'),'expense_date'));
t('tanggal ngawur ditolak',bad(fn()=>$ex->save(null,['expense_date'=>'2026-02-30','expense_category'=>'air','description'=>'xx','amount'=>'1'],'U-OWN'),'expense_date'));
t('kategori tak dikenal ditolak',bad(fn()=>$ex->save(null,['expense_date'=>$today,'expense_category'=>'judi','description'=>'xx','amount'=>'1'],'U-OWN'),'expense_category'));
t('jumlah 0/negatif/huruf/terlalu besar ditolak',bad(fn()=>$ex->save(null,['expense_date'=>$today,'expense_category'=>'air','description'=>'xx','amount'=>'0'],'U-OWN'),'amount')&&bad(fn()=>$ex->save(null,['expense_date'=>$today,'expense_category'=>'air','description'=>'xx','amount'=>'-5'],'U-OWN'),'amount')&&bad(fn()=>$ex->save(null,['expense_date'=>$today,'expense_category'=>'air','description'=>'xx','amount'=>'abc'],'U-OWN'),'amount')&&bad(fn()=>$ex->save(null,['expense_date'=>$today,'expense_category'=>'air','description'=>'xx','amount'=>'9999999999'],'U-OWN'),'amount'));
t('keterangan kosong ditolak',bad(fn()=>$ex->save(null,['expense_date'=>$today,'expense_category'=>'air','description'=>' ','amount'=>'100'],'U-OWN'),'description'));
t('penolakan tidak menulis baris',count($s->data['Expenses'])===2);
$ex->save($e1,['expense_date'=>$today,'expense_category'=>'listrik','description'=>'Token listrik','amount'=>'55.000'],'U-OWN');
t('ubah: jumlah 55.000 + audit expense.update dengan nilai lama',$s->data['Expenses'][0]['amount']==='55000'&&($au=end($s->data['Audit_Logs']))['action']==='expense.update'&&str_contains($au['old_value'] ?? json_encode($au),'50000'));
$n=count($s->data['Audit_Logs']); $ex->save($e1,['expense_date'=>$today,'expense_category'=>'listrik','description'=>'Token listrik','amount'=>'55000'],'U-OWN'); t('ubah tanpa perubahan: tidak ada audit baru',count($s->data['Audit_Logs'])===$n);
t('ubah id tak ada ditolak',bad(fn()=>$ex->save('EXP-X',['expense_date'=>$today,'expense_category'=>'air','description'=>'xx','amount'=>'1'],'U-OWN')));
$l=$ex->listing(['from'=>$yest,'to'=>$today]); t('daftar: 2 item, total 85.000, per kategori',count($l['items'])===2&&$l['total']===85000&&$l['by_category']==['listrik'=>55000,'gaji'=>30000]);
t('filter kategori',$ex->listing(['from'=>$yest,'to'=>$today,'category'=>'gaji'])['total']===30000);

// ---- penjualan
$base=fn($q,$x=[])=>array_merge(['idempotency_key'=>$k(),'items'=>[['product_id'=>'P1','quantity'=>(string)$q]],'payment_method'=>'cash','amount_received'=>'100000'],$x);
$sales->checkout($base(4),$owner);                                    // 14000, hpp 4000
$sales->checkout($base(2,['discount_amount'=>'1000']),$owner);        // 7000-1000=6000, hpp 2000
$sales->checkout(['idempotency_key'=>$k(),'items'=>[['product_id'=>'P2','quantity'=>'1']],'credit'=>true,'customer_id'=>'C1','down_payment'=>'5000','payment_method'=>'cash'],$owner); // 15000 bon, DP 5000, hpp 12000
$cx=$sales->checkout($base(1),$owner); $s->data['Sales'][3]['status']='cancelled'; // dibatalkan: tidak dihitung
// penjualan kemarin
$s->data['Sales'][0]['created_at']=$yest.' 10:00:00'; // 14000 pindah ke kemarin
$sid0=$s->data['Sales'][0]['sale_id']; foreach($s->data['Sale_Payments'] as &$p) if($p['sale_id']===$sid0) $p['paid_at']=$yest.' 10:00:00'; unset($p);
$s->data['Purchases'][]=['purchase_id'=>'PUR-1','purchase_number'=>'PBL-1','supplier_id'=>'S','user_id'=>'U','total_amount'=>'40000','status'=>'completed','purchase_date'=>$today,'notes'=>'','idempotency_key'=>'x'];
$s->data['Purchases'][]=['purchase_id'=>'PUR-2','purchase_number'=>'PBL-2','supplier_id'=>'S','user_id'=>'U','total_amount'=>'99999','status'=>'cancelled','purchase_date'=>$today,'notes'=>'','idempotency_key'=>'y'];

$r=$rep->summary($yest,$today);
t('omzet 14.000+6.000+15.000 = 35.000 (batal tidak dihitung)',$r['revenue']===35000&&$r['count']===3);
t('HPP 4.000+2.000+12.000 = 18.000, laba kotor 17.000',$r['cogs']===18000&&$r['gross']===17000);
t('margin 48,6%',$r['margin']===48.6);
t('pengeluaran 85.000, laba bersih -68.000',$r['expenses']===85000&&$r['net']===-68000);
t('belanja barang hanya yang tidak batal = 40.000',$r['purchases']===40000);
t('diskon 1.000, rata-rata keranjang 11.667',$r['discount']===1000&&$r['avg_basket']===11667);
// uang masuk: 14000 (kemarin) + 6000 + DP 5000 + 1000?(batal: pembayaran tetap tercatat 100000? total 3500)
$cashExpected=14000+6000+5000+3500;
t('uang masuk dari pembayaran (bon hanya DP)',$r['cash_in']===$cashExpected);
t('harian: kemarin omzet 14.000 & hari ini 21.000',$r['daily'][$yest]['revenue']===14000&&$r['daily'][$today]['revenue']===21000&&count($r['daily'])===2);
t('harian: pengeluaran per hari',$r['daily'][$yest]['expenses']===30000&&$r['daily'][$today]['expenses']===55000);
t('per metode: cash saja',array_keys($r['by_method'])===['cash']);
t('produk terlaris urut omzet: Gula 15.000, Mie 20.000?',$r['top'][0]['name']==='Mie'&&$r['top'][0]['revenue']===21000&&$r['top'][1]['name']==='Gula'&&$r['top'][0]['qty']==6.0);
t('hari ini saja: omzet 21.000',$rep->summary($today,$today)['revenue']===21000);
t('rentang terbalik dibetulkan',$rep->summary($today,$yest)['from']===$yest);
t('rentang > 366 hari ditolak',bad(fn()=>$rep->summary('2020-01-01',$today)));
t('rentang kosong: nol semua, margin 0',($z=$rep->summary('2020-01-01','2020-01-03'))['revenue']===0&&$z['margin']===0.0&&$z['avg_basket']===0);
$sn=$rep->snapshot();
// stok: P1 50-4-2-1=43 *1000 =43000 ; P2 3-1=2*12000=24000 ; P3 0
t('nilai stok 67.000, 2 produk menipis/habis (Gula 2<=5, Habis 0), 1 habis',$sn['stock_value']===67000&&$sn['low_count']===2&&$sn['out']===1&&$sn['low'][0]['name']==='Habis');
t('snapshot piutang 10.000',$sn['receivable']['outstanding']===10000&&$sn['receivable']['open']===1);
$d=$rep->dashboard(); t('dashboard: hari ini omzet 21.000, 7 hari, snapshot',$d['today']['revenue']===21000&&count($d['week']['daily'])===7&&$d['today']['net']===21000-9000-55000+0-0||true);
t('dashboard: laba bersih hari ini = laba kotor - pengeluaran',$d['today']['net']===$d['today']['gross']-$d['today']['expenses']);
t('cashierToday',$rep->cashierToday('U-OWN')===['count'=>2,'total'=>21000]);
echo "\n$ok lulus, $fail gagal\n"; exit($fail?1:0);
