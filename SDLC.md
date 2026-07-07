Yes. In fact, **Claude Code works best when you give it one focused task at a time**, instead of asking it to build an entire website in one prompt.

Since you're an experienced Laravel developer, I would structure the prompts like a real software project following the SDLC.

---

# AI Software Development Workflow (Claude Code)

```
Phase 0
Project Rules

↓

Phase 1
Research

↓

Phase 2
Requirements

↓

Phase 3
Architecture

↓

Phase 4
Database

↓

Phase 5
API

↓

Phase 6
Frontend

↓

Phase 7
CMS

↓

Phase 8
Testing

↓

Phase 9
Deployment

↓

Phase 10
Maintenance
```

---

# Phase 0 — Project Rules (Run First)

Create a file called:

```
AI_RULES.md
```

Prompt:

```text
You are the Lead Software Architect for this project.

Follow these rules throughout the project:

• Never write duplicate code.
• Follow SOLID principles.
• Follow Clean Architecture.
• Follow Laravel 12 best practices.
• Use PHP 8.4.
• Use strict typing.
• Follow PSR-12 coding standards.
• Use Repository + Service pattern only where it adds value.
• Prefer Form Requests for validation.
• Use Policies for authorization.
• Keep controllers thin.
• Write feature tests for every endpoint.
• Use RESTful APIs.
• Use DTOs when appropriate.
• Use Laravel Resources for API responses.
• Optimize database queries.
• Add indexes where needed.
• Consider scalability for millions of users.
• Explain every architectural decision before generating code.
• Never modify unrelated files.
• Ask for confirmation before destructive changes.
```

---

# Phase 1 — Research

```text
Act as a Senior Business Analyst.

Research modern online news websites.

Generate a report including:

- Common features
- User flows
- Business model
- SEO strategy
- Mobile UX
- Performance techniques
- Content workflow
- Advertisement strategy

Do not generate code.
Produce only a research report.
```

---

# Phase 2 — Product Requirements

```text
Act as a Product Manager.

Create a complete Product Requirements Document (PRD).

Website:
Khmer Online News Portal

Target audience:
Cambodian readers

Goals:

- High performance
- SEO optimized
- Responsive
- CMS
- Video
- Photo gallery
- Advertising
- Search
- User accounts

Include:

Vision

Objectives

Personas

Functional requirements

Non-functional requirements

User stories

Acceptance criteria

Future roadmap
```

---

# Phase 3 — Architecture

```text
Act as a Solution Architect.

Design the system.

Frontend:
Next.js 16

Backend:
Laravel 12 API

Admin:
Filament

Database:
MySQL

Search:
Meilisearch

Cache:
Redis

Queue:
Redis

Storage:
S3

Generate:

Architecture diagram

Folder structure

API flow

Authentication

Caching

Deployment

Scaling strategy

Monitoring

Do not write code yet.
```

---

# Phase 4 — Database Design

```text
Act as a Database Architect.

Design the database.

Generate:

ER Diagram

Tables

Columns

Indexes

Relationships

Constraints

Soft deletes

Audit tables

Migration order

Optimization strategy

Explain why each table exists.
```

---

# Phase 5 — Backend Development Plan

```text
Act as a Laravel Architect.

Break the backend into milestones.

Authentication

Roles

Permissions

Articles

Categories

Tags

Media

Comments

Search

Advertisement

Analytics

Notification

API Documentation

For every milestone include:

Purpose

Tasks

Estimated complexity

Testing

Definition of Done
```

---

# Phase 6 — API Design

```text
Design every REST API.

Include:

HTTP Method

Endpoint

Request

Validation

Response

Status codes

Authentication

Authorization

Pagination

Filtering

Sorting

Example JSON
```

---

# Phase 7 — Frontend

```text
Act as Senior React Engineer.

Create frontend architecture.

Use:

Next.js App Router

TypeScript

Tailwind

React Query

Zustand

SSR

ISR

SEO

Accessibility

Generate folder structure.

No code yet.
```

---

# Phase 8 — Admin CMS

```text
Design an enterprise CMS.

Modules:

Dashboard

Articles

Categories

Tags

Media Library

Users

Permissions

Advertisements

SEO

Settings

Analytics

Activity Log

Backups

Notifications

Describe every screen.
```

---

# Phase 9 — UI/UX

```text
Act as a UI/UX Designer.

Design:

Homepage

Article page

Category page

Author page

Search

Video

Gallery

404

Profile

Login

Admin Dashboard

For every page describe:

Sections

Components

Interactions

Component states (default, hover, focus-visible, active, disabled, loading, error)

Responsive behavior

Also produce a design-tokens artifact: color, type scale, spacing, radius, motion — semantic tokens, no raw hex — plus a component-state matrix.
```

---

# Phase 10 — SEO

```text
Act as Technical SEO Expert.

Generate SEO strategy.

Include:

Meta tags

Open Graph

Twitter Card

News Schema

JSON-LD

Breadcrumb

Canonical

RSS

Sitemap

Image SEO

Internal linking

Core Web Vitals
```

---

# Phase 11 — Development Sprint

Instead of asking Claude:

> Build the website.

Ask:

```text
Today we are implementing Sprint 1.

Only implement authentication.

Tasks:

- Laravel Sanctum
- Login
- Register
- Forgot Password
- Email Verification
- API Resources
- Feature Tests

Do not implement anything else.

Wait for approval after finishing.
```

---

Next sprint:

```text
Sprint 2

Implement Categories.

Nothing else.
```

---

Next sprint:

```text
Sprint 3

Implement Articles.

Nothing else.
```

---

Continue until every module is finished.

---

# Phase 12 — Code Review

```text
Review the entire codebase.

Look for:

Duplicate code

SOLID violations

Performance issues

Security problems

Missing validation

N+1 queries

Missing indexes

Large controllers

Code smells

Design consistency: raw hex or one-off spacing instead of tokens

Component states missing (no hover/focus-visible/active/disabled/loading/error)

Focus-visible removed or missing; contrast ratios below WCAG 2.2 AA

Provide fixes only.
```

---

# Phase 13 — Testing

```text
Generate:

Unit tests

Feature tests

API tests

Browser tests

Load tests

Security tests

Accessibility tests

SEO tests
```

---

# Phase 14 — Deployment

```text
Prepare production deployment.

Generate:

Docker

Nginx

Redis

Supervisor

GitHub Actions

CI/CD

Backups

Monitoring

Logging

Health checks
```

---

# The Most Important Rule for Claude Code

Don't ask Claude Code to generate **50 files at once**. Instead, work in **small, reviewable increments**:

1. Plan the feature.
2. Design the database changes.
3. Generate the migration.
4. Review it.
5. Generate the model.
6. Review it.
7. Generate the controller and requests.
8. Review them.
9. Generate the tests.
10. Run the tests before moving to the next feature.

This approach keeps the codebase maintainable and makes it much easier to catch issues early.

Given your background with **Laravel, Next.js, Filament, Docker, and AI-assisted development**, you could even turn these prompts into reusable Markdown files (for example, `01_Project_Rules.md` through `20_Deployment.md`) and use them as a consistent playbook for every new project.
