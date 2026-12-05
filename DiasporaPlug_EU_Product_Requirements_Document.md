# Product Requirements Document (PRD): DiasporaPlug EU (`diasporaplug.eu`)

**Document Version:** 1.0  
**Prepared By:** Senior Technical Product Manager & Solutions Architect  
**Project Owner:** Adebisi Covenant  
**Target Domain / Brand:** DiasporaPlug EU (`diasporaplug.eu` / `@diasporaplug.eu`)  
**Target Implementation Agent:** Antigravity (AI Coding Agent)  

---

## 1. Product Overview & Goals

### 1.1 Core Problem
Africans, Caribbeans, and broader diaspora communities living across Europe, Africa, and worldwide face significant friction when trying to find trusted, culturally aligned domestic, personal, and specialized services. Currently, users rely on fragmented WhatsApp groups, unverified referrals, and guesswork-leading to inconsistent quality, hidden markups, and lack of payment protection. Simultaneously, skilled diaspora artisans and service providers lack a dedicated, trustworthy digital marketplace to showcase portfolios, manage bookings, and acquire consistent clientele.

### 1.2 Target Audience
* **Primary Clients (Diaspora Consumers):** African, Caribbean, and global diaspora individuals and households residing in Europe (EU/UK), Africa, and worldwide seeking vetted local and cultural services.
* **Service Providers (Artisans & Pros):** Skilled independent professionals and micro-businesses across beauty/grooming, culinary/events, fashion/craftsmanship, home repairs/trades, transport/logistics, and everyday/professional support.
* **Platform Administrators (Super Admins):** Platform owners and operations staff managing KYC verification, subscriptions, escrow disputes, categories, and CMS content.

### 1.3 Primary Value Proposition
* **For Clients:** Centralized, geolocation-enabled directory of KYC-verified diaspora service providers with transparent pricing, verified reviews, escrow-protected bookings, and a simple recurring membership model (including early-access waitlist perks: **early access + 30% off first 3 months**).
* **For Service Providers:** Dedicated digital storefront (portfolio, bio, pricing, availability calendar), automated booking management, in-app messaging, and secure multi-currency payouts via Stripe Connect escrow.

### 1.4 Scope

#### In-Scope (MVP)
* Pre-launch Waitlist Capture & Early-Access Promo Code/Discount Engine (`30% off first 3 months`).
* Multi-role Authentication (Email/Password, Google OAuth, Apple ID).
* Client Portal: Geolocation search & multi-criteria filtering, interactive booking & scheduling, subscription management (monthly/annual tiers, upgrade/downgrade/pause), Stripe checkout & escrow payments, real-time in-app messaging, and post-service ratings/reviews.
* Artisan/Provider Portal: KYC document upload, portfolio & service catalog management, availability calendar sync/blocking, order management dashboard, earnings & Stripe Connect payout requests.
* Super Admin Dashboard: User/Artisan management & KYC approval workflow, MRR/churn/subscriber analytics, escrow dispute resolution & ticket system, and CMS (service categories, FAQs, promotional banners).
* Multi-currency support (`EUR`, `GBP`, `USD`) and global city/country coverage (Europe, Africa, worldwide).

#### Out-of-Scope (Post-MVP / Phase 2)
* Native iOS and Android mobile apps (MVP is a responsive, app-like web application built with Vue.js 3 + Tailwind CSS).
* Automated AI background checks (MVP uses manual Admin review of uploaded KYC documents).
* Complex multi-stop live GPS courier tracking (MVP uses Google Maps API for geolocation, distance filtering, and address autocomplete).
* Automated tax withholding/invoicing per EU member state beyond standard Stripe receipts.

### 1.5 Architectural & Product Assumptions
* **Assumptions:**
  1. **Geographic Expansion:** While branded **DiasporaPlug EU** (`diasporaplug.eu`), the database and geolocation search must support **global addresses** (Europe, Africa, and worldwide) without hardcoding EU-only country restrictions, reflecting the expanded global marketplace positioning.
  2. **Service Categories:** The database will seed the core categories from the proposal (*Cooks, Barbers, Tailors, Drivers, Carpenters*) plus the expanded categories defined during product planning (*Hair Braiders/Wig Makers/Locticians, Makeup Artists/Nail Techs, Event Caterers/Bakers, DJs/MCs/Photographers/Videographers, Electricians/Plumbers/Cleaners/Handymen, Movers/Express Logistics/Cargo Agents, Tutors/Freelancers*).
  3. **Monetization Hybrid Model:** Clients can register and browse freely; active **Subscribers** receive zero platform booking fees and exclusive member discounts, while non-subscribed clients (if permitted by admin toggle) pay a configurable per-booking service fee (default `10%`).
  4. **Waitlist Discount Mechanics:** Emails captured on the waitlist are stored in a `waitlist_entries` table and automatically linked upon registration to apply a `30%` discount coupon (`WAITLIST30`) to their first 3 monthly billing cycles in Stripe.
  5. **Escrow Flow:** Client booking funds are captured into the platform's Stripe account upon booking confirmation and held in `ESCROW_HELD` status until the client marks the service complete (or `48 hours` pass post-scheduled end time without a dispute), after which funds transfer to the artisan's connected Stripe account.

---

## 2. User Roles & Permissions

