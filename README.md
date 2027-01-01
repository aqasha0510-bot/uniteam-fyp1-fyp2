# UniTeam — Collaborative Academic Project Management System

> **Bachelor of Software Engineering (BSE) Final Year Project (FYP 1 & 2)**\
> Universiti Kuala Lumpur – Malaysian Institute of Information Technology (UniKL MIIT)\
> **Group 90:** Muhammad A’isy Rizqi bin Mohd Rodhi (`52213124509`) & Muhamad Aqasha bin Azri (`52213124420`)\
> **Supervisor:** Ts. Dr. Noor Widasuria Abu Bakar

---

## Overview

**UniTeam** is a web-based collaborative academic project management system built to improve accountability, task coordination, and contribution transparency for university group projects. Unlike generic Kanban boards that only show completion status, UniTeam combines task tracking with **deliverable evidence uploads**, an **append-only timestamped activity log**, **role-based access control (RBAC)**, and **objective contribution summaries** for students, group leaders, and supervising lecturers.

---

## Tech Stack

* **Frontend:** React 18+, Vite, JavaScript, HTML5, CSS3 / Tailwind CSS
* **Backend:** Laravel 11+ (PHP 8.2+), Laravel Sanctum (Token-based Auth)
* **Database:** MySQL 8.0+ (3NF Normalized Schema) / SQLite (automated tests)
* **Testing:** PHPUnit 11+, Postman, Chrome DevTools

---

## Core Modules & Status

| Module | Feature Scope | Status |
| :--- | :--- | :--- |
| **Module 1** | Authentication & RBAC (`student`, `lecturer`, `leader` project roles) | Done (Merged in PR #2) |
| **Module 2** | Projects, Members, Deliverables & Revisions (`10 MB` cap / external cloud URL, read-only lecturer guard), Notifications | In Progress (PR #3: `feat/mod2-projects-deliverables`) |
| **Module 3** | Task Management, Deadlines, Acknowledgement & Status Progression | Done (Merged in PR #2) |
| **Module 4** | AI-Assisted Task Distribution (Human-in-the-Loop Leader Confirmation) | Planned |
| **Module 5** | Append-Only Timestamped Activity Logging (`ActivityLogger`) | Done (Merged in PR #2) |
| **Module 6** | Dashboards, Contribution Summaries & Lecturer Reporting | Planned |

---

## Key Rules & Guardrails

* **No Public Lecturer Registration:** Public registration is restricted to students only.
* **No Leader Deliverable Approval/Rejection:** Group Leaders and assigned Lecturers have read/download access to deliverables; subjective approval/rejection workflows are excluded.
* **10 MB File Cap:** Direct file uploads on `deliverable_revisions` enforce `max:10240` (10 MB) or accept validated external cloud URLs (Google Drive, GitHub, OneDrive).
* **Immutable Audit Trail:** `activity_logs` are append-only with server timestamps.

---

## Getting Started (Local Setup)

### 1. Clone & Sync Repository

```bash
git clone https://github.com/aqasha0510-bot/uniteam-fyp1-fyp2.git
cd uniteam-fyp1-fyp2
git checkout main && git pull origin main
```

### 2. Backend Setup (`backend/`)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

#### Database Setup

* **Windows (Laragon):** Start Laragon → click **Start All** → create database `uniteam` in phpMyAdmin/HeidiSQL.
* **macOS (Homebrew):** Run `brew services start mysql` → create database `uniteam`.

Update `backend/.env` with your MySQL credentials, then run:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

### 3. Run Automated Tests

```bash
cd backend
php artisan test
```

> Current baseline: **8 passed** on `main` (PR #2); expanding to **11 passed** with `Module2DeliverablesTest` once PR #3 is merged.

### 4. Frontend Setup (`frontend/`)

```bash
cd frontend
npm install
npm run dev
```

---

## Active API Endpoints

| Area | Method & Endpoint | Description |
| :--- | :--- | :--- |
| **Auth** | `POST /api/auth/login` | Authenticate user and issue Sanctum token |
| **Auth** | `GET /api/me` | Fetch authenticated user profile |
| **Projects** | `GET / POST /api/projects` | List or create projects *(PR #3)* |
| **Members** | `project_members` routes | Add/remove group members *(PR #3)* |
| **Tasks** | `POST /api/tasks` | Create & assign task with future deadline |
| **Tasks** | `PATCH /api/tasks/{task}/acknowledge` | Assignee acknowledges task |
| **Tasks** | `PATCH /api/tasks/{task}/status` | Update task status (`pending`, `in_progress`, `completed`) |
| **Deliverables** | `deliverable_revisions` upload routes | Upload ≤ 10 MB file or external URL *(PR #3)* |
| **Notifications** | `GET /api/notifications` | Fetch notifications & mark as read *(PR #3)* |
| **Logs** | `GET /api/activity-logs` | Read-only timestamped activity history |

---

## Git Workflow

We use a branch-and-PR workflow to protect `main`:

1. Pull latest `main`: `git checkout main && git pull origin main`
2. Create a feature branch: `git checkout -b feat/<module-name>`
3. Commit and push changes, then open a **Pull Request** on GitHub for peer review before merging.

---

## Next Steps

1. Finish pushing the remaining 6 unstaged files on `feat/mod2-projects-deliverables`, verify all 11 tests pass, and merge **PR #3** into `main`.
2. Connect the **React + Vite** `frontend/` to live API endpoints (`auth`, `tasks`, `projects`, `deliverables`, `notifications`, `activity-logs`).
3. Prepare seed data and live walkthrough script for the **FYP 1 Demo**.
