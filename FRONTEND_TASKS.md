# TeamBoard — Frontend Task Division & AI Prompts (4 Frontend Members)

**Course:** CENP6310 — Intranet Systems Development  
**Team Structure:** 1 Backend Lead + 4 Frontend Developers  
**Tech Stack:** Laravel Blade, **Pure HTML5**, **Pure CSS3** (`public/css/`), and **Vanilla JavaScript** (`public/js/`) — no Tailwind, no Bootstrap, no jQuery, no npm/Vite required.

---

## 1. Shared Foundation (Already Built — Do Not Modify)

All pages plug into the existing TeamBoard shell:
- **Layouts:** `resources/views/layouts/app.blade.php` (sidebar, header, global search, flash alerts, footer, CSRF meta tag) and `resources/views/layouts/guest.blade.php` (centered auth card).
- **Global Stylesheet:** `public/css/app.css` — provides brand CSS variables (`--brand-50` through `--brand-900`, `--bg-page`, `--bg-surface`, `--bg-subtle`, `--border-color`, `--border-strong`, `--text-primary`, `--text-secondary`, `--text-muted`, `--success-*`, `--danger-*`, `--warning-*`, `--info-*`, `--radius-sm/md/lg`, `--shadow-sm/md`) and reusable classes (`.btn`, `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.btn-block`, `.badge`, `.form-stack`, `.form-group`, `.form-label`, `.form-control`, `.form-error`, `.grid`, `.grid-2/3/4`, `.span-2`, `.table-wrap`, `.table`, `.text-muted`, `.stat-label`, `.stat-value`).
- **Global JS:** `public/js/app.js` — handles sidebar drawer, dropdowns, alert dismissal, and exposes `window.TeamBoard.csrfFetch(url, options)` & `window.TeamBoard.getCsrfToken()`.
- **Blade Components:**
  - `<x-page-header title="..." subtitle="...">` (optional `<x-slot:actions>...</x-slot:actions>`)
  - `<x-card title="..." :padding="true">` (optional `<x-slot:header>...</x-slot:header>`)
  - `<x-badge variant="neutral|brand|success|warning|danger">...</x-badge>`
  - `<x-alert type="success|error|warning|info" message="..." />`
- **Existing Named Routes:** `dashboard`, `login`, `register`, `logout`, `profile.show`, `directory.index`, `directory.show`, `announcements.index`, `announcements.create`, `announcements.show`, `announcements.edit`, `documents.index`, `documents.create`, `admin.index`.

### Unique CSS & JS Rule (1-to-1 Per Page)
**Every Blade view has its own unique CSS file and unique JS file** mirroring its path under `public/css/` and `public/js/`. Always load them using `@push('styles')` and `@push('scripts')`:

```blade
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/section/page.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/section/page.js') }}" defer></script>
@endpush
```

---

## 2. Complete Per-File Ownership Matrix

| Member | Branch | Blade View (`resources/views/...`) | Unique CSS (`public/css/...`) | Unique JS (`public/js/...`) |
| :--- | :--- | :--- | :--- | :--- |
| **Member 1** | `frontend/auth-dashboard` | `auth/login.blade.php`<br>`auth/register.blade.php`<br>`dashboard/index.blade.php`<br>`profile/show.blade.php` | `auth/login.css`<br>`auth/register.css`<br>`dashboard/index.css`<br>`profile/show.css` | `auth/login.js`<br>`auth/register.js`<br>`dashboard/index.js`<br>`profile/show.js` |
| **Member 2** | `frontend/directory` | `directory/index.blade.php`<br>`directory/show.blade.php` | `directory/index.css`<br>`directory/show.css` | `directory/index.js`<br>`directory/show.js` |
| **Member 3** | `frontend/announcements` | `announcements/index.blade.php`<br>`announcements/show.blade.php`<br>`announcements/create.blade.php`<br>`announcements/edit.blade.php` | `announcements/index.css`<br>`announcements/show.css`<br>`announcements/create.css`<br>`announcements/edit.css` | `announcements/index.js`<br>`announcements/show.js`<br>`announcements/create.js`<br>`announcements/edit.js` |
| **Member 4** | `frontend/documents-admin` | `documents/index.blade.php`<br>`documents/create.blade.php`<br>`admin/index.blade.php`<br>`errors/404.blade.php`<br>`errors/403.blade.php` | `documents/index.css`<br>`documents/create.css`<br>`admin/index.css`<br>`errors/404.css`<br>`errors/403.css` | `documents/index.js`<br>`documents/create.js`<br>`admin/index.js`<br>`errors/404.js`<br>`errors/403.js` |

