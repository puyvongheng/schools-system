# AGENTS.md — Laravel 12 + Vue 3 Teacher Evaluation System

AI agents helping with this codebase should understand the architecture, conventions, and development patterns outlined below.

## 🎓 Project Overview

**Teacher Evaluation System** — A comprehensive educational management platform for institutional assessment, student grading, course management, and real-time notifications.

- **Backend**: Laravel 12 with Sanctum auth, Spatie role-based permissions, activity logging
- **Frontend**: Vue 3 + Inertia.js + Tailwind CSS + Ant Design Vue
- **Database**: MySQL/PostgreSQL with multi-tenant architecture (scoped by Faculty)
- **Real-time**: Laravel Reverb (WebSocket), Web Push notifications
- **Language**: Khmer-first support (localized routes, RTL-friendly UI, Khmer font rendering)

See [Proposal.md](Proposal.md) for conceptual overview of modules and features.

---

## 🚀 Quick Start Commands

### Development
```bash
npm run dev          # Vite dev server + Laravel serve + Reverb + Queue worker
npm run devo         # Dev mode without Reverb/Queue (lighter)
npm run build        # Production build
npm run dev:tunnel   # With ngrok tunnel for external access (port 8000)
```

### Testing & Validation
```bash
composer test        # Run all feature/unit tests (PHPUnit, in-memory SQLite)
php artisan test     # Alternative (alias)
php artisan lint:fix # Pint: auto-fix code style
```

### Database
```bash
php artisan migrate              # Run all pending migrations
php artisan db:seed              # Seed dev data (if seeders exist)
php artisan migrate:refresh      # Reset and re-migrate (dev only)
php artisan tinker               # Interactive REPL for testing
```

### Key Services
```bash
php artisan serve                 # Start Laravel server (port 8000)
php artisan reverb:start          # Start WebSocket server (required for real-time features)
php artisan queue:work            # Process background jobs
php artisan octane:start          # High-performance server (optional, configured in composer.json)
```

---

## 🏗️ Architecture & Key Patterns

### Module Organization

Project is organized by **domain** (feature area), not by layer. Each domain has its own:
- Controllers: `app/Http/Controllers/[Domain]/`
- Models: `app/Models/[Domain]/`
- Routes: `routes/[Domain]/`
- Vue Pages: `resources/js/Pages/[Domain]/`
- Tests: `tests/Feature/[Domain]/`

**Core Domains**:
- **Educational**: Students, teachers, subjects, curriculum, exams, scores, timetables, evaluations
- **Ecommerce**: Catalog, cart, checkout, orders (if applicable)
- **System**: Roles, permissions, user management, configuration
- **Finance**: Payment methods, tuition fees, wallets, scholarships
- **cms**: Blog posts, slideshows, announcements
- **Notifications**: System alerts, push subscriptions, Telegram integration
- **Public**: Welcome, sitemap, public portal

### Routes Structure

**Web Routes** ([routes/web.php](routes/web.php)):
1. Loads `routes/Public/*.php` (public-facing routes)
2. Conditionally loads `routes/Educational/**/*.php` (recursive; handles nested structure)
3. Conditionally loads `routes/Ecommerce/*.php` and `routes/System/*.php` (authenticated)

**API Routes** ([routes/api.php](routes/api.php)):
- Sanctum-protected endpoints for students, notifications, profile, CMS

**Auth Routes** ([routes/auth.php](routes/auth.php)):
- Laravel Breeze scaffolding: login, register, password reset, email verification

### Controller Pattern

All controllers use `HasMiddleware` interface with **permission-based routing**:

```php
class StudentController extends Controller implements HasMiddleware {
    public static function middleware(): array {
        return [
            new Middleware('permission:academic.students.view', only: ['index', 'show']),
            new Middleware('permission:academic.students.create', only: ['store']),
            // ...
        ];
    }
}
```

