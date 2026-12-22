# DiasporaPlug EU — Product & Feature Breakdown for AI Explainer Video

---

## 1. Platform Overview (The Elevator Pitch)

### What DiasporaPlug EU Is
**DiasporaPlug EU** is a verified services and storefronts marketplace built to connect diaspora communities across Europe, Africa, and global hubs with trusted, identity-checked professionals and specialty shops. Instead of relying on risky word-of-mouth referrals or unprotected bank transfers in social media groups, customers can discover specialists across 30 categories—from home cooks, braiders, and tailors to plumbers, IT specialists, and African grocery stores—and pay safely through built-in escrow protection. Behind the scenes, the platform handles multi-language localization, live EUR and NGN currency conversion, verified payouts, and dispute resolution in one unified system.

### Target Audience & User Roles
* **Clients & Everyday Customers:** Diaspora residents and shoppers looking to discover vetted professionals or local specialty stores, chat before booking, pay safely in EUR (€) or NGN (₦), and confirm service delivery before funds are released.
* **Artisans & Business Vendors:** Solo service providers, mobile craftsmen, physical storefronts (such as restaurants, bakeries, and Afro-groceries), and hybrid businesses who want an online storefront, booking calendar, verified badge, and automated bank payouts in Europe or Africa.
* **Affiliate Partners:** Community ambassadors and creators who receive custom referral links to invite new clients and verified vendors and earn per-signup EUR commissions tracked in a dedicated partner dashboard.
* **Platform Administrators & Compliance Team:** Super Admins and delegated sub-admins with role-based permissions who verify vendor ID documents, arbitrate disputes, configure payment gateways and exchange rates, manage categories and site content, and oversee platform growth.

---

## 2. Core Features & User Journey (Step-by-Step)

### Step 1: Smart Localization & Onboarding (Auth, Phone, Language & Currency)
* **What the user does:** Visitors land on DiasporaPlug EU and can immediately browse or sign up via email/password or one-click **Google Sign-In**, selecting either a **Client** or **Artisan/Vendor** account. During registration, users enter an international phone number with a country code (and existing users missing a phone number are gently prompted to add one right after logging in). If a user needs help while verifying their email address, a one-click **WhatsApp Support** button opens a pre-filled WhatsApp message containing their email address.
* **What happens behind the scenes:** The platform automatically detects the visitor's region to pre-select one of **7 supported languages** (English, French, German, Dutch, Spanish, Portuguese, or Italian) and their display currency (**EUR €** or **NGN ₦**—defaulting visitors in Nigeria to Naira and European/global users to Euro). Manual switchers in the header let anyone override their language or currency at any time, saving preferences for future visits. Waitlist emails are automatically matched upon signup, and affiliate referral links are remembered for 30 days.

### Step 2: Artisan KYC Verification, Storefront Setup & Scheduling
* **What the user does:** New artisans complete a guided onboarding flow where they choose their business model (**Mobile Artisan**, **Physical Store**, or **Hybrid**), pick one of **30 workforce and shop categories**, set pickup/delivery options, upload a logo, cover banner, and portfolio work, add service packages with fixed or hourly pricing, and configure weekly opening hours or blocked calendar dates. To unlock public listing visibility and payouts, they upload a Government-Issued Photo ID and a verification selfie.
* **What happens behind the scenes:** Sensitive identity files are stored privately, and the vendor is queued for compliance review while hidden from public search. Once an Admin reviews the ID and selfie and approves KYC—and directory visibility is enabled—the vendor receives an approval email notification and goes live across the marketplace, complete with automatic map coordinates resolved from their city or address.

### Step 3: Discovery, Multi-Filtering & Interactive Map Search
* **What the user does:** Clients browse featured pros on the homepage or open the **Explore Directory** to search by name, city, address, or specialty across 30 categories—ranging from cooks, barbers, braiders, tailors, and grocery stores to plumbers, electricians, auto mechanics, IT support, tutors, eldercare, legal/immigration helpers, and event planners. Shoppers can filter results by **Country**, **Service Mode** (Physical Storefront, Mobile/Home Visit, Pickup, or Delivery), **Business Tier**, and **Minimum Rating**, sort by rating, review count, or price, and switch between **Grid View** and an interactive **Live Map View** where clicking price pins opens storefront previews.
* **What happens behind the scenes:** **Pro Business** subscribers are automatically prioritized at the top of search results with a golden **PRO BUSINESS** frame and crown badge, **Standard Business** subscribers stand out with a blue **STANDARD BUSINESS** frame and store badge, and all storefronts are kept strictly KYC-vetted. Prices convert dynamically between EUR and NGN using the platform's exchange rate.

