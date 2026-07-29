<?php
require_once __DIR__ . '/../helpers/Auth.php';
auth_require_page('company-profile.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Profile - Payroll System</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main>
            <section class="page-header">
                <h2>Company Profile</h2>
            </section>

            <section class="section">
                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label>Company Logo</label>
                    <div style="display:flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                        <img id="company_logo_preview" src="" alt="Company Logo" style="width:90px; height:90px; object-fit:contain; border:1px solid #ddd; border-radius:8px; padding:6px; background:#fff; display:none;">
                        <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap: wrap;">
                            <input type="file" id="company_logo" accept="image/png,image/jpeg,image/webp">
                            <button type="button" class="btn btn-secondary" id="uploadLogoBtn">Upload Logo</button>
                        </div>
                    </div>
                    <small style="color:#666;">Allowed: PNG, JPG, WEBP (max 2MB)</small>
                </div>

                <form id="companyProfileForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Company Name</label>
                            <input type="text" id="company_name" required>
                        </div>
                        <div class="form-group">
                            <label>Company Phone</label>
                            <input type="text" id="company_phone">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Company Email</label>
                            <input type="email" id="company_email">
                        </div>
                        <div class="form-group">
                            <label>Company Website</label>
                            <input type="text" id="company_website" placeholder="https://example.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Company Address</label>
                        <textarea id="company_address" rows="4" required></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Company Profile</button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <script src="/js/app.js"></script>
    <script>
        async function loadCompanyProfile() {
            try {
                const response = await fetch('/ajax/companyProfile.php?action=get');
                const result = await response.json();
                if (!result.success || !result.data) return;

                document.getElementById('company_name').value = result.data.company_name || '';
                document.getElementById('company_address').value = result.data.company_address || '';
                document.getElementById('company_phone').value = result.data.company_phone || '';
                document.getElementById('company_email').value = result.data.company_email || '';
                document.getElementById('company_website').value = result.data.company_website || '';

                const logoPreview = document.getElementById('company_logo_preview');
                if (result.data.company_logo) {
                    logoPreview.src = result.data.company_logo;
                    logoPreview.style.display = 'block';
                } else {
                    logoPreview.style.display = 'none';
                }
            } catch (error) {
                console.error('Error loading company profile:', error);
            }
        }

        document.getElementById('uploadLogoBtn').addEventListener('click', async function () {
            const fileInput = document.getElementById('company_logo');
            if (!fileInput.files || !fileInput.files[0]) {
                alert('Please choose a logo file first');
                return;
            }

            const formData = new FormData();
            formData.append('company_logo', fileInput.files[0]);

            try {
                const response = await fetch('/ajax/companyProfile.php?action=uploadLogo', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                if (result.success) {
                    alert(result.message || 'Logo uploaded successfully');

                    const logoPreview = document.getElementById('company_logo_preview');
                    if (result.data && result.data.company_logo) {
                        logoPreview.src = result.data.company_logo + '?t=' + Date.now();
                        logoPreview.style.display = 'block';
                    }
                } else {
                    alert(result.message || 'Failed to upload logo');
                }
            } catch (error) {
                console.error('Error uploading logo:', error);
                alert('Failed to upload logo');
            }
        });

        document.getElementById('companyProfileForm').addEventListener('submit', async function (event) {
            event.preventDefault();

            const payload = {
                company_name: document.getElementById('company_name').value.trim(),
                company_address: document.getElementById('company_address').value.trim(),
                company_phone: document.getElementById('company_phone').value.trim(),
                company_email: document.getElementById('company_email').value.trim(),
                company_website: document.getElementById('company_website').value.trim()
            };

            try {
                const response = await fetch('/ajax/companyProfile.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();
                if (result.success) {
                    alert(result.message || 'Company profile updated successfully');
                } else {
                    alert(result.message || 'Failed to update company profile');
                }
            } catch (error) {
                console.error('Error updating company profile:', error);
                alert('Failed to update company profile');
            }
        });

        loadCompanyProfile();
    </script>
</body>
</html>
