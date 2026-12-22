<div align="center">

<img src="public/images/logo.png" alt="SmartTech logo" width="96">

# SmartTech – Smartphone E-shop

A full-stack, server-side rendered e-commerce web application for selling smartphones,
built with **Laravel 13**, **PostgreSQL** and **Tailwind CSS**.

[![Tests](https://github.com/AkosKappel/WTECH-Laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/AkosKappel/WTECH-Laravel/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Live demo](https://img.shields.io/badge/demo-live-4F46E5?logo=googlechrome&logoColor=white)](https://wtech.akoskappel.dev)

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.6-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-19-4169E1?logo=postgresql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

[**Live demo**](https://wtech.akoskappel.dev) · [Case study](https://akoskappel.dev/projects/smarttech-e-shop) · [Screenshots](#screenshots) · [Getting started](#getting-started)<br>
<sub>The demo is self-hosted on a home server, so it may occasionally be offline.</sub>

<br>

<img src="docs/screenshots/catalog.png" alt="Product catalog with brand filters applied" width="900">

</div>

---

## Table of Contents

- [About the Project](#about-the-project)
- [Academic Context](#academic-context)
- [The Assignment](#the-assignment)
- [Features](#features)
- [Screenshots](#screenshots)
- [Tech Stack](#tech-stack)
- [Data Model](#data-model)
- [Design Decisions](#design-decisions)
- [Implementation Highlights](#implementation-highlights)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Routes Overview](#routes-overview)
- [Roadmap](#roadmap)
- [Project History](#project-history)
- [What I Learned](#what-i-learned)
- [Author](#author)
- [License](#license)

---

## About the Project

**SmartTech** is an online store for smartphones. It covers the whole shopping flow:

- browsing a catalog you can filter and search,
- viewing product details,
- managing a shopping cart that is kept across sessions,
- a three-step checkout with delivery and payment selection, which works with or without an account.

A separate, role-protected **admin zone** lets administrators manage the catalog, including uploading and deleting product images.

The whole application is rendered on the server using Laravel's Blade templates. JavaScript is used only for small UI improvements such as quantity selectors, image switching and the mobile menu.

## Academic Context

I built this project as the semester project for **Web Technologies (WTECH)** in the 2nd year of my Bachelor's studies at the
[Faculty of Informatics and Information Technologies, Slovak University of Technology in Bratislava](https://www.fiit.stuba.sk/)
(_Fakulta informatiky a informačných technológií STU v Bratislave_), winter semester **2021/2022**.

It was my **first project with Laravel**, and my introduction to MVC frameworks, the Eloquent ORM, migrations, authentication and server-side rendering in PHP.

## The Assignment

The goal was to build an e-shop in a domain of our choice that covers a defined set of use cases. The work was done in pairs over the semester and split into three graded phases. The recommended stack was **Laravel** with **PostgreSQL**.

### Phases

| Phase | Deadline | Deliverable | Points |
|---|---|---|---|
| **1. Sketches** | 10 Oct 2021 | Wireframes for every page, for extra-large (desktop) screens | 8 |
| **2. Templates & data model** | 7 Nov 2021 | Responsive HTML/CSS templates for every use case (16 pts), logical data model as a UML class diagram (2 pts) | 18 |
| **Checkpoint** | 15–16 Nov 2021 | Working customer-facing part, demonstrated live (pass/fail) | 4 |
| **3. Implementation** | 5 Dec 2021 | Server-side rendered customer-facing part and admin zone in Laravel, complete database (schema and data), final documentation | 20 |

Phase 2 was graded on template coverage, responsive design, correct use of HTML5 semantic elements, code formatting and naming consistency, and the quality of the logical data model.

### Required Use Cases

**Customer side**

- Product listing for a category, with:
  - filtering by at least 3 attributes (e.g. price range, brand, colour)
  - pagination
  - sorting (e.g. by price, ascending or descending)
- Product detail page, with adding any quantity to the cart
- Full-text search over the product catalog
- Shopping cart:
  - change the quantity of a product and remove products
  - choose delivery and payment
  - enter delivery details (with validation)
  - complete the order
  - **order without logging in** (guest checkout)
  - **keep the cart across sessions** for logged-in users
- Customer registration, login and logout

**Admin side**

- Admin login and logout, allowed only for users with the `ADMIN` role
- Product list
- Create a product, with image upload and at least one lookup list (e.g. choose a colour from a `<select>`)
- Edit a product, with image upload and a list of existing images that can each be removed
- Delete a product, which also deletes its image files from disk

### Documentation Requirements

The final submission had to include:

- the physical data model,
- the design decisions made (e.g. why each external library was added, how roles were handled),
- a short description of how the key use cases were implemented (changing quantity, login, search, adding to cart, pagination, filtering),
- screenshots of the homepage, product detail, login and cart.

The sections below cover the same topics.

## Features

### Storefront
- **Homepage** with a carousel of best-selling phones (units sold in the last 90 days, only in stock and with images, one card per model) and a brand showcase
- **Product catalog** with 12 products per page and equal-size product cards
- **Typo-tolerant search** ("samsng", "iphon 15", "gogle pixel") using PostgreSQL trigram similarity, across names, brands and descriptions in every language, ranked by relevance; a search without results suggests a corrected spelling ("samsnug galxy" → "samsung galaxy")
- **Live search suggestions** in the header while typing: image, price and stock, with keyboard navigation
- **Quick find** with Ctrl+K / Cmd+K: a command palette that jumps to any page the visitor may open and lists matching phones while typing
- **Filters:** price range (a dual slider, number fields and quick picks such as €400 – €700), brands with logos and a quick brand search, colour swatches, RAM, display size, operating system and in-stock only, each with a live count of matching phones
- **Collapsible filter sections** that remember their state and still show the selected values when collapsed, each with its own "Clear"
- **Sale prices** with a "−20 %" badge and the old price struck through, an "On sale" filter, and sorting by the biggest discount
- **Sorting** by relevance, newest, recommended (in stock, recent sales, then reviews), price, discount or name; active filters shown as removable chips (with colour dots, brand logos and icons) and "Clear all"
- **No page reloads:** filter changes, chips, sorting and pagination update the results in place, with the address bar, title and back/forward buttons kept in sync; screen readers hear the new result count
- **Clean, shareable URLs** such as `/smartphones?brand=apple,google&price=-800&sort=price-asc`, and a page per brand such as `/smartphones/brand/apple`. The form and links still work without JavaScript, and old-style links redirect permanently
- **Reviews** with star ratings (one per customer, "Verified purchase" for buyers), a **wishlist**, and a **side-by-side comparison** of up to four phones
- **Product detail** page with technical specs (RAM, OS and version, display size, resolution, dimensions), an image gallery, and a quantity selector that updates the total price live, under readable URLs such as `/smartphones/24-apple-iphone-15-pro-256gb`
- **Similar phones** on the product page: phones in stock that are closest in price, operating system, brand and display size, one per model
- **Search-engine ready:** canonical links, structured data (products with price and availability, breadcrumbs, the site search box), a sitemap with the products and brand pages, and `noindex` on search and other filter pages
- **Dark mode** that follows the system or a light/dark choice from the header, with no flash on page load
- **Fast:** WebP thumbnails for product cards and lists, compressed text responses and cached static files
- **Accessible:** a skip link, the current page marked in the navigation, labelled icon buttons, menus that report their state, and success messages as toasts that screen readers announce

### Cart & Checkout
- **Session-based cart**: add, update quantity (limited to available stock) and remove items
- **Discount codes** (a percentage or a fixed amount, with an optional minimum order, expiry date and usage limits), checked again at checkout and shown on the order
- **Cart kept across sessions**: the cart is saved to the database on logout and merged with the guest cart on login
- **Three-step checkout**: delivery address, then delivery method, then payment method
  - Delivery: courier, personal pickup, post office, parcel locker
  - Payment: cash on delivery, bank transfer, credit card, Apple Pay, Google Pay (simulated; no real payment is taken)
- **Order confirmation page** with the order number, items at the prices paid, total, delivery and payment details. Guests who ticked "create an account" can set a password right there
- **Guest checkout**, with the option to turn the guest into a registered account after ordering
- **Stock tracking**: available quantities are reduced when an order is placed

### User Accounts
- Registration, login, logout and password reset, built on Laravel Breeze
- **Profile page** for editing personal and address details, which are used to pre-fill checkout
- **Order history** with the details and status of every past order, and a **printable invoice**
- **Cancelling an order** while it is new or paid; the phones go back to stock and the discount code can be used again
- **Order updates:** a notification and an e-mail when the shop changes the status of an order (guests get only the e-mail)
- **Wishlist alerts:** when a phone on the wishlist is back in stock or its price falls, the customer gets a notification (a bell with the unread count in the header and a notifications page) and an e-mail, sent through the database queue
- **Password change**, checked against the current password with a custom validation rule
- Login and logout events are written to the application log

### Admin Zone
- Protected by gates and a `SmartphonePolicy`; designed like the rest of the shop, with icons from one shared icon component
- **Products:** a searchable, sortable list with thumbnails and stock badges; a form in cards with brand logos, colour swatches, descriptions per language, sale prices with optional dates, drag-and-drop image upload with previews, and inline validation
- **Images** are re-encoded, scaled down to 1600 px and given a WebP thumbnail on upload; deleting a product also deletes its files
- **Orders:** every order with revenue, customer count, best sellers and low stock, and a status per order that only moves forward (new, paid, shipped, delivered). An order can be cancelled until it is delivered, which returns its phones to stock and takes it out of the sales figures
- **Discount codes:** create, edit and delete
- **Visitors:** page views and visitors per day, top pages and products, referrers, devices and browsers, counted without cookies or IP addresses
- **Translations:** every UI text in German and Slovak, with search, filters for missing texts, checks for placeholders and plural forms, and JSON export and import
- **Maintenance:** plan a window (announced in a banner beforehand), take the shop down with a message and an expected end, and keep using it as the admin who turned it on
- **Try it:** "Try the admin demo" on the login page creates a throwaway demo admin. Demo admins add products that only they see, never touch the shop's products, orders or the account, and everything they make is deleted every night
- **Error diagnostics:** when something breaks, admins see the exception, the stack trace (app code with the surrounding lines, framework frames collapsed) and the request, with passwords, tokens and cookies hidden, right on the error page, while debug mode stays off. A "Preview error page" link shows it on demand

### Catalog API
- A **read-only JSON API** at `/api/smartphones` with the catalog's filters, sorting and pagination, and `/api/smartphones/{id}` for one phone
- Public, rate-limited per visitor, without sessions or cookies; errors are always JSON

### Error Pages
- Styled, translated pages for **404, 403, 419 (expired form), 429 (too many requests), 500 and 503**, plus generic 4xx/5xx pages; the maintenance page shows the expected wait
- A **smart 404**: for a missing product URL such as `/smartphones/pixel-8` it searches for matching phones, otherwise it shows the newest ones
- Unexpected errors get a **reference** (e.g. `ERR-7F3A9C`) that is shown to the visitor and written to the log, so a reported error can be found
- **Error log** for admins: the errors of the last 14 days, the same error grouped with its count, last time and references
- The 500 page doesn't touch the database or session, and if an error page itself fails, a plain fallback page is shown

### Languages
- The whole shop is available in **English, German and Slovak**: interface, info pages, validation messages, e-mails and product descriptions
- Prices in each language's format (`€1,234.56`, `1.234,56 €`, `1 234,56 €`)
- **Own URLs per language:** `/de/…` and `/sk/…` (English has no prefix), linked with `hreflang` and listed in the sitemap
- A **language switcher with flags** in the header and on the sign-in pages; the choice is remembered in a cookie, and first-time visitors are sent to their browser's language if it's supported
- Product descriptions are stored per language (the admin form has a field for each), falling back to English
- `php artisan lang:missing` lists any texts that still need a translation

### Demo Mode
- A **demo notice** on every page, plus About, Contact, Terms, Privacy and fictional shop-policy pages
- Author and profile links configured through `DEMO_*` variables in `.env`
- **Nightly reset** (`php artisan demo:reset`): rebuilds the database from the seeders (with a few phones on sale and the code `DEMO10`), removes uploaded images, and clears sessions and caches, run by Laravel's scheduler in its own container. Visitor statistics and planned maintenance survive it

## Screenshots

| Homepage | Typo-tolerant live search |
|---|---|
| ![Homepage](docs/screenshots/homepage.png) | ![Search suggestions for "pixl"](docs/screenshots/search.png) |

| Product detail | Shopping cart |
|---|---|
| ![Product detail](docs/screenshots/product-detail.png) | ![Shopping cart](docs/screenshots/cart.png) |

**On phones:** homepage, catalog filters and product detail.

![Mobile layout](docs/screenshots/mobile.png)

## Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.6, Laravel 13 (MVC, Eloquent ORM, Blade) |
| **Database** | PostgreSQL 19 |
| **Frontend** | Blade templates, Tailwind CSS 4, vanilla JavaScript |
| **Auth** | Laravel Breeze (customised), Gates & Policies |
| **Build** | Tailwind CLI (only the classes the templates use end up in the ~50 KB stylesheet), run in a Node 24 container |
| **Infrastructure** | Docker Compose (PHP-FPM, Nginx, PostgreSQL) |

**Additional packages**

| Package | Purpose |
|---|---|
| [`intervention/image`](https://image.intervention.io/) | Processing and saving uploaded product images |
| [Laravel-Lang](https://github.com/Laravel-Lang/lang) 8.1.3 (MIT) | German and Slovak validation, auth, password and framework messages (copied into `resources/lang`) |
| [flag-icons](https://github.com/lipis/flag-icons) 7.5.0 (MIT) | Flags in the language switcher (`public/images/flags`) |

Authentication was scaffolded with [Laravel Breeze](https://github.com/laravel/breeze); the generated code is part of the app and the package itself is no longer a dependency.

## Data Model

Physical data model of the application's own tables. Framework tables (sessions, jobs, notifications and the like) and the two helper tables `page_views` (visitor statistics) and `translations` (edited UI texts) are left out. An order keeps its discount code as text, so deleting a code leaves past orders intact.

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ WISHLIST_ITEMS : saves
    USERS |o--o{ SMARTPHONES : "adds as demo admin"
    ORDERS ||--|{ ORDER_SMARTPHONE : contains
    SMARTPHONES ||--o{ ORDER_SMARTPHONE : "ordered in"
    SMARTPHONES ||--o{ REVIEWS : has
    SMARTPHONES ||--o{ WISHLIST_ITEMS : "saved in"
    BRANDS ||--o{ SMARTPHONES : manufactures
    COLORS ||--o{ SMARTPHONES : "coloured in"
    SMARTPHONES ||--o{ IMAGES : has

    USERS {
        bigint id PK
        string first_name
        string last_name
        string phone_number
        string email UK
        string password "nullable - guest customers"
        string street
        string descriptive_number
        string city
        string country
        string role "customer | admin | demo_admin"
    }
    ORDERS {
        bigint id PK
        bigint user_id FK
        string status "new | paid | shipped | delivered | cancelled"
        decimal total_price
        decimal subtotal "before the discount"
        decimal discount
        string discount_code "nullable"
        string delivery_method
        string payment_method
        string first_name "customer details at the time of the order"
        string last_name
        string phone_number
        string email
        string street
        string descriptive_number
        string city
        string country
    }
    ORDER_SMARTPHONE {
        bigint id PK
        bigint order_id FK
        bigint smartphone_id FK
        int count
        decimal price "unit price at the time of the order"
    }
    SMARTPHONES {
        bigint id PK
        string name
        decimal price
        decimal sale_price "nullable"
        timestamp sale_starts_at "nullable"
        timestamp sale_ends_at "nullable"
        int quantity "stock"
        bigint brand_id FK
        bigint color_id FK
        bigint demo_owner_id FK "nullable - made by a demo admin"
        text description "English"
        json description_translations "German and Slovak"
        int ram
        string operating_system
        int os_version
        float display_size
        string resolution
        float height
        float width
        float thickness
    }
    BRANDS {
        bigint id PK
        string name
    }
    COLORS {
        bigint id PK
        string name_en
        string name_sk
    }
    IMAGES {
        bigint id PK
        string name
        string source
        bigint smartphone_id FK "cascade on delete"
    }
    SHOPPINGCARTS {
        string identifier PK "user e-mail"
        string instance PK
        text content "cart lines as JSON"
    }
    REVIEWS {
        bigint id PK
        bigint smartphone_id FK
        bigint user_id FK
        smallint rating "1 to 5"
        text body "nullable"
    }
    WISHLIST_ITEMS {
        bigint id PK
        bigint user_id FK
        bigint smartphone_id FK
    }
    DISCOUNT_CODES {
        bigint id PK
        string code UK
        string type "percent | fixed"
        decimal value
        decimal min_order
        timestamp expires_at "nullable"
        int usage_limit "nullable"
        int per_customer_limit "nullable"
        int used_count
        boolean active
    }
```

The database is filled by seeders with **13 brands** (Samsung, Apple, Xiaomi, Huawei, Google, Sony, Nokia, Lenovo, OnePlus, Motorola, Honor, Fairphone, Nothing), **9 colours** and **41 smartphones** from 2019–2024, including out-of-stock and low-stock items. The 19 original phones use product photos; the newer ones use generated SVG illustrations in each phone's colour (`public/images/products/`). Brand logos come from [Simple Icons](https://simpleicons.org/) (CC0) in `public/images/brands/`, and brands without a logo fall back to their first letter. [`sql/database.sql`](sql/database.sql) is the original 2021 SQL seed and only contains the first catalog.

## Design Decisions

- **Server-side rendering with Blade.** The assignment required it. Each page is built from shared partials (`head`, `header`, `footer`, `pagination`), so the layout stays the same everywhere.
- **Roles as a column, not a permissions system.** Each user has a `role` field (`customer` or `admin`). Access is checked by a single `isAdmin` gate and a `SmartphonePolicy`. With only two roles, a full roles-and-permissions package would have added complexity for no benefit.
- **Guest customers are regular users.** `users.password` is nullable. A guest who places an order is saved as a user without a password, so every order links to a user record with the delivery details. The guest can then register afterwards without typing their details again.
- **A small cart class of my own.** The cart was first built on `hardevine/shoppingcart`, which provides a session cart and can save it to the database, exactly what the "keep the cart across sessions" requirement needed. It stored the cart with `serialize()`, and PostgreSQL cut that text off at the first NUL byte, so a saved cart could never be restored. It was replaced by `App\Support\Cart` (`app/Support/Cart.php`), which keeps the lines in the session and saves them as JSON.
- **Lookup tables for brands and colours.** They support the filters and the admin `<select>` lists. Colours are stored in English and Slovak to support both UI languages.
- **Images on disk, paths in the database.** Seed images live in `public/images/` (tracked in git); images uploaded in the admin zone go to a separate, gitignored `public/uploads/products/` with unique names (`smartphone-{id}-{random}.{ext}`). The `images` table stores only their paths, and the `Image` model builds their URLs, so uploads never mix with the repository's files.
- **PostgreSQL.** This was the recommended database for the course. The search uses PostgreSQL's case-insensitive `ILIKE`.

## Implementation Highlights

### Filtering, Sorting & Pagination
All catalog parameters go through one class, `App\Support\CatalogFilters`. It:
- reads the clean parameters (and the old 2021 format, for redirects),
- builds the **canonical URL** (fixed parameter order, no empty or default values, a single brand in the path),
- applies the filters to the query and sorts it,
- computes **facet counts**, the number of matching phones per option with all the *other* filters applied.

The controller redirects any non-canonical URL to its clean form, so every set of filters has exactly one URL:

```php
$filters = CatalogFilters::fromRequest($request);
if (! $filters->matchesUrl($request)) {
    return redirect()->to($filters->url([], true), $filters->legacy ? 301 : 302);
}
$smartphones = $filters->applySort($filters->apply(Smartphone::query()))
    ->with(['images', 'brand', 'color'])   // no N+1 queries
    ->paginate(12)->withPath($filters->url());
```

### Typo-tolerant Search
Search uses PostgreSQL's **`pg_trgm`** and **`unaccent`** extensions, with a trigram GIN index on the product name. A phone matches when:
- the `word_similarity` between the query and "Brand Model" is at least 0.4 (so "pixl" finds "Pixel", while unrelated phones score about 0.2), **or**
- the text appears in its name, operating system or description in any language. Accents are ignored, so "bateria" finds "batéria".

Results are ranked with exact name matches first, then by similarity. The same logic powers the header's live suggestions (`GET /search/suggest?q=…`, JSON, rate-limited).

### Adding to Cart & Changing Quantity
On the product detail page, a small script (`public/js/details.js`) drives a +/− quantity selector, updates the total price live and switches between product images. When the form is submitted, the item is added to the session cart through `Cart::add()`. In the cart, changing a quantity submits the form automatically (`public/js/cart.js`). The quantity is limited to the stock, which is checked again at checkout, and the server applies it with `Cart::update($rowId, $qty)`.

### Keeping the Cart Across Sessions
Logging out and in were extended:

```php
// on logout (Breeze's destroy action) – save the session cart as JSON under the user's e-mail
Cart::store(Auth::user()->email);

// on login (App\Listeners\RestoreSavedCart, listening to Laravel's Login event)
// – merge the saved cart into the current one
Cart::restore($event->user->email);
```

The cart is a small class of my own (`app/Support/Cart.php`, used through the `Cart` facade). Because restoring happens in a listener on Laravel's `Login` event, remembered logins get their cart too. On login the saved cart is merged with the cart the visitor already has as a guest, and quantities are added up to the stock. So a customer can add items, log out, log in again later or on another device, and find the same cart.

### Login & Roles
Authentication is built on Laravel Breeze, with the views redesigned to match the shop. Successful logins and logouts trigger event listeners (`LogSuccessfulLogin`, `LogSuccessfulLogout`) that write to the application log. The admin area uses the `auth` and `can:isAdmin` middleware, and admin-only controls in the views are wrapped in `@can` directives.

### Checkout
The three checkout steps (address, delivery, payment) each validate their input. For a logged-in user, the details are saved to their profile; for a guest, to the session. The final step, in one pass:

1. creates a customer record for a guest,
2. creates the `Order` with a copy of the name, address and e-mail, so later profile changes leave it alone,
3. attaches the ordered phones through the `order_smartphone` pivot table with their quantities,
4. reduces stock,
5. empties the cart.

### Image Upload
The admin forms accept several images (`images[]`, JPG, PNG or WebP up to 10 MB). Each one is re-encoded with Intervention Image, so only the image data is kept, saved to `public/uploads/products/` and recorded in the `images` table (`Image::storeUpload()`). When a product is edited, the selected images are removed from both the database and the disk; when a product is deleted, its uploaded files are deleted too. Seed images are never deleted from disk, so a product removed in the demo comes back complete after the nightly reset. nginx refuses to run scripts from the uploads folder.

## Project Structure

```
app/
├── Console/Commands/
│   ├── DemoReset.php               # nightly demo reset
│   └── LangMissing.php             # lists missing translations
├── Http/Controllers/
│   ├── ShopController.php          # homepage
│   ├── SmartphoneController.php    # catalog, detail, admin CRUD
│   ├── CartController.php          # cart operations
│   ├── OrderController.php         # 3-step checkout
│   ├── UserController.php          # profile
│   └── Auth/                       # Breeze controllers (+ cart restore, password change)
├── Models/                         # Smartphone, Brand, Color, Image, Order, User
├── Support/CatalogFilters.php      # catalog search, filters, sorting, clean URLs
├── Policies/SmartphonePolicy.php
├── Listeners/                      # cart restore, login/logout log
├── Providers/AppServiceProvider.php  # gates, rate limits, HTTPS in production
├── Rules/MatchOldPassword.php
└── toolkit.php                     # formattedPrice() helper (e.g. "1 234,56 €")
bootstrap/app.php                   # routing, middleware, exception handler
database/
├── migrations/
└── seeders/                        # brands, colours, smartphones, images, admin user
resources/lang/                     # de.json, sk.json + validation/auth messages per language
resources/views/
├── components/layouts/             # page skeletons: shop & admin, login pages
├── layout/
│   ├── partials/                   # head, header, footer, pagination
│   ├── products/                   # catalog & detail
│   ├── cart/  order/  user/  admin/
│   └── app.blade.php               # homepage
└── auth/                           # login, register, password reset
public/
├── images/                         # logo, icons, product photos
├── css/  js/                       # custom styles & scripts
docker/                             # nginx.conf, php.ini
sql/database.sql                    # raw SQL seed
```

## Getting Started

### Prerequisites
- [Docker](https://docs.docker.com/get-docker/) with Docker Compose
- _(optional)_ nothing extra for the CSS: it is committed pre-built, and rebuilding it runs in a Node container

### Installation

1. **Clone the repository**

   ```bash
   git clone https://github.com/AkosKappel/WTECH-Laravel.git
   cd WTECH-Laravel
   ```

2. **Create the environment file**

   ```bash
   cp .env.example .env
   ```

   The example file is already set up for the Docker environment. It connects to the `db` PostgreSQL container, and e-mails (password reset, verification) are written to the day's log file in `storage/logs/` instead of being sent. Docker Compose reads the same `DB_*` values to set up the database container, so change the password in `.env` before starting it for the first time.

3. **Build and start the containers**

   ```bash
   docker compose up -d --build
   ```

4. **Install dependencies, generate the app key and seed the database**

   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   ```

5. **Open the shop** at **http://localhost:8080**

### Default Admin Account

The seeder creates an administrator account:

| E-mail | Password |
|---|---|
| `admin@eshop.sk` | `123456789` |

> These defaults are meant for local development only. Change `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before seeding, and always use your own values in production.

### Services

| Service | Container | Port |
|---|---|---|
| Nginx (web server) | `wtech-dev-nginx` | `8080` (`APP_BIND`/`APP_PORT`) |
| PHP-FPM 8.6 (application) | `wtech-dev-app` | – |
| PostgreSQL 19 | `wtech-dev-db` | `5432` (`DB_HOST_PORT`, localhost only) |
| Laravel scheduler (runs the demo reset and works off the queue every minute) | `wtech-dev-scheduler` | – |

The container names start with `CONTAINER_PREFIX` (default `wtech-dev`, `wtech-prod` on the server) and the database is published on `DB_HOST_PORT` (default `5432`), so a second copy of the project, for example a staging checkout, can run next to this one with its own values.

PostgreSQL is published only on `127.0.0.1`, so a database client can connect from the host itself (or through an SSH tunnel), but not from other machines.

### Production Checklist

Before exposing the shop publicly, set these in `.env`:

- `APP_ENV=production` and `APP_DEBUG=false`.
- `SESSION_SECURE_COOKIE=true`, so the session and CSRF cookies are only ever sent over HTTPS.
- `LOG_LEVEL=info`, so the log keeps logins, logouts and errors but not debug output. Logs rotate daily and the last 14 days are kept.
- `APP_URL` set to the address people will use. If it starts with `https://`, the app generates HTTPS links, which is what you want behind a TLS-terminating proxy such as Cloudflare Tunnel.
- `APP_BIND` to choose the network interface the web server listens on. Behind a reverse proxy running on the same machine (e.g. `tailscale funnel http://127.0.0.1:8080`), use `127.0.0.1`, so the proxy is the only way in. Don't point Tailscale Serve or Funnel at the host's own Tailscale IP: Tailscale doesn't pass that traffic on to the host's regular network, so the proxy gets a 502.
- Optionally `COMPOSE_FILE=docker-compose.yml:docker-compose.cloudflare.yml`, to publish it through a Cloudflare Tunnel on your own domain. It needs the tunnel's token in `docker/cloudflared/tunnel.env` (`TUNNEL_TOKEN=…`, from `cloudflared tunnel token <name>`) and a DNS route to the tunnel (`cloudflared tunnel route dns <name> <hostname>`). The live demo runs this way at https://wtech.akoskappel.dev.
- A strong `DB_PASSWORD`, set before the database container is first created.
- Your own `ADMIN_EMAIL` and `ADMIN_PASSWORD` before seeding. In production the seeder and the demo reset refuse the defaults. After changing them, run `php artisan config:cache` if the configuration is cached.
- A real `MAIL_MAILER` configuration and a `MAIL_FROM_ADDRESS` if password-reset and wishlist e-mails should actually be delivered.
- `QUEUE_CONNECTION=database`, so wishlist alerts are sent by the scheduler container instead of while the admin saves a product.
- `DEMO_RESET_ENABLED=true` to wipe visitor data every night (`DEMO_RESET_TIME`, `DEMO_RESET_TIMEZONE`). The reset deletes **all** data, so it is off by default. To run it by hand:

  ```bash
  docker compose exec app php artisan demo:reset
  ```

### Maintenance

Plan, start and end maintenance from the admin zone, or from the command line:

```bash
docker compose exec app php artisan shop:maintenance plan --from="2026-10-20 22:00" --until="2026-10-20 22:30" --message="New payment options"
docker compose exec app php artisan shop:maintenance on
docker compose exec app php artisan shop:maintenance off
```

`on` prints a bypass link for yourself. New product photos added to the seeders need thumbnails: `php artisan images:thumbnails`.

### Rebuilding the CSS

The stylesheet `public/css/app.css` is built by Tailwind CSS 4 from `resources/css/app.css` and the class names in the Blade views and scripts, and it is committed, so the app runs without Node.js. After adding or changing Tailwind classes, rebuild it (no local Node.js needed):

```bash
docker compose run --rm assets npm ci             # first time only
docker compose run --rm assets npm run build:css  # or watch:css while editing
```

### Running the Tests

The tests reset their database on every run, so they use a separate `wtech_testing` database (set in `phpunit.xml`) and refuse to start against any database whose name doesn't end in `_testing`. Create it once, then run the suite:

```bash
docker compose exec db createdb -U wtech wtech_testing   # first time only; use your DB_USERNAME
docker compose exec app php artisan test
```

[GitHub Actions](.github/workflows/tests.yml) runs the same suite against PostgreSQL 19 on every push and pull request. It also checks the formatting and looks for known vulnerabilities in the dependencies.

[Laravel Pint](https://laravel.com/docs/pint) formats the PHP code:

```bash
docker compose exec app vendor/bin/pint          # fix
docker compose exec app vendor/bin/pint --test   # only check
```

## Routes Overview

| Method | URI | Description |
|---|---|---|
| `GET` | `/` | Homepage |
| `GET` | `/smartphones` | Catalog: `q`, `brand`, `color`, `price`, `ram`, `display`, `os`, `stock`, `sort`, `page` (see [Filtering](#filtering-sorting--pagination)); returns JSON partials for the `X-Catalog-Partial` header |
| `GET` | `/smartphones/brand/{brand}` | Catalog of one brand, with the same other filters |
| `GET` | `/search/suggest` | Live search suggestions (JSON, throttled) |
| `GET` | `/smartphones/{id}-{slug}` | Product detail (`/smartphones/{id}` and outdated slugs redirect permanently) |
| `GET` `POST` | `/cart` | View cart, add item |
| `PUT` `DELETE` | `/cart/{rowId}` | Update quantity, remove item |
| `GET` `PUT` | `/address` | Checkout step 1: delivery address |
| `GET` `POST` | `/delivery` | Checkout step 2: delivery method |
| `GET` `POST` | `/payment` | Checkout step 3: payment and placing the order |
| `GET` `POST` | `/finishRegister` | Optional registration after a guest order |
| `GET` `PUT` | `/profile` | User profile |
| `GET` | `/orders`, `/orders/{id}` | Order history and order detail (own orders; admins see all) |
| `POST` | `/orders/{id}/cancel` | Cancel an own order that is not shipped yet |
| `GET` | `/orders/{id}/invoice` | Printable invoice (the customer, admins, and the guest who just ordered) |
| `POST` `DELETE` | `/cart/code` | Apply or remove a discount code |
| `POST` | `/smartphones/{id}/reviews`; `DELETE` `/reviews/{id}` | Write or delete a review |
| `GET` `POST` | `/wishlist`, `/wishlist/{id}` | Wishlist, add or remove a phone |
| `GET` `PATCH` | `/notifications`, `/notifications/{id}` | Wishlist alerts and order updates, mark one or all as read |
| `GET` `POST` `DELETE` | `/compare`, `/compare/{id}` | Comparison, add or remove a phone, clear |
| `GET` `PUT` | `/passwordChange` | Change password |
| `GET` | `/admin` | Admin product list |
| `GET` `PATCH` | `/admin/orders`, `/admin/orders/{id}/status` | All orders with shop figures; change an order's status |
| `GET` `POST` `PUT` `DELETE` | `/admin/codes…` | Discount codes |
| `GET` | `/admin/stats` | Visitor statistics |
| `GET` `PUT` `POST` | `/admin/translations…` | Translation manager, JSON export and import |
| `GET` | `/admin/errors` | Recent errors from the log files, grouped |
| `GET` `PUT` `DELETE` | `/admin/maintenance` | Plan, start and end maintenance |
| `POST` | `/demo-admin` | Sign in as a new throwaway demo admin |
| `GET` `POST` | `/smartphones/create`, `/smartphones/add` | Create product |
| `GET` `PUT` | `/smartphones/{id}/edit`, `/smartphones/{id}` | Edit product |
| `DELETE` | `/smartphones/{id}` | Delete product |
| `GET` | `/admin/error-test` | Throws on purpose, to preview the 500 page with diagnostics (admins only) |
| `GET` | `/sitemap.xml` | Sitemap of the shop's pages and products |
| `GET` | `/api/smartphones`, `/api/smartphones/{id}` | Read-only catalog API (JSON, 60 requests per minute) |
| any | anything else | Shop 404 page with suggestions |

Every page also exists under `/de/…` and `/sk/…`.

Authentication routes (`/login`, `/register`, `/forgot-password`, `/reset-password`, …) come from Laravel Breeze.

## Roadmap

The planned features are in. What could come next:

- **Images built in CI:** the `Dockerfile` has a `production` stage (code baked in, no development dependencies, cached configuration and routes); the live demo still runs the bind-mounted development image
- **Real product photos** for the newer phones, which use generated illustrations because manufacturer photos are copyrighted

## Project History

**November 2021 – January 2022: original development**

- Page templates and views, then the product catalog with pagination, sorting and filtering
- Authentication with Breeze, user profile, and a cart kept across sessions
- Checkout flow, seeders, and the admin zone with image upload
- Stock updates on orders, and logging of login and logout events

**January 2025: modernisation.** I came back to the project to prepare it for my portfolio and for self-hosting:

- **Containerised** the app with Docker Compose (PHP-FPM, Nginx, PostgreSQL 15)
- Moved the app under a `/wtech` URL prefix so it can run behind a reverse proxy next to other projects
- Forced **HTTPS in production**
- Fixed broken image links, and made forms remember their values after a failed validation
- **Redesigned every page** with a modern, responsive Tailwind UI
- Gave the shop its brand name, **SmartTech**

**September 2026: hardening.** Before deploying the shop publicly, I reviewed the code and:

- restricted every admin route with the `auth` and `isAdmin` middleware
- made the cart take prices and stock limits from the database instead of the submitted form
- fixed the search so it combines correctly with the filters, and fixed several broken redirects and forms
- moved the Docker image to **PHP 8.1** on Debian 12 after Debian 11 reached end of life
- gave the shop its own hostname through a Tailscale sidecar, and dropped the `/wtech` URL prefix (old `/wtech/…` links redirect to the new paths)
- upgraded from Laravel 8 / PHP 8.1 to Laravel 12 / PHP 8.3, one major version at a time, behind a feature-test suite written first
- replaced the cart package with a small cart of my own, because saved carts could never be restored on PostgreSQL

**September 2026: Laravel 13.** A second upgrade round brought the project to the current stack:

- Laravel 12 → 13 with **PHP 8.5** on Debian 13, **PostgreSQL 18**, nginx 1.30, Node 24 for the CSS build, PHPUnit 13 and Symfony 8.1 components
- removed the unused API and CORS setup, and rebuilt the stylesheet without the classes left over from Breeze
- carts are now saved with a single atomic upsert, and the password-reset e-mail subject is translated again

## What I Learned

- The **MVC** pattern and how a modern PHP framework is structured
- **Eloquent ORM**: relationships (one-to-many, many-to-many with pivot data) and query scopes
- Keeping the database schema in version control with **migrations and seeders**
- **Authentication and authorisation** with Breeze, Gates, Policies and middleware
- Handling **sessions, forms, validation and file uploads** safely on the server
- Building **responsive layouts** with semantic HTML5 and Tailwind CSS
- Later on, **containerising** an older application and preparing it for deployment

## Author

**Ákos Kappel**

- GitHub: [@AkosKappel](https://github.com/AkosKappel)
- LinkedIn: [Ákos Kappel](https://www.linkedin.com/in/akos-kappel/)

## License

Released under the [MIT License](LICENSE).