| Resource / Action | Guest (Unauthenticated) | Client (Diaspora User) | Artisan (Service Provider) | Super Admin |
| :--- | :--- | :--- | :--- | :--- |
| **Waitlist & Landing Page** | View, Submit Email | View | View | View, Export CSV |
| **Artisan Directory & Profiles** | View (Public summary) | View (Full details, reviews, availability) | View (Own & public profiles) | View, Edit, Suspend, Delete |
| **User Profile & Auth** | Register / Login | View & Edit Own Profile | View & Edit Own Profile | View, Edit, Ban Any User |
| **Subscriptions** | View Pricing Tiers | Subscribe, Upgrade, Downgrade, Pause, Cancel | N/A (Optional Pro tier in Phase 2) | View Analytics (MRR, Churn), Override Status |
| **KYC Verification** | N/A | N/A | Upload ID, Proof of Address, Certificates | Approve, Reject (with reason), Request Re-upload |
| **Artisan Portfolio & Services** | View | View | Create, Edit, Delete Own Services & Photos | View, Edit, Hide/Delete |
| **Availability Calendar** | View Available Slots | View Available Slots | Create, Edit, Block/Unblock Dates & Hours | View |
| **Bookings & Escrow** | N/A | Create Booking, Reschedule, Cancel, Confirm Completion | Accept, Decline, Propose Reschedule, Mark Delivered | View All, Force Cancel, Release/Refund Escrow |
| **In-App Messaging** | N/A | Send/Receive Messages (linked to booking/inquiry) | Send/Receive Messages (linked to booking/inquiry) | View (for Dispute Resolution) |
| **Reviews & Ratings** | View | Create Review (post-completed booking), Edit Own | View Own Reviews, Post Public Reply | View, Moderate/Delete Abusive Reviews |
| **Earnings & Payouts** | N/A | View Own Payment Receipts | View Balance, Escrow Pending, Request Payout | View Platform Ledger, Audit Payouts |
| **Dispute Tickets** | N/A | Open Dispute on Active/Recent Booking, Reply | Respond to Dispute, Upload Evidence | View All, Resolve (Full Refund, Partial, Release) |
| **CMS (Categories, FAQs, Banners)** | View Active Content | View Active Content | View Active Content | Create, Edit, Reorder, Delete |

---

## 3. Functional Requirements & User Flows

### Module A: Pre-Launch Waitlist & Marketing Landing Page
* **User Flow:**
  1. Guest lands on `diasporaplug.eu` (dark-mode hero UI: *"Trusted Artisans. One Simple Subscription."*).
  2. Guest enters email address into the waitlist form and clicks **Join the Waitlist**.
  3. System validates email syntax, checks for duplicates, saves record with timestamp and referral source, and displays confirmation state with `WAITLIST30` eligibility notice (*Early access + 30% off first 3 months*).
* **Validation & Edge Cases:**
  * Invalid email format returns inline error: `"Please enter a valid email address."`
  * Duplicate email returns idempotent friendly message: `"You're already on the waitlist! Your 30% early-access discount is reserved."`
  * Live waitlist counter dynamically queries `waitlist_entries` count (or displays configurable threshold via CMS settings so placeholder text is never hardcoded).
* **Acceptance Criteria:**
  * Submitting a valid email persists to MySQL within `<300ms` and sends a confirmation email.
  * When a user later registers with that exact email, the Stripe checkout session automatically attaches the 3-month `30%` off coupon.

### Module B: Authentication & Onboarding
* **User Flow:**
  1. User selects **Sign Up** as either **Client** or **Artisan**, authenticating via Email/Password, **Google OAuth**, or **Apple ID**.
  2. Email signups require email verification via 6-digit OTP or magic link.
  3. Clients complete lightweight onboarding (Full Name, City/Country, Preferred Currency `EUR`/`GBP`/`USD`).
  4. Artisans complete multi-step onboarding: Basic Info -> Service Category Selection -> Location & Service Radius -> KYC Document Upload.
* **Validation & Edge Cases:**
  * Passwords require minimum 8 characters, 1 uppercase, 1 number.
  * OAuth logins automatically link if email matches an existing unverified account; role selection is prompted on first social login.
* **Acceptance Criteria:**
  * Laravel Sanctum issues secure HTTP-only session cookies / API tokens.
  * Unapproved Artisans have `kyc_status = 'PENDING'` and cannot accept paid bookings until approved by Super Admin.

### Module C: Geolocation Discovery & Advanced Search
* **User Flow:**
  1. User enters a city, postcode, or uses browser geolocation ("Near Me") via Google Maps Places Autocomplete.
  2. User filters artisans by: **Category** (Cooks, Barbers, Braiders, Tailors, Makeup Artists, Photographers, Drivers, Movers, Cleaners, Carpenters, Electricians, etc.), **Distance Radius** (`5km` to `100km` or `Global/Remote`), **Minimum Rating** (`4.0+`, `4.5+`), **Price Range**, and **Availability Date**.
  3. Results render in a responsive grid + optional map view sorted by distance or rating.
* **Validation & Edge Cases:**
  * Coordinate searches use Haversine formula or MySQL `ST_Distance_Sphere` spatial indexing on `latitude` and `longitude`.
  * Empty search results display a clear empty state with quick-reset filters and a prompt to request a category/city.
* **Acceptance Criteria:**
  * Search queries return paginated JSON results in `<400ms`.
  * Only artisans with `kyc_status = 'APPROVED'` and `is_active = true` appear in public search results.

### Module D: Subscription Management (Client Portal)
* **User Flow:**
  1. Client navigates to **Subscription Plans** and selects Monthly (`€9.99/mo` or localized `GBP`/`USD` equivalent) or Annual (`€99.99/yr`).
  2. System checks if client email exists in `waitlist_entries`; if true and unredeemed, applies `30%` off for 3 months.
  3. Client completes payment via **Stripe Checkout / Stripe Elements**.
  4. Client can later **Upgrade** (Monthly -> Annual, prorated), **Downgrade**, **Pause** (up to 30 days via Stripe `pause_collection`), or **Cancel** (retains access until `current_period_end`).
