# SkillBridge

> *I teach what I know, and I learn what I need.*

SkillBridge is a skill-exchange learning platform for university students. A student who knows PHP and wants to learn UI/UX can find a student who knows UI/UX and wants to learn PHP, and the two can run a structured exchange together.

Built with **Laravel 12**, MySQL, Blade templates and vanilla JavaScript.

---

## Live Demo

### 1. Student Dashboard
Public home page with live platform stats, popular listings, and quick access to browsing and sign-up.

![Landing Page](screenshots/01-landing-page.png)

### 2. AI Learning Roadmap
Live platform statistics, exchanges by status, most listed skills, and moderation tools for users, categories, skills, listings, exchanges, reports, credit requests and settings.

![Admin Dashboard](screenshots/02-admin-dashboard.png)

### 3. Landing Page
Personal overview with skills taught/learned, active listings, pending requests, credit balance, and AI Smart Matches with compatibility scores.

![Student Dashboard](screenshots/03-student-dashboard.png)

### 4. Admin Dashboard
Personalised week-by-week learning plans generated for a chosen skill, with steps, resources, and a shortcut to find a partner.

![AI Learning Roadmap](screenshots/04-ai-roadmap.png)

---

## Features

**Students**
- Register, sign in, and build a profile with photo and bio
- List skills they know (with proficiency) and skills they want to learn
- Publish weekly availability and **offer** / **request** listings
- Discover listings and complementary students (two-way matches)
- Send, accept or decline exchange requests
- Schedule sessions with meeting links and notes
- Private messaging inside each exchange
- Complete exchanges and review each other (1–5 stars)
- Notifications and AI learning roadmaps

**Administrators**
- View platform statistics
- Moderate users, categories, skills, listings, exchanges, sessions and reports
- Manage credit requests and platform settings

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Database | MySQL / MariaDB (SQLite in-memory for tests) |
| Views | Blade templates + anonymous components |
| Styling | Custom CSS design system, Plus Jakarta Sans, Font Awesome 6 |
| JavaScript | Vanilla JS (no build step) |
| Auth | Laravel session guard |
| AI | Pluggable `RoadmapGenerator`: built-in template or local Ollama |
| Tests | PHPUnit 11 feature tests |

## Getting Started

```bash
git clone <your-repo-url>
cd SkillBridge_masterb
composer install
cp .env.example .env
php artisan key:generate
# configure your database in .env, then:
php artisan migrate --seed
php artisan serve
```

### Stripe test payments

Use Stripe **test-mode** keys while developing: `STRIPE_KEY` should be a test publishable key, `STRIPE_SECRET` a test secret key, and `STRIPE_WEBHOOK_SECRET` the signing secret from your test webhook listener. Set `STRIPE_CURRENCY` to a currency enabled for that Stripe account in Test Mode, and keep `STRIPE_EXCHANGE_FEE_AMOUNT` in major units (for example, `10.00` USD). The backend stores the configured amount and currency with each payment and converts to Stripe minor units only when creating Checkout.

The webhook endpoint is `POST /api/stripe/webhook`. Configure it to send Checkout completion/expiration, payment failure, and refund events. A browser return to the success page is informational; only a verified webhook marks a payment paid. Run the local payment workflow tests with:

```bash
php artisan test --filter=StripePaymentWorkflowTest
```

## Documentation

Full technical documentation (schema, models, services, routes) is in [`SKILLBRIDGE_DOCUMENTATION.md`](SKILLBRIDGE_DOCUMENTATION.md).
](https://github.com/talaaloqaili-arch/SkillBridge_masterpeace)
