# Finichi Hotel Booking System

Kini nga dokumento nagpasabot sa mga features ug gamit sa Finichi Hotel Booking System sa simple nga Bisaya. Hunahunaa nga nagtan-aw ta sa system sama sa usa ka teacher nga nagpasabot hinay-hinay: unsa ni siya, kinsa ang mogamit, ug unsa ang mahitabo kada action.

## 1. Unsa ni nga system?

Ang Finichi kay internal booking system para sa hotel staff.

Pasabot ani:

- Ang staff maka-login.
- Ang front desk makahimo ug booking.
- Ang front desk makakita sa reservations.
- Ang front desk maka-check-in ug maka-check-out sa guest.
- Ang staff makamark sa payment kung nabayran na.
- Ang admin makadugang, maka-edit, ug makadelete ug rooms.
- Ang admin makadumala sa staff accounts.
- Ang system makasend ug booking confirmation email kung naa ang email setup.

Dili ni siya public website para sa guests. Para ni sa sulod nga hotel staff panel.

## 2. Duha ka parts sa system

Ang project gibahin sa duha:

| Part | Folder | Simple nga pasabot |
| --- | --- | --- |
| Frontend | `finichi/` | Mao ni ang makita sa user sa browser. Naa diri ang HTML, CSS, ug JavaScript. |
| Backend | `binichi/` | Mao ni ang Laravel API. Siya ang motrabaho sa database, login, booking, rooms, users, ug payments. |

Ang frontend mangayo ug data sa backend gamit ang API. Pananglitan, kung mo-open ang staff sa reservations page, ang frontend mangutana sa backend: "Palihug ihatag ang listahan sa bookings."

## 3. Kinsa ang users?

Naay duha ka role:

| Role | Unsa iyang mahimo |
| --- | --- |
| Admin | Makadumala sa rooms, staff users, bookings, ug payments. |
| Front Desk | Makahimo ug booking, makakita sa rooms, reservations, check-in, check-out, ug payments. |

Simple rule:

- Kung admin, daghan ug access.
- Kung front desk, pang daily hotel operation iyang access.
- Kung dili logged in, dili makasulod sa protected pages.

## 4. Login ug logout

Sa login:

1. Ang user mosulod sa email ug password.
2. Ang frontend ipadala ang email ug password sa backend.
3. Ang backend mo-check kung sakto ba ang account.
4. Kung sakto, mohatag ang backend ug token.
5. Ang frontend motago sa token sa browser.
6. Sa sunod nga API requests, gamiton ang token aron mailhan ang user.

Sa logout:

1. Ang user mopili ug logout.
2. Ang backend tangtangon ang active token.
3. Ang frontend tangtangon pud ang token sa browser.
4. Ang user ibalik sa login page.

Teacher note: Ang token murag temporary pass. Kung naa kay pass, makasulod ka. Kung wala, pabalikon ka sa login.

## 5. Security ug access

Ang system naay protection:

- Dili makasulod ang user kung walay valid token.
- Ang front desk dili makasulod sa admin pages.
- Ang admin-only routes para ra gyud sa admin.
- Ang password dili ipakita sa API response.
- Ang rooms ug users gi-soft delete, pasabot dili dayon permanently mawala sa database.

## 6. Dashboard

Pag-login sa staff, makita nila ang dashboard.

Ang dashboard mopakita ug summary sama sa:

- pila ka rooms ang naa
- pila ka bookings
- pila ka check-ins
- recent bookings
- room overview
- kung admin ang user, makita pud niya ang staff count

Simple flow:

1. User mo-open sa dashboard.
2. System mo-check kung logged in ba.
3. System mokuha sa rooms ug bookings.
4. Dashboard mopakita sa summary.

## 7. Rooms

Ang rooms mao ang inventory sa hotel.

Ang room naay information sama sa:

- room name
- room code
- price per night
- guest capacity
- total units
- active or inactive status

### Para sa front desk

Ang front desk makakita ra sa active rooms. Kung inactive ang room, dili siya makita sa booking form.

### Para sa admin

Ang admin makahimo ani:

- create room
- edit room
- delete room
- activate or deactivate room
- view all rooms

