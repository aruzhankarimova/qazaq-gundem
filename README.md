
# Qazaq Gündem

**A responsive full-stack news and events portal about Kazakhstan for Turkish-speaking audiences.**

[English](README.md) | [Türkçe](README.tr.md)

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?logo=javascript&logoColor=black)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)
![Python](https://img.shields.io/badge/Python-Testing-3776AB?logo=python&logoColor=white)
![Version](https://img.shields.io/badge/Version-1.0-008080)

![Qazaq Gündem Homepage](docs/screenshots/homepage.png)

## Overview

Qazaq Gündem is a full-stack news and events portal designed to make information about Kazakhstan accessible to Turkish-speaking readers.

The project combines a responsive editorial interface with a PHP backend, a relational MySQL database, and an administrative content management system.

Originally developed as a university project, it is being extended into a portfolio project focused on backend engineering, automation, and future Applied AI integration.

## Key Features

### Public Portal

- Featured and latest news sections
- Seven news categories
- Individual article pages with related news
- Original source attribution
- Upcoming events and event archives
- Kazakhstan local time (UTC+5)
- Responsive desktop, tablet, and mobile layouts

### Administration

- Secure administrator authentication
- News creation, editing, and deletion
- Featured news management
- Image upload and validation
- Dynamic navigation menu management
- Event creation, editing, and deletion
- Confirmation before destructive operations

## Screenshots

### News Feed

![News Feed](docs/screenshots/news-feed.png)

### Category Page

![Category Page](docs/screenshots/category.png)

### Article Page

![Article Page](docs/screenshots/article.png)

### Events

![Events](docs/screenshots/events.png)

### Administration Panel

![Admin Panel](docs/screenshots/admin-news.png)

Additional administration screenshots:

- [Administrator Login](docs/screenshots/admin-login.png)
- [News Editor](docs/screenshots/admin-edit-news.png)
- [Menu Management](docs/screenshots/admin-menu.png)
- [Event Management](docs/screenshots/admin-events.png)
- [Event Editor](docs/screenshots/admin-edit-event.png)

## Responsive Design

<p align="center">
  <img src="docs/screenshots/mobile-home.png" width="31%" alt="Mobile homepage">
  <img src="docs/screenshots/mobile-menu.png" width="31%" alt="Mobile navigation">
  <img src="docs/screenshots/mobile-article.png" width="31%" alt="Mobile article">
</p>

The interface adapts to different screen sizes without requiring a separate mobile application.

## Technology Stack

| Layer | Technology |
| --- | --- |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP 8.2 |
| Database | MySQL 8 |
| Database Access | PDO |
| Authentication | PHP Sessions, Password Hashing |
| Automated Testing | PHP, Python |
| Local Environment | MAMP, XAMPP |
| Version Control | Git, GitHub |

## System Architecture

```mermaid
flowchart TD
    U[Visitor] --> F[Public Interface]
    A[Administrator] --> P[Admin Panel]
    F --> B[PHP Backend]
    P --> S[Authentication and Validation]
    S --> B
    B --> D[(MySQL Database)]
    B --> M[Media Management]
    M --> I[Image Storage]
```

The application separates public pages, administration, reusable backend modules, database scripts, templates, and automated tests.

## Database

The relational database contains five main tables:

| Table | Purpose |
| --- | --- |
| categories | News categories |
| news | News articles and metadata |
| menus | Dynamic navigation items |
| events | Upcoming and archived events |
| users | Administrator accounts |

The initial dataset contains seven categories, fourteen sourced news articles, nine navigation items, and four events.

## Security

The application implements:

- PDO prepared statements
- Password hashing and verification
- CSRF token validation
- HTML output escaping
- URL and input validation
- Session regeneration after login
- Login rate limiting
- Image MIME type and size validation
- Image decoding and re-encoding
- Restricted database permissions
- Confirmation for destructive operations
- Exclusion of local credentials and runtime data from Git

These mechanisms are covered by automated checks, but the application has not undergone an independent production security audit.

## Testing

The project includes an isolated automated testing environment.

| Test Suite | Reported Result |
| --- | --- |
| Editorial and public HTTP checks | 61 passed |
| Backend module tests | 42 passed |
| Authentication tests | 19 passed |
| HTTP authentication flow | Passed |
| Administration and CRUD checks | 27 passed |

All executed test suites passed in the local development environment.

The test runner creates a temporary MySQL instance, a separate application copy, temporary credentials, and a local PHP server.

```bash
python3 tests/run_isolated.py
```

The current runner uses macOS-specific MAMP and XAMPP paths. These paths may need to be adapted for other environments.

## Local Installation

### Requirements

- PHP 8.2 or compatible version
- MySQL 8
- PHP extensions: pdo_mysql, mbstring, fileinfo, gd
- Python 3 for automated testing
- Git

### 1. Clone the Repository

```bash
git clone https://github.com/aruzhankarimova/qazaq-gundem.git
cd qazaq-gundem
```

Repository access is required while the project is private.

### 2. Configure the Database

Start MySQL and import:

```text
database/qazaq_gundem.sql
```

Import this file into a fresh installation.

Create a dedicated application database user with the following permissions:

- SELECT
- INSERT
- UPDATE
- DELETE

### 3. Configure the Application

```bash
cp config/config.example.php config/config.php
```

Update the local configuration file with your database connection details.

The actual configuration file must not be committed to Git.

Ensure that the storage and upload directories are writable by the application.

### 4. Start the PHP Server

```bash
php -S 127.0.0.1:8000 -t public
```

If using XAMPP on macOS:

```bash
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8000 -t public
```

Open:

http://127.0.0.1:8000/

### 5. Create an Administrator

```bash
php bin/create_admin.php
```

Use the appropriate PHP executable for your environment.

The installation SQL does not contain a predefined administrator account.

Admin panel:

http://127.0.0.1:8000/admin/login.php

## Project Structure

```text
qazaq-gundem/
├── bin/          # Administration and backup utilities
├── config/       # Configuration template
├── database/     # SQL schema and initial content
├── docs/         # Documentation and screenshots
├── includes/     # Reusable backend modules
├── public/       # Public pages, admin panel and assets
├── storage/      # Runtime directories
├── templates/    # Shared interface components
├── tests/        # Automated tests
├── .gitignore
├── README.md
└── README.tr.md
```

## Development Roadmap

### Version 1.0 — Full-Stack Foundation

- [x] Responsive news portal
- [x] MySQL database integration
- [x] Content management system
- [x] Secure administrator authentication
- [x] News and event management
- [x] Automated local testing

### Version 2.0 — AI News Automation

- [ ] Automated news collection through RSS and APIs
- [ ] Duplicate detection and idempotent processing
- [ ] LLM-powered Turkish translation
- [ ] Automated news summarization
- [ ] News categorization
- [ ] Human review workflow
- [ ] Automated database updates

### Version 3.0 — Applied AI

- [ ] AI editorial assistant
- [ ] Retrieval-Augmented Generation (RAG)
- [ ] Source-grounded news chatbot
- [ ] AI response evaluation
- [ ] Text-to-speech article narration
- [ ] AI monitoring and reliability improvements

AI features listed above are planned and are not implemented in the current release.

## Deployment Status

The full-stack application currently runs locally using PHP and MySQL.

A static interactive portfolio preview and a video demonstration are planned. The static preview will not execute PHP, connect to MySQL, or provide live server-side functionality.

## Development Approach

The project was developed using AI-assisted coding, manual configuration, Git-based version control, and automated verification.

AI-assisted changes were evaluated through backend tests, HTTP requests, authentication checks, and administrative workflows.

Future development will focus on hands-on automation, LLM integration, and reliable AI-enabled application architecture.

## Content and Image Credits

News articles include references to their original sources. Editorial and archival images are accompanied by source and license information.

See [Image and Event Sources](docs/GORSELLER.md) for documented attribution.

Third-party content remains subject to its respective copyright and license conditions.

## Author

**Aruzhan Karimova**

[GitHub Profile](https://github.com/aruzhankarimova)
