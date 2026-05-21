<?php
require_once __DIR__ . '/../../config/database.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS `notifications` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `product_id` int(11) NOT NULL,
        `type` enum('low_stock', 'out_of_stock', 'expiring_30', 'expiring_7', 'expired') NOT NULL,
        `message` varchar(255) NOT NULL,
        `is_read` tinyint(1) DEFAULT 0,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
    )";

    $pdo->exec($sql);
    echo "Notifications table created successfully.\n";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