Simple flow kung admin mag-create ug room:

1. Admin mo-open sa rooms page.
2. Admin mosulod sa room details.
3. Admin mosubmit sa form.
4. Backend mo-validate sa data.
5. Backend motago sa room sa database.
6. Frontend ipakita ang updated room list.

## 8. Booking creation

Ang booking kay reservation sa guest.

Sa booking form, kinahanglan ang:

- room
- number of guests
- check-in date
- check-out date
- guest name
- guest phone
- guest email
- payment method
- special requests kung naa

Simple flow:

1. Front desk mo-open sa booking page.
2. System mokuha sa active rooms.
3. Front desk mopili ug room ug dates.
4. System mokwenta sa nights ug estimated total.
5. Front desk mosubmit sa booking.
6. Backend mo-check kung valid ang data.
7. Backend mo-check kung available pa ang room.
8. Kung available, himuon ang booking.
9. Himuon pud ang pending payment record.
10. Kung naay email setup, mosend ug confirmation email.
11. User ibalhin sa reservations page.

Teacher note: Dili lang basta motago ang system ug booking. Mo-check pa siya kung sakto ang date, dili sobra ang guests, ug naa pa bay available nga room.

## 9. Reservation management

Ang reservations page mao ang listahan sa bookings.

Makita diri ang:

- booking reference
- guest name
- room
- stay dates
- booking status
- payment status
- total amount
- available actions

Common actions:

- view details
- update booking status
- check in guest
- check out guest
- mark payment as paid

### Check-in

Simple flow:

1. Staff mo-click ug Check In.
2. System mangayo ug confirmation.
3. Kung iconfirm, backend mo-update sa booking status.
4. Reservation list marefresh.

### Check-out

Simple flow:

1. Staff mo-click ug Check Out.
2. System mangayo ug confirmation.
3. Backend mo-update sa booking as checked out.
4. Reservation list marefresh.

## 10. Payments

Ang payment record gihimo automatically kada booking.

Sa una, kasagaran status niya kay pending.

Kung nabayran na:

1. Staff mo-open sa payment action.
2. Staff mosulod sa payment details kung kinahanglan.
3. Backend mo-update sa payment status as paid.
4. System makahimo ug payment reference sama sa `PAY-...`.
5. Booking list marefresh.

Simple pasabot: Ang system wala pa nag-online payment gateway. Manual marking pa ni. Staff ang mosulti sa system nga bayad na.

## 11. Staff user management

Kini nga feature para ra sa admin.

Ang admin makahimo ani:

- create staff user
- edit staff user
- delete staff user
- assign role as admin or front desk

Important rule:

- Ang admin dili pwede modelete sa iyang kaugalingong account.
- Kung mag-edit ug user unya blank ang password field, dili usbon ang old password.

## 12. Email confirmation

Ang system makasend ug confirmation email gamit ang Resend email API.

Simple flow:

1. Booking mahuman ug create.
2. Backend mo-check kung naa bay Resend API key.
3. Kung wala, dili siya mosend ug email pero successful gihapon ang booking.
4. Kung naa, maghimo siya ug email content.
5. Backend mosend sa email ngadto sa guest.
6. Response sa booking magdala ug info kung sent, skipped, or failed ang email.

Teacher note: Ang email bonus feature siya. Dili dapat mapakyas ang booking tungod lang kay wala na-configure ang email.

## 13. Default seed data

