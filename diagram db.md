# Full Database Schema Diagram: CEMS

This document outlines the complete database structure for the **Comprehensive Educational Management System (CEMS)** and its integrated modules.

## Entity Relationship Diagram

```mermaid
erDiagram
    %% ==========================================
    %% CORE & EDUCATIONAL FOUNDATION
    %% ==========================================
    USER ||--o| STUDENT : "as student"
    USER ||--o| TEACHER : "as teacher"
    USER ||--o{ NOTIFICATION : "creates"
    USER ||--o{ USER_NOTIFICATION : "receives"
    
    FACULTY ||--o{ DEPARTMENT : "houses"
    DEPARTMENT ||--o{ MAJOR : "offers"
    MAJOR ||--o{ MAJOR_DEGREE_LEVEL : "links"
    DEGREE_LEVEL ||--o{ MAJOR_DEGREE_LEVEL : "links"
    
    MAJOR_DEGREE_LEVEL ||--o{ CURRICULUM : "defines"
    CURRICULUM ||--o{ SUBJECT : "includes"
    STUDENT ||--o{ STUDENT_ENROLLMENT : "enrolled_in"
    STUDENT_ENROLLMENT }|--|| MAJOR_DEGREE_LEVEL : "at_level"

    %% ==========================================
    %% EVALUATION SYSTEM
    %% ==========================================
    EVALUATION_FORM ||--o{ EVALUATION : "template_for"
    EVALUATION_FORM ||--o{ EVALUATION_CRITERIA : "has"
    EVALUATION ||--o{ EVALUATION_SCORE : "receives"
    EVALUATION_CRITERIA ||--o{ EVALUATION_SCORE : "judged_by"
    STUDENT ||--o{ EVALUATION : "submits"
    TEACHER ||--o{ EVALUATION : "is_rated"

    %% ==========================================
    %% DMS (Dormitory Management System)
    %% ==========================================
    DORMITORY ||--o{ DMS_ROOM : "has"
    DMS_ROOM ||--o{ DMS_BED : "has"
    STUDENT ||--o{ DMS_ASSIGNMENT : "assigned_to"
    DMS_BED ||--o{ DMS_ASSIGNMENT : "occupied_by"
    DMS_ASSIGNMENT ||--o{ DMS_BILLING : "generates"

    %% ==========================================
    %% LMS (Library Management System)
    %% ==========================================
    LMS_CATEGORY ||--o{ LMS_BOOK : "categorizes"
    LMS_BOOK ||--o{ LMS_BOOK_COPY : "has_multiple"
    STUDENT ||--o{ LMS_BORROW : "borrows"
    TEACHER ||--o{ LMS_BORROW : "borrows"
    LMS_BOOK_COPY ||--o{ LMS_BORROW : "is_lent"
    LMS_BORROW ||--o| LMS_FINE : "may_accrue"

    %% ==========================================
    %% CAFES POS
    %% ==========================================
    CAFE_CATEGORY ||--o{ CAFE_PRODUCT : "categorizes"
    CAFE_PRODUCT ||--o{ CAFE_ORDER_ITEM : "in"
    CAFE_ORDER ||--o{ CAFE_ORDER_ITEM : "contains"
    CAFE_TABLE ||--o{ CAFE_ORDER : "assigned_to"
    CAFE_ORDER ||--o| CAFE_PAYMENT : "settled_by"

    %% ==========================================
    %% CLINIC MANAGEMENT
    %% ==========================================
    CLINIC_PATIENT ||--o{ CLINIC_APPOINTMENT : "schedules"
    CLINIC_DOCTOR ||--o{ CLINIC_APPOINTMENT : "attends"
    CLINIC_APPOINTMENT ||--o| CLINIC_CONSULTATION : "results_in"
    CLINIC_CONSULTATION ||--o{ CLINIC_PRESCRIPTION : "orders"
    CLINIC_CONSULTATION ||--o| CLINIC_BILLING : "costs"

    %% ==========================================
    %% GUESTHOUSE MANAGEMENT
    %% ==========================================
    GUESTHOUSE_GUEST ||--o{ GUESTHOUSE_BOOKING : "makes"
    GUESTHOUSE_ROOM ||--o{ GUESTHOUSE_BOOKING : "reserved"
    GUESTHOUSE_BOOKING ||--o| GUESTHOUSE_INVOICE : "generates"
    GUESTHOUSE_INVOICE ||--o{ GUESTHOUSE_PAYMENT : "paid_via"

    %% ==========================================
    %% DIGITAL MARKETPLACE
    %% ==========================================
    DIGITAL_STORE ||--o{ DIGITAL_PRODUCT : "sells"
    DIGITAL_CATEGORY ||--o{ DIGITAL_PRODUCT : "tags"
    DIGITAL_PRODUCT ||--o{ DIGITAL_ORDER_ITEM : "in"
    DIGITAL_ORDER ||--o{ DIGITAL_ORDER_ITEM : "contains"
    USER ||--o{ DIGITAL_ORDER : "places"
    DIGITAL_ORDER ||--o| DIGITAL_PAYMENT : "paid_by"

    %% ==========================================
    %% CMS (Content Management)
    %% ==========================================
    CMS_CATEGORY ||--o{ CMS_POST : "organizes"
    CMS_POST ||--o{ CMS_COMMENT : "has"
    CMS_POST ||--o{ CMS_POST_IMAGE : "contains"
    USER ||--o{ CMS_POST : "authors"
```

## Module Definitions

### 1. Educational Core
- **Users**: Central authentication (Student/Teacher/Admin).
- **Structure**: Faculties -> Departments -> Majors -> Degree Levels.
- **Curriculum**: Subject management and course mapping.

### 2. DMS (Dormitories)
Tracks student housing from building level down to specific bed assignments, including automated billing for stay duration.

### 3. LMS (Library)
Manages book inventory, physical copies, and the borrowing lifecycle (check-out, check-in, late return fines).

### 4. Cafe POS
Point of Sale system for on-campus cafes. Includes table management, order tracking, and stock/inventory integration.

### 5. Clinic
Comprehensive healthcare management for students and staff. Covers patient records, doctor schedules, consultations, and prescriptions.

### 6. Guesthouse
Manages short-term accommodations for visiting faculty or guests, featuring a full booking-to-invoice workflow.

### 7. Digital Marketplace
An internal platform for selling digital assets, courses, or series. Supports stores, subscriptions, and secure asset access.

### 8. CMS
Integrated blogging and news platform for campus announcements and content management.
