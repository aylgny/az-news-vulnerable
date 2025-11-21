# News Portal Vulnerable Project Setup Guide

This guide provides instructions for setting up the project using either XAMPP locally or Docker.
## Docker Setup

1. **Configure Environment**
   - Open your project's environment configuration file
   - Set the host variable to "db"
   ```env
   DB_HOST=db
   ```

2. **Launch with Docker Compose**
   ```bash
   docker-compose up
   ```
   This command will:
   - Build the necessary containers
   - Install all dependencies
   - Set up the database
   - Start the application

3. **Access the Application**
   - Once containers are running, access the application at: http://localhost/sign_in.php for user login or http://localhost/news/admin_login.php for admin login
   - Be careful that there is no /news on the path.
   - You can use admin@gmail.com as email and admin3211 as password. for admin login.
   - You can use batuhanzencir@sabanciuniv.edu as email and 123123123 as password for user login, or create a new user.

## Local Setup with XAMPP

1. **Configure Environment**
   - Open your project's environment configuration file
   - Set the host variable to "localhost"
   ```env
   DB_HOST=localhost
   ```

2. **Install Dependencies**
   ```bash
   composer install
   ```

3. **Database Setup**
   - Start XAMPP Control Panel
   - Start both Apache and MySQL services
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named login
   - Import the database schema from `db/login.sql`

4. **Project Configuration**
   - Place the project files in your XAMPP's `htdocs` directory
   - Typical path: `C:\xampp\htdocs\news\` (Windows)

5. **Start the Application**
   - Ensure Apache and MySQL services are running in XAMPP
   - Access the application at: http://localhost/news/sign_in.php or http://localhost/news/admin_login.php
   - You can use admin@gmail.com as email and admin3211 as password. for admin login.
   - You can use batuhanzencir@sabanciuniv.edu as email and 123123123 as password for user login, or create a new user.


