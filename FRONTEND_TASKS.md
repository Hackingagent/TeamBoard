# TeamBoard — Frontend Task Division (4 Frontend Members)

**Course:** CENP6310 — Intranet Systems Development  
**Team Structure:** 1 Backend Lead + 4 Frontend Developers  
**Tech Stack:** Laravel Blade, **Pure HTML**, **Pure CSS** (`public/css/`), and **Vanilla JavaScript** (`public/js/`) — no CSS frameworks or build tools required.

---

## Shared Foundation (Already Built — Do Not Modify Without Coordinating)

All pages extend the shared layouts and reusable Blade components:
- Master App Layout: `resources/views/layouts/app.blade.php` (sidebar, header, global search, flash alerts, footer, CSRF meta tag)
- Guest Layout (Auth): `resources/views/layouts/guest.blade.php`
- Global Stylesheet: `public/css/app.css` (CSS variables, responsive layout, `.card`, `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.badge`, `.alert`, `.form-group`, `.form-control`, `.grid`, `.grid-2`, `.grid-3`, `.grid-4`, `.table`)
- Global Vanilla JS: `public/js/app.js` (mobile sidebar drawer, dropdown menus, alert dismissal, and `window.TeamBoard.csrfFetch(url, options)` for Week 4 CSRF-protected AJAX requests)
- Reusable Blade Components: `<x-page-header>`, `<x-card>`, `<x-badge>`, `<x-alert>`, `<x-nav-link>`

### Rules for All 4 Frontend Members
1. **Work on your own Git branch** (e.g., `frontend/member-1-auth-dashboard`) and only edit your assigned files to avoid merge conflicts.
2. **Put your page-specific CSS & JS in `public/css/modules/` and `public/js/modules/`** and load them inside your Blade view using `@push`:
   ```blade
   @push('styles')
       <link rel="stylesheet" href="{{ asset('css/modules/directory.css') }}">
   @endpush

   @push('scripts')
       <script src="{{ asset('js/modules/directory.js') }}" defer></script>
   @endpush
   ```
3. **Use pure HTML & CSS** — reuse the existing classes and CSS variables (`--brand-600`, `--border-color`, etc.) from `public/css/app.css` so every page looks consistent.
4. **Use Blade escaping (`{{ $var }}`)** everywhere — never `{!! $var !!}` on user input (prevents XSS, Week 8).
5. **Include `@csrf`** in every `<form method="POST">` and `@method('PUT')` / `@method('DELETE')` where needed.
6. **Follow WCAG Accessibility (Week 3):** semantic HTML (`<section>`, `<article>`, `<nav>`), proper `<label for="...">`, `aria-label` on icon buttons, keyboard navigation, and readable contrast.
7. **Display Laravel validation errors** using `@error('field_name') ... @enderror` and preserve input with `old('field_name')`.

---

## Member 1 — Authentication, Profile & Dashboard Home