---

## 3. Ready-to-Use AI Prompts (Copy & Paste into Any AI Tool)

> **How to use:** Each member copies **their entire prompt block below** into any AI tool (ChatGPT, Claude, Gemini, Copilot, Cursor, etc.). The prompt contains the exact layout, CSS variables, components, routes, and file paths so the generated code plugs straight into TeamBoard without breaking the UI.

---

### Member 1 — Authentication, Profile & Dashboard Home
**Copy-Paste Prompt:**

```text
You are building the frontend for "TeamBoard", a Laravel intranet web app (CENP6310).
STRICT TECH RULES:
- Use Laravel Blade templates, PURE HTML5, PURE CSS3, and VANILLA JavaScript ONLY.
- DO NOT use Tailwind CSS, Bootstrap, jQuery, Alpine.js, Vue, React, or Vite/npm.
- Every Blade view MUST have its own unique CSS file and unique JS file loaded via:
  @push('styles') <link rel="stylesheet" href="{{ asset('css/...') }}"> @endpush
  @push('scripts') <script src="{{ asset('js/...') }}" defer></script> @endpush
- Never override global layout selectors (body, .sidebar, .topbar, .card, .btn). Prefix all new CSS classes per page (e.g., .login-*, .reg-*, .dash-*, .prof-*).
- Reuse existing CSS variables from public/css/app.css: --brand-50 (#eef2ff), --brand-100 (#e0e7ff), --brand-600 (#4f46e5), --brand-700 (#4338ca), --bg-page (#f8fafc), --bg-surface (#ffffff), --bg-subtle (#f1f5f9), --border-color (#e2e8f0), --border-strong (#cbd5e1), --text-primary (#0f172a), --text-secondary (#475569), --text-muted (#64748b), --success-bg/text, --danger-bg/text, --warning-bg/text, --radius-sm/md/lg.
- Reuse existing classes from public/css/app.css: .btn, .btn-primary, .btn-secondary, .btn-danger, .btn-block, .form-stack, .form-group, .form-label, .form-control, .form-error, .grid, .grid-2, .grid-3, .grid-4, .span-2, .text-muted, .stat-label, .stat-value.
- Existing Blade components: <x-page-header title="..." subtitle="..."> (with <x-slot:actions>), <x-card title="...">, <x-badge variant="neutral|brand|success|warning|danger">.
- Existing named routes ONLY: dashboard, login, register, logout, profile.show, directory.index, directory.show, announcements.index, announcements.create, announcements.show, documents.index, documents.create, admin.index.
- Security & WCAG: Escape all output with {{ $var }} (never {!! !!}), include @csrf, @error('field'), old('field'), semantic HTML, <label for="...">, aria-label on icon buttons, and wrap JS in DOMContentLoaded.
- Make every view work immediately with realistic fallback sample data using ?? when backend variables are not yet passed.

GENERATE THESE 12 COMPLETE FILES (clearly labeled with file paths):
1. resources/views/auth/login.blade.php + public/css/auth/login.css + public/js/auth/login.js
   - Extends layouts.guest. Email, password with show/hide eye toggle, remember-me checkbox, client-side JS validation, @error display, link to route('register').
2. resources/views/auth/register.blade.php + public/css/auth/register.css + public/js/auth/register.js
   - Extends layouts.guest. Fields: name, email, department_id dropdown ($departments fallback list), job_title, password, password_confirmation. JS password strength meter + live confirm-password match check. Link to route('login').
3. resources/views/dashboard/index.blade.php + public/css/dashboard/index.css + public/js/dashboard/index.js
   - Extends layouts.app. Uses <x-page-header>. 4 KPI stat cards ($stats), Pinned & Latest Announcements widget ($pinnedAnnouncements with links to route('announcements.show', $id)), Recent Documents quick-download widget ($recentDocuments), and Quick Actions card. Add subtle JS greeting based on time of day.
4. resources/views/profile/show.blade.php + public/css/profile/show.css + public/js/profile/show.js
   - Extends layouts.app. Uses <x-page-header>. Two-column layout: Profile Info edit form (name, job_title, phone, office_location, bio) and Change Password form (current_password, password, password_confirmation) with client-side JS validation and password visibility toggles.
```

