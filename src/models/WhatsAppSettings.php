<?php

class WhatsAppSettings {
    private $db;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureTable();
        $this->ensureDefaultPhoneColumnLength();
        $this->ensureDefaultRow();
    }

    private function ensureTable() {
        $this->db->exec("CREATE TABLE IF NOT EXISTS whatsapp_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            enabled ENUM('Y', 'N') NOT NULL DEFAULT 'Y',
            api_url VARCHAR(255) NOT NULL DEFAULT 'http://172.16.224.220:5000/api/v1/send/text',
            app_token VARCHAR(100) NOT NULL DEFAULT '4Tr39dR0Yxp4IeAUAVvp',
            authorization_token VARCHAR(150) NOT NULL DEFAULT 'wapp',
            device_id INT NOT NULL DEFAULT 9,
            delay_between_messages INT NOT NULL DEFAULT 2,
            campaign_name VARCHAR(120) NOT NULL DEFAULT 'Attendance Report',
            default_phone VARCHAR(30) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
    }

    private function ensureDefaultPhoneColumnLength() {
        try {
            $this->db->exec("ALTER TABLE whatsapp_settings MODIFY COLUMN default_phone VARCHAR(255) NULL");
        } catch (PDOException $e) {
            // Ignore schema migration errors to avoid breaking settings reads.
        }
    }

    private function ensureDefaultRow() {
        $stmt = $this->db->prepare("SELECT id FROM whatsapp_settings ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $insert = $this->db->prepare("INSERT INTO whatsapp_settings (default_phone) VALUES ('')");
            $insert->execute();
        }
    }

    public function getSettings() {
        $stmt = $this->db->prepare("SELECT * FROM whatsapp_settings ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateSettings($data) {
        $settings = $this->getSettings();
        if (!$settings) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE whatsapp_settings
            SET enabled = ?, api_url = ?, app_token = ?, authorization_token = ?, device_id = ?,
                delay_between_messages = ?, campaign_name = ?, default_phone = ?
            WHERE id = ?");

        return $stmt->execute([
            ($data['enabled'] ?? 'Y') === 'N' ? 'N' : 'Y',
            trim((string)($data['api_url'] ?? '')),
            trim((string)($data['app_token'] ?? '')),
            trim((string)($data['authorization_token'] ?? '')),
            (int)($data['device_id'] ?? 9),
            (int)($data['delay_between_messages'] ?? 2),
            trim((string)($data['campaign_name'] ?? 'Attendance Report')),
            trim((string)($data['default_phone'] ?? '')),
            (int)$settings['id']
        ]);
    }
}

?>
