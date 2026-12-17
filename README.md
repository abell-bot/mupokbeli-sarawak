# MupokBeli-sarawak
MupokBeli is an online marketplace based on Kota Samarahan that sells authentics Sarawak traditional craft products to customer across Malaysia. 

## Automatic Email Receipt Setup (Member 6)

The system uses PHPMailer and SMTP to automatically send order confirmation emails after successful simulated payments.

### Installation

Install the required Composer dependencies from the project directory:

```bash
composer install
```

### SMTP Configuration

Create a private folder named `mupokbeli-private` outside the public web directory (`htdocs`).

Default configuration locations for standard XAMPP installations:

- macOS: `/Applications/XAMPP/xamppfiles/mupokbeli-private/smtp.php`
- Windows: `C:/xampp/mupokbeli-private/smtp.php`

Create an `smtp.php` file inside the private folder:

```php
<?php

return [
    'host' => 'sandbox.smtp.mailtrap.io',
    'port' => 587,
    'username' => 'YOUR_SMTP_USERNAME',
    'password' => 'YOUR_SMTP_PASSWORD',
    'from_email' => 'noreply@mupokbeli.example',
    'from_name' => 'MupokBeli Sarawak'
];
```

Replace the placeholders with valid Mailtrap Email Testing credentials. Ensure the web server has permission to read the configuration file.

For custom installations, set the `MUPOKBELI_SMTP_CONFIG` environment variable in the web server environment to the absolute configuration file path.

Do not upload actual SMTP credentials to GitHub.

If email delivery fails, the confirmed order remains saved, and customers can still access their printable receipts through Order History.

All payments and email delivery are simulated for academic purposes.

For detailed Member 6 installation and testing instructions, see [Member 6 Setup Guide](member6.md).
