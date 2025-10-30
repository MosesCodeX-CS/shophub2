-- Run this SQL in phpMyAdmin to add M-PESA tracking columns to your orders table

-- Add checkout_request_id column (for matching callbacks)
ALTER TABLE `orders` 
ADD COLUMN `checkout_request_id` VARCHAR(100) NULL AFTER `transaction_id`,
ADD COLUMN `mpesa_receipt` VARCHAR(50) NULL AFTER `checkout_request_id`,
ADD COLUMN `payment_date` DATETIME NULL AFTER `mpesa_receipt`,
ADD COLUMN `delivery_address` TEXT NULL AFTER `payment_date`,
ADD COLUMN `notes` TEXT NULL AFTER `delivery_address`;

-- Create index for faster lookups
ALTER TABLE `orders` 
ADD INDEX `idx_checkout_request` (`checkout_request_id`),
ADD INDEX `idx_payment_status` (`payment_status`);

-- Create logs directory structure (do this manually or via PHP)
-- mkdir logs/
-- chmod 777 logs/

-- Optional: Create a payments_log table for detailed tracking
CREATE TABLE IF NOT EXISTS `payments_log` (
  `log_id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `checkout_request_id` VARCHAR(100),
  `mpesa_receipt` VARCHAR(50),
  `amount` DECIMAL(10,2),
  `phone_number` VARCHAR(15),
  `result_code` INT,
  `result_description` TEXT,
  `callback_data` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_order` (`order_id`),
  INDEX `idx_checkout_request` (`checkout_request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;