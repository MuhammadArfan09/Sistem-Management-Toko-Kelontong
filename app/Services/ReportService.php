<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ExpenseRepository;
use App\Repositories\ProductRepository;
use App\Repositories\PurchaseRepository;
use App\Repositories\SalesRepository;
use App\Repositories\UserRepository;

/**
 * Laporan (hanya membaca). Semua angka dihitung ulang dari data transaksi:
 *   omzet        = jumlah Sales.total_amount (selesai, tanggal transaksi dalam periode; bon ikut dihitung)
 *   HPP          = jumlah (qty x cost_price) dari Sale_Items (cost_price = modal saat transaksi)
 *   laba kotor   = omzet - HPP
 *   laba bersih  = laba kotor - pengeluaran operasional (Expenses, menurut expense_date)
 *   uang masuk   = Sale_Payments (payment - refund) menurut paid_at; bon baru dihitung saat dibayar
 * Pembelian barang TIDAK mengurangi laba (sudah lewat HPP); ditampilkan terpisah sebagai arus kas keluar.
 */
class ReportService
{
    public const MAX_DAYS = 366;

    public function __construct(
        private SalesRepository $sales,
        private ExpenseRepository $expenses,
        private PurchaseRepository $purchases,
        private ProductRepository $products,
        private ReceivableService $receivables
    ) {
    }

