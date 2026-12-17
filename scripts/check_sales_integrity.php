<?php

declare(strict_types=1);

/**
 * Pemeriksa konsistensi penjualan (hanya membaca, tidak mengubah data).
 *   php scripts/check_sales_integrity.php
 *
 * Memeriksa:
 *  1. Sale_Items / Sale_Payments / Stock_Movements(sale) tanpa baris di Sales
 *     (tanda proses putus di tengah).
 *  2. Total Sales = jumlah subtotal item - diskon.
 *  3. Pembayaran tercatat sama dengan total (transaksi selesai).
 *  4. Setiap penjualan selesai punya pergerakan stok OUT untuk tiap itemnya.
 *  5. Stok produk = stock_after pada pergerakan terakhir produk itu.
 *  6. Bon (piutang): penjualan ber-customer_id punya baris Receivables dan sebaliknya;
 *     pelanggan ada; pembayaran tidak melebihi total; status Receivables sama dengan hitungan.
 */

use App\Repositories\SheetsRepository;
use App\Services\ReceivableService;

require dirname(__DIR__) . '/bootstrap/app.php';

try {
    $repo = new SheetsRepository();
    $sales = array_filter($repo->getSheetRows('Sales'), fn ($r) => $r['sale_id'] !== '');
    $items = array_filter($repo->getSheetRows('Sale_Items'), fn ($r) => $r['sale_item_id'] !== '');
    $pays = array_filter($repo->getSheetRows('Sale_Payments'), fn ($r) => $r['payment_id'] !== '');
    $moves = array_filter($repo->getSheetRows('Stock_Movements'), fn ($r) => $r['movement_id'] !== '');
    $products = array_filter($repo->getSheetRows('Products'), fn ($r) => $r['product_id'] !== '');
    $rcvs = array_filter($repo->getSheetRows('Receivables'), fn ($r) => $r['receivable_id'] !== '');
    $custs = array_filter($repo->getSheetRows('Customers'), fn ($r) => $r['customer_id'] !== '');
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL membaca data: ' . $e->getMessage() . "\n");
    exit(1);
}

$problems = [];
$saleIds = array_column($sales, 'sale_id');

foreach ($items as $r) {
    if (!in_array($r['sale_id'], $saleIds, true)) {
        $problems[] = "Sale_Items {$r['sale_item_id']} merujuk transaksi {$r['sale_id']} yang tidak ada di Sales (proses putus?).";
    }
}
foreach ($pays as $r) {
    if (!in_array($r['sale_id'], $saleIds, true)) {
        $problems[] = "Sale_Payments {$r['payment_id']} merujuk transaksi {$r['sale_id']} yang tidak ada di Sales (proses putus?).";
    }
}
foreach ($rcvs as $r) {
    if (!in_array($r['sale_id'], $saleIds, true)) {
        $problems[] = "Receivables {$r['receivable_id']} merujuk transaksi {$r['sale_id']} yang tidak ada di Sales (proses putus?).";
    }
}
foreach ($moves as $r) {
    if ($r['reference_type'] === 'sale' && !in_array($r['reference_id'], $saleIds, true)) {
        $problems[] = "Stock_Movements {$r['movement_id']} (stok sudah berkurang) merujuk {$r['reference_id']} yang tidak ada di Sales.";
    }
}

foreach ($sales as $s) {
    $sid = $s['sale_id'];
    $myItems = array_filter($items, fn ($i) => $i['sale_id'] === $sid);
    $sum = array_sum(array_map(fn ($i) => (float) $i['subtotal'], $myItems));
    if (abs($sum - (float) $s['subtotal']) > 0.5) {
        $problems[] = "{$s['invoice_number']}: subtotal Sales ({$s['subtotal']}) tidak sama dengan jumlah item ($sum).";
    }
    if (abs((float) $s['subtotal'] - (float) $s['discount_amount'] - (float) $s['total_amount']) > 0.5) {
        $problems[] = "{$s['invoice_number']}: total_amount tidak sama dengan subtotal - diskon.";
    }
    $rcv = null;
    foreach ($rcvs as $r) {
        if ($r['sale_id'] === $sid) {
            $rcv = $r;
        }
    }
    if ($s['customer_id'] !== '' && $rcv === null) {
        $problems[] = "{$s['invoice_number']}: ada pelanggan ({$s['customer_id']}) tetapi tidak ada baris Receivables.";
    }
    if ($s['customer_id'] !== '' && !in_array($s['customer_id'], array_column($custs, 'customer_id'), true)) {
        $problems[] = "{$s['invoice_number']}: pelanggan {$s['customer_id']} tidak ada di sheet Customers.";
    }
    if ($rcv !== null) {
        $myPays = array_values(array_filter($pays, fn ($p) => $p['sale_id'] === $sid));
        $l = ReceivableService::ledger($s, $myPays, $rcv);
        if ($l['paid'] > $l['total']) {
            $problems[] = "{$s['invoice_number']}: pembayaran bon ({$l['paid']}) melebihi total ({$l['total']}).";
        }
        if ($rcv['status'] !== $l['status']) {
            $problems[] = "{$s['invoice_number']}: status Receivables '{$rcv['status']}' tidak sama dengan hitungan '{$l['status']}'.";
        }
    }
    if ($s['status'] === 'completed') {
        if ($rcv === null) { // bon diperiksa di atas; penjualan tunai harus lunas tepat
            $paid = 0.0;
            foreach ($pays as $p) {
                if ($p['sale_id'] === $sid) {
                    $paid += $p['payment_type'] === 'refund' ? -(float) $p['amount'] : (float) $p['amount'];
                }
            }
            if (abs($paid - (float) $s['total_amount']) > 0.5) {
                $problems[] = "{$s['invoice_number']}: pembayaran tercatat ($paid) tidak sama dengan total ({$s['total_amount']}).";
            }
        }
        foreach ($myItems as $i) {
            $found = false;
            foreach ($moves as $m) {
                if ($m['reference_type'] === 'sale' && $m['reference_id'] === $sid && $m['product_id'] === $i['product_id']) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $problems[] = "{$s['invoice_number']}: tidak ada pergerakan stok untuk {$i['product_name_snapshot']}.";
            }
        }
    }
}

// Stok produk vs pergerakan terakhir (urutan baris = urutan kejadian)
$last = [];
foreach ($moves as $m) {
    $last[$m['product_id']] = $m;
}
foreach ($products as $p) {
    if (isset($last[$p['product_id']]) && abs((float) $last[$p['product_id']]['stock_after'] - (float) $p['stock']) > 0.0005) {
        $problems[] = "Produk {$p['product_name']}: stok {$p['stock']} tidak sama dengan stock_after pergerakan terakhir ({$last[$p['product_id']]['stock_after']}).";
    }
}

echo 'Transaksi: ' . count($sales) . ', item: ' . count($items) . ', pembayaran: ' . count($pays) . ', pergerakan stok: ' . count($moves) . "\n\n";
if (!$problems) {
    echo "Tidak ada masalah ditemukan.\n";
    exit(0);
}
echo count($problems) . " masalah ditemukan:\n";
foreach ($problems as $p) {
    echo " - $p\n";
}
echo "\nCatatan: skrip ini hanya melaporkan. Koreksi stok dilakukan lewat Inventaris > Sesuaikan,\n"
   . "dan baris yatim (tanpa Sales) ditangani manual di Google Sheets setelah dipastikan.\n";
exit(1);