---

### Member 2 — Employee Directory & Staff Profiles
**Copy-Paste Prompt:**

```text
You are building the frontend for "TeamBoard", a Laravel intranet web app (CENP6310).
STRICT TECH RULES:
- Use Laravel Blade templates, PURE HTML5, PURE CSS3, and VANILLA JavaScript ONLY.
- DO NOT use Tailwind CSS, Bootstrap, jQuery, Alpine.js, Vue, React, or Vite/npm.
- Every Blade view MUST have its own unique CSS file and unique JS file loaded via:
  @push('styles') <link rel="stylesheet" href="{{ asset('css/...') }}"> @endpush
  @push('scripts') <script src="{{ asset('js/...') }}" defer></script> @endpush
- Never override global layout selectors (body, .sidebar, .topbar, .card, .btn). Prefix all new CSS classes per page (e.g., .dir-index-* and .dir-show-*).
- Reuse existing CSS variables from public/css/app.css: --brand-50 (#eef2ff), --brand-100 (#e0e7ff), --brand-600 (#4f46e5), --brand-700 (#4338ca), --bg-page (#f8fafc), --bg-surface (#ffffff), --bg-subtle (#f1f5f9), --border-color (#e2e8f0), --border-strong (#cbd5e1), --text-primary (#0f172a), --text-secondary (#475569), --text-muted (#64748b), --success-bg/text, --radius-sm/md/lg.
- Reuse existing classes from public/css/app.css: .btn, .btn-primary, .btn-secondary, .form-control, .grid, .grid-2, .grid-3, .text-muted.
- Existing Blade components: <x-page-header title="..." subtitle="..."> (with <x-slot:actions>), <x-card title="...">, <x-badge variant="neutral|brand|success|warning|danger">.
- Existing named routes ONLY: dashboard, directory.index, directory.show (takes ['id' => ...]), announcements.show (takes ['id' => ...]).
- Security & WCAG: Escape all output with {{ $var }}, semantic HTML, <label for="...">, aria-label on buttons, keyboard accessible, wrap JS in DOMContentLoaded.
- Make every view render cleanly right now with realistic fallback sample data (6 sample employees across Engineering, HR, Finance, IT) when $employees / $employee are not yet passed from the backend.

GENERATE THESE 6 COMPLETE FILES (clearly labeled with file paths):
1. resources/views/directory/index.blade.php + public/css/directory/index.css + public/js/directory/index.js
   - Extends layouts.app. Uses <x-page-header>.
   - Filter toolbar: search input (name/email/title), Department dropdown ($departments), Sort dropdown (Name A-Z, Name Z-A, Department), and Grid/List view toggle buttons persisted in localStorage.
   - Live client-side JS filtering + sorting across the rendered employee cards (works immediately even before backend filtering is wired) plus clean empty-state message when 0 matches.
   - Each employee card shows avatar initials circle, full name, job title, department <x-badge variant="brand">, email, phone, and "View Profile" link to route('directory.show', $emp->id).
   - Safe pagination placeholder: @if (isset($employees) && method_exists($employees, 'links')) {{ $employees->links() }} @endif.
2. resources/views/directory/show.blade.php + public/css/directory/show.css + public/js/directory/show.js
   - Extends layouts.app. Uses <x-page-header> with "Back to Directory" button.
   - Profile hero card: large initials avatar, full name, job title, department & role badges.
   - Contact card: email, phone, office location, each with a vanilla JS "Copy" button using navigator.clipboard with accessible "Copied!" visual feedback.
   - Bio / About section and a "Recent Announcements by This Staff Member" card linking to route('announcements.show', $id).
```

---

### Member 3 — Announcements / Notice Board
**Copy-Paste Prompt:**

