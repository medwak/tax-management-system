# Tax Management System (Kenya / KRA)

PHP 8.1+ and PostgreSQL web app with four roles:
- **individual** - ledger, annual income tax return, PAYE calculator, payments
- **business** - ledger, employees and payroll (PAYE, NSSF, SHIF, Housing Levy), VAT / TOT / PAYE / corporate returns
- **officer** - taxpayer registry, overdue report, assessments, audits and cases
- **admin** - officer rights plus tax parameters, user roles and audit log

## Setup
    createdb taxms && psql -d taxms -f database/schema.sql
    export TAXMS_DB_USER=postgres TAXMS_DB_PASS=secret   # also TAXMS_DB_HOST/PORT/NAME
    php bin/create_staff.php "Admin" admin@example.com 'StrongPass123' admin
    php -S localhost:8080 -t public
Open http://localhost:8080. For production serve `public/` only (Nginx/Apache + HTTPS).

## Tests
    php tests/engine_test.php

## Notes
- Rates live in `tax_parameters` (effective-dated, editable from Admin). Defaults follow PAYE bands (10/25/30/32.5/35%), personal relief 2,400/month, NSSF 6%, SHIF 2.75% (min 300), Housing Levy 1.5%+1.5%, VAT 16%, TOT 3%, corporate 30%. **Verify against the current Finance Act before real use**, especially NSSF limits, SHIF/insurance relief treatment and penalties (simplified here).
- Payments record an M-Pesa/bank reference manually; wire Daraja STK push into `Returns::pay()` for live payments.
- Not integrated with KRA iTax; figures support preparing returns, they are not an official filing.