Kung irun ang database seeder, naa nay default accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@finichi.test` | `password` |
| Front Desk | `frontdesk@finichi.test` | `password` |

Ang seeder mohimo pud ug default room inventory.

Simple pasabot: Ang seeder murag starter pack sa database para dali matesting ang system.

## 14. UI ug responsive design

Ang frontend gihimo gamit ang native HTML, CSS, ug JavaScript.

Naay shared styles para sa:

- buttons
- forms
- tables
- cards
- badges
- dialogs
- mobile layout
- navigation shell

Pasabot ani, ang pages parehas ug hitsura ug mas sayon gamiton sa desktop ug mobile.

## 15. Main API routes

Mao ni ang important routes sa system:

| Action | Endpoint | Kinsa ang pwede |
| --- | --- | --- |
| Login | `POST /api/login` | Public |
| Current user | `GET /api/me` | Staff |
| Logout | `POST /api/logout` | Staff |
| List bookings | `GET /api/bookings` | Staff |
| Create booking | `POST /api/bookings` | Staff |
| View booking | `GET /api/bookings/{booking}` | Staff |
| Update booking | `PATCH /api/bookings/{booking}` | Staff |
| Check in | `POST /api/bookings/{booking}/check-in` | Staff |
| Check out | `POST /api/bookings/{booking}/check-out` | Staff |
| List rooms | `GET /api/rooms` | Staff |
| View room | `GET /api/rooms/{room}` | Staff |
| Update payment | `PATCH /api/payments/{payment}` | Staff |
| Manage users | `/api/admin/users` | Admin |
| Manage rooms | `/api/admin/rooms` | Admin |

## 16. Main data models

### User

Ang user mao ang staff account.

Naay:

- name
- email
- password
- role

### Room

Ang room mao ang hotel room type or inventory item.

Naay:

- name
- code
- price
- capacity
- total units
- active status

### Booking

Ang booking mao ang reservation.

Naay:

- guest details
- room
- check-in date
- check-out date
- total amount
- booking status
- creator staff

### Payment

Ang payment mao ang record sa bayad.

Naay:

- amount
- method
- status
- reference number
- paid date
- notes

## 17. Validation ug error handling

Ang backend mo-check sa data before dawaton.

Examples:

- Kinahanglan sakto ang email ug password sa login.
- Kinahanglan valid ang room sa booking.
- Dili pwede mas daghan ang guests kaysa capacity sa room.
- Dili pwede invalid ang check-in ug check-out dates.
- Dili pwede duplicate or invalid user email.
- Dili pwede ang non-admin mo-access sa admin features.

Kung naay sayop:

1. Backend mobalik ug error message.
2. Frontend modawat sa message.
3. Page mopakita sa error aron masabtan sa user.

## 18. Tests

Naay backend tests para masiguro nga sakto ang important behavior.

Covered sa tests:

- login sa front desk
- login sa admin
- invalid login
- admin access protection
- booking creation
- check-in ug check-out
- payment marking as paid
- email sending through Resend

Simple pasabot: Ang tests murag exam sa system. Kung pasar ang tests, mas dako ang chance nga tarong ang important parts.

## 19. End-to-end examples

### Example A: Staff login

1. Staff mosulod sa email ug password.
2. System mo-check sa account.
3. Kung sakto, system mohatag ug token.
4. Staff makasulod sa dashboard.

### Example B: Admin creates a room

1. Admin moadto sa rooms page.
2. Admin mosulod sa room details.
3. System mo-save sa room.
4. Room makita na sa list.

### Example C: Front desk creates a booking

1. Front desk mopili ug room.
2. Mosulod sa guest details ug stay dates.
3. System mo-check sa availability.
4. System mohimo ug booking ug pending payment.
5. Guest makadawat ug email kung configured ang email service.

### Example D: Staff checks in a guest

1. Staff moadto sa reservations.
2. Staff mopili ug Check In.
3. System mo-update sa booking status.
4. Booking makita nga checked in na.

### Example E: Staff marks payment as paid

1. Staff mo-click sa payment action.
2. Staff mo-confirm nga paid na.
3. System mo-update sa payment status.
4. System mohimo ug payment reference.

### Example F: Admin deletes a user

1. Admin moadto sa users page.
2. Admin mopili ug user.
3. Admin mo-confirm sa delete.
4. System mo-soft delete sa user.

## 20. MVP scope

Implemented na:

- staff login ug logout
- admin ug front desk roles
- admin user management
- admin room management
- booking creation
- reservation list ug details
- check-in ug check-out
- manual payment marking
- email confirmation through Resend
- responsive frontend
- backend feature tests

Wala pa giapil sa MVP:

- public guest booking website
- online payment gateway
- SMS notification
- booking delete
- full payment CRUD

Simple ending: Ang Finichi MVP kay focused sa hotel staff operations. Ang goal niya kay dali ra makahimo ug booking, ma-track ang reservations, ma-manage ang rooms ug users, ug ma-update ang payments.