* **Validation & Edge Cases:**
  * Failed renewal triggers Stripe webhook `invoice.payment_failed`, marking subscription `PAST_DUE` and sending retry notifications.
* **Acceptance Criteria:**
  * Stripe webhooks (`checkout.session.completed`, `customer.subscription.updated`, `customer.subscription.deleted`) reliably sync subscription state in MySQL within 5 seconds.

### Module E: Interactive Booking, Scheduling & Escrow Payments
* **User Flow:**
  1. Client views an Artisan's profile, selects one or more service packages, picks an available date/time slot from the Artisan's synced calendar, and adds booking notes/location.
  2. System calculates total price: `Service Subtotal + Platform Fee (0% for active subscribers; 10% for non-subscribers)`.
  3. Client authorizes payment via Stripe PaymentIntent (`capture_method = 'automatic'`, held in platform escrow ledger).
  4. Artisan receives real-time WebSocket + email notification and has `24 hours` to **Accept**, **Decline** (triggers automatic full refund), or **Propose Reschedule**.
  5. Once the service is performed, Client clicks **Confirm Service Completed**, releasing escrow funds (minus platform commission) to the Artisan's available balance.
* **Validation & Edge Cases:**
  * Prevent double-booking: Database transaction locks the selected time slot upon booking initiation.
  * Auto-release safeguard: If neither party opens a dispute within `48 hours` after `scheduled_end_at`, a scheduled Laravel cron job automatically transitions the booking to `COMPLETED` and releases escrow.
* **Acceptance Criteria:**
  * Zero race-condition double bookings under concurrent requests.
  * Full audit trail logged in `transactions` table for every charge, escrow hold, release, and refund.

### Module F: Real-Time In-App Messaging
* **User Flow:**
  1. Client initiates a pre-booking inquiry or opens the booking chat thread with an Artisan.
  2. Messages, images (e.g., hairstyle reference, outfit measurement sketch, repair photo), and reschedule cards transmit in real time over WebSockets (Laravel Reverb / Pusher).
* **Validation & Edge Cases:**
  * File attachments restricted to `JPG`, `PNG`, `WEBP`, `PDF` up to `5MB`.
  * Automated regex warning banner nudges users to keep payments inside DiasporaPlug EU escrow for protection.
* **Acceptance Criteria:**
  * Message delivery latency `<500ms` for online users; unread badge counts update immediately.

### Module G: Ratings, Reviews & Dispute Resolution
* **User Flow (Reviews):**
  1. Upon booking completion, Client is prompted to submit a `1–5` star rating and written review (plus optional photos).
  2. Artisan can post one public response per review.
* **User Flow (Disputes):**
  1. If an issue occurs before escrow release, Client or Artisan clicks **Report Issue / Open Dispute**, selects a reason, and uploads evidence.
  2. Escrow release is immediately frozen (`ESCROW_DISPUTED`).
  3. Super Admin reviews chat logs and evidence in the Admin Dispute Center and executes **Full Refund to Client**, **Release to Artisan**, or **Split Settlement**.
* **Acceptance Criteria:**
  * Only users with a `COMPLETED` booking can submit a review (1 review per booking).
  * Disputed bookings cannot auto-release via cron until resolved by a Super Admin.

### Module H: Artisan Portal & Payouts
* **User Flow:**
  1. Artisan manages business profile, uploads portfolio media, sets hourly/fixed service prices, and configures weekly working hours + blocked holiday dates.
  2. Artisan completes **Stripe Connect Express** onboarding to link their local bank account (SEPA EUR, UK Faster Payments GBP, US ACH/International USD).
  3. Artisan views **Pending Escrow** vs. **Available Balance** and triggers withdrawals.
* **Acceptance Criteria:**
  * Payout requests verify `available_balance >= minimum_payout` (`€20` equivalent) and execute a Stripe Transfer to the Artisan's connected account.

### Module I: Super Admin Dashboard & CMS
* **User Flow:**
  1. Super Admin logs into `/admin`, reviews pending Artisan KYC submissions (inspecting government ID and proof of address), and clicks **Approve** or **Reject** with feedback notes.
  2. Admin views real-time KPI cards: **MRR**, **Active Subscribers**, **Churn Rate (%)**, **GMV (Gross Merchandise Volume)**, and **Pending KYC Count**.
  3. Admin manages CMS entities: Service Categories (icon, name, slug, active status), FAQs, and Homepage Promotional Banners.
* **Acceptance Criteria:**
  * Approving KYC updates `artisan_profiles.kyc_status = 'APPROVED'`, triggers an approval email/notification, and immediately indexes the artisan in search results.

---

## 4. Technical Architecture & Stack

### 4.1 Core Stack
* **Backend Framework:** PHP 8.3+ with **Laravel 11** (RESTful JSON API, Queue workers, Scheduled Tasks).
* **Frontend Interface:** **Vue.js 3** (Composition API, `<script setup>`), **Pinia** (state management), **Vue Router**, and **Tailwind CSS** (dark-first modern theme matching `diasporaplug.eu` brand identity).
* **Database:** **MySQL 8.0+** (InnoDB engine with spatial indexes for geolocation queries).
* **Cache & Queues:** **Redis** (session/cache driver, Laravel Horizon queue worker for emails, webhooks, and notifications).
* **Real-Time Engine:** **Laravel Reverb** (self-hosted WebSocket server) or **Pusher Channels** with `laravel-echo`.
* **Authentication:** **Laravel Sanctum** + **Laravel Socialite** (Google & Apple OAuth).
* **Infrastructure & Hosting:** Ubuntu 24.04 LTS VPS, **Nginx** reverse proxy, PHP-FPM, Supervisor (for queues & WebSockets), Certbot SSL, and automated **GitHub Actions CI/CD** zero-downtime deployment pipeline.

