# Multi-Organization Booking System - API Documentation

## Overview
This is a Laravel-based multi-organization booking system with role-based access control using Laravel Sanctum for authentication.

## Architecture

### Roles
- **super_admin**: Can access all organizations and manage them
- **org_admin**: Can only access their own organization and manage services, staff, and bookings
- **staff**: Can only access assigned bookings within their organization

### Organization-Level Data Isolation
All organization-specific queries are filtered by `auth()->user()->organization_id`. Super admins can bypass this filtering.

## Database Schema

### Core Tables
- **organizations**: id, name, is_active, timestamps
- **roles**: id, name (unique), timestamps
- **users**: id, name, email, password, organization_id (nullable), role_id, timestamps
- **services**: id, organization_id, name, is_active, timestamps
- **bookings**: id, organization_id, service_id, staff_id, status, booking_date, timestamps

### Model Relationships
```
Organization:
  - hasMany Users
  - hasMany Services
  - hasMany Bookings

User:
  - belongsTo Organization
  - belongsTo Role
  - hasMany assignedBookings (staff_id)

Service:
  - belongsTo Organization
  - hasMany Bookings

Booking:
  - belongsTo Organization
  - belongsTo Service
  - belongsTo User (staff_id)

Role:
  - hasMany Users
```

## Authentication

### Login
**POST** `/api/login`

Request:
```json
{
  "email": "admin@system.com",
  "password": "password"
}
```

Response:
```json
{
  "message": "Logged in successfully",
  "token": "your-api-token",
  "user": {
    "id": 1,
    "name": "System Admin",
    "email": "admin@system.com",
    "organization_id": null,
    "role_id": 1,
    "role": {
      "id": 1,
      "name": "super_admin"
    },
    "organization": null
  }
}
```

### Logout
**POST** `/api/logout` (Protected - auth:sanctum)

Response:
```json
{
  "message": "Logged out successfully"
}
```

## Test Credentials

### Super Admin
- Email: `admin@system.com`
- Password: `password`
- Role: `super_admin`
- Organization: None

### Organization Admin
- Email: `org.admin@techcorp.com`
- Password: `password`
- Role: `org_admin`
- Organization: `TechCorp Services`

### Staff
- Email: `staff@techcorp.com`
- Password: `password`
- Role: `staff`
- Organization: `TechCorp Services`

## API Endpoints

### Dashboard
**GET** `/api/dashboard` (Protected - auth:sanctum)

Returns dashboard statistics respecting organization isolation.

Response:
```json
{
  "data": {
    "total_bookings": 5,
    "pending_count": 2,
    "completed_count": 2,
    "status_chart": {
      "Pending": 2,
      "Approved": 1,
      "Completed": 2,
      "Cancelled": 0
    }
  }
}
```

### Organizations (Super Admin Only)

#### List All Organizations
**GET** `/api/organizations` (Protected - auth:sanctum, role:super_admin)

#### Create Organization
**POST** `/api/organizations` (Protected - auth:sanctum, role:super_admin)

Request:
```json
{
  "name": "New Company"
}
```

#### Update Organization
**PUT** `/api/organizations/{id}` (Protected - auth:sanctum, role:super_admin)

#### Delete Organization
**DELETE** `/api/organizations/{id}` (Protected - auth:sanctum, role:super_admin)

### Users

#### Create Organization Admin (Super Admin Only)
**POST** `/api/users/org-admin` (Protected - auth:sanctum, role:super_admin)

Request:
```json
{
  "name": "New Admin",
  "email": "admin@company.com",
  "password": "securepassword",
  "password_confirmation": "securepassword",
  "organization_id": 1
}
```

#### Create Staff (Org Admin Only)
**POST** `/api/staff` (Protected - auth:sanctum, role:org_admin)

Request:
```json
{
  "name": "New Staff",
  "email": "staff@company.com",
  "password": "securepassword",
  "password_confirmation": "securepassword"
}
```
Note: Staff automatically assigned to the org admin's organization

#### List Users in Organization
**GET** `/api/users` (Protected - auth:sanctum, role:org_admin,staff)

#### Get User Details
**GET** `/api/users/{id}` (Protected - auth:sanctum, role:org_admin,staff)

### Services (Org Admin Only)

#### List Services
**GET** `/api/services` (Protected - auth:sanctum, role:org_admin)

#### Create Service
**POST** `/api/services` (Protected - auth:sanctum, role:org_admin)

Request:
```json
{
  "name": "Consulting Services",
  "is_active": true
}
```

#### Update Service
**PUT** `/api/services/{id}` (Protected - auth:sanctum, role:org_admin)

#### Delete Service
**DELETE** `/api/services/{id}` (Protected - auth:sanctum, role:org_admin)

### Bookings

#### List Bookings
**GET** `/api/bookings` (Protected - auth:sanctum, role:org_admin,staff)

