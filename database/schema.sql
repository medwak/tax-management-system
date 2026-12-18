-- Tax Management System (Kenya) - PostgreSQL schema
-- Run: psql -U postgres -c "CREATE DATABASE taxms" && psql -U postgres -d taxms -f database/schema.sql

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL CHECK (role IN ('individual','business','officer','admin')),
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- A taxpayer profile (one per individual/business user; officers can see all)
CREATE TABLE taxpayers (
    id          SERIAL PRIMARY KEY,
    user_id     INT REFERENCES users(id) ON DELETE SET NULL,
    kra_pin     TEXT NOT NULL UNIQUE CHECK (kra_pin ~ '^[AP][0-9]{9}[A-Z]$'),
    name        TEXT NOT NULL,
    type        TEXT NOT NULL CHECK (type IN ('individual','company','sole_proprietor')),
    vat_registered BOOLEAN NOT NULL DEFAULT FALSE,
    turnover_tax   BOOLEAN NOT NULL DEFAULT FALSE,
    county      TEXT,
    status      TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','suspended','deregistered')),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Editable tax parameters, effective-dated so rule changes never rewrite history
CREATE TABLE tax_parameters (
    id            SERIAL PRIMARY KEY,
    key           TEXT NOT NULL,
    value         JSONB NOT NULL,
    effective_from DATE NOT NULL,
    note          TEXT,
    UNIQUE (key, effective_from)
);

-- Sales and purchase ledger (VAT, turnover tax, income)
CREATE TABLE transactions (
    id          SERIAL PRIMARY KEY,
    taxpayer_id INT NOT NULL REFERENCES taxpayers(id) ON DELETE CASCADE,
    kind        TEXT NOT NULL CHECK (kind IN ('sale','purchase','expense')),
    txn_date    DATE NOT NULL,
    reference   TEXT,
    counterparty TEXT,
    description TEXT,
    net_amount  NUMERIC(14,2) NOT NULL CHECK (net_amount >= 0),
    vat_rate    TEXT NOT NULL DEFAULT 'standard' CHECK (vat_rate IN ('standard','zero','exempt')),
    vat_amount  NUMERIC(14,2) NOT NULL DEFAULT 0,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX idx_txn_taxpayer_date ON transactions (taxpayer_id, txn_date);

CREATE TABLE employees (
    id          SERIAL PRIMARY KEY,
    taxpayer_id INT NOT NULL REFERENCES taxpayers(id) ON DELETE CASCADE,
    name        TEXT NOT NULL,
    kra_pin     TEXT,
    gross_salary NUMERIC(14,2) NOT NULL CHECK (gross_salary >= 0),
    insurance_premium NUMERIC(14,2) NOT NULL DEFAULT 0,
    active      BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE payroll_lines (
    id          SERIAL PRIMARY KEY,
    taxpayer_id INT NOT NULL REFERENCES taxpayers(id) ON DELETE CASCADE,
    employee_id INT NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    period      CHAR(7) NOT NULL,              -- YYYY-MM
    gross       NUMERIC(14,2) NOT NULL,
    nssf        NUMERIC(14,2) NOT NULL,
    shif        NUMERIC(14,2) NOT NULL,
    housing_levy NUMERIC(14,2) NOT NULL,
    taxable_pay NUMERIC(14,2) NOT NULL,
    paye        NUMERIC(14,2) NOT NULL,
    net_pay     NUMERIC(14,2) NOT NULL,
    employer_nssf NUMERIC(14,2) NOT NULL,
    employer_housing NUMERIC(14,2) NOT NULL,
    UNIQUE (employee_id, period)
);

-- Tax returns: one per taxpayer / tax type / period
CREATE TABLE returns (
    id          SERIAL PRIMARY KEY,
    taxpayer_id INT NOT NULL REFERENCES taxpayers(id) ON DELETE CASCADE,
    tax_type    TEXT NOT NULL CHECK (tax_type IN ('PAYE','VAT','TOT','INCOME','CORPORATE')),
    period      TEXT NOT NULL,                 -- YYYY-MM for monthly, YYYY for annual
    due_date    DATE NOT NULL,
    base_amount NUMERIC(14,2) NOT NULL DEFAULT 0,
    tax_due     NUMERIC(14,2) NOT NULL DEFAULT 0,
    penalty     NUMERIC(14,2) NOT NULL DEFAULT 0,
    interest    NUMERIC(14,2) NOT NULL DEFAULT 0,
    details     JSONB NOT NULL DEFAULT '{}',
    status      TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','filed','assessed','paid','amended')),
    filed_at    TIMESTAMPTZ,
    receipt_no  TEXT UNIQUE,
    UNIQUE (taxpayer_id, tax_type, period)
);

CREATE TABLE payments (
    id          SERIAL PRIMARY KEY,
    return_id   INT NOT NULL REFERENCES returns(id) ON DELETE CASCADE,
    amount      NUMERIC(14,2) NOT NULL CHECK (amount > 0),
    method      TEXT NOT NULL CHECK (method IN ('mpesa','bank','cash','card')),
    reference   TEXT NOT NULL,
    paid_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (method, reference)
);

-- Officer actions: assessments, audits, objections
CREATE TABLE cases (
    id          SERIAL PRIMARY KEY,
    taxpayer_id INT NOT NULL REFERENCES taxpayers(id) ON DELETE CASCADE,
    return_id   INT REFERENCES returns(id) ON DELETE SET NULL,
    kind        TEXT NOT NULL CHECK (kind IN ('audit','assessment','objection','compliance_check')),
    status      TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open','in_progress','resolved','closed')),
    opened_by   INT REFERENCES users(id),
    notes       TEXT,
    additional_tax NUMERIC(14,2) NOT NULL DEFAULT 0,
    opened_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    closed_at   TIMESTAMPTZ
);

CREATE TABLE audit_log (
    id          BIGSERIAL PRIMARY KEY,
    user_id     INT REFERENCES users(id) ON DELETE SET NULL,
    action      TEXT NOT NULL,
    entity      TEXT,
    entity_id   INT,
    detail      TEXT,
    ip          TEXT,
    at          TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- ---------------------------------------------------------------
-- Default Kenyan tax parameters (VERIFY against current Finance Act / KRA before production use)
-- ---------------------------------------------------------------
INSERT INTO tax_parameters (key, value, effective_from, note) VALUES
('paye_bands_monthly', '[{"upto":24000,"rate":0.10},{"upto":32333,"rate":0.25},{"upto":500000,"rate":0.30},{"upto":800000,"rate":0.325},{"upto":null,"rate":0.35}]', '2023-07-01', 'Monthly PAYE bands'),
('personal_relief_monthly', '2400', '2023-07-01', 'Personal relief per month'),
('insurance_relief', '{"rate":0.15,"max_monthly":5000}', '2023-07-01', 'Insurance relief 15% of premiums, max KES 5,000/month'),
('nssf', '{"rate":0.06,"lower_limit":8000,"upper_limit":72000}', '2025-02-01', 'NSSF Year 2 limits'),
('nssf', '{"rate":0.06,"lower_limit":9000,"upper_limit":108000}', '2026-02-01', 'NSSF Year 3 limits. Verify - limits rise each Feb.'),
('shif', '{"rate":0.0275,"minimum":300,"deductible":true}', '2024-10-01', 'SHIF 2.75% of gross, min KES 300; treated as deductible'),
('housing_levy', '{"employee":0.015,"employer":0.015}', '2024-03-19', 'Affordable Housing Levy'),
('vat', '{"standard":0.16,"zero":0.0,"due_day":20}', '2020-01-01', 'VAT standard rate 16%, due 20th of following month'),
('turnover_tax', '{"rate":0.03,"min_turnover":1000000,"max_turnover":25000000,"due_day":20}', '2023-01-01', 'TOT 3% of gross turnover, due 20th'),
('corporate_tax', '{"resident":0.30,"non_resident":0.375}', '2020-01-01', 'Corporate income tax'),
('paye_due_day', '9', '2020-01-01', 'PAYE due on 9th of following month'),
('annual_return_due', '{"month":6,"day":30}', '2020-01-01', 'Annual income tax return due 30 June'),
('penalties', '{"late_filing_pct":0.05,"late_filing_min_individual":2000,"late_filing_min_company":20000,"late_payment_pct":0.20,"monthly_interest":0.01,"vat_late_filing":10000}', '2020-01-01', 'Late filing/payment penalties (simplified)');