### 4.2 Third-Party APIs & SDKs
* **Stripe API & Stripe Connect Express:** Subscription billing, multi-currency checkout (`EUR`, `GBP`, `USD`), webhook lifecycle sync, escrow ledger holding, and split transfers to artisans.
* **Google Maps Platform:** Places Autocomplete API, Geocoding API (converting addresses to `lat`/`lng`), and Maps JavaScript API.
* **Object Storage:** AWS S3 or DigitalOcean Spaces (storing KYC documents in a private bucket with signed URLs; portfolio/avatar images in a public CDN bucket).
* **Transactional Email:** Resend, Postmark, or Amazon SES.

### 4.3 Required Environment Variables (`.env`)
```env
APP_NAME="DiasporaPlug EU"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://diasporaplug.eu
FRONTEND_URL=https://diasporaplug.eu

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=diasporaplug_prod
DB_USERNAME=
DB_PASSWORD=

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
QUEUE_CONNECTION=redis
BROADCAST_CONNECTION=reverb

# Authentication & Socialite
SANCTUM_STATEFUL_DOMAINS=diasporaplug.eu,www.diasporaplug.eu
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://diasporaplug.eu/api/auth/google/callback
APPLE_CLIENT_ID=
APPLE_CLIENT_SECRET=
APPLE_REDIRECT_URI=https://diasporaplug.eu/api/auth/apple/callback

# Stripe & Stripe Connect
STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_CONNECT_WEBHOOK_SECRET=whsec_...
STRIPE_WAITLIST_COUPON_ID=WAITLIST30

# Google Maps
GOOGLE_MAPS_API_KEY=

# Storage (S3 / Spaces)
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=eu-central-1
AWS_BUCKET=diasporaplug-public
AWS_KYC_BUCKET=diasporaplug-kyc-private

# Real-Time WebSockets (Reverb)
REVERB_APP_ID=
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=ws.diasporaplug.eu
REVERB_PORT=443
REVERB_SCHEME=https

# Mail
MAIL_MAILER=ses
MAIL_FROM_ADDRESS=hello@diasporaplug.eu
MAIL_FROM_NAME="DiasporaPlug EU"
```

---

## 5. Data Model & Database Schema

### 5.1 Entity Relationships Overview
* `users` (1) <---> (1) `artisan_profiles` (for users with `role = 'ARTISAN'`)
* `users` (1) <---> (0..1) `subscriptions`
* `artisan_profiles` (1) <---> (Many) `services`
* `artisan_profiles` (1) <---> (Many) `portfolio_items`
* `artisan_profiles` (1) <---> (Many) `availability_schedules`
* `categories` (1) <---> (Many) `services`
* `users` [Client] (1) <---> (Many) `bookings` <---> (1) `artisan_profiles`
* `bookings` (1) <---> (1) `transactions` (Escrow & Payout tracking)
* `bookings` (1) <---> (0..1) `reviews`
* `bookings` (1) <---> (0..1) `disputes`
* `bookings` / `users` (1) <---> (Many) `conversations` <---> (Many) `messages`

### 5.2 Core Tables & Columns

1. **`users`**
   * `id` (BIGINT PK, Auto-increment)
   * `uuid` (CHAR 36, Unique, Indexed)
   * `name` (VARCHAR 150)
   * `email` (VARCHAR 191, Unique)
   * `email_verified_at` (TIMESTAMP, Nullable)
   * `password` (VARCHAR 255, Nullable for OAuth)
   * `oauth_provider` (ENUM: `'EMAIL'`, `'GOOGLE'`, `'APPLE'`)
   * `oauth_id` (VARCHAR 191, Nullable)
   * `role` (ENUM: `'CLIENT'`, `'ARTISAN'`, `'ADMIN'`, Default `'CLIENT'`)
   * `avatar_url` (VARCHAR 500, Nullable)
   * `phone` (VARCHAR 30, Nullable)
   * `preferred_currency` (ENUM: `'EUR'`, `'GBP'`, `'USD'`, Default `'EUR'`)
   * `stripe_customer_id` (VARCHAR 191, Nullable, Indexed)
   * `is_suspended` (BOOLEAN, Default `false`)
   * `created_at`, `updated_at` (TIMESTAMP)

2. **`waitlist_entries`**
   * `id` (BIGINT PK)
   * `email` (VARCHAR 191, Unique)
   * `referral_source` (VARCHAR 100, Nullable)
   * `discount_redeemed` (BOOLEAN, Default `false`)
   * `redeemed_by_user_id` (BIGINT FK -> `users.id`, Nullable)
   * `created_at`, `updated_at` (TIMESTAMP)

