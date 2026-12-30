CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    username VARCHAR(48) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(16) NOT NULL CHECK (role IN ('admin','manager','supervisor')),
    active BOOLEAN NOT NULL DEFAULT TRUE,
    version INT NOT NULL DEFAULT 1,
    UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock (
    product VARCHAR(80) PRIMARY KEY,
    units BIGINT NOT NULL DEFAULT 0 CHECK (units >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_villages (
    name VARCHAR(100) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(40) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL DEFAULT '',
    address_line1 VARCHAR(100) NOT NULL DEFAULT '',
    address_line2 VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE(name, phone, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer VARCHAR(150) NOT NULL,
    product VARCHAR(80) NOT NULL,
    units INT NOT NULL CHECK (units > 0),
    shipped INT NOT NULL DEFAULT 0, CHECK (shipped BETWEEN 0 AND units),
    cancelled BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    customer_id INT NOT NULL,
    FOREIGN KEY (product) REFERENCES stock(product),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_pricing (
    order_id INT PRIMARY KEY,
    selling_cents INT NOT NULL CHECK (selling_cents > 0),
    transport_cents INT NOT NULL DEFAULT 0,
    CHECK (transport_cents >= 0),
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_limits (
    bucket CHAR(64) PRIMARY KEY,
    attempts INT NOT NULL,
    expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    bag_price NUMERIC(8,2) NOT NULL CHECK (bag_price > 0),
    crusher_price NUMERIC(8,2) NOT NULL CHECK (crusher_price > 0),
    transport_price NUMERIC(8,2) NOT NULL CHECK (transport_price >= 0),
    load_tonnes NUMERIC(8,2) NOT NULL CHECK (load_tonnes > 0),
    sand_price NUMERIC(8,2) NOT NULL CHECK (sand_price > 0),
    sieve_loss NUMERIC(5,2) NOT NULL DEFAULT 2 CHECK (sieve_loss >= 0 AND sieve_loss < 100),
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mixtures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    cement_kg NUMERIC(8,2) NOT NULL CHECK (cement_kg > 0),
    sand_barrows NUMERIC(8,2) NOT NULL CHECK (sand_barrows >= 0),
    crusher_buckets NUMERIC(8,2) NOT NULL CHECK (crusher_buckets >= 0),
    bucket_litres NUMERIC(8,2) NOT NULL CHECK (bucket_litres > 0),
    bag_kg NUMERIC(8,2) CHECK (bag_kg > 0),
    barrow_litres NUMERIC(8,2) CHECK (barrow_litres > 0),
    bucket_kg NUMERIC(8,2) CHECK (bucket_kg > 0),
    actor INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    actor INT NOT NULL,
    action VARCHAR(32) NOT NULL,
    product VARCHAR(80),
    units INT,
    order_id INT,
    note VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cement_bags DECIMAL(12,6) CHECK (cement_bags > 0),
    bag_price DECIMAL(8,2) CHECK (bag_price > 0),
    production_date DATE,
    production_hour TINYINT UNSIGNED NULL CHECK (production_hour BETWEEN 0 AND 23),
    rate_id INT,
    crusher_tonnes DECIMAL(12,6) CHECK (crusher_tonnes >= 0),
    sand_volume DECIMAL(12,6) CHECK (sand_volume >= 0),
    mixture_id INT,
    mix_count DECIMAL(18,6) CHECK (mix_count > 0),
    INDEX activity_date_action (created_at,action),
    INDEX production_day (action,production_date),
    FOREIGN KEY (actor) REFERENCES users(id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (rate_id) REFERENCES purchase_rates(id),
    FOREIGN KEY (mixture_id) REFERENCES mixtures(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS material_stock (
    material VARCHAR(16) PRIMARY KEY CHECK (material IN ('cement','crusher','sand')),
    balance NUMERIC(20,6) NOT NULL DEFAULT 0 CHECK (balance >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS material_movements (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    activity_id BIGINT NOT NULL,
    material VARCHAR(16) NOT NULL,
    `change` NUMERIC(20,6) NOT NULL CHECK (`change` <> 0),
    balance NUMERIC(20,6) NOT NULL CHECK (balance >= 0),
    loads INT CHECK (loads > 0),
    per_load NUMERIC(12,6) CHECK (per_load > 0),
    loss_pct NUMERIC(5,2) CHECK (loss_pct >= 0 AND loss_pct < 100),
    UNIQUE (activity_id, material),
    FOREIGN KEY (activity_id) REFERENCES activity(id),
    FOREIGN KEY (material) REFERENCES material_stock(material)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS selling_prices (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    product VARCHAR(80) NOT NULL,
    price NUMERIC(8,2) NOT NULL CHECK (price > 0),
    transport_cost DECIMAL(8,2) NOT NULL DEFAULT 0,
    CHECK (transport_cost >= 0),
    effective_on DATE NOT NULL,
    actor INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX selling_prices_by_day (product,effective_on,id),
    FOREIGN KEY (product) REFERENCES stock(product),
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    version INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL CHECK (trim(name) <> ''),
    active BOOLEAN NOT NULL DEFAULT TRUE,
    version INT NOT NULL DEFAULT 1,
    UNIQUE (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employee_versions (
    employee_id INT NOT NULL,
    version INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    job_role VARCHAR(100) NOT NULL,
    rate NUMERIC(8,2) NOT NULL CHECK (rate > 0),
    rate_basis VARCHAR(12) NOT NULL CHECK (rate_basis IN ('hour','day','week','month','unit')),
    active BOOLEAN NOT NULL,
    actor INT NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(employee_id, version),
    job_role_id INT NOT NULL,
    FOREIGN KEY (employee_id) REFERENCES employees(id),
    FOREIGN KEY (actor) REFERENCES users(id),
    FOREIGN KEY (job_role_id) REFERENCES job_roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO material_stock (material) VALUES ('cement'), ('crusher'), ('sand')
ON DUPLICATE KEY UPDATE balance=balance;

CREATE TABLE IF NOT EXISTS attendance (
    work_day DATE NOT NULL,
    employee_id INT NOT NULL,
    revision INT NOT NULL,
    employee_version INT NOT NULL,
    mark VARCHAR(10) NOT NULL CHECK (mark IN ('present','absent')),
    quantity DECIMAL(11,2) NOT NULL,
    cost_cents BIGINT NOT NULL CHECK (cost_cents >= 0),
    actor INT NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (work_day, employee_id, revision),
    FOREIGN KEY (employee_id, employee_version) REFERENCES employee_versions(employee_id, version),
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed only when creating the table, so setup never restores removed videos.
CREATE TABLE IF NOT EXISTS site_videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    youtube_id CHAR(11) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    is_short BOOLEAN NOT NULL,
    published BOOLEAN NOT NULL DEFAULT TRUE,
    position INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AS
SELECT 'YA39P3Ya07M' AS youtube_id, 'Lechox Bricks in action' AS title, 0 AS is_short, 1 AS position
UNION ALL SELECT 'dNhYUfghuC8', 'Happy Customer', 1, 2
UNION ALL SELECT 'mlMtN94vsUY', 'Our quality Vs the rest', 0, 3;

-- A custom workday replaces the default attendance rate for this revision.
CREATE TABLE IF NOT EXISTS attendance_duties (
    work_day DATE NOT NULL,
    employee_id INT NOT NULL,
    revision INT NOT NULL,
    duties JSON NOT NULL,
    PRIMARY KEY (work_day, employee_id, revision),
    FOREIGN KEY (work_day, employee_id, revision) REFERENCES attendance(work_day, employee_id, revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoice_supplier (
    id INT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(400) NOT NULL,
    vat_number CHAR(10) NULL,
    version INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS paid_invoices (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_on DATE NOT NULL,
    method VARCHAR(20) NOT NULL,
    reference VARCHAR(150) NOT NULL,
    total_cents BIGINT NOT NULL CHECK (total_cents > 0),
    vat_cents BIGINT NOT NULL CHECK (vat_cents >= 0),
    snapshot JSON NOT NULL,
    actor INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product VARCHAR(80) NOT NULL,
    units INT NOT NULL CHECK (units > 0),
    unit_price DECIMAL(8,2) NOT NULL CHECK (unit_price > 0),
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    valid_until DATE NOT NULL,
    total_cents BIGINT NOT NULL,
    vat_cents BIGINT NOT NULL,
    snapshot JSON NOT NULL,
    actor INT NOT NULL,
    order_id INT UNIQUE,
    declined BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX quotes_customer (customer_id,id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (product) REFERENCES stock(product),
    FOREIGN KEY (actor) REFERENCES users(id),
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_payments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    paid_on DATE NOT NULL,
    method VARCHAR(20) NOT NULL,
    reference VARCHAR(150) NOT NULL,
    amount_cents BIGINT NOT NULL CHECK (amount_cents > 0),
    total_cents BIGINT NOT NULL,
    balance_cents BIGINT NOT NULL CHECK (balance_cents >= 0),
    snapshot JSON NULL,
    actor INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (order_id,balance_cents),
    INDEX (order_id,id),
    INDEX (paid_on),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (actor) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS yard_expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paid_on DATE NOT NULL,
    category VARCHAR(60) NOT NULL,
    description VARCHAR(200) NOT NULL,
    payee VARCHAR(120) NOT NULL,
    method VARCHAR(16) NOT NULL,
    receipt VARCHAR(80) NOT NULL,
    amount_cents BIGINT NOT NULL CHECK (amount_cents > 0),
    overhead BOOLEAN NOT NULL,
    actor INT NOT NULL,
    void_reason VARCHAR(150),
    FOREIGN KEY (actor) REFERENCES users(id),
    INDEX expense_date (paid_on,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expense_categories (
    name VARCHAR(60) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO expense_categories (name) VALUES
    ('Fuel'), ('Repairs & maintenance'), ('Water & electricity'), ('Rent'), ('Tools & equipment'),
    ('Transport'), ('Safety gear'), ('Security'), ('Office & communication'), ('Insurance'),
    ('Production materials'), ('Wages'), ('Other')
ON DUPLICATE KEY UPDATE name=name;

CREATE TABLE IF NOT EXISTS expense_receipts (
    expense_id INT PRIMARY KEY,
    mime_type VARCHAR(20) NOT NULL,
    photo MEDIUMBLOB NOT NULL,
    FOREIGN KEY (expense_id) REFERENCES yard_expenses(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS purchase_receipts (
    rate_id INT PRIMARY KEY,
    mime_type VARCHAR(20) NOT NULL,
    photo MEDIUMBLOB NOT NULL,
    FOREIGN KEY (rate_id) REFERENCES purchase_rates(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS purchase_material_receipts (
    rate_id INT NOT NULL,
    material ENUM('cement','crusher','sand') NOT NULL,
    mime_type VARCHAR(20) NOT NULL,
    photo MEDIUMBLOB NOT NULL,
    PRIMARY KEY (rate_id,material),
    FOREIGN KEY (rate_id) REFERENCES purchase_rates(id)
) ENGINE=InnoDB;
