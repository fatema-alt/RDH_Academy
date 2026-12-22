# RDH Academy
### Online Learning Management System & Professional Education Platform

<p align="center">
  <strong>Learn. Grow. Transform.</strong>
</p>

<p align="center">
  <a href="https://rdhacademyofbeautification.com/">Live Website</a> •
  <a href="https://github.com/fatema-alt/RDH_Academy">GitHub Repository</a>
</p>

---

## About RDH Academy

**RDH Academy of Beautification** is a digital learning and course management platform designed to deliver structured online education through a modern, secure, and user-friendly learning environment.

The platform combines an educational website, online course enrollment, digital payment processing, protected video lessons, student dashboards, and enterprise-level administrative tools into one integrated system.

RDH Academy provides students with access to professional courses, organized learning materials, course progress tracking, and a dedicated student portal.

The platform also provides administrators and authorized staff with centralized tools to manage courses, students, enrollments, payments, batches, attendance, website content, and operational activities.

**Our vision:** To make professional education more accessible through technology while providing a structured and reliable digital learning experience.

## Key Features

### 1. Online Learning Management System

- Dynamic course catalog.
- Individual course detail pages.
- Structured course modules and lessons.
- Course variants and enrollment options.
- Batch-based course management.
- Lesson-wise learning progress tracking.
- Protected learning resources.
- Course access based on enrollment and permissions.
- Dedicated online video learning environment.

### 2. Secure Video Learning System

RDH Academy includes a protected video delivery architecture designed to control access to educational content.

- Authenticated video access.
- Tokenized video streaming.
- Time-limited playback tokens.
- Protected video resource storage.
- Active playback session management.
- Device-aware learning sessions.
- Concurrent playback controls.
- Session heartbeat monitoring.
- Playback conflict detection.
- Dynamic video watermarking.
- Playback history and activity logging.
- Lesson progress synchronization.

The system is designed to discourage unauthorized access and uncontrolled sharing of protected learning content.

### 3. Student Portal

Every registered student gets access to a dedicated learning dashboard.

- Student dashboard.
- Enrolled course management.
- Course access and learning history.
- Lesson progress tracking.
- Order history.
- Invoice generation.
- Student profile management.
- Contact verification.
- Notification center.
- Support ticket submission.
- Active device and session management.
- Registered device removal.
- Playback session controls.

### 4. Course Enrollment & E-commerce

The platform integrates course purchasing and enrollment functionality.

- Guest and registered student shopping carts.
- Course selection and checkout.
- Course variants and batch selection.
- Coupon and discount management.
- Abandoned cart tracking.
- Secure checkout validation.
- Order creation and management.
- Payment records.
- Enrollment management.
- Invoice generation.
- Payment verification and refund management.

### 5. Payment Integration

The checkout architecture supports Bangladesh-focused mobile financial services.

Supported payment methods include:

- bKash
- Nagad
- Rocket

Additional functionality:

- Transaction reference collection.
- Sender number verification.
- Server-side payment verification workflow.
- Payment status management.
- Administrative payment verification.
- Refund management.
- Payment callback handling.

*Actual payment processing depends on the configured payment provider and credentials. Payment verification features should not be interpreted as confirmation that every gateway has a live API integration.*

### 6. Free Session Booking

The platform includes a dedicated free-session booking workflow.

- Dedicated free-session landing page.
- Online session booking.
- Booking confirmation.
- Student enquiry collection.
- Separate booking workflow from paid course enrollment.

### 7. Device & Account Security

RDH Academy includes multiple security-focused account management features.

- Email-based OTP verification for new devices.
- Registered device management.
- Active session monitoring.
- Device session revocation.
- Concurrent session restrictions.
- IP change monitoring.
- Session security controls.
- Password reset functionality.
- Role-based administrative permissions.

### 8. Enterprise Admin Dashboard

The administrative dashboard provides centralized control over platform operations.

**Course Management**
- Create and update courses.
- Manage course variants.
- Organize modules and lessons.
- Manage course resources.
- Reorder course content.
- Manage batches and attendance.

**Student Management**
- View registered students.
- Manage student status.
- Manage enrollments.
- Review student activity.
- Manage registered devices.

**Commerce Management**
- View and manage orders.
- Verify payments.
- Process refunds.
- Manage abandoned carts.
- Export abandoned cart records.

**Content Management**
- Manage blog posts.
- Manage testimonials.
- Manage FAQs.
- Update website settings.
- Manage enquiries.
- Upload and manage media.

**Staff & Administration**
- Role and permission management.
- Staff access restrictions.
- Administrative activity logs.
- Sales reports.
- CSV sales exports.
- Database backup management.

### 9. Visual Landing Page Builder & CMS

RDH Academy includes a customizable landing page management system.

- Dynamic landing page sections.
- Visual landing page builder.
- Preview before publishing.
- Reusable content sections.
- Media uploads.
- Homepage customization.
- Centralized website content management.
- Reset and update landing page layouts.

### 10. Website & Localization

- Responsive public-facing website.
- About and contact pages.
- Dynamic course pages.
- Blog and article management.
- Dynamic content pages.
- Certificate verification.
- Bengali and English language switching.
- Locale persistence through cookies.

---

## Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+ |
| Framework | Laravel 12 |
| Frontend | Laravel Blade |
| CSS Framework | Tailwind CSS 4 |
| JavaScript | JavaScript ES Modules |
| Build Tool | Vite 7 |
| Database | SQLite / MySQL |
| Authentication | Laravel Authentication |
| Security | Laravel Middleware & Custom Security Services |
| Testing | PHPUnit 11 |
| Dependency Management | Composer & npm |
| Deployment | Hostinger / GitHub Actions |

---

## Project Architecture

RDH Academy follows a modular Laravel application architecture.

```text
RDH_Academy/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   ├── AuthController.php
│   │   │   ├── CartController.php
│   │   │   ├── CheckoutController.php
│   │   │   ├── FreeSessionController.php
│   │   │   ├── LearningController.php
│   │   │   ├── PublicController.php
│   │   │   └── StudentController.php
│   │   └── Middleware/
│   │
│   ├── Models/
│   ├── Services/
│   └── Providers/
│
├── bootstrap/
├── config/
│
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
│
├── public/
│
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│
├── routes/
│   ├── web.php
│   └── console.php
│
├── scripts/
├── storage/
│
├── tests/
│   ├── Feature/
│   └── Unit/
│
├── .github/
│   └── workflows/
│       └── deploy.yml
│
├── composer.json
├── package.json
├── vite.config.js
└── README.md
```

---

## Getting Started

Follow these steps to run RDH Academy locally.

### 1. Prerequisites

Install the following:

- PHP 8.2 or later.
- Composer.
- Node.js and npm.
- MySQL or SQLite.
- Git.

### 2. Clone the Repository

```bash
git clone https://github.com/fatema-alt/RDH_Academy.git

cd RDH_Academy
```

### 3. Install PHP Dependencies

```bash
composer install
```

### 4. Install Frontend Dependencies

```bash
npm install
```

### 5. Configure Environment Variables

Create the environment configuration file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 6. Configure the Database

For SQLite:

```env
DB_CONNECTION=sqlite
```

Create the database file if it does not exist:

```bash
touch database/database.sqlite
```

For MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rdh_academy
DB_USERNAME=root
DB_PASSWORD=
```

### 7. Run Database Migrations

```bash
php artisan migrate
```

### 8. Build Frontend Assets

For production:

```bash
npm run build
```

For development:

```bash
npm run dev
```

### 9. Start the Development Server

```bash
php artisan serve
```

Open the application:

```text
http://127.0.0.1:8000
```

---

## Running the Application in Development

The project includes a Composer development script that starts multiple development processes together.

Run:

```bash
composer run dev
```

This starts:

- Laravel development server.
- Queue listener.
- Laravel log monitoring.
- Vite development server.

---

## Testing

RDH Academy uses PHPUnit for automated testing.

Run the complete test suite:

```bash
php artisan test
```

Alternatively:

```bash
composer test
```

The test configuration supports both unit and feature tests using an in-memory SQLite database.

---

## Deployment

The repository includes a GitHub Actions deployment workflow.

Workflow configuration:

```text
.github/workflows/deploy.yml
```

The production deployment process can be configured to use GitHub Actions and Hostinger hosting.

Before deploying:

- Configure production environment variables.
- Set `APP_ENV=production`.
- Set `APP_DEBUG=false`.
- Configure the production database.
- Generate and securely configure `APP_KEY`.
- Configure mail services for OTP and account notifications.
- Configure payment provider credentials.
- Ensure protected learning resources are stored securely.
- Configure queue processing.
- Configure storage permissions.
- Enable HTTPS.
- Run database migrations.
- Build production frontend assets.

Never commit `.env`, private credentials, or production API keys to the repository.

---

## Security Considerations

Security is an important part of the RDH Academy architecture.

The platform includes:

- Authenticated student learning access.
- Role-based administrative authorization.
- OTP-based new-device verification.
- Protected video streaming.
- Token-based playback authorization.
- Device session management.
- Concurrent playback restrictions.
- Server-side checkout validation.
- Payment verification workflows.
- Protected student resources.
- Administrative activity logging.

Security configurations and payment credentials should always be maintained in the production environment rather than committed to source control.

---

## Future Development

RDH Academy is designed to support further improvements and expansion.

Potential future directions include:

- Dedicated Android and iOS student applications.
- Live online classroom integration.
- Advanced learning analytics.
- Automated certificate generation.
- Enhanced student performance reporting.
- Additional payment gateway integrations.
- Automated email and SMS notifications.
- Advanced course recommendation systems.
- Expanded learning management capabilities.
- Integration with external educational platforms.

---

## Contributing

Suggestions, improvements, and contributions are welcome.

To contribute:

1. Fork the repository.
2. Create a new feature branch.
3. Implement your changes.
4. Run the automated tests.
5. Submit a pull request with a clear description.

---

## License

The repository currently contains an MIT license declaration in its Composer configuration. For the definitive terms governing reuse and redistribution, refer to the repository's actual license file.

---

## Acknowledgment

RDH Academy is built with the vision of making professional education more accessible through digital learning technology.

The platform brings together education, technology, and structured online learning to create a better experience for students, instructors, and administrators.

<p align="center">
  <strong>RDH ACADEMY — Empowering Skills Through Education.</strong>
</p>