**Branch:** `frontend/auth-dashboard`  
**Assigned Views:**
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/dashboard/index.blade.php`
- `resources/views/profile/show.blade.php`

**Assigned Assets:**
- `public/css/modules/auth-dashboard.css`
- `public/js/modules/auth-dashboard.js`

**Tasks:**
1. **Login Page:** Pure HTML/CSS form (`email`, `password`, `remember` checkbox), show/hide password toggle in vanilla JS, inline client-side validation, and `@error` display.
2. **Register Page:** Form with `name`, `email`, `department_id` dropdown, `job_title`, `password`, `password_confirmation`, plus vanilla JS password strength indicator and password match check.
3. **Dashboard Home:**
   - 4 KPI stat cards (Total Staff, Active Announcements, Shared Documents, Departments).
   - Pinned / Latest Announcements preview widget (title, category badge, author, date, "View all" link).
   - Recent Documents quick-download widget (filename, type badge, size, download link).
   - Quick Actions card (Post Notice, Upload Document, Browse Directory).
4. **My Profile Page:**
   - Update profile info form (`name`, `job_title`, `phone`, `office_location`, `bio`).
   - Change password form (`current_password`, `password`, `password_confirmation`).

**Expected Backend Variables:**
- Dashboard: `$stats` (`employees`, `announcements`, `documents`, `departments`), `$pinnedAnnouncements`, `$recentDocuments`
- Register: `$departments` (`id`, `name`)
- Profile: `$user` (`name`, `email`, `job_title`, `phone`, `office_location`, `bio`, `department`)

---

## Member 2 — Employee Directory

**Branch:** `frontend/directory`  
**Assigned Views:**
- `resources/views/directory/index.blade.php`
- `resources/views/directory/show.blade.php`

**Assigned Assets:**
- `public/css/modules/directory.css`
- `public/js/modules/directory.js`

**Tasks:**
1. **Directory Index Page:**
   - Search bar (`q`) + Department filter dropdown + Sort selector (Name A–Z, Department).
   - **Grid View / List View toggle** persisted in `localStorage` via vanilla JS.
   - Accessible employee cards showing initials/avatar, full name, job title, department `<x-badge>`, email, and phone.
   - Empty-state UI when no staff match a search/filter.
   - Pagination links (`{{ $employees->links() }}` placeholder).
2. **Staff Profile Detail Page:**
   - Profile header banner with initials/avatar, role badge, department, job title.
   - Contact details card (email, phone, office location) with **Copy Email / Copy Phone** vanilla JS buttons + feedback message.
   - Bio / About section.
   - List of recent announcements authored by this staff member.

**Expected Backend Variables:**
- Index: `$employees` (paginated collection of users with `id`, `name`, `email`, `job_title`, `phone`, `office_location`, `department`), `$departments`
- Show: `$employee` (single user object with `announcements` relation)

---

## Member 3 — Announcements / Notice Board

**Branch:** `frontend/announcements`  
**Assigned Views:**
- `resources/views/announcements/index.blade.php`
- `resources/views/announcements/show.blade.php`
- `resources/views/announcements/create.blade.php`
- `resources/views/announcements/edit.blade.php`

**Assigned Assets:**
- `public/css/modules/announcements.css`
- `public/js/modules/announcements.js`

**Tasks:**
1. **Announcements Feed (`index`):**
   - Filter bar: search input, category filter (General, HR, IT, Events, Urgent), and department filter.
   - Highlighted **Pinned / Urgent** announcements section at the top.
   - Announcement cards showing title, priority/category `<x-badge>`, excerpt, author name, timestamp, and "Read more" link.
   - Pagination and empty state.
2. **Announcement Detail (`show`):**
   - Full notice content, author avatar/name, department, published date, expiry date.
   - Edit & Delete buttons (with a pure HTML/CSS/JS **accessible confirmation modal** before submitting the `DELETE` form).
   - Interactive **Pin / Acknowledge** button using `window.TeamBoard.csrfFetch()` (demonstrates Week 4 CSRF in JavaScript).
3. **Create & Edit Forms (`create`, `edit`):**
   - Fields: `title`, `category`, `department_id` (or Company-Wide), `priority` (normal/high/urgent), `is_pinned` checkbox, `expires_at` date, `body` textarea.
   - Client-side vanilla JS validation (required fields, live character counter for title/body, prevent empty submit).

**Expected Backend Variables:**
- Index: `$pinnedAnnouncements`, `$announcements` (paginated), `$departments`, `$categories`
- Show / Edit: `$announcement` (`id`, `title`, `body`, `category`, `priority`, `is_pinned`, `expires_at`, `created_at`, `author`, `department`)

---

## Member 4 — Document Sharing, Admin Panel & Error Pages

**Branch:** `frontend/documents-admin`  
**Assigned Views:**
- `resources/views/documents/index.blade.php`
- `resources/views/documents/create.blade.php`
- `resources/views/admin/index.blade.php`
- `resources/views/errors/404.blade.php` (create new)
- `resources/views/errors/403.blade.php` (create new)

**Assigned Assets:**
- `public/css/modules/documents-admin.css`
- `public/js/modules/documents-admin.js`

**Tasks:**
1. **Shared Documents Library (`documents/index`):**
   - Search bar + category filter pills (Policies, Forms, Handbooks, Reports, Templates).
   - Responsive `.table` showing file type badge (PDF, DOCX, XLSX, PNG), title, category badge, file size, uploader, upload date, **Download** button, and **Delete** button (with confirmation modal).
   - Empty state & pagination.
2. **Document Upload Form (`documents/create`):**
   - `enctype="multipart/form-data"` form with `title`, `category`, `department_id`, `description`, and file input.
   - **Drag-and-drop upload dropzone** in pure CSS + vanilla JS that previews the selected filename & size, and validates allowed extensions (`.pdf`, `.docx`, `.xlsx`, `.pptx`, `.png`, `.jpg`) and max size (e.g., 10 MB) on the client side.
3. **Admin Panel (`admin/index`):**
   - Summary cards (Total Users, Departments, Storage Used, System Health).
   - Departments management table + "Add Department" form.
   - Staff Role management table (change role dropdown: Employee / Manager / Admin + Save button).
4. **Custom Production Error Pages (Week 10):**
   - Clean, branded `404 Not Found` and `403 Forbidden` pages using `public/css/app.css` with a "Back to Dashboard" button.

**Expected Backend Variables:**
- Documents Index: `$documents` (paginated: `id`, `title`, `file_name`, `file_type`, `file_size`, `category`, `uploader`, `created_at`), `$categories`
- Documents Create: `$departments`, `$categories`
- Admin Index: `$departments`, `$users`, `$systemStats`