**Key Middleware**:
- `FixSignedUrl` — Handle Cloudflare/proxy signed URL quirks
- `SetLocale` — Detect user language and set app locale
- `HandleInertiaRequests` — Share auth data (user, roles, permissions, global settings) to Vue
- `UpdateUserLastSeen` — Track user activity
- Permission/Role checks via `@role()`, `@permission()`, `@role_or_permission()` aliases

### Model Patterns

**User Model** ([app/Models/User.php](app/Models/User.php)):
- Extends `Authenticatable`
- Traits: `HasRoles`, `HasPermissions` (Spatie), `LogsActivity`, `HasApiTokens`, `HasPushSubscriptions`
- Global scope: `FacultyScope` (isolates data by `faculty_id` for multi-tenancy)
- Relations: `teacher`, `student`, `userInformation`, `roles`, `pushSubscriptions`

**Educational Models** ([app/Models/Educational/](app/Models/Educational/)):
- `Student` — Student profiles with enrollment, curriculum, guardian relations
- `Teacher` — Teacher profiles with subject assignment, evaluation records
- `Subject`, `Curriculum`, `AcademicYear`, `Semester` — Academic structure
- `Exam`, `Score`, `Transcript` — Grading and assessment
- `EvaluationForm`, `Evaluation`, `EvaluationScore` — Evaluation engine (polymorphic)

**Service Models** ([app/Services/](app/Services/)):
- `ScoreCalculationService` — GPA/transcript computation
- `StudentPaymentService` — Tuition tracking
- `StudentRegistrationService` — Enrollment workflow
- `PdfService` — mPDF config (Khmer fonts)
- `Realtime/*` — WebSocket/Reverb integration
- `Notification/*` — Telegram bot, Web Push handlers

### Frontend Patterns

**Inertia.js Workflow**:
1. Controller calls `Inertia::render('Page/Path', $data)`
2. Vue component receives `$page.props` from server
3. Use `usePage()` composable for reactive server state

