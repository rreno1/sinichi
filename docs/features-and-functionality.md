# Finichi Hotel Booking System - Features and Functionality

This document describes the full technical behavior of the Finichi MVP. It is written for developers who need to understand how the native frontend, Laravel API, database models, route protection, and external email integration work together.

## 1. System Architecture

Finichi is split into two separate application folders:

| Layer | Path | Purpose |
| --- | --- | --- |
| Frontend | `finichi/` | Native HTML, CSS, and JavaScript staff panel. |
| Backend | `binichi/` | Laravel API, database models, validation, authentication, and tests. |

The frontend talks to the backend through JSON API calls. The API base URL is configured in `finichi/assets/js/shared/config.js:1`, defaulting to `http://127.0.0.1:8000/api`.

The backend exposes routes in `binichi/routes/api.php`. Public login is defined at `binichi/routes/api.php:11`. Staff-protected routes are grouped at `binichi/routes/api.php:13`, and admin-only routes are grouped at `binichi/routes/api.php:29`.

Middleware aliases are registered in `binichi/bootstrap/app.php:14-18`, mapping:

- `admin` to `App\Http\Middleware\AdminOnly`
- `staff` to `App\Http\Middleware\StaffOnly`

## 2. Frontend Shared Utilities

### API Request Wrapper

File: `finichi/assets/js/shared/api.js`

The frontend uses one shared `request()` helper for all API calls.

Key references:

- `request()` starts at `finichi/assets/js/shared/api.js:4`.
- `fetch()` uses `API_BASE` and the supplied path at `finichi/assets/js/shared/api.js:5`.
- JSON headers and Bearer token headers are built at `finichi/assets/js/shared/api.js:7-11`.
- Failed responses are converted into JavaScript errors at `finichi/assets/js/shared/api.js:17-21`.
- Paginated and non-paginated response lists are normalized by `listFrom()` at `finichi/assets/js/shared/api.js:26`.
- Display helpers are defined in `formatMoney()`, `formatStay()`, `formatDate()`, and `formatLabel()` at `finichi/assets/js/shared/api.js:33-64`.
- `escapeHtml()` prevents unsafe HTML rendering when inserting dynamic values into templates at `finichi/assets/js/shared/api.js:66`.

Flow:

1. A page script calls `request('/some-endpoint')`.
2. `request()` attaches JSON headers and `Authorization: Bearer <token>` if a token exists.
3. The Laravel API returns JSON.
4. If the response is not successful, `request()` throws an error message.
5. Page scripts catch the error and display it in the page message container.

### Session Storage

File: `finichi/assets/js/shared/session.js`

Key references:

- Token key is `finichi.token` at `finichi/assets/js/shared/session.js:1`.
- `getToken()` reads from `localStorage` at `finichi/assets/js/shared/session.js:3`.
- `setToken()` writes or removes the token at `finichi/assets/js/shared/session.js:7`.
- `clearToken()` removes the token at `finichi/assets/js/shared/session.js:15`.

Flow:

1. Login succeeds.
2. Token is stored in `localStorage`.
3. Later API calls include the token automatically.
4. Logout or failed `/me` clears the token.

### Authentication Helpers

File: `finichi/assets/js/shared/auth.js`

Key references:

- `currentUser()` validates the active token through `/me` at `finichi/assets/js/shared/auth.js:4-15`.
- `login()` posts credentials to `/login` at `finichi/assets/js/shared/auth.js:18-26`.
- `logout()` posts to `/logout` and clears the local token at `finichi/assets/js/shared/auth.js:29-34`.
- `requireUser()` redirects guests to login at `finichi/assets/js/shared/auth.js:37-45`.
- `requireUser({ admin: true })` redirects non-admin users away from admin pages at `finichi/assets/js/shared/auth.js:47-50`.

Flow:

1. Protected pages call `requireUser()` during boot.
2. `requireUser()` calls `/me`.
3. If the token is missing or invalid, the user is sent to `login.html`.
4. If an admin-only page is opened by a front desk user, the user is sent to `index.html`.

### Shared Shell Navigation

File: `finichi/assets/js/shared/layout.js`

Key references:

- `roleLabel()` maps the authenticated role to display text at `finichi/assets/js/shared/layout.js:3`.
- `renderShell()` builds the shared top navigation at `finichi/assets/js/shared/layout.js:8`.
- Page definitions and admin-only menu markers are declared at `finichi/assets/js/shared/layout.js:9-15`.
- Admin-only links are hidden for non-admin users at `finichi/assets/js/shared/layout.js:17-19`.

Flow:

1. A page loads the authenticated user.
2. The page calls `renderShell({ active: 'pageName', user })`.
3. The shell displays navigation and hides admin-only links for front desk users.

## 3. Authentication Feature

### Frontend Login Page

Files:

- `finichi/login.html`
- `finichi/assets/js/pages/login.js`

Key references:

- Login form markup is in `finichi/login.html:18-28`.
- Email field starts at `finichi/login.html:19`.
- Password field starts at `finichi/login.html:23`.
- Message container is at `finichi/login.html:29`.
- `login.js` checks if a user is already logged in at `finichi/assets/js/pages/login.js:11-16`.
- Form submission is handled at `finichi/assets/js/pages/login.js:18-26`.

Flow:

1. User opens `login.html`.
2. `currentUser()` checks whether an existing token is valid.
3. If valid, the user is redirected to `index.html`.
4. If not logged in, user submits email and password.
5. `login()` posts credentials to `/api/login`.
6. Token is saved in `localStorage`.
7. User is redirected to the dashboard.

### Backend Login API

Files:

- `binichi/routes/api.php`
- `binichi/app/Http/Controllers/Api/AuthController.php`
- `binichi/app/Models/User.php`

Key references:

