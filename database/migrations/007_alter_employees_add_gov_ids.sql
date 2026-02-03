-- 007_alter_employees_add_gov_ids.sql
-- Adds SSS, PhilHealth, and Pag-IBIG numbers to employees master data

ALTER TABLE employees
    ADD COLUMN sss_no VARCHAR(50) NULL AFTER base_rate,
    ADD COLUMN philhealth_no VARCHAR(50) NULL AFTER sss_no,
    ADD COLUMN pagibig_no VARCHAR(50) NULL AFTER philhealth_no;