- Org Admin: sees all bookings in their organization
- Staff: sees only their assigned bookings

Response:
```json
{
  "data": [
    {
      "id": 1,
      "organization_id": 1,
      "service_id": 1,
      "staff_id": 3,
      "status": "Pending",
      "booking_date": "2026-03-01 10:00:00",
      "organization": {...},
      "service": {...},
      "staff": {...}
    }
  ]
}
```

#### Create Booking (Org Admin Only)
**POST** `/api/bookings` (Protected - auth:sanctum, role:org_admin)

Request:
```json
{
  "service_id": 1,
  "staff_id": 3,
  "booking_date": "2026-03-01 10:00:00",
  "status": "Pending"
}
```

#### Get Booking Details
**GET** `/api/bookings/{id}` (Protected - auth:sanctum, role:org_admin,staff)

#### Update Booking Status
**PUT** `/api/bookings/{id}` (Protected - auth:sanctum, role:org_admin,staff)

Request:
```json
{
  "status": "Approved"
}
```

Valid statuses: `Pending`, `Approved`, `Completed`, `Cancelled`

#### Delete Booking (Org Admin Only)
**DELETE** `/api/bookings/{id}` (Protected - auth:sanctum, role:org_admin)

## Middleware

### Authentication Middleware
- `auth:sanctum` - Protects routes requiring authentication via Sanctum tokens

### Role Middleware
- `role:super_admin` - Only Super Admin can access
- `role:org_admin` - Only Organization Admin can access
- `role:staff` - Only Staff can access
- `role:org_admin,staff` - Both Org Admin and Staff can access

Example usage in routes:
```php
Route::middleware('auth:sanctum', 'role:org_admin')->get('/services', ...);
```

## Organization Isolation

All controllers enforce strict organization-level data isolation:

1. **Org Admin**: Can only access resources within their organization
2. **Staff**: Can only access their assigned bookings within their organization
3. **Super Admin**: Can access all resources across all organizations
4. **Nullable organization_id**: Super admin users can have `null` organization_id

## Form Requests & Validation

- **LoginRequest**: Validates email and password for login
- **StoreOrganizationRequest**: Validates organization name and status
- **StoreUserRequest**: Validates user creation with unique email and password confirmation
- **StoreServiceRequest**: Validates service name and active status
- **StoreBookingRequest**: Validates booking date (must be future) and required fields
- **UpdateBookingStatusRequest**: Validates booking status enum values

## File Structure

```
app/
  Http/
    Controllers/
      API/
        AuthController.php
        OrganizationController.php
        UserController.php
        ServiceController.php
        BookingController.php
        DashboardController.php
    Requests/
      LoginRequest.php
      StoreOrganizationRequest.php
      StoreUserRequest.php
      StoreServiceRequest.php
      StoreBookingRequest.php
      UpdateBookingStatusRequest.php
    Middleware/
      RoleMiddleware.php
  Models/
    Organization.php
    User.php
    Role.php
    Service.php
    Booking.php
database/
  migrations/
    [migration files]
  seeders/
    RoleSeeder.php
    UserSeeder.php
    DatabaseSeeder.php
routes/
  api.php
```

## Key Features

✅ **Multi-Organization Support**: Complete data isolation per organization
✅ **Role-Based Access Control**: Super Admin, Org Admin, and Staff roles
✅ **Laravel Sanctum Authentication**: Token-based API authentication
✅ **Custom Role Middleware**: Easy role checking with `role:` middleware
✅ **Form Request Validation**: Centralized validation using Form Requests
✅ **Eager Loading**: Uses `with()` to prevent N+1 queries
✅ **RESTful API**: Follows REST naming conventions
✅ **JSON Responses**: All responses are JSON format
✅ **Dependency Injection**: Clean controller implementations
✅ **Database Seeders**: Pre-populated test data with one superadmin, one org, one org admin, and one staff

## Quick Start

1. **Database Setup**
```bash
php artisan migrate:fresh --seed
```

2. **Login as Super Admin**
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@system.com","password":"password"}'
```

3. **Use returned token for protected routes**
```bash
curl -X GET http://localhost:8000/api/organizations \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

## Error Responses

### 401 Unauthorized
```json
{
  "message": "Unauthorized"
}
```

### 403 Forbidden (Invalid Role)
```json
{
  "message": "Forbidden"
}
```

### 403 Forbidden (Cross-organization access)
```json
{
  "message": "Forbidden"
}
```

### 422 Validation Error
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

## Notes

- All API responses use JSON format only
- All organization-level queries automatically filter by organization_id
- Super Admin has `organization_id = null`
- Password hashing is handled automatically via `Hash::make()`
- All timestamps are UTC
- Soft deletes are not implemented; use hard delete via controller `destroy()` method