```text
You are building the frontend for "TeamBoard", a Laravel intranet web app (CENP6310).
STRICT TECH RULES:
- Use Laravel Blade templates, PURE HTML5, PURE CSS3, and VANILLA JavaScript ONLY.
- DO NOT use Tailwind CSS, Bootstrap, jQuery, Alpine.js, Vue, React, or Vite/npm.
- Every Blade view MUST have its own unique CSS file and unique JS file loaded via:
  @push('styles') <link rel="stylesheet" href="{{ asset('css/...') }}"> @endpush
  @push('scripts') <script src="{{ asset('js/...') }}" defer></script> @endpush
- Never override global layout selectors (body, .sidebar, .topbar, .card, .btn). Prefix all new CSS classes per page (.ann-index-*, .ann-show-*, .ann-create-*, .ann-edit-*).
- Reuse existing CSS variables from public/css/app.css: --brand-50 (#eef2ff), --brand-600 (#4f46e5), --brand-700 (#4338ca), --bg-page (#f8fafc), --bg-surface (#ffffff), --border-color (#e2e8f0), --border-strong (#cbd5e1), --text-primary (#0f172a), --text-secondary (#475569), --text-muted (#64748b), --warning-bg/border/text, --danger-bg/border/text, --success-bg/border/text, --radius-sm/md/lg.
- Reuse existing classes from public/css/app.css: .btn, .btn-primary, .btn-secondary, .btn-danger, .form-stack, .form-group, .form-label, .form-control, .form-error, .grid, .text-muted.
- Existing Blade components: <x-page-header title="..." subtitle="..."> (with <x-slot:actions>), <x-card title="...">, <x-badge variant="neutral|brand|success|warning|danger">.
- Global JS helper available: window.TeamBoard.csrfFetch(url, options) (already sends X-CSRF-TOKEN header).
- Existing named routes ONLY: announcements.index, announcements.create, announcements.show (['id' => ...]), announcements.edit (['id' => ...]), directory.show (['id' => ...]). For POST/PUT/DELETE form actions not yet registered, use action="{{ url('/announcements') }}" / url('/announcements/'.$id) with @csrf and @method('PUT')/@method('DELETE').
- Security & WCAG: Escape all output with {{ $var }}, include @csrf, @error('field'), old('field'), semantic HTML, keyboard-accessible modal (Escape key closes it), wrap JS in DOMContentLoaded.
- Make every view render cleanly right now with realistic fallback sample data when backend variables are not yet passed.

GENERATE THESE 12 COMPLETE FILES (clearly labeled with file paths):
1. resources/views/announcements/index.blade.php + public/css/announcements/index.css + public/js/announcements/index.js
   - Extends layouts.app. Filter bar (search input, category pills: All, General, HR, IT, Events, Urgent, and department dropdown) with live vanilla JS filtering.
   - Highlighted "Pinned / Urgent" announcements section at top, followed by the main notice feed cards (title, priority/category badges, excerpt, author, date, "Read more" link) and empty state.
2. resources/views/announcements/show.blade.php + public/css/announcements/show.css + public/js/announcements/show.js
   - Extends layouts.app. Full notice header (title, priority/category badges, author, department, published & expiry dates), formatted body, Edit button (route('announcements.edit', $id)), Delete button opening a pure HTML/CSS/JS accessible confirmation modal, and an interactive "Acknowledge / Mark as Read" button using window.TeamBoard.csrfFetch() with graceful UI toggle.
3. resources/views/announcements/create.blade.php + public/css/announcements/create.css + public/js/announcements/create.js
   - Extends layouts.app. Form fields: title, category, department_id (or Company-Wide), priority (normal/high/urgent), is_pinned checkbox, expires_at date, body textarea. Vanilla JS client-side validation + live character counters for title (max 150) and body (min 20).
4. resources/views/announcements/edit.blade.php + public/css/announcements/edit.css + public/js/announcements/edit.js
   - Extends layouts.app. Pre-filled edit form using old('field', $announcement->field ?? '...') with @method('PUT'), same vanilla JS validation and character counters, plus "Cancel" link back to route('announcements.show', $id).
```

---

### Member 4 — Shared Documents, Admin Panel & Error Pages
**Copy-Paste Prompt:**

