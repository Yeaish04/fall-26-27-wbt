-- Run this once in the SQL tab of phpMyAdmin (localhost/phpmyadmin)

CREATE DATABASE IF NOT EXISTS charity;
USE charity;

CREATE TABLE IF NOT EXISTS donations (
    id              INT AUTO_INCREMENT PRIMARY KEY,

    -- Donor Information
    first_name      VARCHAR(50)    NOT NULL,
    last_name       VARCHAR(50)    NOT NULL,
    company         VARCHAR(100),
    address1        VARCHAR(100)   NOT NULL,
    address2        VARCHAR(100),
    city            VARCHAR(50)    NOT NULL,
    state           CHAR(2)        NOT NULL,
    zip_code        VARCHAR(10)    NOT NULL,
    country         CHAR(2)        NOT NULL,
    phone           VARCHAR(20),
    fax             VARCHAR(20),
    email           VARCHAR(100)   NOT NULL,
    amount          DECIMAL(10,2)  NOT NULL,
    recurring       TINYINT(1)     NOT NULL DEFAULT 0,
    monthly_amount  DECIMAL(10,2),
    months_count    INT,

    -- Honorarium and Memorial Donation Information
    donation_type   VARCHAR(10),
    honoree_name    VARCHAR(100),
    acknowledge_to  VARCHAR(100),
    honoree_address VARCHAR(100),
    honoree_city    VARCHAR(50),
    honoree_state   CHAR(2),
    honoree_zip     VARCHAR(10),

    -- Additional Information
    public_name     VARCHAR(100),
    anonymous       TINYINT(1)     NOT NULL DEFAULT 0,
    matching_gift   TINYINT(1)     NOT NULL DEFAULT 0,
    save_cost       TINYINT(1)     NOT NULL DEFAULT 0,
    comments        TEXT,
    contact_by      VARCHAR(50),
    newsletter_by   VARCHAR(30),
    volunteer       TINYINT(1)     NOT NULL DEFAULT 0,

    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