3. **`artisan_profiles`**
   * `id` (BIGINT PK)
   * `user_id` (BIGINT FK -> `users.id`, Unique)
   * `business_name` (VARCHAR 150)
   * `bio` (TEXT)
   * `city` (VARCHAR 100, Indexed)
   * `country_code` (CHAR 2, Indexed)
   * `address_line` (VARCHAR 255)
   * `latitude` (DECIMAL 10, 8)
   * `longitude` (DECIMAL 11, 8)
   * `service_radius_km` (INT, Default `25`)
   * `kyc_status` (ENUM: `'NOT_SUBMITTED'`, `'PENDING'`, `'APPROVED'`, `'REJECTED'`, Default `'NOT_SUBMITTED'`, Indexed)
   * `kyc_id_doc_path` (VARCHAR 500, Nullable - private S3 key)
   * `kyc_address_doc_path` (VARCHAR 500, Nullable - private S3 key)
   * `kyc_rejection_reason` (TEXT, Nullable)
   * `stripe_connect_id` (VARCHAR 191, Nullable)
   * `stripe_payouts_enabled` (BOOLEAN, Default `false`)
   * `average_rating` (DECIMAL 3, 2, Default `0.00`)
   * `total_reviews` (INT, Default `0`)
   * `is_active` (BOOLEAN, Default `true`)
   * `created_at`, `updated_at` (TIMESTAMP)

4. **`categories`**
   * `id` (BIGINT PK)
   * `name` (VARCHAR 100)
   * `slug` (VARCHAR 120, Unique)
   * `icon` (VARCHAR 100)
   * `description` (TEXT, Nullable)
   * `sort_order` (INT, Default `0`)
   * `is_active` (BOOLEAN, Default `true`)
   * `created_at`, `updated_at` (TIMESTAMP)

5. **`services`**
   * `id` (BIGINT PK)
   * `artisan_profile_id` (BIGINT FK -> `artisan_profiles.id`)
   * `category_id` (BIGINT FK -> `categories.id`)
   * `title` (VARCHAR 150)
   * `description` (TEXT)
   * `pricing_type` (ENUM: `'FIXED'`, `'HOURLY'`, `'STARTING_AT'`)
   * `price_amount` (INT - stored in minor currency units/cents)
   * `currency` (ENUM: `'EUR'`, `'GBP'`, `'USD'`)
   * `duration_minutes` (INT, Default `60`)
   * `is_active` (BOOLEAN, Default `true`)
   * `created_at`, `updated_at` (TIMESTAMP)

6. **`portfolio_items`**
   * `id` (BIGINT PK)
   * `artisan_profile_id` (BIGINT FK -> `artisan_profiles.id`)
   * `media_url` (VARCHAR 500)
   * `caption` (VARCHAR 255, Nullable)
   * `sort_order` (INT, Default `0`)
   * `created_at`, `updated_at` (TIMESTAMP)

7. **`availability_schedules`**
   * `id` (BIGINT PK)
   * `artisan_profile_id` (BIGINT FK -> `artisan_profiles.id`)
   * `day_of_week` (TINYINT, Nullable: `0` Sun - `6` Sat for recurring hours)
   * `specific_date` (DATE, Nullable: for date-specific overrides/blackouts)
   * `start_time` (TIME, Nullable)
   * `end_time` (TIME, Nullable)
   * `is_blocked` (BOOLEAN, Default `false`)
   * `created_at`, `updated_at` (TIMESTAMP)

8. **`subscriptions`**
   * `id` (BIGINT PK)
   * `user_id` (BIGINT FK -> `users.id`)
   * `stripe_subscription_id` (VARCHAR 191, Unique)
   * `stripe_price_id` (VARCHAR 191)
   * `plan_interval` (ENUM: `'MONTHLY'`, `'ANNUAL'`)
   * `status` (ENUM: `'ACTIVE'`, `'PAUSED'`, `'PAST_DUE'`, `'CANCELED'`)
   * `current_period_start` (TIMESTAMP)
   * `current_period_end` (TIMESTAMP)
   * `canceled_at` (TIMESTAMP, Nullable)
   * `created_at`, `updated_at` (TIMESTAMP)

9. **`bookings`**
   * `id` (BIGINT PK)
   * `booking_reference` (VARCHAR 20, Unique, e.g., `DP-849201`)
   * `client_id` (BIGINT FK -> `users.id`)
   * `artisan_profile_id` (BIGINT FK -> `artisan_profiles.id`)
   * `service_id` (BIGINT FK -> `services.id`)
   * `scheduled_start_at` (TIMESTAMP, Indexed)
   * `scheduled_end_at` (TIMESTAMP)
   * `service_address` (VARCHAR 255)
   * `client_notes` (TEXT, Nullable)
   * `currency` (ENUM: `'EUR'`, `'GBP'`, `'USD'`)
   * `subtotal_amount` (INT - cents)
   * `platform_fee_amount` (INT - cents)
   * `total_amount` (INT - cents)
   * `status` (ENUM: `'PENDING_ACCEPTANCE'`, `'CONFIRMED'`, `'RESCHEDULE_REQUESTED'`, `'IN_PROGRESS'`, `'COMPLETED'`, `'CANCELED'`, `'DISPUTED'`, Indexed)
   * `completed_at` (TIMESTAMP, Nullable)
   * `created_at`, `updated_at` (TIMESTAMP)

10. **`transactions`**
    * `id` (BIGINT PK)
    * `booking_id` (BIGINT FK -> `bookings.id`, Nullable)
    * `artisan_profile_id` (BIGINT FK -> `artisan_profiles.id`, Nullable)
    * `type` (ENUM: `'ESCROW_HOLD'`, `'ESCROW_RELEASE'`, `'PAYOUT'`, `'REFUND'`)
    * `amount` (INT - cents)
    * `currency` (ENUM: `'EUR'`, `'GBP'`, `'USD'`)
    * `stripe_payment_intent_id` (VARCHAR 191, Nullable)
    * `stripe_transfer_id` (VARCHAR 191, Nullable)
    * `status` (ENUM: `'PENDING'`, `'SUCCEEDED'`, `'FAILED'`)
    * `created_at`, `updated_at` (TIMESTAMP)

