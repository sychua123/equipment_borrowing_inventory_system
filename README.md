To open the folder in WSL:
```bash
cd ~
git clone https://github.com/sychua123/equipment_borrowing_inventory_system.git
cd equipment_borrowing_inventory_system/campus-equipment-system
code .
```

**Prerequisites**:
Before running the project, ensure the following software is installed:
```bash
PHP 8.5 or a compatible newer version
Composer
MySQL
Node.js and npm
Git
```

Important: PHP 8.2 is not supported by the current Composer dependencies. Please ensure that your command-line PHP version meets the package requirements before running composer install.

To run the project, type in these code in the terminal.
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan storage:link
```

Can use these code in xampp mysql if cannot run this code **php artisan migrate:fresh --seed**:
```bash
CREATE USER IF NOT EXISTS 'pma'@'localhost' IDENTIFIED VIA mysql_native_password USING '';
GRANT ALL PRIVILEGES ON `phpmyadmin`.* TO 'pma'@'localhost' WITH GRANT OPTION;
FLUSH PRIVILEGES;

CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;
FLUSH PRIVILEGES;
```

After completing the installation and setup, start the Laravel development server by running:
```bash
PHP_CLI_SERVER_WORKERS=4 php artisan serve --no-reload
```

**Important**: Please use the command above instead of the standard **php artisan serve** command. This configuration is required to help ensure that certain application functionalities work correctly.

For the system's account
```bash
Email:
admin@example.com
staff@example.com
student@example.com

Password (All three accounts use same password):
Password123!
```

The stripe payment will not work since Stripe requires API credentials and webhook configuration before the payment functionality can be used. These settings are environment-specific and are not included in the GitHub repository.
