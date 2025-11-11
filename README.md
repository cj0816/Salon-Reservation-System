# His & Her Salon - Booking Management System v2.0

A modern, professional salon booking system with advanced analytics, secure authentication, and an optimized user experience across three roles: Admin, Staff, and Client.

## Key Features

### Admin Dashboard
- Real-time analytics with interactive charts
- Time-range filtering (Day, Week, Month, Quarter, Year)
- Service performance metrics
- Revenue trending and forecasting
- Staff performance tracking
- Client demographics analysis
- Complete resource and client management

### Staff Portal
- Dashboard with daily schedule overview
- Calendar view with appointment management
- Performance reports and analytics
- Availability and schedule management

### Client Booking System
- Single-page unified booking experience (4 steps)
- Real-time booking confirmation
- Booking history with filtering
- Profile management
- Promotional code support

## Technology Stack

- **Backend:** PHP 8.2+ with PDO
- **Database:** Supabase PostgreSQL with RLS
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Libraries:** Chart.js, Font Awesome
- **Security:** bcrypt hashing, prepared statements, RLS policies

## Setup Instructions

### 1. Environment Configuration

Create/update `.env` file:
```
VITE_SUPABASE_URL=your_supabase_url
VITE_SUPABASE_SUPABASE_ANON_KEY=your_anon_key
```

### 2. Database Setup

Run the migration from IMPLEMENTATION_SUMMARY.md in Supabase SQL Editor.

### 3. Start Using

- **Admin:** `/admin/dashboard.php`
- **Staff:** `/staff/home.php`
- **Client:** `/client/booking.php`

## Security Features

- Row Level Security on all database tables
- bcrypt password hashing
- Prepared statements for all queries
- CSRF token infrastructure
- Account status tracking
- Audit logging

## Project Structure

```
/admin          - Admin dashboard and management
/staff          - Staff portal and scheduling
/client         - Client booking system
/images         - Brand assets
design-system.css - Global design tokens
db_config.php   - Database configuration
```

## Documentation

- **IMPLEMENTATION_SUMMARY.md** - Detailed technical documentation
- **README.md** - This file

## Support

For issues or questions, contact support@hisandhersalon.com

---

**Version:** 2.0
**Status:** Production Ready
**Last Updated:** November 11, 2025
