# Phase 11: Vendor, inventory and jewellery business features

Status: Complete

## Vendor purchasing and payments

- Vendor master with contact, GST and address details.
- Purchase bills containing gold, silver, platinum or other jewellery items.
- Quantity, gross/net weight, purity, purchase rate, unit price, making charge, other charge, tax and total.
- Partial vendor payments tied to the correct purchase.
- Vendor-wise purchased, paid and outstanding totals.
- Purchase and vendor payment audit records.

## Inventory and earning

- Every purchase item creates an inventory lot.
- New sales consume matching metal/purity stock using FIFO costing.
- Reports and dashboard show purchases, vendor outstanding, remaining stock cost, cost of sold stock and gross earning.
- Gross earning is calculated as sales minus allocated stock cost minus Kasar; vendor outstanding remains a liability and is not incorrectly treated as profit.
- Historical invoices created before inventory costing remain valid; register purchasing stock before new sales for accurate future earning reports.

## Jewellery-specific features

- Daily metal rates for gold, silver and platinum with separate sale and purchase rates.
- Billing and purchase forms reuse the latest matching rate.
- Old gold/silver exchange calculates deduction, net weight and credit and deducts it from the invoice total.
- Smart bilingual voice billing can recognize metal, purity, weight and spoken rate from an item description.
- Invoice QR codes open a signed official verification page.
- Admin invoice and payment receipt pages generate secure seven-day WhatsApp PDF links.

## Security

- Verification and shared PDF URLs use expiring Laravel signatures.
- Vendor, purchase, rate and profit screens remain admin-only.
- QR generation happens locally in the application; invoice data is not sent to an external QR service.

## Verification

- Vendor, purchase, payment, FIFO stock, cost allocation, profit, old-gold exchange, daily-rate, QR and WhatsApp flows have automated feature coverage.
- Full suite: 84 tests and 537 assertions.
