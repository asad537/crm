<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Owner request 2026-12-04: allow prices to be ENTERED/STORED with up to 8 decimal
// places across the CRM's money columns (previously 2-6). Only the DECIMAL SCALE is
// raised to 8; the integer capacity is preserved (precision += 6) so no existing value
// can overflow. Percentages, quantities, dimensions, days/hours are left unchanged.
// Display is unchanged (views still number_format(...,2)); this only adds capacity.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `categories` MODIFY `high_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `categories` MODIFY `low_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `crm_bank_accounts` MODIFY `opening_balance` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_bank_reconciliations` MODIFY `book_balance` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_bank_reconciliations` MODIFY `difference` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_bank_reconciliations` MODIFY `statement_balance` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_bank_reconciliations` MODIFY `uncleared_in` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_bank_reconciliations` MODIFY `uncleared_out` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_bank_transfers` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_budgets` MODIFY `amount` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_capital_entries` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_customers` MODIFY `recurring_amount` DECIMAL(20,8) NULL");
        DB::statement("ALTER TABLE `crm_direct_receipts` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_emails` MODIFY `discount` DECIMAL(16,8) NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_emails` MODIFY `order_paid_opening_amount` DECIMAL(22,8) NULL");
        DB::statement("ALTER TABLE `crm_emails` MODIFY `order_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `crm_emails` MODIFY `price_offered` DECIMAL(21,8) NULL");
        DB::statement("ALTER TABLE `crm_emails` MODIFY `waste_material_amount` DECIMAL(16,8) NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_employee_advances` MODIFY `amount` DECIMAL(18,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_employee_advances` MODIFY `installment` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `crm_employees` MODIFY `basic_salary` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_employees` MODIFY `food_allowance` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_employees` MODIFY `housing_allowance` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_employees` MODIFY `other_allowance` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_employees` MODIFY `overtime_rate` DECIMAL(16,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_employees` MODIFY `transport_allowance` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_estimation_rate_matrices` MODIFY `rate` DECIMAL(16,8) NOT NULL DEFAULT 0.0000");
        DB::statement("ALTER TABLE `crm_estimation_rate_matrices` MODIFY `rate_large` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `crm_expenses` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_fixed_assets` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_fixed_assets` MODIFY `unit_price` DECIMAL(20,8) NULL");
        DB::statement("ALTER TABLE `crm_income_entries` MODIFY `amount_due` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_income_entries` MODIFY `amount_paid` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_inquiry_products` MODIFY `price_offered` DECIMAL(20,8) NULL");
        DB::statement("ALTER TABLE `crm_inventory_items` MODIFY `unit_cost` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `crm_inventory_movements` MODIFY `unit_cost` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `crm_manual_order_payments` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_manual_orders` MODIFY `discount` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_manual_orders` MODIFY `package_price` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_manual_orders` MODIFY `rush_charges` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_manual_orders` MODIFY `sub_total` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_manual_orders` MODIFY `total` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_order_items` MODIFY `line_total` DECIMAL(22,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_order_items` MODIFY `unit_price` DECIMAL(18,8) NOT NULL DEFAULT 0.0000");
        DB::statement("ALTER TABLE `crm_order_payments` MODIFY `amount` DECIMAL(22,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `absence_deduction` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `advance_deduction` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `allowances` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `basic_rate` DECIMAL(18,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `bonus` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `gross` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `net` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `other_deductions` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_payroll_lines` MODIFY `overtime_rate` DECIMAL(16,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `crm_purchase_invoice_items` MODIFY `line_total` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_purchase_invoice_items` MODIFY `unit_price` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_purchase_invoice_payments` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `crm_purchase_invoices` MODIFY `total` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sale_payments` MODIFY `amount` DECIMAL(20,8) NOT NULL");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `balance_amount` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `discount_amount` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `paid_amount` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `shipping_cost` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `subtotal` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `tax_amount` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `total_amount` DECIMAL(21,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `customer_sales` MODIFY `unit_price` DECIMAL(20,8) NOT NULL DEFAULT 0.000000");
        DB::statement("ALTER TABLE `demand_request_attachments` MODIFY `amount` DECIMAL(20,8) NULL");
        DB::statement("ALTER TABLE `demand_request_items` MODIFY `actual_price` DECIMAL(20,8) NULL");
        DB::statement("ALTER TABLE `demand_request_items` MODIFY `actual_total` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_request_items` MODIFY `estimated_price` DECIMAL(20,8) NULL");
        DB::statement("ALTER TABLE `demand_request_items` MODIFY `estimated_total` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_request_items` MODIFY `outstanding` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_request_items` MODIFY `paid_amount` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_request_payments` MODIFY `amount` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_request_settlements` MODIFY `amount` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_requests` MODIFY `actual_total` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_requests` MODIFY `cash_in_hand_used` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `demand_requests` MODIFY `estimated_total` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `estimate_ticket_options` MODIFY `discounted_price` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `estimate_ticket_options` MODIFY `offer_price` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `estimate_ticket_options` MODIFY `offer_unit_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `estimate_ticket_options` MODIFY `total_price` DECIMAL(18,8) NULL");
        DB::statement("ALTER TABLE `estimate_ticket_options` MODIFY `unit_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `estimate_tickets` MODIFY `waste_material_amount` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `otherproducts` MODIFY `high_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `otherproducts` MODIFY `low_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `production_orders` MODIFY `delivery_fee` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `production_orders` MODIFY `unit_price` DECIMAL(15,8) NULL");
        DB::statement("ALTER TABLE `products` MODIFY `high_price` DECIMAL(16,8) NULL DEFAULT 99.00");
        DB::statement("ALTER TABLE `products` MODIFY `low_price` DECIMAL(16,8) NULL DEFAULT 0.70");
        DB::statement("ALTER TABLE `sample_orders` MODIFY `delivery_fee` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `sample_orders` MODIFY `unit_price` DECIMAL(16,8) NULL");
        DB::statement("ALTER TABLE `vendor_purchase_items` MODIFY `line_total` DECIMAL(18,8) NOT NULL");
        DB::statement("ALTER TABLE `vendor_purchase_items` MODIFY `unit_price` DECIMAL(16,8) NOT NULL");
        DB::statement("ALTER TABLE `vendor_purchase_payments` MODIFY `amount` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `balance_amount` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `deduction` DECIMAL(20,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `paid_amount` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `shipping_cost` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `subtotal` DECIMAL(18,8) NOT NULL");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `tax_amount` DECIMAL(18,8) NOT NULL DEFAULT 0.00");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `total_amount` DECIMAL(18,8) NOT NULL");
        DB::statement("ALTER TABLE `vendor_purchases` MODIFY `unit_price` DECIMAL(18,8) NOT NULL");
    }

    public function down(): void
    {
        // No-op: narrowing back to the old scale would truncate stored precision.
        // Widening money columns is non-destructive, so this migration is not reversed.
    }
};
