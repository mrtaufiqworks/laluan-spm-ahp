# LaluanSPM

Study pathway recommender for SPM school leavers, using the Analytic Hierarchy Process (AHP).

> **Demo version.** All people, organisations' records and accounts in this repository are fictional. Production keys, uploads and logs are not included. The interface is mainly in Bahasa Melayu.

## Overview

My final year project in Computer Science. The system first filters study options by SPM results, then ranks four pathways (Asasi, Diploma, Matrikulasi and STPM) by what matters most to the student.

## Screenshots

**Ranked pathways, with the contribution of each factor**

![Ranked study pathways with scores](docs/screenshots/results.jpg)

| Eligibility check | Pairwise comparison |
|---|---|
| ![Eligible courses by pathway](docs/screenshots/eligibility.jpg) | ![Comparing two factors on a 1 to 9 scale](docs/screenshots/pairwise-comparison.jpg) |

## Features

- Eligibility check against entry requirements, based on SPM grades
- Pairwise comparison of five factors, with weights from the principal eigenvector
- Consistency Ratio check (CR of 0.10 or below) that guides students to correct conflicting answers
- Ranked pathways together with the courses the student qualifies for
- Admin module for pathways, institutions, courses, requirements and statistics

## Tech stack

| Layer | Technology |
|---|---|
| Web | PHP 8, HTML, CSS, JavaScript |
| Calculation service | Python 3, Flask, NumPy |
| Database | MySQL / MariaDB, 12 tables |

## Project structure

```
database/         schema, reference data and demo students
python_service/   AHP and eligibility API, with unit tests
web/              student pages and admin module
```

## Run locally (Windows + XAMPP)

The setup scripts use fixed local paths, so clone into this exact folder:

```bash
git clone <repository-url> C:\xampp\htdocs\zz_myfuturepath
```

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Run `zz_setup.bat`. It creates the `zz_myfuturepath` database with reference data and fictional students.
3. In `python_service`, run `python -m venv venv`, then `venv\Scripts\pip install -r requirements.txt`. You need Python 3.10 or later.
4. Run `zz_start_python.bat` and leave the window open.
5. Open <http://localhost/zz_myfuturepath/web/>.

## Demo accounts

These work only on your local copy.

| Role | Login | Password |
|---|---|---|
| Admin | `admin@sistem.local` | `Admin@123` |
| Student with results | `pelajar@demo.local` | `Demo-Pelajar-2027` |
| New student | `pelajar2@demo.local` | `Demo-Pelajar-2027` |

## Data sources

Course and entry requirement data comes from public sources: e-Panduan UPU, the Matriculation Division and the Ministry of Education Malaysia. It may be out of date, so check the official sources before applying anywhere.

## Author

Muhammad Taufiq bin Rosdan
