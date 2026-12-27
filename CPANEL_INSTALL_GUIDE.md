# TSFlix cPanel Installation Guide

Follow these steps to deploy TSFlix to your cPanel hosting environment.

---

## **Step 1: Database Setup**

1.  **Create Database**:
    *   Log in to **cPanel**.
    *   Go to **MySQL Databases**.
    *   Create a new database (e.g., `yourdomain_tsflix`).
    *   Create a new user (e.g., `yourdomain_tsuser`).
    *   Add the user to the database with **ALL PRIVILEGES**.
    *   **Save these credentials**: Database Name, User, and Password.

2.  **Import SQL**:
    *   In cPanel, open **phpMyAdmin**.
    *   Select your new database from the left sidebar.
    *   Click the **Import** tab.
    *   Choose the file: `tsflix_fresh_install.sql` (found in the project root).
    *   Click **Go** to import the unified structure (including Publisher & Referral systems).

---

## **Step 2: File Preparation & Upload**

1.  **Zip the Project**:
    *   Locate the `tsflix` folder on your local computer.
    *   Select all files and folders **INSIDE** the `tsflix` directory.
    *   Right-click and Choose **Send to > Compressed (zipped) folder**.
    *   Name it `tsflix_deploy.zip`.

2.  **Upload to cPanel**:
    *   Go to cPanel **File Manager**.
    *   Navigate to `public_html` (or your desired subdomain folder).
    *   Click **Upload** and select `tsflix_deploy.zip`.
    *   Once uploaded, right-click the zip file and select **Extract**.
    *   Delete the `.zip` file after extraction to save space.

---

## **Step 3: Configuration**

1.  **Setup config.php**:
    *   In File Manager, find `config.test.php` in the root directory.
    *   Rename it to `config.php`.
    *   Right-click and select **Edit**.
    *   Update the database constants with your cPanel credentials:

    ```php
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'yourdomain_tsflix'); // Replace with your DB Name
    define('DB_USER', 'yourdomain_tsuser'); // Replace with your DB User
    define('DB_PASS', 'your_actual_password'); // Replace with your DB Password
    ```

2.  **Verify Permissions**:
    *   Ensure folders are set to `755` and files to `644`.
    *   If you have an `uploads` folder, set it to `777` or `755` depending on your server security.

---

## **Step 4: Post-Installation Check**

1.  **Visit your site**: Open `https://yourdomain.com/index.php`.
2.  **Login as Admin**:
    *   **Username**: `admin`
    *   **Password**: `password` (Please change this in the User Management section immediately).
3.  **Test User Dashboard**:
    *   **Username**: `user1`
    *   **Password**: `password`
    *   Ensure the "Pick Your Mood" section displays emojis correctly.

---

## **Troubleshooting**

*   **Database Error**: Double-check `config.php` for typos in the database name or user.
*   **Redirect Loop**: Ensure your `APP_URL` in `config.php` (if defined) matches your actual domain and protocol (http vs https).
*   **Missing Emojis**: If you see `????` instead of emojis, ensure your database collation is set to `utf8mb4_unicode_ci` (the provided SQL file handles this automatically).

---

**Congratulations! Your TSFlix platform is now live.**