```text
You are building the frontend for "TeamBoard", a Laravel intranet web app (CENP6310).
STRICT TECH RULES:
- Use Laravel Blade templates, PURE HTML5, PURE CSS3, and VANILLA JavaScript ONLY.
- DO NOT use Tailwind CSS, Bootstrap, jQuery, Alpine.js, Vue, React, or Vite/npm.
- Every Blade view MUST have its own unique CSS file and unique JS file loaded via:
  @push('styles') <link rel="stylesheet" href="{{ asset('css/...') }}"> @endpush
  @push('scripts') <script src="{{ asset('js/...') }}" defer></script> @endpush
- Never override global layout selectors (body, .sidebar, .topbar, .card, .btn). Prefix all new CSS classes per page (.doc-index-*, .doc-create-*, .admin-index-*, .err-404-*, .err-403-*).
- Reuse existing CSS variables from public/css/app.css: --brand-50 (#eef2ff), --brand-600 (#4f46e5), --brand-700 (#4338ca), --bg-page (#f8fafc), --bg-surface (#ffffff), --bg-subtle (#f1f5f9), --border-color (#e2e8f0), --border-strong (#cbd5e1), --text-primary (#0f172a), --text-secondary (#475569), --text-muted (#64748b), --success-bg/text, --danger-bg/text, --warning-bg/text, --radius-sm/md/lg.
- Reuse existing classes from public/css/app.css: .btn, .btn-primary, .btn-secondary, .btn-danger, .form-stack, .form-group, .form-label, .form-control, .form-error, .grid, .grid-2, .grid-4, .table-wrap, .table, .stat-label, .stat-value, .text-muted.
- Existing Blade components: <x-page-header title="..." subtitle="..."> (with <x-slot:actions>), <x-card title="..." :padding="false">, <x-badge variant="neutral|brand|success|warning|danger">.
- Existing named routes ONLY: dashboard, documents.index, documents.create, admin.index, login. For POST/PUT/DELETE actions not yet registered, use url('/documents'), url('/admin/departments'), url('/admin/users/'.$id.'/role') with @csrf and @method(...).
- Security & WCAG: Escape all output with {{ $var }}, include @csrf, @error('field'), old('field'), semantic HTML, keyboard-accessible modal (Escape closes it), wrap JS in DOMContentLoaded.
- Make every view render cleanly right now with realistic fallback sample data when backend variables are not yet passed.

GENERATE THESE 15 COMPLETE FILES (clearly labeled with file paths):
1. resources/views/documents/index.blade.php + public/css/documents/index.css + public/js/documents/index.js
   - Extends layouts.app. Search bar + category filter pills (All, Policies, Forms, Handbooks, Reports, Templates) with live vanilla JS filtering.
   - Responsive .table inside <x-card :padding="false"> showing color-coded file type badge (PDF, DOCX, XLSX, PNG), title, category badge, file size, uploader, upload date, Download link, and Delete button opening a pure HTML/CSS/JS confirmation modal.
2. resources/views/documents/create.blade.php + public/css/documents/create.css + public/js/documents/create.js
   - Extends layouts.app. Form with enctype="multipart/form-data": title, category, department_id, description, and file input.
   - Pure CSS + vanilla JS drag-and-drop upload dropzone that highlights on dragover, previews selected filename + formatted size + clear button, and validates allowed extensions (.pdf, .docx, .xlsx, .pptx, .png, .jpg) and max size (10 MB) before submit.
3. resources/views/admin/index.blade.php + public/css/admin/index.css + public/js/admin/index.js
   - Extends layouts.app. 4 summary stat cards (Total Users, Departments, Storage Used, System Health).
   - Pure HTML/CSS/JS accessible tab switcher between "Departments" (list table + "Add Department" form with JS validation) and "Staff Roles" (table with role <select> Employee/Manager/Admin + Save button).
4. resources/views/errors/404.blade.php + public/css/errors/404.css + public/js/errors/404.js
   - Standalone clean HTML page loading {{ asset('css/app.css') }} and {{ asset('css/errors/404.css') }}. Branded TeamBoard 404 Not Found card with "Back to Dashboard" (route('dashboard')) and JS "Go Back" button.
5. resources/views/errors/403.blade.php + public/css/errors/403.css + public/js/errors/403.js
   - Standalone clean HTML page loading {{ asset('css/app.css') }} and {{ asset('css/errors/403.css') }}. Branded TeamBoard 403 Access Denied card explaining insufficient permissions with "Back to Dashboard" and "Sign In" buttons.
```