11. **`conversations` & `messages`**
    * `conversations`: `id`, `client_id` (FK), `artisan_profile_id` (FK), `booking_id` (FK, Nullable), `last_message_at`, `created_at`, `updated_at`
    * `messages`: `id`, `conversation_id` (FK), `sender_id` (FK -> `users.id`), `body` (TEXT, Nullable), `attachment_url` (VARCHAR 500, Nullable), `read_at` (TIMESTAMP, Nullable), `created_at`, `updated_at`

12. **`reviews`**
    * `id` (BIGINT PK)
    * `booking_id` (BIGINT FK -> `bookings.id`, Unique)
    * `client_id` (BIGINT FK -> `users.id`)
    * `artisan_profile_id` (BIGINT FK -> `artisan_profiles.id`)
    * `rating` (TINYINT: `1` to `5`)
    * `comment` (TEXT, Nullable)
    * `artisan_reply` (TEXT, Nullable)
    * `created_at`, `updated_at` (TIMESTAMP)

13. **`disputes`**
    * `id` (BIGINT PK)
    * `booking_id` (BIGINT FK -> `bookings.id`, Unique)
    * `opened_by_user_id` (BIGINT FK -> `users.id`)
    * `reason` (VARCHAR 150)
    * `description` (TEXT)
    * `evidence_urls` (JSON, Nullable)
    * `status` (ENUM: `'OPEN'`, `'UNDER_REVIEW'`, `'RESOLVED_REFUND'`, `'RESOLVED_RELEASE'`, `'RESOLVED_SPLIT'`)
    * `admin_resolution_notes` (TEXT, Nullable)
    * `resolved_by_admin_id` (BIGINT FK -> `users.id`, Nullable)
    * `created_at`, `updated_at` (TIMESTAMP)

14. **`cms_contents`**
    * `id` (BIGINT PK)
    * `type` (ENUM: `'FAQ'`, `'BANNER'`, `'SETTING'`)
    * `key` (VARCHAR 100, Unique, Nullable)
    * `title` (VARCHAR 255)
    * `body` (TEXT, Nullable)
    * `image_url` (VARCHAR 500, Nullable)
    * `link_url` (VARCHAR 500, Nullable)
    * `sort_order` (INT, Default `0`)
    * `is_active` (BOOLEAN, Default `true`)
    * `created_at`, `updated_at` (TIMESTAMP)

---

## 6. API Specification (High-Level)

All endpoints are prefixed with `/api/v1` and return standard JSON envelopes: `{ "data": ..., "meta": ..., "message": ... }`.

### 6.1 Public & Waitlist
* `POST /waitlist` - Public. Payload: `{ "email": "user@example.com", "referral_source": "tiktok" }`. Returns waitlist position and confirmation.
* `GET /cms/landing` - Public. Returns active categories, FAQs, promotional banners, and waitlist count.
* `GET /artisans` - Public. Query params: `lat`, `lng`, `radius_km`, `category_slug`, `min_rating`, `date`, `currency`, `page`. Returns paginated vetted artisans.
* `GET /artisans/{uuid}` - Public. Returns artisan profile, services, portfolio items, availability slots, and reviews.

### 6.2 Authentication
* `POST /auth/register` - Public. Payload: `{ "name", "email", "password", "role", "preferred_currency" }`.
* `POST /auth/login` - Public. Payload: `{ "email", "password" }`.
* `GET /auth/{provider}/redirect` & `GET /auth/{provider}/callback` - Public (`google` or `apple`).
* `POST /auth/logout` - Auth (`CLIENT`, `ARTISAN`, `ADMIN`).
* `GET /auth/me` - Auth. Returns current user, role profile, and active subscription state.

### 6.3 Client Subscriptions & Bookings
* `POST /subscriptions/checkout` - Auth (`CLIENT`). Payload: `{ "plan_interval": "MONTHLY" | "ANNUAL", "currency": "EUR" }`. Returns Stripe Checkout URL (auto-applies `WAITLIST30` if eligible).
* `POST /subscriptions/portal` - Auth (`CLIENT`). Returns Stripe Customer Portal URL for upgrade/downgrade/pause/cancel.
* `POST /bookings` - Auth (`CLIENT`). Payload: `{ "artisan_profile_id", "service_id", "scheduled_start_at", "service_address", "client_notes" }`. Locks slot and returns Stripe `client_secret`.
* `GET /bookings` - Auth (`CLIENT` or `ARTISAN`). Lists bookings filtered by status.
* `POST /bookings/{reference}/complete` - Auth (`CLIENT`). Confirms delivery and triggers escrow release.
* `POST /bookings/{reference}/reviews` - Auth (`CLIENT`). Payload: `{ "rating": 5, "comment": "..." }`.
* `POST /bookings/{reference}/disputes` - Auth (`CLIENT` or `ARTISAN`). Payload: `{ "reason", "description", "evidence_urls" }`.