- Login route is `POST /api/login` at `binichi/routes/api.php:11`.
- `AuthController::login()` starts at `binichi/app/Http/Controllers/Api/AuthController.php:14`.
- Login validates `email` and `password` at `binichi/app/Http/Controllers/Api/AuthController.php:16-19`.
- User lookup is done at `binichi/app/Http/Controllers/Api/AuthController.php:21`.
- Password check and invalid credential response are handled at `binichi/app/Http/Controllers/Api/AuthController.php:23-27`.
- Staff-panel role restriction is enforced at `binichi/app/Http/Controllers/Api/AuthController.php:30-34`.
- Existing tokens are deleted and a new Sanctum token is created at `binichi/app/Http/Controllers/Api/AuthController.php:37-38`.
- Login response returns user, token, and token type at `binichi/app/Http/Controllers/Api/AuthController.php:40-45`.
- User passwords and remember tokens are hidden by the model at `binichi/app/Models/User.php:16`.
- User password is automatically hashed through the model cast at `binichi/app/Models/User.php:31`.

Flow:

1. API receives email and password.
2. Laravel validates required fields.
3. User is fetched by email.
4. Password hash is checked.
5. Role must be either `admin` or `frontdesk`.
6. Old tokens are deleted.
7. A new Sanctum token is created and returned.

### Current User and Logout

Key references:

- `/api/me` route is defined at `binichi/routes/api.php:14`.
- `/api/logout` route is defined at `binichi/routes/api.php:15`.
- `AuthController::me()` returns the authenticated user at `binichi/app/Http/Controllers/Api/AuthController.php:48-52`.
- `AuthController::logout()` deletes the current access token at `binichi/app/Http/Controllers/Api/AuthController.php:55-61`.

Flow:

1. Frontend calls `/me` to validate the token.
2. Backend returns the authenticated user.
3. On logout, frontend calls `/logout`.
4. Backend deletes the active Sanctum token.
5. Frontend clears local storage and redirects to login.

## 4. Authorization and Security

### Staff Route Protection

File: `binichi/app/Http/Middleware/StaffOnly.php`

Key references:

- `StaffOnly` middleware starts at `binichi/app/Http/Middleware/StaffOnly.php:9`.
- The middleware checks for authenticated users with `admin` or `frontdesk` role at `binichi/app/Http/Middleware/StaffOnly.php:13-20`.
- Staff routes are grouped in `binichi/routes/api.php:13-27`.

Protected staff functionality:

- Current user
- Logout
- Bookings list/create/show/update/check-in/check-out
- Active room list/show
- Payment list/update

### Admin Route Protection

File: `binichi/app/Http/Middleware/AdminOnly.php`

Key references:

- `AdminOnly` middleware starts at `binichi/app/Http/Middleware/AdminOnly.php:9`.
- The middleware requires role `admin` at `binichi/app/Http/Middleware/AdminOnly.php:13-18`.
- Admin routes are grouped in `binichi/routes/api.php:29-31`.

Protected admin functionality:

- User CRUD
- Room CRUD

### Data Protection

Key references:

- `User` model hides `password` and `remember_token` at `binichi/app/Models/User.php:16`.
- `User` model uses Sanctum tokens at `binichi/app/Models/User.php:20`.
- `User` model uses soft deletes at `binichi/app/Models/User.php:20`.
- `Room` model uses soft deletes at `binichi/app/Models/Room.php:11`.
- CORS API paths are configured in `binichi/config/cors.php:5`.

## 5. Dashboard Feature

### Frontend Dashboard

Files:

- `finichi/index.html`
- `finichi/assets/js/pages/dashboard.js`

Key references:

- Dashboard stats container is at `finichi/index.html:23`.
- Room list section is at `finichi/index.html:26-31`.
- Reservation list section is at `finichi/index.html:33-38`.
- `dashboard.js` requires an authenticated user at `finichi/assets/js/pages/dashboard.js:64-65`.
- Shared navigation is rendered at `finichi/assets/js/pages/dashboard.js:68`.
- Logout action is attached at `finichi/assets/js/pages/dashboard.js:69-72`.
- Dashboard loads rooms and bookings in parallel at `finichi/assets/js/pages/dashboard.js:74-77`.
- It builds room, reservation, and check-in metric cards at `finichi/assets/js/pages/dashboard.js:80-85`.
- Admin users also get a staff-user count from `/admin/users` at `finichi/assets/js/pages/dashboard.js:87-89`.
- Dashboard content is rendered at `finichi/assets/js/pages/dashboard.js:92-94`.

Flow:

1. User opens `index.html`.
2. Page calls `requireUser()`.
3. Page fetches `/rooms` and `/bookings`.
4. If user is admin, page also fetches `/admin/users`.
5. UI renders counts and recent room/booking cards.

## 6. Room Inventory Feature

Rooms have two API surfaces:

- Staff can read active rooms through `/api/rooms`.
- Admins can fully manage rooms through `/api/admin/rooms`.

### Public Staff Room List

Files:

- `binichi/routes/api.php`
- `binichi/app/Http/Controllers/Api/RoomController.php`

Key references:

- Staff room index route is `GET /api/rooms` at `binichi/routes/api.php:24`.
- Staff room show route is `GET /api/rooms/{room}` at `binichi/routes/api.php:25`.
- Staff `RoomController::index()` starts at `binichi/app/Http/Controllers/Api/RoomController.php:11`.
- Staff room list filters to active rooms at `binichi/app/Http/Controllers/Api/RoomController.php:14-16`.
- Staff `RoomController::show()` starts at `binichi/app/Http/Controllers/Api/RoomController.php:21`.
- Inactive rooms return 404 at `binichi/app/Http/Controllers/Api/RoomController.php:23`.

Flow:

1. Frontend requests `/rooms`.
2. Backend returns only rooms where `is_active` is true.
3. Inactive rooms are hidden from staff booking workflows.

### Admin Room Management

Files:

- `finichi/rooms.html`
- `finichi/assets/js/pages/rooms.js`
- `binichi/app/Http/Controllers/Api/Admin/RoomController.php`

Key frontend references:

- Room management page layout starts at `finichi/rooms.html:24`.
- Room form is declared at `finichi/rooms.html:30-47`.
- Room list container is at `finichi/rooms.html:54`.
- Delete confirmation dialog is at `finichi/rooms.html:58-72`.
- `rooms.js` stores page element references at `finichi/assets/js/pages/rooms.js:5-18`.
- `roomCard()` renders room cards and edit/delete actions at `finichi/assets/js/pages/rooms.js:28-51`.
- `populateForm()` fills the create/edit form at `finichi/assets/js/pages/rooms.js:54-63`.
- `loadRooms()` fetches `/admin/rooms` for admins at `finichi/assets/js/pages/rooms.js:66-69`.
- `openDeleteRoomDialog()` opens the confirmation modal at `finichi/assets/js/pages/rooms.js:72-75`.
- Admin page guard uses `requireUser({ admin: true })` at `finichi/assets/js/pages/rooms.js:78-79`.
- Create/update submit handler starts at `finichi/assets/js/pages/rooms.js:96`.
- Create/update API call is made at `finichi/assets/js/pages/rooms.js:104-107`.
- Delete submit handler starts at `finichi/assets/js/pages/rooms.js:129`.
- Delete API call is made at `finichi/assets/js/pages/rooms.js:139`.
- Edit/delete button delegation starts at `finichi/assets/js/pages/rooms.js:149`.

Key backend references:

- Admin room routes are registered by `Route::apiResource('rooms', ...)` at `binichi/routes/api.php:31`.
- Admin `RoomController::index()` starts at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:13`.
- Admin index paginates rooms with booking counts at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:16`.
- `store()` starts at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:20`.
- Store validation rules are at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:22-31`.
- Room create response is at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:33-37`.
- `show()` starts at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:40`.
- `update()` starts at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:47`.
- Update validation rules are at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:49-58`.
- `destroy()` starts at `binichi/app/Http/Controllers/Api/Admin/RoomController.php:67`.

Flow:

1. Admin opens `rooms.html`.
2. Frontend confirms admin role.
3. Frontend fetches `/admin/rooms`.
4. Admin can create a room by submitting the form.
5. Admin can click Edit, which fills the same form.
6. Admin can click Delete, which opens a confirmation modal.
7. Confirming delete sends `DELETE /api/admin/rooms/{id}`.
8. Backend soft-deletes the room through the `Room` model.
9. Frontend reloads the list.

### Room Model and Schema

Key references:

- Room fillable fields are defined at `binichi/app/Models/Room.php:13-21`.
- Room casts are defined at `binichi/app/Models/Room.php:23-29`.
- Room-to-bookings relationship is at `binichi/app/Models/Room.php:32-35`.
- Rooms table migration starts at `binichi/database/migrations/2026_05_07_000000_create_rooms_table.php:11`.
- Room `name` and unique `code` columns are at `binichi/database/migrations/2026_05_07_000000_create_rooms_table.php:13-14`.
- Room price, capacity, total units, active flag, and soft deletes are defined at `binichi/database/migrations/2026_05_07_000000_create_rooms_table.php:16-21`.

## 7. Booking Creation Feature

### Frontend Booking Form

Files:

- `finichi/booking.html`
- `finichi/assets/js/pages/booking.js`

Key HTML references:

- Booking form starts at `finichi/booking.html:29`.
- Room and guest count fields are at `finichi/booking.html:31-32`.
- Check-in/check-out fields are at `finichi/booking.html:35-36`.
- Guest name and phone fields are at `finichi/booking.html:39-40`.
- Guest email and payment method are at `finichi/booking.html:43-51`.
- Special requests field is at `finichi/booking.html:53`.
- Preview panel starts at `finichi/booking.html:60`.
- Preview container is at `finichi/booking.html:64`.

Key JS references:

- `booking.js` requires authenticated staff at `finichi/assets/js/pages/booking.js:67-68`.
- Shell is rendered at `finichi/assets/js/pages/booking.js:71`.
- Rooms are fetched from `/rooms` at `finichi/assets/js/pages/booking.js:77`.
- Room preview recalculates on change/input events at `finichi/assets/js/pages/booking.js:84`.
- Form submission starts at `finichi/assets/js/pages/booking.js:86`.
- Booking API call is made to `/bookings` at `finichi/assets/js/pages/booking.js:91-94`.
- Successful booking redirects to `bookings.html` at `finichi/assets/js/pages/booking.js:99`.

Flow:

1. Staff opens `booking.html`.
2. Page loads active rooms from `/rooms`.
3. Staff selects room, dates, guest count, guest info, payment method, and optional notes.
4. Preview calculates nights and total estimate.
5. Submit sends `POST /api/bookings`.
6. On success, the user is redirected to the reservations page.

### Backend Booking Creation

Files:

- `binichi/routes/api.php`
- `binichi/app/Http/Controllers/Api/BookingController.php`
- `binichi/app/Models/Booking.php`
- `binichi/app/Models/Payment.php`

Key route references:

- Booking index route is at `binichi/routes/api.php:17`.
- Booking store route is at `binichi/routes/api.php:18`.
- Booking show route is at `binichi/routes/api.php:19`.
- Booking update route is at `binichi/routes/api.php:20`.

Key controller references:

- `BookingController::store()` starts at `binichi/app/Http/Controllers/Api/BookingController.php:32`.
- Booking validation rules are at `binichi/app/Http/Controllers/Api/BookingController.php:34-45`.
- Active room lookup is at `binichi/app/Http/Controllers/Api/BookingController.php:47`.
- Capacity validation is at `binichi/app/Http/Controllers/Api/BookingController.php:49-53`.
- Date parsing and nights calculation are at `binichi/app/Http/Controllers/Api/BookingController.php:55-57`.
- Availability conflict query is at `binichi/app/Http/Controllers/Api/BookingController.php:59-65`.
- Sold-out response is at `binichi/app/Http/Controllers/Api/BookingController.php:67-71`.
- Total amount calculation is at `binichi/app/Http/Controllers/Api/BookingController.php:74`.
- Database transaction starts at `binichi/app/Http/Controllers/Api/BookingController.php:76`.
- Booking record creation is at `binichi/app/Http/Controllers/Api/BookingController.php:77-91`.
- Pending payment record creation is at `binichi/app/Http/Controllers/Api/BookingController.php:93-99`.
- Confirmation email is triggered at `binichi/app/Http/Controllers/Api/BookingController.php:104`.
- Created response with notification metadata is at `binichi/app/Http/Controllers/Api/BookingController.php:114-118`.

Flow:

1. Backend validates room, dates, guest count, guest contact, special requests, and payment method.
2. Backend confirms the room exists and is active.
3. Backend rejects guest counts above room capacity.
4. Backend calculates number of nights and total amount.
5. Backend checks conflicting reserved or checked-in bookings for the same room/date range.
6. If all units are booked, backend returns `422`.
7. Backend creates the booking and pending payment in one database transaction.
8. Backend attempts to send a guest confirmation email.
9. Backend returns the booking, payment, room, creator, and email notification metadata.

### Booking Model and Schema

Key references:

- Booking statuses are defined at `binichi/app/Models/Booking.php:13-16`.
- Booking fillable fields are at `binichi/app/Models/Booking.php:18-32`.
- Auto-reference generation starts at `binichi/app/Models/Booking.php:35`.
- `generateReferenceCode()` starts at `binichi/app/Models/Booking.php:44`.
- Booking casts are defined at `binichi/app/Models/Booking.php:53-61`.
- Booking belongs to user at `binichi/app/Models/Booking.php:64-67`.
- Booking creator alias is at `binichi/app/Models/Booking.php:69-72`.
- Booking belongs to room at `binichi/app/Models/Booking.php:74-77`.
- Booking has one payment at `binichi/app/Models/Booking.php:79-82`.
- Bookings table migration starts at `binichi/database/migrations/2026_05_07_000001_create_bookings_table.php:11`.
- Booking reference, user, room, guest info, dates, total, statuses, and timestamps are defined at `binichi/database/migrations/2026_05_07_000001_create_bookings_table.php:13-27`.

## 8. Reservation Management Feature

### Reservations List

Files:

- `finichi/bookings.html`
- `finichi/assets/js/pages/bookings.js`
- `binichi/app/Http/Controllers/Api/BookingController.php`

Key frontend references:

- Reservations table markup starts at `finichi/bookings.html:28`.
- Table body target is at `finichi/bookings.html:39`.
- `bookings.js` keeps the bookings list state at `finichi/assets/js/pages/bookings.js:30`.
- `actionButtons()` decides which actions are available per booking at `finichi/assets/js/pages/bookings.js:52`.
- `renderRow()` renders each table row at `finichi/assets/js/pages/bookings.js:71`.
- `loadBookings()` fetches `/bookings` at `finichi/assets/js/pages/bookings.js:136-140`.

Key backend references:

- `BookingController::index()` starts at `binichi/app/Http/Controllers/Api/BookingController.php:20`.
- Index eager-loads room, payment, and creator at `binichi/app/Http/Controllers/Api/BookingController.php:22-25`.

Flow:

1. Staff opens `bookings.html`.
2. Frontend fetches `/bookings`.
3. Backend returns reservations with room, payment, and creator relationships.
4. Frontend renders rows with guest, room, stay, booking status, payment status, and actions.

### Booking Details Modal

Key references:

- Details dialog markup is at `finichi/bookings.html:43-52`.
- `showBookingDetails()` starts at `finichi/assets/js/pages/bookings.js:100`.
- Modal opens at `finichi/assets/js/pages/bookings.js:117`.
- View button handling starts at `finichi/assets/js/pages/bookings.js:248`.

Flow:

1. User clicks View.
2. Frontend finds the booking in local state.
3. Frontend fills the details dialog with guest, stay, room, payment, and special request information.
4. Dialog opens without another API request.

### Check-In and Check-Out

Key route references:

- Check-in route is `POST /api/bookings/{booking}/check-in` at `binichi/routes/api.php:21`.
- Check-out route is `POST /api/bookings/{booking}/check-out` at `binichi/routes/api.php:22`.

Key frontend references:

- Confirmation dialog markup is at `finichi/bookings.html:78-92`.
- Confirmation dialog setup is handled by `showBookingConfirmDialog()` at `finichi/assets/js/pages/bookings.js:128-133`.
- Confirmation close/cancel handlers are at `finichi/assets/js/pages/bookings.js:162-172`.
- Confirmation submit handler starts at `finichi/assets/js/pages/bookings.js:194`.
- Confirmed action request is sent at `finichi/assets/js/pages/bookings.js:205`.
- Check-in click handler starts at `finichi/assets/js/pages/bookings.js:218`.
- Check-out click handler starts at `finichi/assets/js/pages/bookings.js:233`.

Key backend references:

- `BookingController::checkIn()` starts at `binichi/app/Http/Controllers/Api/BookingController.php:231`.
- Check-in rejects cancelled or checked-out bookings at `binichi/app/Http/Controllers/Api/BookingController.php:233-237`.
- Check-in updates status and timestamp at `binichi/app/Http/Controllers/Api/BookingController.php:239-242`.
- `BookingController::checkOut()` starts at `binichi/app/Http/Controllers/Api/BookingController.php:250`.
- Check-out only allows bookings currently checked in at `binichi/app/Http/Controllers/Api/BookingController.php:252-256`.
- Check-out updates status and timestamp at `binichi/app/Http/Controllers/Api/BookingController.php:258-261`.

Flow:

1. Staff clicks Check in or Check out.
2. Frontend opens a confirmation modal.
3. User confirms the action.
4. Frontend sends a `POST` request to the correct action endpoint.
5. Backend validates the status transition.
6. Backend updates booking status and timestamps.
7. Frontend reloads the reservations table.

### Generic Booking Status Update

Key references:

- Patch route is `PATCH /api/bookings/{booking}` at `binichi/routes/api.php:20`.
- `BookingController::update()` starts at `binichi/app/Http/Controllers/Api/BookingController.php:207`.
- Status validation is at `binichi/app/Http/Controllers/Api/BookingController.php:209-211`.
- Checked-in and checked-out timestamps are applied at `binichi/app/Http/Controllers/Api/BookingController.php:214-222`.
- Booking update response is at `binichi/app/Http/Controllers/Api/BookingController.php:226-229`.

## 9. Payment Feature

Payments are created automatically when a booking is created. Staff can then mark pending payments as paid from the reservations page.

### Frontend Payment Modal

Files:

- `finichi/bookings.html`
- `finichi/assets/js/pages/bookings.js`

Key references:

