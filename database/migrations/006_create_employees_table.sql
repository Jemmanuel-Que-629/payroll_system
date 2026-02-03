-- 006_create_employees_table.sql
-- Creates the employees table to store all employee master data

CREATE TABLE IF NOT EXISTS employees (
    employee_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NULL,
    location_rate_id  INT UNSIGNED NULL,

    employee_code     VARCHAR(20) NOT NULL UNIQUE,

    full_name         VARCHAR(255) NOT NULL,
    first_name        VARCHAR(50) NOT NULL,
    middle_name       VARCHAR(50) NULL,
    last_name         VARCHAR(50) NOT NULL,
    name_extension    VARCHAR(10) NULL,

    sex               ENUM('Male','Female') NULL,
    civil_status      ENUM('Single','Married','Widowed','Separated') NULL,
    birthday          DATE NULL,

    contact_number    VARCHAR(20) NULL,
    email             VARCHAR(255) NULL,
    address           TEXT NULL,

    date_hired        DATE NULL,

    employee_type     ENUM('GUARD','HR','ACCOUNTING','OIC') NOT NULL,
    position          VARCHAR(50) NULL,
    department        VARCHAR(50) NULL,

    base_rate         DECIMAL(10,2) NULL,

    status            ENUM('Active','Inactive') DEFAULT 'Active',
    profile_pic       VARCHAR(255) NULL,
    is_archived       TINYINT(1) NOT NULL DEFAULT 0,

    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NULL DEFAULT NULL
                      ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_employee_user
        FOREIGN KEY (user_id) REFERENCES users(user_id),

    CONSTRAINT fk_employee_location_rate
        FOREIGN KEY (location_rate_id) REFERENCES location_rates(location_rate_id),

    KEY idx_employee_type (employee_type),
    KEY idx_employee_status (status),
    KEY idx_employee_name (last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;