### 6.4 Artisan Portal
* `PUT /artisan/profile` - Auth (`ARTISAN`). Updates business bio, address, coordinates, radius.
* `POST /artisan/kyc` - Auth (`ARTISAN`, `multipart/form-data`). Uploads ID and proof of address to private S3 bucket.
* `POST /artisan/services` & `PUT /artisan/services/{id}` & `DELETE /artisan/services/{id}` - Auth (`ARTISAN`). CRUD for service offerings.
* `POST /artisan/portfolio` & `DELETE /artisan/portfolio/{id}` - Auth (`ARTISAN`). Upload/remove portfolio photos.
* `PUT /artisan/availability` - Auth (`ARTISAN`). Updates weekly schedule and date blackouts.
* `POST /artisan/bookings/{reference}/respond` - Auth (`ARTISAN`). Payload: `{ "action": "ACCEPT" | "DECLINE" | "RESCHEDULE", "proposed_start_at" }`.
* `POST /artisan/stripe-connect/onboard` - Auth (`ARTISAN`). Generates Stripe Connect Express onboarding link.
* `GET /artisan/earnings` & `POST /artisan/payouts` - Auth (`ARTISAN`). Returns escrow/available balance and requests withdrawal.

### 6.5 Real-Time Messaging
* `GET /conversations` - Auth (`CLIENT`, `ARTISAN`). Lists active threads with unread counts.
* `GET /conversations/{id}/messages` - Auth (`CLIENT`, `ARTISAN`). Paginated message history.
* `POST /conversations/{id}/messages` - Auth (`CLIENT`, `ARTISAN`). Sends text/attachment and broadcasts via Laravel Reverb.

### 6.6 Super Admin & Webhooks
* `POST /webhooks/stripe` - Public (Verified via `Stripe-Signature` header). Handles subscription and PaymentIntent events.
* `GET /admin/analytics` - Auth (`ADMIN`). Returns MRR, churn rate, active subscribers, GMV, and user growth.
* `GET /admin/kyc/pending` & `POST /admin/kyc/{artisan_id}/review` - Auth (`ADMIN`). Payload: `{ "decision": "APPROVED" | "REJECTED", "reason" }`.
* `GET /admin/disputes` & `POST /admin/disputes/{id}/resolve` - Auth (`ADMIN`). Executes refund/release/split in Stripe.
* `CRUD /admin/cms/{type}` - Auth (`ADMIN`). Manages categories, FAQs, and banners.

---

## 7. UI/UX & Screen Inventory

### 7.1 Design Direction
* **Visual Theme:** Dark-mode luxury community aesthetic anchored by the live `diasporaplug.eu` waitlist interface-deep charcoal/obsidian surfaces (`#0F1115` / `#161920`), crisp white primary typography, warm coral-orange primary CTAs (`#F25C2A`), and electric cyan accents (`#38BDF8`) for trust badges and subscription highlights.
* **Responsiveness:** Mobile-first breakpoints (`375px` mobile, `768px` tablet, `1280px+` desktop) so users coming from TikTok and WhatsApp links experience native-app fluidity on mobile browsers.
* **Global State Handling:**
  * **Loading States:** Skeleton shimmer cards for artisan grids, booking lists, and analytics KPIs.
  * **Empty States:** Custom illustrated/icon prompts with clear next actions (e.g., *"No artisans match these filters yet - expand your radius or browse all categories"*).
  * **Error States:** Non-intrusive toast notifications for API errors and inline field validation messages on forms.

### 7.2 Screen Inventory

1. **Public & Auth Screens**
   * `/` - **Pre-Launch / Hero Landing Page:** Waitlist email capture (`30% off first 3 months` badge), featured service categories strip, trust pillars (KYC Verified, Escrow Protected), FAQ accordion, and footer.
   * `/explore` - **Marketplace Directory & Map View:** Search bar (Google Places), category pills, filter drawer (distance, rating, price, availability), artisan cards, and split-screen map toggle.
   * `/artisans/:uuid` - **Artisan Storefront Profile:** Cover/avatar, KYC Verified badge, rating summary, bio, portfolio gallery lightbox, service menu with "Book Now" triggers, interactive availability preview, and client reviews.
   * `/login` & `/register` - **Auth & Onboarding Flow:** Social login buttons (Google, Apple), role selector (Client vs. Artisan), and multi-step Artisan KYC wizard.

2. **Client Portal Screens**
   * `/client/dashboard` - **Client Home:** Active subscription status banner, upcoming bookings, and recently viewed artisans.
   * `/client/bookings/:reference/checkout` - **Booking & Escrow Checkout:** Date/time slot picker, address input, fee breakdown (showing `$0` fee for subscribers), and Stripe Elements card/Apple Pay/Google Pay form.
   * `/client/bookings` - **My Bookings:** Tabs for *Upcoming*, *Completed*, and *Canceled/Disputed*, with buttons for *Confirm Completion*, *Leave Review*, and *Open Dispute*.
   * `/client/subscription` - **Membership Management:** Current plan details, waitlist discount tracker, and link to Stripe billing portal.
   * `/messages` - **In-App Chat:** Two-pane conversation list and real-time message thread with image upload and booking context card.

3. **Artisan Portal Screens**
   * `/artisan/dashboard` - **Provider Overview:** KYC verification status alert, pending booking requests requiring action, today's schedule, and quick earnings summary.
   * `/artisan/orders` - **Order Management:** Accept/Decline/Reschedule incoming requests and view client notes.
   * `/artisan/services-portfolio` - **Catalog & Portfolio Editor:** CRUD modals for services/pricing and drag-and-drop portfolio photo manager.
   * `/artisan/availability` - **Schedule Manager:** Weekly recurring hours matrix and date-picker for blocking unavailable dates.
   * `/artisan/earnings` - **Earnings & Stripe Payouts:** Pending escrow vs. available balance ledger, Stripe Connect setup status, and withdrawal button.

