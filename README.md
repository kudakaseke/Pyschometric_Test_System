# Psychometric Test System

A lightweight PHP + MySQL web app for managing psychometric tests, candidate submissions, and admin-side result review.

## Overview

This project provides:

- Candidate authentication and dashboard
- Timed psychometric tests (server-enforced)
- Automatic scoring for objective tests
- Support for qualitative test answers
- Admin candidate management
- Admin results search and drill-down
- Average percentage visibility per candidate (based on latest scored attempts)

## Tech Stack

- PHP 8+
- MySQL / MariaDB (XAMPP)
- PDO (`pdo_mysql`)
- Plain HTML/CSS views

## Quick Start (Windows + XAMPP)

1. Install XAMPP at `C:\xampp` (default path).
2. Create database `psychometric_mvp` in phpMyAdmin.
3. From this project folder, run:
   `.\run-local.bat`
4. Open:
   `http://localhost:3550/login`

What `run-local.bat` does:

- Syncs this repo to `C:\xampp\htdocs\psychometric-test-sys`
- Starts XAMPP MySQL
- Starts PHP built-in server on port `3550`
- Opens the app and phpMyAdmin

## Demo Accounts

- Admin: `admin@psychometric.local` / `System123`
- Candidate: `candidate@psychometric.local` / `Demo123`

For newly created users, password format is:

- `FirstName123`

Example:

- `Kudakwashe Kaseke` -> `Kudakwashe123`

## Project Structure

- `index.php` - Router, controllers, DB setup/seed, scoring logic
- `views/` - UI templates
- `public/styles.css` - Styling
- `docs/schema.sql` - Database schema reference
- `run-local.bat` - Local runner script

## Notes

- Tables and seed data are auto-created on first run.
- Each test can be attempted once; in-progress attempts can be resumed.