- Payment dialog markup is at `finichi/bookings.html:54-76`.
- Payment method select is at `finichi/bookings.html:64-71`.
- `showPaymentDialog()` starts at `finichi/assets/js/pages/bookings.js:120`.
- Payment modal opens at `finichi/assets/js/pages/bookings.js:125`.
- Payment form submit handler starts at `finichi/assets/js/pages/bookings.js:174`.
- Payment update request is sent to `/payments/{id}` at `finichi/assets/js/pages/bookings.js:179-185`.
- Pay button handling starts at `finichi/assets/js/pages/bookings.js:255`.

Flow:

1. Staff clicks Pay for an unpaid booking.
2. Frontend opens the payment modal.
3. Staff chooses payment method.
4. Submit sends `PATCH /api/payments/{payment}` with status `paid`.
5. Backend updates payment status, paid timestamp, and reference number.
6. Frontend reloads reservations.

### Backend Payment API

Files:

- `binichi/routes/api.php`
- `binichi/app/Http/Controllers/Api/Admin/PaymentController.php`
- `binichi/app/Models/Payment.php`

Key references:

- Payment resource routes for index/update are registered at `binichi/routes/api.php:26`.
- Payment route is inside the staff middleware group at `binichi/routes/api.php:13-27`.
- `PaymentController::index()` starts at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:14`.
- Index eager-loads booking creator and room at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:17`.
- `PaymentController::update()` starts at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:21`.
- Payment validation is at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:23-29`.
- Paid status auto-fills `paid_at` and reference number at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:31-34`.
- Payment update response is at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:38-41`.
- Payment reference generation starts at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:44`.

Flow:

1. API validates status, method, reference number, notes, and paid date.
2. If status is paid, API sets `paid_at` if missing.
3. If status is paid, API generates a unique `PAY-yymmdd-xxxxx` reference number if missing.
4. API saves payment and returns it with booking, creator, and room.

### Payment Model and Schema

Key references:

- Payment statuses are defined at `binichi/app/Models/Payment.php:12-15`.
- Payment fillable fields are at `binichi/app/Models/Payment.php:17-26`.
- Payment casts are at `binichi/app/Models/Payment.php:28-33`.
- Payment belongs to booking at `binichi/app/Models/Payment.php:36-39`.
- Payments table migration starts at `binichi/database/migrations/2026_05_07_000002_create_payments_table.php:11`.
- Payment booking foreign key is at `binichi/database/migrations/2026_05_07_000002_create_payments_table.php:13`.
- Amount, currency, method, status, reference number, and paid timestamp are defined at `binichi/database/migrations/2026_05_07_000002_create_payments_table.php:14-19`.

## 10. Admin User Management Feature

### Frontend User Management

Files:

- `finichi/users.html`
- `finichi/assets/js/pages/users.js`

Key HTML references:

- User page admin grid starts at `finichi/users.html:24`.
- User form starts at `finichi/users.html:30`.
- Name, email, role, password, and confirmation fields are at `finichi/users.html:32-41`.
- Staff list container is at `finichi/users.html:50`.
- User delete confirmation dialog is at `finichi/users.html:54-68`.

Key JS references:

- User page element references are defined at `finichi/assets/js/pages/users.js:5-17`.
- User list state is at `finichi/assets/js/pages/users.js:19`.
- `populateForm()` fills create/edit form state at `finichi/assets/js/pages/users.js:27-34`.
- `renderUser()` renders user cards and actions at `finichi/assets/js/pages/users.js:37-52`.
- `loadUsers()` fetches `/admin/users` at `finichi/assets/js/pages/users.js:55-57`.
- `openDeleteUserDialog()` opens delete confirmation at `finichi/assets/js/pages/users.js:60-63`.
- Admin guard is called at `finichi/assets/js/pages/users.js:66-67`.
- User create/update submit handler starts at `finichi/assets/js/pages/users.js:79`.
- User create/update API request is sent at `finichi/assets/js/pages/users.js:90-93`.
- Delete confirmation submit handler starts at `finichi/assets/js/pages/users.js:114`.
- User delete API request is sent at `finichi/assets/js/pages/users.js:124`.
- Edit/delete event delegation starts at `finichi/assets/js/pages/users.js:134`.

Flow:

1. Admin opens `users.html`.
2. Frontend checks admin access.
3. Frontend fetches `/admin/users`.
4. Admin creates a user with name, email, role, password, and confirmation.
5. Admin edits an existing user by loading values into the same form.
6. If password is blank during edit, frontend removes password fields before sending.
7. Admin deletes a user through the confirmation modal.
8. Frontend reloads the staff list.

### Backend User CRUD

Files:

- `binichi/routes/api.php`
- `binichi/app/Http/Controllers/Api/Admin/UserController.php`
- `binichi/app/Models/User.php`

Key references:

- Admin user routes are registered at `binichi/routes/api.php:30`.
- `UserController::index()` starts at `binichi/app/Http/Controllers/Api/Admin/UserController.php:13`.
- Index paginates users with booking counts at `binichi/app/Http/Controllers/Api/Admin/UserController.php:16`.
- `store()` starts at `binichi/app/Http/Controllers/Api/Admin/UserController.php:20`.
- Store validation is at `binichi/app/Http/Controllers/Api/Admin/UserController.php:22-27`.
- User creation is at `binichi/app/Http/Controllers/Api/Admin/UserController.php:29-35`.
- `show()` starts at `binichi/app/Http/Controllers/Api/Admin/UserController.php:43`.
- `update()` starts at `binichi/app/Http/Controllers/Api/Admin/UserController.php:50`.
- Update validation is at `binichi/app/Http/Controllers/Api/Admin/UserController.php:52-57`.
- Blank password is removed from update data at `binichi/app/Http/Controllers/Api/Admin/UserController.php:59-61`.
- `destroy()` starts at `binichi/app/Http/Controllers/Api/Admin/UserController.php:71`.
- Self-delete protection is at `binichi/app/Http/Controllers/Api/Admin/UserController.php:73-77`.
- User delete response is at `binichi/app/Http/Controllers/Api/Admin/UserController.php:80-84`.

Flow:

1. Admin route middleware confirms role.
2. Backend validates create/update data.
3. Passwords are hashed by the `User` model cast.
4. Users can be created, viewed, updated, and soft-deleted.
5. Admin cannot delete their own account from the admin panel.

### User Model and Schema

Key references:

- User fillable fields are declared through the `Fillable` attribute at `binichi/app/Models/User.php:15`.
- Password and remember token are hidden at `binichi/app/Models/User.php:16`.
- Sanctum, factory, notifications, and soft delete traits are used at `binichi/app/Models/User.php:20`.
- User casts are at `binichi/app/Models/User.php:27-34`.
- User bookings relationship is at `binichi/app/Models/User.php:37-40`.
- Users table migration starts at `binichi/database/migrations/0001_01_01_000000_create_users_table.php:14`.
- User `name`, unique `email`, `role`, password, soft deletes, and timestamps are defined at `binichi/database/migrations/0001_01_01_000000_create_users_table.php:16-23`.

## 11. External Email API Feature

The system integrates with the Resend email API to send booking confirmation emails.

Files:

- `binichi/app/Http/Controllers/Api/BookingController.php`
- `binichi/config/services.php`
- `binichi/config/mail.php`
- `binichi/tests/Feature/Api/BookingTest.php`

Key references:

- Resend API key config is read inside `sendGuestConfirmation()` at `binichi/app/Http/Controllers/Api/BookingController.php:122`.
- Missing API key skips email sending at `binichi/app/Http/Controllers/Api/BookingController.php:124-131`.
- Email subject, plain text, and HTML body are built at `binichi/app/Http/Controllers/Api/BookingController.php:137-160`.
- HTTP POST to Resend is made at `binichi/app/Http/Controllers/Api/BookingController.php:163-173`.
- Successful response returns sent metadata at `binichi/app/Http/Controllers/Api/BookingController.php:175-182`.
- Failed provider response is logged at `binichi/app/Http/Controllers/Api/BookingController.php:185-189`.
- Exceptions are logged at `binichi/app/Http/Controllers/Api/BookingController.php:190-195`.
- Failure metadata is returned at `binichi/app/Http/Controllers/Api/BookingController.php:197-204`.
- Resend service config starts at `binichi/config/services.php:21`.
- External email test starts at `binichi/tests/Feature/Api/BookingTest.php:88`.
- Resend HTTP fake is configured at `binichi/tests/Feature/Api/BookingTest.php:100-102`.
- Test asserts `meta.guest_notification.sent` at `binichi/tests/Feature/Api/BookingTest.php:122-124`.
- Test asserts the outgoing Resend request at `binichi/tests/Feature/Api/BookingTest.php:126-130`.

Flow:

1. Booking is created successfully.
2. Backend checks whether Resend API key is configured.
3. If not configured, backend returns a skipped notification status.
4. If configured, backend builds confirmation email content.
5. Backend sends the request to `https://api.resend.com/emails`.
6. Backend returns notification metadata inside the booking response.

