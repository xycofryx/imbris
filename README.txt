# Integrated Manila Bay Rehabilitation Information System (IMBRIS)

## Overview
The **Integrated Manila Bay Rehabilitation Information System (IMBRIS)** is a centralized platform designed to monitor, consolidate, and analyze data related to the ongoing operational and rehabilitation efforts for Manila Bay[cite: 1]. 

By integrating multi-agency data, spatial tracking, and environmental metrics, the system serves as a decision-support tool to track compliance, water quality improvements, and infrastructure interventions across the Manila Bay watershed area[cite: 1].

---

## Key Features

* **Multi-Agency Data Integration:** Consolidates reports and compliance metrics from various government clusters and local government units (LGUs)[cite: 1].
* **Environmental Metrics Tracking:** Monitors water quality indicators, coliform levels, solid waste collection data, and liquid waste management metrics over time[cite: 1].
* **Asset & Intervention Mapping:** Tracks physical assets, geo-tagged rehabilitation activities, and cleanup sites[cite: 1].
* **Analytics Dashboard:** Generates high-level statistical summaries and trends to aid policy formulation and executive reporting[cite: 1].
* **Document & Report Automation:** Streamlines the submission, validation, and archival of statutory operational reports[cite: 1].

---

## Tech Stack

The system is built using a modern, scalable architecture tailored for robust data modeling and content management[cite: 1]:

* **Backend Framework:** Django (Python) / Custom MVC Architecture[cite: 1]
* **Content Management System:** Joomla 5[cite: 1]
* **Data App Builder / Forms Engine:** Fabrik 4[cite: 1]
* **Frontend UI:** Vanilla JavaScript / jQuery / CSS3 Custom Overrides[cite: 1]
* **Database:** PostgreSQL / MySQL with spatial extensions[cite: 1]

---

## Installation & Setup

### Prerequisites
* Python 3.10+ (for Django-based services)[cite: 1]
* PHP 8.1+ & Apache/Nginx (for the Joomla 5 / Fabrik 4 core portal)[cite: 1]
* Database management system (PostgreSQL or MySQL)[cite: 1]
* Git[cite: 1]

### Repository Setup
1. Clone the repository:
   ```bash
   git clone [https://github.com/your-organization/imbris.git](https://github.com/your-organization/imbris.git)
   cd imbris
   ```[cite: 1]

2. **For the Core Portal Component (Joomla/Fabrik):**
   * Move the project files to your web server root directory[cite: 1].
   * Import the database schema provided in `/database/imbris_core_schema.sql`[cite: 1].
   * Configure your `configuration.php` with appropriate environment variables and database credentials[cite: 1].

3. **For the Data Processing Backend (Django API):**
   ```bash
   cd backend
   python -m venv venv
   source venv/bin/activate  # On Windows use `venv\Scripts\activate`
   pip install -r requirements.txt
   python manage.py migrate
   python manage.py runserver
   ```[cite: 1]

---

## Database Architecture & Migrations

If modifying tables or database structures within the application modules, ensure you follow standard schema protocols[cite: 1]:

* **Joomla/Fabrik:** Schema adjustments should be built out via Fabrik lists directly to ensure automatic mapping of elements to underlying database tables[cite: 1].
* **Django Components:** Always generate and inspect migrations before running them against production data[cite: 1]:
  ```bash
  python manage.py makemigrations
  python manage.py migrate
  ```[cite: 1]

---

## Project Structure

```text
├── backend/               # Django-based API & data processing service
│   ├── core/              # System settings & configuration
│   └── modules/           # Analytics, data migration, and reporting logic
├── web-portal/            # Joomla 5 & Fabrik 4 application directories
│   ├── components/        # Custom web components
│   ├── media/             # System media, icons, and spatial layers
│   └── templates/         # UI templates with custom CSS overrides
├── database/              # SQL initialization scripts and lookup tables
├── docs/                  # System user manual and API documentation
└── README.md
```[cite: 1]

---

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details[cite: 1].