4. **Super Admin Screens**
   * `/admin/dashboard` - **Executive Analytics:** MRR, Churn Rate, Active Subscribers, Total Bookings, and revenue charts.
   * `/admin/kyc-queue` - **KYC Verification Center:** Side-by-side secure document viewer (signed URLs) with Approve/Reject controls.
   * `/admin/disputes` - **Dispute & Escrow Console:** Ticket details, read-only chat transcript viewer, and Stripe refund/release action buttons.
   * `/admin/cms` - **Platform CMS:** Tabs for managing Service Categories, FAQs, and Promotional Banners.

---

## 8. Phased Implementation Roadmap (Milestones)

Antigravity should execute and verify the build strictly in the following sequential milestones:

* **Milestone 1: Project Scaffolding, Database Migrations & Waitlist MVP**
  * Initialize Laravel 11 API + Vue.js 3 (Vite + Tailwind CSS + Pinia) monorepo or split structure.
  * Implement all 14 database migrations and seed `categories` (Cooks, Barbers, Braiders, Tailors, Makeup Artists, Photographers, Drivers, Movers, Cleaners, Carpenters, Electricians, etc.) and initial CMS FAQs.
  * Build the dark-mode Landing & Waitlist screen (`/`) connected to `POST /api/v1/waitlist` with duplicate detection and confirmation email.
  * *Verification:* Automated feature test confirming waitlist signup persistence, duplicate email handling, and responsive rendering on `375px` and `1440px`.

* **Milestone 2: Authentication, RBAC & Social OAuth**
  * Configure Laravel Sanctum, role-based middleware (`client`, `artisan`, `admin`), and Socialite (Google & Apple).
  * Build `/login`, `/register`, email verification, and role-specific onboarding flows.
  * *Verification:* Feature tests verifying role isolation (e.g., Clients cannot access `/artisan/*` or `/admin/*`), OAuth callback handling, and waitlist email auto-linking.

* **Milestone 3: Artisan Profiles, KYC Upload & Geolocation Search**
  * Build Artisan profile editor, service CRUD, portfolio image uploads (S3), availability schedule manager, and private-bucket KYC document upload.
  * Integrate Google Maps Places Autocomplete and build `GET /api/v1/artisans` with spatial radius filtering.
  * *Verification:* Verify spatial queries return accurate distance sorting and unapproved (`PENDING`) artisans are strictly excluded from public search.

* **Milestone 4: Stripe Subscriptions & Booking Escrow Engine**
  * Integrate Stripe Checkout/Portal for monthly/annual subscriptions (including `WAITLIST30` 3-month `30%` coupon auto-application).
  * Build interactive slot-locking booking flow, Stripe PaymentIntent escrow capture, Artisan accept/decline/reschedule endpoints, and Stripe Connect Express payouts.
  * Implement the `48-hour` auto-release scheduled command and webhook handlers.
  * *Verification:* Stripe CLI webhook simulation tests covering subscription lifecycle, double-booking lock prevention, escrow hold, and payout transfer.

* **Milestone 5: Real-Time Messaging, Reviews & Admin Operations**
  * Configure Laravel Reverb WebSockets and build `/messages` real-time chat with image attachments.
  * Build post-completion rating/review submission and rating aggregation on `artisan_profiles`.
  * Build Super Admin Dashboard: MRR/churn analytics queries, KYC review queue, Escrow Dispute resolution console, and CMS manager.
  * *Verification:* End-to-end test covering booking -> chat -> completion -> review -> admin dispute refund/release.

* **Milestone 6: Hardening, CI/CD & Production Deployment**
  * Configure Nginx, SSL, Redis queues, Supervisor workers, rate limiting, and GitHub Actions deployment workflow.
  * *Verification:* Run full Pest/PHPUnit test suite, Lighthouse mobile performance audit (`>90`), and security header checks.

---

## 9. Security & Non-Functional Requirements

### 9.1 Authentication, Authorization & Data Privacy
* **Strict RBAC & Policy Checks:** Every API mutation must authorize resource ownership via Laravel Policies (e.g., an Artisan can only edit their own `services` and `availability_schedules`; a Client can only complete or review their own `bookings`).
* **KYC Document Isolation:** Government IDs and proof-of-address files must never be stored in a public directory or public bucket. Store in `AWS_KYC_BUCKET` with server-side encryption and generate short-lived (`15-minute`) pre-signed URLs exclusively for authenticated Super Admins.
* **GDPR Compliance:** Include explicit privacy policy consent checkboxes at registration/waitlist signup, data export capability, and account deletion/anonymization workflows for EU users.

### 9.2 Input Sanitization & Financial Integrity
* **Validation:** Enforce strict Laravel `FormRequest` validation on all endpoints; strip HTML tags from user-generated text (`bio`, `comment`, `messages`) to prevent stored XSS.
* **Idempotency & Atomic Transactions:** Wrap all booking slot reservations, escrow state transitions, and Stripe webhook handlers in `DB::transaction()` with idempotency keys to prevent duplicate charges or payouts.
* **Rate Limiting:** Apply strict throttling on public endpoints (`POST /waitlist`: 5 requests/minute per IP; `POST /auth/login`: 10 requests/minute per IP).

### 9.3 Performance & Reliability Targets
* **API Latency:** `95th percentile (p95)` response time under `350ms` for search and read endpoints; under `500ms` for WebSocket message broadcast.
* **Uptime & Zero-Downtime Deploys:** Target `99.9%` availability using atomic symlink releases in CI/CD, Redis-backed queue retries (3 attempts with exponential backoff), and daily automated encrypted MySQL backups to object storage.