**Component Organization** ([resources/js/](resources/js/)):
- **Layouts/** — `AuthenticatedLayout.vue`, public layouts
- **Pages/** — Feature pages, mirrors route structure
- **Components/** — Reusable: `BtnDelete`, `BtnEdit`, `BtnView`, `BtnSave`, `PdfExporter`, `TableSkeleton`, etc.

**Libraries**:
- **Ant Design Vue** (auto-imported via unplugin) — professional UI components
- **Tailwind CSS** — utility styling with `@tailwindcss/forms`
- **TipTap** / **Quill** — rich text editors
- **Chart.js** / **ApexCharts** — data visualization
- **jsPDF** / **html2pdf** — PDF export
- **Laravel Echo** — WebSocket listener (Reverb)

**Composition Utilities** ([resources/js/utils/](resources/js/utils/)):
- `i18nSetup.js` — Khmer locale config
- `real_time/echo.js` — Echo setup
- `axios.js` — Axios interceptors (CSRF, error handling)

### Authentication & Authorization

**Sanctum** (Laravel Sanctum 4.2):
- SPA + API token authentication
- CSRF middleware disabled for testing (enable in production)
- Token-based API access

**Spatie RBAC** (spatie/laravel-permission):
- Roles: Admin, Super-Admin, Teacher, Student, Parent, Department Admin, Accountant, AcademicManager
- Permissions: Domain-scoped (e.g., `academic.students.view`, `academic.students.create`)
- Cached for performance (`config/permission.php`)
- Middleware aliases: `@role()`, `@permission()`, `@role_or_permission()`

**Multi-tenancy**:
- `FacultyScope` global scope on User model
- Automatically filters queries by `faculty_id`
- All authenticated requests assume faculty context

---

## 📁 File Organization

| Path | Purpose |
|------|---------|
| [app/Http/Controllers/](app/Http/Controllers/) | Domain-scoped controllers with permission middleware |
| [app/Models/](app/Models/) | Eloquent models; global scopes in base classes |
| [app/Services/](app/Services/) | Business logic, calculation engines, integrations |
| [app/Providers/](app/Providers/) | Service provider registration, event listeners |
| [routes/](routes/) | Modular route files (web.php loads domain routes) |
| [resources/js/Layouts/](resources/js/Layouts/) | Inertia layout components |
| [resources/js/Pages/](resources/js/Pages/) | Feature-specific Vue pages |
| [resources/js/Components/](resources/js/Components/) | Reusable Vue components |
| [database/migrations/](database/migrations/) | Schema changes |
| [database/factories/](database/factories/) | Model factories for testing |
| [tests/Feature/](tests/Feature/) | Integration tests (HTTP, database state) |
| [tests/Unit/](tests/Unit/) | Unit tests (services, models in isolation) |
| [config/](config/) | Configuration files (database, mail, permission, etc.) |

---

## 🧪 Testing Conventions

**PHPUnit Setup** ([phpunit.xml](phpunit.xml)):
- Two test suites: **Feature** (HTTP integration) and **Unit** (isolated)
- Database: In-memory SQLite (`:memory:`)
- Cache: Array driver (sync)
- Queue: Sync driver (no background processing)

**Running Tests**:
```bash
composer test                    # All tests
composer test --testsuite Unit  # Unit only
composer test tests/Feature/YourTest.php  # Specific file
composer test --filter methodName       # Method name
```

**Test Structure**:
```php
// tests/Feature/Educational/StudentTest.php
class StudentTest extends TestCase {
    public function test_student_can_view_transcript() {
        $student = Student::factory()->create();
        $this->actingAs($student->user)
            ->get(route('students.transcript'))
            ->assertOk();
    }
}
```

**Factories** ([database/factories/](database/factories/)):
- Each model has a factory for test data generation
- Use `Model::factory()->create()` in tests

---

## 💡 Common Development Tasks

### Adding a New Feature

1. **Create Model** (`app/Models/[Domain]/EntityName.php`):
   ```php
   class Entity extends Model {
       protected $fillable = ['field1', 'field2'];
       // Relations, scopes, methods
   }
   ```

2. **Create Controller** (`app/Http/Controllers/[Domain]/EntityController.php`):
   ```php
   class EntityController extends Controller implements HasMiddleware {
       public static function middleware(): array {
           return [new Middleware('permission:domain.entity.view', only: ['index', 'show'])];
       }
       public function index() { return Inertia::render('Domain/Entity/Index', ['entities' => Entity::all()]); }
   }
   ```

3. **Add Routes** (`routes/[Domain]/entities.php` or similar):
   ```php
   Route::resource('entities', EntityController::class);
   ```

4. **Create Vue Page** (`resources/js/Pages/Domain/Entity/Index.vue`):
   ```vue
   <template>
       <AuthenticatedLayout>
           <div v-for="entity in $page.props.entities" :key="entity.id">
               {{ entity.name }}
           </div>
       </AuthenticatedLayout>
   </template>
   ```

5. **Write Tests** (`tests/Feature/[Domain]/EntityTest.php`):
   ```php
   public function test_user_can_view_entities() {
       $this->actingAs($user)->get(route('entities.index'))->assertOk();
   }
   ```

6. **Database Migration** (if new table needed):
   ```bash
   php artisan make:migration create_entities_table
   ```

### Adding a Permission

1. Create in seeder: `$admin->givePermissionTo('domain.entity.create')`
2. Use in controller: `new Middleware('permission:domain.entity.create')`
3. Middleware automatically checks; 403 if denied

### Adding a Role

1. Create in seeder: `Role::create(['name' => 'Evaluator'])`
2. Assign permissions: `$role->givePermissionTo(['eval.forms.view', 'eval.scores.edit'])`
3. Assign to user: `$user->assignRole('Evaluator')`

### Real-time Notifications

1. **Define Channel** ([routes/channels.php](routes/channels.php)):
   ```php
   Broadcast::channel('App.User.{id}', fn ($user, $id) => $user->id === $id);
   ```

2. **Broadcast Event**:
   ```php
   Broadcast::create(new NotificationEvent($data), "App.User.{$user->id}");
   ```

3. **Listen in Vue** ([resources/js/utils/real_time/echo.js](resources/js/utils/real_time/echo.js)):
   ```js
   Echo.private(`App.User.${user.id}`).listen('NotificationEvent', (data) => {
       // Update UI
   });
   ```

### Queued Jobs

1. Create job:
   ```bash
   php artisan make:job SendEvaluationEmail
   ```

2. Dispatch in controller:
   ```php
   SendEvaluationEmail::dispatch($user, $evaluation);
   ```

3. Process queue:
   ```bash
   php artisan queue:work
   ```

### PDF Generation

Use `PdfService` ([app/Services/PdfService.php](app/Services/PdfService.php)):
- Configured for Khmer font rendering
- Stored in `public/fonts/`
- Uses mPDF library

---

## ⚙️ Known Quirks & Solutions

### Signed URL Issues
**Problem**: Signed URLs fail when behind Cloudflare or proxy.
**Solution**: `FixSignedUrl` middleware handles this (already applied in [bootstrap/app.php](bootstrap/app.php)).

### Khmer Font Rendering
**Problem**: PDF/image output shows missing characters for Khmer text.
**Solution**: mPDF configured with custom fonts in `public/fonts/`. Ensure Khmer fonts (.ttf) are present.

### WebSocket Connection Fails
**Problem**: Real-time features don't work; Reverb not responding.
**Solution**: Run `php artisan reverb:start` in parallel with dev server. Check `npm run dev` starts all processes.

### Queue Jobs Not Processing
**Problem**: Queued jobs stuck or not executing.
**Solution**: 
- Dev: `npm run dev` includes `php artisan queue:work`
- Production: Run worker as supervisor service or cron job
- Check `config/queue.php` — default is `sync` (immediate) in tests

### Blade vs. Inertia Confusion
**Problem**: Should I use Blade templates or Vue components?
**Solution**: 
- **All** page responses use Inertia (`Inertia::render()`), not Blade
- Blade only for emails, PDFs, exports
- Frontend is **100% Vue 3**

### Deferred Props Performance
Use `Inertia::defer()` for expensive queries:
```php
Inertia::render('Page', [
    'user' => $user,
    'expensive_data' => Inertia::defer(fn () => Model::with('relations')->get())
]);
```
Client requests deferred data separately; improves initial page load.

---

## 🔐 Sensitive Data & Environment

**Credentials** ([.env.example](.env.example)):
- `MAIL_*` — SMTP config for notifications
- `TELEGRAM_BOT_TOKEN` — Bot token for Telegram integration
- `REVERB_APP_*` — WebSocket auth keys
- `SANCTUM_STATEFUL_DOMAINS` — API/SPA domains

Never commit `.env` with real credentials.

---

## 📚 Reference Documentation

- [Proposal.md](Proposal.md) — Feature overview and system vision
- [README.md](README.md) — Installation and feature list
- Laravel Docs: https://laravel.com/docs/12.x
- Vue 3 Docs: https://vuejs.org/guide/
- Inertia.js Docs: https://inertiajs.com/
- Spatie RBAC: https://spatie.be/docs/laravel-permission
- Laravel Reverb: https://reverb.laravel.com/

---

## 💬 Interaction Guidelines for AI Agents

When working on this codebase:

1. **Always use domain-based organization**. Don't create flat file structures.
2. **Respect multi-tenancy**. Filter by `faculty_id` in queries; use global scopes.
3. **Permission checks first**. Add middleware before writing business logic.
4. **Test-driven approach**. Write tests in `tests/Feature/` before implementing.
5. **Vue components over Blade**. All page rendering via Inertia, not Blade templates.
6. **Defer expensive queries**. Use `Inertia::defer()` for large datasets.
7. **Prefer services for logic**. Keep controllers lean; move business logic to `Services/`.
8. **Use factories in tests**. Never hardcode test data; leverage factories.
9. **Khmer-first mindset**. Consider RTL, font rendering, locale setup.
10. **Real-time features via Reverb**. Use Echo for client-side listeners; `Broadcast::` for events.

---

**Last Updated**: May 31, 2026
**Framework Versions**: Laravel 12, Vue 3, Inertia 2, Sanctum 4.2, Spatie Permission 6.21
