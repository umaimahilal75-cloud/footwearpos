# Elite Shoes POS v5.3.0 (WordPress Plugin)

Footwear POS & ERP: matrix inventory, **carton assortments**, customer **khata**, **prachal** ledger, **recovery** payments, **returns**, **supplier orders**, claims, P&L, reports, barcode & invoice print.

## Install

1. Copy `shoe-pos-enterprise` to `wp-content/plugins/`.
2. Activate **Elite Shoes Wholesale & Retail POS System** in WordPress admin.
3. Open `https://yoursite.com/shoepos-dashboard/` (created on activation).
4. Login as user with `edit_posts` capability.

## Structure

```
shoe-pos-enterprise/
  elite-shoes-pos.php          # Main plugin (UI shell, schema, core AJAX)
  includes/
    shoepos-complete.php       # Extended modules (cartons, returns, suppliers, recovery, print)
```

## Modules (complete)

| Module | Features |
|--------|----------|
| Billing | Matrix grid, carton sales, retail/wholesale (F1), min wholesale qty, credit limit, invoice print |
| Inventory | New articles, stock grid, carton assortment config, barcode print |
| Khata / Prachal | Ledger, filters, drill-down items, **recovery (وصولی)** |
| P&L | Gross, COGS, expenses, net profit, **90+ day dead stock** |
| Claims | Register claims, status workflow (Claim_Stock → Settled) |
| Returns | Sale return, restock, refund to khata |
| Suppliers | Orders, payments, status |
| Reports | Sales, khata, stock, claims, returns, suppliers |

## Shortcuts

| Key | Action |
|-----|--------|
| F1 | Retail / Wholesale |
| F2 | Customer search |
| F3 | SKU / barcode |
| F4 | Khata & prachal |
| Alt+I | Inventory |
| Alt+P | Profit & loss |
| Alt+R | Reports |
| Alt+S | Suppliers |
| Enter | Finalize bill (billing) |
| Esc | Close modals |

## Database

On activation: `wp_shoepos_*` tables (articles, matrix_stock, carton_assortments, customers, sales, sale_items, returns, claims, customer_khata, expenses, suppliers_orders).

Data is stored in **WordPress MySQL** (local).

Designed and Developed by Sikandar Hayat Baba
