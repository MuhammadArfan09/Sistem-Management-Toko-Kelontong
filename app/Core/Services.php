<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\CategoryRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\ExpenseRepository;
use App\Repositories\ReceivableRepository;
use App\Repositories\ProductRepository;
use App\Repositories\PurchaseRepository;
use App\Repositories\SalesRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SheetsRepository;
use App\Repositories\StockMovementRepository;
use App\Repositories\SupplierRepository;
use App\Repositories\UserRepository;
use App\Services\AuditLogger;
use App\Services\CategoryService;
use App\Services\CustomerService;
use App\Services\ExpenseService;
use App\Services\ReportService;
use App\Services\ReceivableService;
use App\Services\InventoryService;
use App\Services\PurchaseService;
use App\Services\SalesService;
use App\Services\SupplierService;
use App\Services\ProductService;

/**
 * Pabrik objek sederhana: satu koneksi SheetsRepository per request,
 * dan perakitan service beserta repository-nya.
 */
final class Services
{
    private static ?SheetsRepository $sheets = null;

    public static function sheets(): SheetsRepository
    {
        return self::$sheets ??= new SheetsRepository();
    }

    /** Dipakai pengujian untuk mengganti koneksi dengan data tiruan. */
    public static function useSheets(SheetsRepository $sheets): void
    {
        self::$sheets = $sheets;
    }

    public static function product(): ProductService
    {
        $s = self::sheets();
        return new ProductService(new ProductRepository($s), new CategoryRepository($s), new AuditLogger($s));
    }

    public static function supplier(): SupplierService
    {
        $s = self::sheets();
        return new SupplierService(new SupplierRepository($s), new AuditLogger($s));
    }

    public static function purchase(): PurchaseService
    {
        $s = self::sheets();
        return new PurchaseService(
            new ProductRepository($s),
            new PurchaseRepository($s),
            new SupplierRepository($s),
            new StockMovementRepository($s),
            new UserRepository($s),
            new AuditLogger($s)
        );
    }

    public static function sales(): SalesService
    {
        $s = self::sheets();
        return new SalesService(
            new ProductRepository($s),
            new SalesRepository($s),
            new StockMovementRepository($s),
            new SettingsRepository($s),
            new UserRepository($s),
            new AuditLogger($s),
            new CustomerRepository($s),
            new ReceivableRepository($s)
        );
    }

    public static function customer(): CustomerService
    {
        $s = self::sheets();
        return new CustomerService(new CustomerRepository($s), new AuditLogger($s));
    }

    public static function receivable(): ReceivableService
    {
        $s = self::sheets();
        return new ReceivableService(
            new ReceivableRepository($s),
            new SalesRepository($s),
            new CustomerRepository($s),
            new UserRepository($s),
            new AuditLogger($s)
        );
    }

    public static function expense(): ExpenseService
    {
        $s = self::sheets();
        return new ExpenseService(new ExpenseRepository($s), new AuditLogger($s));
    }

    public static function report(): ReportService
    {
        $s = self::sheets();
        return new ReportService(
            new SalesRepository($s),
            new ExpenseRepository($s),
            new PurchaseRepository($s),
            new ProductRepository($s),
            self::receivable()
        );
    }

    public static function inventory(): InventoryService
    {
        $s = self::sheets();
        return new InventoryService(
            new ProductRepository($s),
            new StockMovementRepository($s),
            new UserRepository($s),
            new AuditLogger($s)
        );
    }

    public static function category(): CategoryService
    {
        $s = self::sheets();
        return new CategoryService(new CategoryRepository($s), new ProductRepository($s), new AuditLogger($s));
    }
}