### Step 4: Pre-Booking Chat & Protected Escrow Checkout
* **What the user does:** Before or after booking, clients and vendors can message each other in real time inside the **Messages** hub, with read receipts and quick booking links. When ready to order, the client selects quantity, date/time (checked live against the vendor's working hours and blocked dates), chooses **Home Visit**, **Store Pickup**, or **Delivery**, and picks an available payment method across **Stripe Connect** (cards, Apple Pay, Google Pay, SEPA), **Paystack**, or **Flutterwave**.
* **What happens behind the scenes:** Checkout automatically filters payment gateways so clients only see providers enabled for their active currency (**EUR** or **NGN**), and calculates the transparent platform protection fee (default 10% for mobile/artisan bookings and 5% for physical store orders, configurable by Admin). Payment is verified via secure gateway callbacks and signed webhooks, placing funds into **Escrow Hold** rather than paying the vendor early, while triggering confirmation emails to both client and artisan.

### Step 5: Order Fulfillment, 48-Hour Auto-Release, Disputes & Verified Reviews
* **What the user does:** Artisans manage incoming paid requests in their **Orders Dashboard**, where they can **Accept**, **Decline**, or propose a **Reschedule**. Once the job is finished or the order is handed over, the client clicks **Confirm Completion** and submits a verified 1–5 star rating and review (which the artisan can publicly reply to). If something goes wrong, either party can open a **Dispute** with a written explanation and evidence.
* **What happens behind the scenes:**
  * If the artisan declines an order, the system automatically issues a refund through the original payment gateway and emails the client.
  * When the client confirms completion—or automatically **48 hours after the scheduled appointment** via scheduled background job if no dispute has been filed—escrow is released into the artisan's unified EUR ledger balance.
  * If a dispute is opened, escrow release freezes immediately until an Admin arbitrates (**100% Refund to Client**, **100% Release to Artisan**, or **50/50 Split**).
  * Every verified review automatically updates the artisan's live average rating and notifies them by email.

### Step 6: Dual-Currency Vendor Payouts & Memberships
* **What the user does:** Verified artisans visit their **Earnings & Payouts** page to monitor Escrow Pending vs. Available Balance, link a payout destination (**Stripe Express Connect** for EUR bank accounts, **Paystack** for verified Nigerian Naira bank accounts, or **Flutterwave** for EUR SEPA/IBAN and pan-African/global bank transfers), and withdraw once their balance reaches at least **€20.00 equivalent**. Vendors can also upgrade between **Standard Vendor (€2.99/mo or €26.99/yr)** and **Pro Business (€4.99/mo or €44.99/yr)** from the Membership page.
* **What happens behind the scenes:** All vendor balances stay anchored in base EUR (preventing currency drift) and convert at withdrawal time using the active EUR/NGN rate when cashing out in Naira. Monthly vendor subscriptions automatically offer a **3-day free trial** via card binding, with scheduled background billing handling post-trial charges, recurring renewals, and automatic Pro featured-placement management.

### Step 7: Affiliate Partner Program & Admin Operations Console
* **What the user does:** Approved **Affiliate Partners** log into their portal (`/affiliate`) to copy general, client-focused, or artisan-focused invite links and watch live clicks, pending referrals, approved commissions, and paid totals. Meanwhile, **Admins** run the entire marketplace from a permission-scoped console featuring Executive MRR/GMV KPIs, KYC document inspection, Dispute arbitration, User profiles with suspension/grant controls and safe support **User Impersonation**, Category & CMS/FAQ editors, Affiliate payout settlement, and **Gateway & Live FX Rate Settings** (including a one-click live EUR-to-NGN market rate checker).
* **What happens behind the scenes:** Client referrals unlock commission automatically upon email verification, and artisan referrals qualify automatically upon KYC approval or paid vendor subscription, while custom Admin Roles enforce granular access to each console module.

---

## 3. Key Selling Points & Differentiators

1. **Built-In Escrow Protection with Automated 48-Hour Release & Dispute Freeze:** Clients never lose money to no-shows (declined bookings refund automatically through the payment gateway), and honest artisans never have to chase late invoices thanks to 48-hour post-service escrow release—while Admins can split, refund, or release disputed funds in one click.
2. **True Dual-Currency & Multi-Gateway Engine (EUR € + NGN ₦ across 3 Gateways):** Diaspora customers in Europe can browse and pay in Euro via Stripe Connect while customers or vendors connected to Nigeria operate seamlessly in Naira via Paystack or Flutterwave—complete with currency-aware gateway filtering, unified EUR vendor accounting, Naira/SEPA bank withdrawals, and live EUR/NGN market rate checking for Admins.
3. **Hyper-Localized in 7 Languages Right Out of the Box:** Automatic geo-location and city detection paired with manual switching lets clients and providers use the entire marketplace, storefront categories, and booking flow comfortably in English, French, German, Dutch, Spanish, Portuguese, or Italian.
4. **Supports Both Skilled Trades and Local Brick-and-Mortar Stores in 30 Categories:** Unlike platforms limited to either freelancers or shops, DiasporaPlug EU supports **Mobile Artisans**, **Physical Stores**, and **Hybrid** businesses across 30 categories—handling hourly availability calendars alongside Store Pickup, Local Delivery, and multi-item quantities.
5. **KYC-Gated Trust & Tiered Storefront Visibility (Gold Pro & Blue Standard):** Every public provider passes human identity-and-selfie verification before appearing on the directory or interactive map, while paid vendor tiers give businesses clear visual differentiation and search priority starting with a 3-day free trial.

---

## 4. AI Video Explainer Script & Scene Outline (60–90 Seconds)

### Hook (0–10s)
* **Visual Cue:** Fast-paced split screen: on the left, messy social media group chats, unanswered DMs, and risky direct bank transfer screenshots; on the right, a smooth dark-and-gold UI transition revealing the **DiasporaPlug EU** logo and verified directory cards lighting up across an interactive map.
* **Voiceover Narration:** "Tired of hunting through group chats to find a trusted chef, braider, tailor, or tradesperson—and hoping your bank transfer actually delivers? Meet **DiasporaPlug EU**, the verified marketplace built for our global diaspora."

### Problem & Solution (10–25s)
* **Visual Cue:** Animated 3-step bridge graphic moving from *Client Search* → *Escrow Lock* → *Artisan Payout*, overlaid with 7 floating country/language badges (EN, FR, DE, NL, ES, PT, IT) and EUR (€) / NGN (₦) currency icons.
* **Voiceover Narration:** "Every provider on DiasporaPlug EU is identity-checked before they ever appear in search. Browse in 7 languages, see prices live in Euro or Naira, and book with total peace of mind—because your payment stays safely protected until the job is done."

### Feature Walkthrough / Visual Scenes (25–70s)

#### Scene 1: Discovery Across 30 Categories & Interactive Map (25–37s)
* **Visual Cue:** Screen mockup of the **Explore Directory** page: user filters by Country (`Italy`, `France`, `Nigeria`), toggles `Delivery Available`, clicks the Map View icon, and zooms into glowing gold **Pro Business** and blue **Standard Business** price pins on the dark interactive map, opening a storefront card.
* **Voiceover Narration:** "Need a local Afro-grocery with delivery, a home-visit plumber, or a bridal stylist? Filter 30 specialist categories by country, pickup or delivery mode, and rating—or pinpoint verified pros right on our live interactive map."

#### Scene 2: Real-Time Schedule & Escrow Checkout (37–49s)
* **Visual Cue:** Clicking `Book Service` on a vendor storefront: selecting an open time slot from the vendor's live schedule, switching currency between **EUR €** and **NGN ₦** as payment options automatically update (**Stripe Connect**, **Paystack**, **Flutterwave**), and completing checkout into an `Escrow Protected` lock screen.
* **Voiceover Narration:** "Chat directly with your provider, lock in an open slot on their real-time calendar, and pay seamlessly in Euro or Naira through Stripe, Paystack, or Flutterwave—with funds held safely in escrow."

#### Scene 3: Delivery Confirmation & Dual-Currency Vendor Payouts (49–60s)
* **Visual Cue:** Split UI: Client clicks `Confirm Completion` and drops a 5-star review; instantaneously, an animated green flow moves funds from *Escrow Pending* into the Artisan's **Available Balance**, where the vendor clicks `Request Payout` to their European IBAN or Nigerian bank account.
* **Voiceover Narration:** "Once you're happy with the service, confirm completion with one click—or let our automated 48-hour protection handle it—releasing funds straight to the vendor for fast EUR or Naira bank payouts."

#### Scene 4: Growth Tools for Artisans & Partners (60–70s)
* **Visual Cue:** Showcase transitioning from the KYC verification badge to **Standard Business (Blue)** and **Pro Business (Gold)** cards with a `"3-Day Free Trial"` tag, then zooming into the **Affiliate Dashboard** tracking invite clicks and EUR commissions.
* **Voiceover Narration:** "For artisans and shop owners, launch your verified storefront with a 3-day free trial, stand out with Standard or Pro Business placement, and grow even faster through our built-in affiliate partner program."

### Call to Action (70–90s)
* **Visual Cue:** Clean dark hero screen displaying `diasporaplug.eu` alongside two bold glowing buttons: **Explore Verified Pros** (teal) and **List Your Business** (orange/gold), plus a `Free Forever for Clients` badge and Google Sign-In pill.
* **Voiceover Narration:** "Safe for clients. Built for diaspora businesses. Sign up free with email or Google in seconds, or launch your verified storefront today at **diasporaplug.eu**."