## 12. Database Seed Data

File: `binichi/database/seeders/DatabaseSeeder.php`

Key references:

- Seeder class starts at `binichi/database/seeders/DatabaseSeeder.php:10`.
- `run()` starts at `binichi/database/seeders/DatabaseSeeder.php:15`.
- Admin account is created or updated at `binichi/database/seeders/DatabaseSeeder.php:17-25`.
- Front desk account is created or updated at `binichi/database/seeders/DatabaseSeeder.php:27-35`.
- Standard Queen seed data starts at `binichi/database/seeders/DatabaseSeeder.php:39`.
- Deluxe Twin seed data starts at `binichi/database/seeders/DatabaseSeeder.php:47`.
- Rooms are created or updated by code at `binichi/database/seeders/DatabaseSeeder.php:55-59`.

Seeded login accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@finichi.test` | `password` |
| Front Desk | `frontdesk@finichi.test` | `password` |

Flow:

1. Running the seeder creates default staff accounts.
2. Running the seeder creates default room inventory.
3. `updateOrCreate()` makes the seeder repeatable.

## 13. UI and Responsive Design

### Shared Base Styles

File: `finichi/assets/css/base.css`

Key references:

- CSS design tokens are declared in `:root` at `finichi/assets/css/base.css:7`.
- Body defaults are at `finichi/assets/css/base.css:24`.
- Button styles are at `finichi/assets/css/base.css:60-75`.
- Secondary and delete button variants are at `finichi/assets/css/base.css:78-95`.
- Form control styles are at `finichi/assets/css/base.css:97-112`.
- Main page container is at `finichi/assets/css/base.css:124`.
- Message and empty state styles are at `finichi/assets/css/base.css:156-180`.
- Dashboard stat card styles are at `finichi/assets/css/base.css:182-208`.
- Status badges and pills are at `finichi/assets/css/base.css:227-247`.
- Table styles are at `finichi/assets/css/base.css:250-271`.
- Shared detail and confirmation dialog styles are at `finichi/assets/css/base.css:274-324`.
- Mobile responsive rules start at `finichi/assets/css/base.css:326`.
- Responsive table overflow is at `finichi/assets/css/base.css:337-341`.
- Dialog responsive stacking is at `finichi/assets/css/base.css:343-360`.

### Shared Shell Styles

File: `finichi/assets/css/shell.css`

Key references:

- Sticky shell header is at `finichi/assets/css/shell.css:1-13`.
- Shell layout is at `finichi/assets/css/shell.css:15-24`.
- Navigation styles are at `finichi/assets/css/shell.css:43-66`.
- Section header and toolbar styles are at `finichi/assets/css/shell.css:69-88`.
- Shared grid/form layout classes are at `finichi/assets/css/shell.css:91-128`.
- Mobile shell layout starts at `finichi/assets/css/shell.css:130`.

### Feature-Specific Styles

Files:

- `finichi/assets/css/auth.css`
- `finichi/assets/css/dashboard.css`
- `finichi/assets/css/booking.css`
- `finichi/assets/css/rooms.css`
- `finichi/assets/css/admin.css`

Key references:

- Login page layout is in `finichi/assets/css/auth.css:1-49`.
- Dashboard room/booking sections are in `finichi/assets/css/dashboard.css:1-24`.
- Booking form two-column layout is at `finichi/assets/css/booking.css:1-14`.
- Booking preview responsive behavior is at `finichi/assets/css/booking.css:27-35`.
- Admin room grid is at `finichi/assets/css/rooms.css:1-6`.
- Room list styles are at `finichi/assets/css/rooms.css:8-27`.
- Room page responsive behavior is at `finichi/assets/css/rooms.css:30-33`.
- Admin users grid is at `finichi/assets/css/admin.css:1-6`.
- Dialog details grid is at `finichi/assets/css/admin.css:43-53`.
- Admin responsive behavior starts at `finichi/assets/css/admin.css:89`.

## 14. API Route Summary

File: `binichi/routes/api.php`

| Method | Endpoint | Controller | Middleware | Code Reference |
| --- | --- | --- | --- | --- |
| POST | `/api/login` | `AuthController@login` | Public | `binichi/routes/api.php:11` |
| GET | `/api/me` | `AuthController@me` | `auth:sanctum`, `staff` | `binichi/routes/api.php:14` |
| POST | `/api/logout` | `AuthController@logout` | `auth:sanctum`, `staff` | `binichi/routes/api.php:15` |
| GET | `/api/bookings` | `BookingController@index` | `auth:sanctum`, `staff` | `binichi/routes/api.php:17` |
| POST | `/api/bookings` | `BookingController@store` | `auth:sanctum`, `staff` | `binichi/routes/api.php:18` |
| GET | `/api/bookings/{booking}` | `BookingController@show` | `auth:sanctum`, `staff` | `binichi/routes/api.php:19` |
| PATCH | `/api/bookings/{booking}` | `BookingController@update` | `auth:sanctum`, `staff` | `binichi/routes/api.php:20` |
| POST | `/api/bookings/{booking}/check-in` | `BookingController@checkIn` | `auth:sanctum`, `staff` | `binichi/routes/api.php:21` |
| POST | `/api/bookings/{booking}/check-out` | `BookingController@checkOut` | `auth:sanctum`, `staff` | `binichi/routes/api.php:22` |
| GET | `/api/rooms` | `RoomController@index` | `auth:sanctum`, `staff` | `binichi/routes/api.php:24` |
| GET | `/api/rooms/{room}` | `RoomController@show` | `auth:sanctum`, `staff` | `binichi/routes/api.php:25` |
| GET/PATCH | `/api/payments` and `/api/payments/{payment}` | `PaymentController@index/update` | `auth:sanctum`, `staff` | `binichi/routes/api.php:26` |
| CRUD | `/api/admin/users` | `Admin\UserController` | `auth:sanctum`, `admin` | `binichi/routes/api.php:30` |
| CRUD | `/api/admin/rooms` | `Admin\RoomController` | `auth:sanctum`, `admin` | `binichi/routes/api.php:31` |

## 15. Data Model Summary

### User

Purpose:

- Represents staff accounts.
- Supports `admin` and `frontdesk` roles.
- Owns created bookings.

Important files:

- Model: `binichi/app/Models/User.php`
- Migration: `binichi/database/migrations/0001_01_01_000000_create_users_table.php`
- Admin controller: `binichi/app/Http/Controllers/Api/Admin/UserController.php`

### Room

Purpose:

- Represents room inventory.
- Includes price, guest capacity, total units, and active status.
- Supports soft deletion.

Important files:

- Model: `binichi/app/Models/Room.php`
- Migration: `binichi/database/migrations/2026_05_07_000000_create_rooms_table.php`
- Staff read controller: `binichi/app/Http/Controllers/Api/RoomController.php`
- Admin CRUD controller: `binichi/app/Http/Controllers/Api/Admin/RoomController.php`

### Booking

Purpose:

- Represents a reservation/stay.
- Tracks guest details, stay dates, status, total amount, timestamps, room, creator, and payment.

Important files:

- Model: `binichi/app/Models/Booking.php`
- Migration: `binichi/database/migrations/2026_05_07_000001_create_bookings_table.php`
- Controller: `binichi/app/Http/Controllers/Api/BookingController.php`

### Payment

Purpose:

- Represents the manual payment record for a booking.
- Tracks amount, currency, method, status, reference number, paid timestamp, and notes.

Important files:

- Model: `binichi/app/Models/Payment.php`
- Migration: `binichi/database/migrations/2026_05_07_000002_create_payments_table.php`
- Controller: `binichi/app/Http/Controllers/Api/Admin/PaymentController.php`

## 16. Validation and Error Handling

Backend validation is handled with Laravel request validation inside controllers:

- Login validation: `binichi/app/Http/Controllers/Api/AuthController.php:16-19`
- Booking creation validation: `binichi/app/Http/Controllers/Api/BookingController.php:34-45`
- Booking status validation: `binichi/app/Http/Controllers/Api/BookingController.php:209-211`
- Payment update validation: `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:23-29`
- Admin room store validation: `binichi/app/Http/Controllers/Api/Admin/RoomController.php:22-31`
- Admin room update validation: `binichi/app/Http/Controllers/Api/Admin/RoomController.php:49-58`
- Admin user store validation: `binichi/app/Http/Controllers/Api/Admin/UserController.php:22-27`
- Admin user update validation: `binichi/app/Http/Controllers/Api/Admin/UserController.php:52-57`

Frontend error handling:

- `request()` throws a readable error message for non-OK responses at `finichi/assets/js/shared/api.js:17-21`.
- Page scripts catch errors and display them through local `setMessage()` helpers:
  - Login: `finichi/assets/js/pages/login.js:6`
  - Dashboard: `finichi/assets/js/pages/dashboard.js:13`
  - Booking create: `finichi/assets/js/pages/booking.js:15`
  - Reservations: `finichi/assets/js/pages/bookings.js:33`
  - Rooms: `finichi/assets/js/pages/rooms.js:23`
  - Users: `finichi/assets/js/pages/users.js:22`

## 17. Test Coverage

Tests are in `binichi/tests/Feature/Api`.

### Authentication Tests

File: `binichi/tests/Feature/Api/AuthTest.php`

Covered behavior:

- Front desk user login returns bearer token at `binichi/tests/Feature/Api/AuthTest.php:5-21`.
- Admin user login works at `binichi/tests/Feature/Api/AuthTest.php:24-35`.
- Invalid credentials return validation error at `binichi/tests/Feature/Api/AuthTest.php:38-45`.

### Admin Access Tests

File: `binichi/tests/Feature/Api/AdminAccessTest.php`

Covered behavior:

- Front desk users are blocked from admin routes at `binichi/tests/Feature/Api/AdminAccessTest.php:6-13`.
- Admin users can access admin user management at `binichi/tests/Feature/Api/AdminAccessTest.php:16-23`.

### Booking Tests

File: `binichi/tests/Feature/Api/BookingTest.php`

Covered behavior:

- Staff can create a booking and pending payment at `binichi/tests/Feature/Api/BookingTest.php:11-50`.
- Check-in and check-out actions work at `binichi/tests/Feature/Api/BookingTest.php:53-85`.
- External confirmation email is sent through Resend when configured at `binichi/tests/Feature/Api/BookingTest.php:88-130`.

### Payment Tests

File: `binichi/tests/Feature/Api/PaymentTest.php`

Covered behavior:

- Manual payment can be marked paid at `binichi/tests/Feature/Api/PaymentTest.php:9-49`.
- Paid payment receives a generated `PAY-` reference at `binichi/tests/Feature/Api/PaymentTest.php:47-49`.

## 18. End-to-End User Flows

### Flow A: Staff Login

1. User enters credentials in `finichi/login.html:18-28`.
2. `finichi/assets/js/pages/login.js:18-26` submits credentials.
3. `finichi/assets/js/shared/auth.js:18-26` calls `/login`.
4. `binichi/routes/api.php:11` routes to `AuthController@login`.
5. `binichi/app/Http/Controllers/Api/AuthController.php:14-45` validates, checks password/role, creates token, and returns user/token.
6. `finichi/assets/js/shared/session.js:7-13` stores the token.
7. User is redirected to `index.html`.

### Flow B: Admin Creates a Room

1. Admin opens `finichi/rooms.html`.
2. `finichi/assets/js/pages/rooms.js:78-79` requires admin role.
3. Form fields are defined in `finichi/rooms.html:30-47`.
4. Submit handler starts at `finichi/assets/js/pages/rooms.js:96`.
5. Frontend posts to `/admin/rooms` at `finichi/assets/js/pages/rooms.js:104-107`.
6. `binichi/routes/api.php:31` routes to admin room resource controller.
7. `binichi/app/Http/Controllers/Api/Admin/RoomController.php:20-37` validates and creates the room.
8. Frontend reloads room list through `loadRooms()` at `finichi/assets/js/pages/rooms.js:66-69`.

### Flow C: Staff Creates a Booking

1. Staff opens `finichi/booking.html`.
2. `finichi/assets/js/pages/booking.js:67-68` requires authenticated staff.
3. Frontend loads active rooms through `/rooms` at `finichi/assets/js/pages/booking.js:77`.
4. Staff submits form at `finichi/assets/js/pages/booking.js:86-94`.
5. `binichi/routes/api.php:18` routes to `BookingController@store`.
6. `binichi/app/Http/Controllers/Api/BookingController.php:34-45` validates the request.
7. Backend checks capacity and availability at `binichi/app/Http/Controllers/Api/BookingController.php:47-71`.
8. Backend creates booking and payment inside transaction at `binichi/app/Http/Controllers/Api/BookingController.php:76-101`.
9. Backend sends or skips confirmation email at `binichi/app/Http/Controllers/Api/BookingController.php:104-118`.
10. Frontend redirects to reservations at `finichi/assets/js/pages/booking.js:99`.

### Flow D: Staff Checks In a Guest

1. Staff opens reservations page at `finichi/bookings.html`.
2. Frontend fetches bookings at `finichi/assets/js/pages/bookings.js:136-140`.
3. Check-in button is rendered by `actionButtons()` at `finichi/assets/js/pages/bookings.js:52-67`.
4. Click handler opens confirmation dialog at `finichi/assets/js/pages/bookings.js:218-230`.
5. Confirmation dialog markup is at `finichi/bookings.html:78-92`.
6. Confirmation submit sends POST request at `finichi/assets/js/pages/bookings.js:194-209`.
7. `binichi/routes/api.php:21` routes to `BookingController@checkIn`.
8. Backend validates status and updates the booking at `binichi/app/Http/Controllers/Api/BookingController.php:231-247`.
9. Frontend reloads bookings.

### Flow E: Staff Marks Payment as Paid

1. Staff clicks Pay on an unpaid reservation.
2. `showPaymentDialog()` opens the modal at `finichi/assets/js/pages/bookings.js:120-125`.
3. Payment modal markup is at `finichi/bookings.html:54-76`.
4. Submit handler sends `PATCH /payments/{id}` at `finichi/assets/js/pages/bookings.js:174-185`.
5. `binichi/routes/api.php:26` routes to `PaymentController@update`.
6. Backend validates and auto-fills payment reference at `binichi/app/Http/Controllers/Api/Admin/PaymentController.php:21-41`.
7. Frontend reloads bookings.

### Flow F: Admin Deletes a User

1. Admin opens `finichi/users.html`.
2. `finichi/assets/js/pages/users.js:66-67` requires admin role.
3. Delete button opens confirmation at `finichi/assets/js/pages/users.js:60-63`.
4. Confirmation dialog markup is at `finichi/users.html:54-68`.
5. Confirm submit sends `DELETE /admin/users/{id}` at `finichi/assets/js/pages/users.js:114-128`.
6. `binichi/routes/api.php:30` routes to admin user controller.
7. `binichi/app/Http/Controllers/Api/Admin/UserController.php:71-84` prevents self-delete, then deletes the user.
8. Frontend reloads the staff list.

## 19. MVP Scope Notes

Implemented:

- Staff login/logout with Sanctum token authentication.
- Admin and front desk roles.
- Admin-only user management.
- Admin-only room management.
- Staff booking creation.
- Booking list and details modal.
- Check-in and check-out workflows.
- Manual payment marking.
- Resend email confirmation integration.
- Responsive native frontend.
- Backend feature tests for auth, admin access, booking, payment, and email integration.

Intentional limitations:

- Public customer-facing booking page is not implemented; this is an internal staff panel.
- Online payment gateway is not implemented; payment is manual.
- SMS integration is not implemented.
- Booking delete is not implemented; booking lifecycle is managed through statuses.
- Full payment CRUD is not implemented; payments are created with bookings and updated manually.
