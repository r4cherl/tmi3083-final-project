# Fusion. by Wazzaabi (FusionConnect)

A web-based restaurant system for **Fusion. by Wazzaabi**, Bintulu, Sarawak: digital menu, takeaway and dine-in ordering, table reservations, loyalty points, kitchen/inventory tracking and an admin dashboard with sales reports.

**Course:** TMI3083 Web Application Development

## User types

| Type | Can do |
|---|---|
| Public user | Browse the menu by category, search, add items to the tray, then is sent to register at checkout |
| Registered member | Log in/out, edit profile, order (dine-in, takeaway, pre-order), dummy payment, on-screen receipt, order history, loyalty points, reservations |
| Administrator | Log in/out, view members, manage menu items and prices (create, read, update, delete), view sales by day/week/month, generate reports |

## Setup (local)

1. Install **XAMPP**. Start **Apache** and **MySQL**.
2. Clone the repository into `C:\xampp\htdocs\fusion`:
   ```
   git clone https://github.com/r4cherl/tmi3083-final-project.git fusion
   ```
3. Copy `config/config.sample.php` to `config/config.php` and enter your MySQL details (XAMPP default: user `root`, empty password).
4. In phpMyAdmin (`http://localhost/phpmyadmin`) create an **empty** database named `fusion_db`.
5. Import the SQL files **in this order** (select `fusion_db` first):
   1. `database/schema.sql`
   2. `database/admin_v10.sql`
   3. `database/fusion_menu_seed.sql`
   4. `database/dummy_data.sql` (optional demo orders and members)
6. Create the administrator account. Generate a hash with PHP, then insert it:
   ```php
   <?php echo password_hash('YourAdminPass', PASSWORD_DEFAULT);
   ```
   ```sql
   INSERT INTO users (full_name, email, password_hash, role)
   VALUES ('Owner Admin', 'admin@fusion.local', '<PASTE_HASH_HERE>', 'admin');
   ```
7. Open the site:
   - Customer site: `http://localhost/fusion/wazzaabifusion/index.html`
   - Admin: `http://localhost/fusion/admin/login.php`

> `schema.sql` does not drop existing tables. Re-importing it needs an empty database, and it removes data. Use `ALTER TABLE` for changes once real data exists.

