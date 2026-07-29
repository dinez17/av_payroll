<?php

class CompanyProfile {
    private $db;

    public function __construct($database) {
        $this->db = $database;
        $this->ensureCompanyProfileTable();
        $this->ensureLogoColumn();
        $this->ensureDefaultRow();
    }

    private function ensureCompanyProfileTable() {
        $query = "CREATE TABLE IF NOT EXISTS company_profile (
            id INT PRIMARY KEY AUTO_INCREMENT,
            company_name VARCHAR(150) NOT NULL DEFAULT 'Company Name',
            company_address TEXT NOT NULL,
            company_phone VARCHAR(30) NULL,
            company_email VARCHAR(120) NULL,
            company_website VARCHAR(120) NULL,
            company_logo VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        $this->db->exec($query);
    }

    private function ensureLogoColumn() {
        try {
            $this->db->exec("ALTER TABLE company_profile ADD COLUMN company_logo VARCHAR(255) NULL AFTER company_website");
        } catch (PDOException $e) {
            // Ignore duplicate column error for existing databases
        }
    }

    private function ensureDefaultRow() {
        $stmt = $this->db->prepare("SELECT id FROM company_profile ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            $insert = $this->db->prepare("INSERT INTO company_profile (company_name, company_address, company_phone, company_email, company_website, company_logo) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->execute([
                'Company Name',
                'Company Address',
                '',
                '',
                '',
                null
            ]);
        }
    }

    public function getProfile() {
        $stmt = $this->db->prepare("SELECT id, company_name, company_address, company_phone, company_email, company_website, company_logo, updated_at FROM company_profile ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile($data) {
        $profile = $this->getProfile();
        if (!$profile) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE company_profile
            SET company_name = ?, company_address = ?, company_phone = ?, company_email = ?, company_website = ?
            WHERE id = ?");

        return $stmt->execute([
            $data['company_name'],
            $data['company_address'],
            $data['company_phone'] ?? '',
            $data['company_email'] ?? '',
            $data['company_website'] ?? '',
            $profile['id']
        ]);
    }

    public function updateLogo($logoPath) {
        $profile = $this->getProfile();
        if (!$profile) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE company_profile SET company_logo = ? WHERE id = ?");
        return $stmt->execute([$logoPath, $profile['id']]);
    }
}

?>
