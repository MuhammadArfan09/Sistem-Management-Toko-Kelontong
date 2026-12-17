<?php

declare(strict_types=1);

/**
 * Rancangan 14 sheet: nama sheet => daftar kolom (urutan = urutan header baris 1).
 */
return [
    'Users'           => ['user_id','full_name','username','password_hash','role','is_active','created_at','updated_at','last_login_at'],
    'Categories'      => ['category_id','category_name','description','is_active','created_at','updated_at'],
    'Products'        => ['product_id','category_id','sku','barcode','product_name','unit','average_cost','last_purchase_price','selling_price','stock','minimum_stock','allow_decimal_quantity','is_active','created_at','updated_at'],
    'Customers'       => ['customer_id','customer_name','phone','address','notes','created_at','updated_at'],
    'Suppliers'       => ['supplier_id','supplier_name','phone','address','notes','created_at','updated_at'],
    'Sales'           => ['sale_id','invoice_number','cashier_id','customer_id','subtotal','discount_amount','total_amount','status','idempotency_key','created_at','completed_at','cancelled_at','cancel_reason'],
    'Sale_Items'      => ['sale_item_id','sale_id','product_id','product_name_snapshot','unit_snapshot','quantity','selling_price','cost_price','subtotal'],
    'Sale_Payments'   => ['payment_id','sale_id','user_id','amount','payment_method','payment_type','reference_number','notes','idempotency_key','paid_at'],
    'Receivables'     => ['receivable_id','sale_id','due_date','status','notes','created_at','updated_at'],
    'Purchases'       => ['purchase_id','purchase_number','supplier_id','user_id','total_amount','status','purchase_date','notes','idempotency_key'],
    'Purchase_Items'  => ['purchase_item_id','purchase_id','product_id','product_name_snapshot','unit_snapshot','quantity','purchase_price','subtotal'],
    'Expenses'        => ['expense_id','user_id','expense_category','description','amount','expense_date','created_at'],
    'Stock_Movements' => ['movement_id','product_id','user_id','movement_type','quantity','stock_before','stock_after','reference_type','reference_id','notes','created_at'],
    'Settings'        => ['setting_id','setting_key','setting_value','updated_at'],
];