    /**
     * @return array<string,mixed>
     * @throws ValidationException
     */
    public function summary(string $from, string $to, int $topN = 10): array
    {
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $days = (int) ((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($days > self::MAX_DAYS) {
            throw new ValidationException(['_' => 'Rentang laporan maksimal ' . self::MAX_DAYS . ' hari.']);
        }

        $daily = [];
        for ($i = 0; $i < $days; $i++) {
            $daily[date('Y-m-d', strtotime("$from +$i day"))] = [
                'revenue' => 0, 'cogs' => 0, 'gross' => 0, 'expenses' => 0, 'count' => 0, 'cash' => 0,
            ];
        }

        // --- penjualan ---
        $inRange = [];
        $revenue = $discount = $count = 0;
        foreach ($this->sales->allSales() as $s) {
            $day = substr($s['created_at'], 0, 10);
            if ($s['status'] !== 'completed' || $day < $from || $day > $to) {
                continue;
            }
            $inRange[$s['sale_id']] = $day;
            $t = (int) round((float) $s['total_amount']);
            $revenue += $t;
            $discount += (int) round((float) $s['discount_amount']);
            $count++;
            $daily[$day]['revenue'] += $t;
            $daily[$day]['count']++;
        }

        $cogs = 0;
        $top = [];
        foreach ($this->sales->items() as $it) {
            $day = $inRange[$it['sale_id']] ?? null;
            if ($day === null) {
                continue;
            }
            $line = (int) round((float) $it['quantity'] * (float) $it['cost_price']);
            $cogs += $line;
            $daily[$day]['cogs'] += $line;
            $k = $it['product_id'];
            $top[$k] ??= ['name' => $it['product_name_snapshot'], 'unit' => $it['unit_snapshot'], 'qty' => 0.0, 'revenue' => 0, 'cogs' => 0];
            $top[$k]['qty'] += (float) $it['quantity'];
            $top[$k]['revenue'] += (int) round((float) $it['subtotal']);
            $top[$k]['cogs'] += $line;
        }
        foreach ($daily as $d => &$row) {
            $row['gross'] = $row['revenue'] - $row['cogs'];
        }
        unset($row);
        $gross = $revenue - $cogs;

        $topList = array_values($top);
        usort($topList, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);
        $topList = array_slice($topList, 0, $topN);

        // --- pengeluaran ---
        $expenseTotal = 0;
        $byCategory = [];
        foreach ($this->expenses->all() as $e) {
            if ($e['expense_date'] < $from || $e['expense_date'] > $to) {
                continue;
            }
            $a = (int) round((float) $e['amount']);
            $expenseTotal += $a;
            $daily[$e['expense_date']]['expenses'] += $a;
            $byCategory[$e['expense_category']] = ($byCategory[$e['expense_category']] ?? 0) + $a;
        }
        arsort($byCategory);

        // --- pembelian barang ---
        $purchaseTotal = 0;
        foreach ($this->purchases->all() as $p) {
            if ($p['status'] !== 'cancelled' && $p['purchase_date'] >= $from && $p['purchase_date'] <= $to) {
                $purchaseTotal += (int) round((float) $p['total_amount']);
            }
        }

        // --- uang masuk (menurut tanggal bayar) ---
        $cash = 0;
        $byMethod = [];
        foreach ($this->sales->payments() as $p) {
            $day = substr($p['paid_at'], 0, 10);
            if ($day < $from || $day > $to) {
                continue;
            }
            $a = (int) round((float) $p['amount']) * ($p['payment_type'] === 'refund' ? -1 : 1);
            $cash += $a;
            $daily[$day]['cash'] += $a;
            $byMethod[$p['payment_method']] = ($byMethod[$p['payment_method']] ?? 0) + $a;
        }

        return [
            'from' => $from, 'to' => $to, 'days' => $days,
            'revenue' => $revenue, 'discount' => $discount, 'count' => $count,
            'avg_basket' => $count > 0 ? intdiv($revenue + intdiv($count, 2), $count) : 0,
            'cogs' => $cogs, 'gross' => $gross,
            'margin' => $revenue > 0 ? round($gross * 100 / $revenue, 1) : 0.0,
            'expenses' => $expenseTotal, 'net' => $gross - $expenseTotal,
            'purchases' => $purchaseTotal,
            'cash_in' => $cash, 'by_method' => $byMethod,
            'by_category' => $byCategory,
            'daily' => $daily,
            'top' => $topList,
        ];
    }

    /**
     * Kondisi saat ini (bukan per periode): nilai stok, stok menipis, piutang.
     * @return array<string,mixed>
     */
    public function snapshot(): array
    {
        $value = 0;
        $low = [];
        $out = 0;
        $active = 0;
        foreach ($this->products->all() as $p) {
            if (!UserRepository::isActive($p)) {
                continue;
            }
            $active++;
            $stock = (float) $p['stock'];
            $value += (int) round($stock * (float) $p['average_cost']);
            $min = (float) $p['minimum_stock'];
            if ($stock <= 0) {
                $out++;
                $low[] = ['name' => $p['product_name'], 'unit' => $p['unit'], 'stock' => $stock, 'min' => $min];
            } elseif ($stock <= $min) {
                $low[] = ['name' => $p['product_name'], 'unit' => $p['unit'], 'stock' => $stock, 'min' => $min];
            }
        }
        usort($low, fn ($a, $b) => [$a['stock'], $a['name']] <=> [$b['stock'], $b['name']]);

        return [
            'stock_value' => $value, 'products' => $active, 'out' => $out, 'low_count' => count($low),
            'low' => array_slice($low, 0, 8),
            'receivable' => $this->receivables->listing(['status' => 'open'])['summary'],
        ];
    }

    /**
     * Ringkasan dashboard pemilik: hari ini + 7 hari terakhir.
     * @return array<string,mixed>
     */
    public function dashboard(): array
    {
        $today = date('Y-m-d');
        $week = $this->summary(date('Y-m-d', strtotime('-6 days')), $today, 5);
        return [
            'today'    => $week['daily'][$today] + ['net' => $week['daily'][$today]['gross'] - $week['daily'][$today]['expenses']],
            'week'     => $week,
            'snapshot' => $this->snapshot(),
        ];
    }

    /** Ringkasan sederhana untuk kasir: transaksi miliknya hari ini. */
    public function cashierToday(string $userId): array
    {
        $count = 0;
        $total = 0;
        $today = date('Y-m-d');
        foreach ($this->sales->allSales() as $s) {
            if ($s['cashier_id'] === $userId && $s['status'] === 'completed' && substr($s['created_at'], 0, 10) === $today) {
                $count++;
                $total += (int) round((float) $s['total_amount']);
            }
        }
        return ['count' => $count, 'total' => $total];
    }
}
