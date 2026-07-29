<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('whatsapp-settings.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Settings - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>WhatsApp Settings</h2>
            </section>

            <section class="section">
                <form id="whatsappSettingsForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Status</label>
                            <select id="wa_enabled">
                                <option value="Y">Enabled</option>
                                <option value="N">Disabled</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Default Phone</label>
                            <input type="text" id="wa_default_phone" placeholder="+919894477819,+918015228097">
                        </div>
                        <div class="form-group">
                            <label>Device ID</label>
                            <input type="number" id="wa_device_id" min="1" step="1">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>API URL</label>
                            <input type="url" id="wa_api_url" required>
                        </div>
                        <div class="form-group">
                            <label>Authorization Bearer Token</label>
                            <input type="text" id="wa_authorization_token" required>
                        </div>
                        <div class="form-group">
                            <label>App Token</label>
                            <input type="text" id="wa_app_token" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Delay Between Messages</label>
                            <input type="number" id="wa_delay_between_messages" min="0" step="1">
                        </div>
                        <div class="form-group">
                            <label>Campaign Name</label>
                            <input type="text" id="wa_campaign_name">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Save Settings</button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        function loadWhatsAppSettings() {
            fetch('../ajax/whatsapp.php?action=getSettings')
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to load WhatsApp settings');
                        return;
                    }

                    const data = result.data || {};
                    document.getElementById('wa_enabled').value = data.enabled || 'Y';
                    document.getElementById('wa_default_phone').value = data.default_phone || '';
                    document.getElementById('wa_device_id').value = data.device_id || 9;
                    document.getElementById('wa_api_url').value = data.api_url || 'http://172.16.224.220:5000/api/v1/send/text';
                    document.getElementById('wa_authorization_token').value = data.authorization_token || 'wapp';
                    document.getElementById('wa_app_token').value = data.app_token || '4Tr39dR0Yxp4IeAUAVvp';
                    document.getElementById('wa_delay_between_messages').value = data.delay_between_messages || 2;
                    document.getElementById('wa_campaign_name').value = data.campaign_name || 'Attendance Report';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load WhatsApp settings');
                });
        }

        function saveWhatsAppSettings(event) {
            event.preventDefault();
            const payload = {
                enabled: document.getElementById('wa_enabled').value,
                default_phone: document.getElementById('wa_default_phone').value,
                device_id: document.getElementById('wa_device_id').value,
                api_url: document.getElementById('wa_api_url').value,
                authorization_token: document.getElementById('wa_authorization_token').value,
                app_token: document.getElementById('wa_app_token').value,
                delay_between_messages: document.getElementById('wa_delay_between_messages').value,
                campaign_name: document.getElementById('wa_campaign_name').value
            };

            fetch('../ajax/whatsapp.php?action=saveSettings', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            })
                .then(response => response.json())
                .then(result => {
                    if (!result.success) {
                        alert(result.message || 'Failed to save WhatsApp settings');
                        return;
                    }

                    alert(result.message || 'WhatsApp settings saved successfully');
                    loadWhatsAppSettings();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to save WhatsApp settings');
                });
        }

        window.addEventListener('load', function () {
            document.getElementById('whatsappSettingsForm').addEventListener('submit', saveWhatsAppSettings);
            loadWhatsAppSettings();
        });
    </script>
</body>
</html>
