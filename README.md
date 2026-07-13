# PHP Store

[![CI](https://github.com/RidhanPar/php-ecommerce-store/actions/workflows/ci.yml/badge.svg)](https://github.com/RidhanPar/php-ecommerce-store/actions/workflows/ci.yml)

A small eCommerce storefront written in plain PHP with no framework. It exists to
show PHP fundamentals done properly: a clear MVC structure, object oriented
models, and database access through PDO with prepared statements.

The project deliberately writes by hand the pieces a framework would hide, such as
the router, the front controller, and the class autoloader, so the mechanics are
visible and easy to defend in an interview.

## Features

- Product listing, product search, and product detail pages
- Add to cart, update quantity, and remove
- Cart stored in the session, so it survives between page loads
- Checkout that validates input and saves an order to the database
- Stock checked and decremented inside the order transaction, with row locking so
  the last unit cannot be sold twice
- CSRF protection on every form that changes state
- One time flash messages for user feedback
- Server side input validation and error handling
- Responsive frontend in plain HTML, CSS, and vanilla JavaScript
- Unit and integration tests run on every push by GitHub Actions

## Tech

- PHP 8.2, no framework
- MySQL 8 accessed through PDO
- Apache with mod_rewrite for clean URLs
- Docker and Docker Compose for a one command setup

## Running it

### Option A: Docker (recommended)

You need Docker Desktop. From the project folder run:

```
docker compose up --build
```

Then open http://localhost:8080

The first boot creates the database and loads `database/schema.sql`, which builds
the tables and adds eight sample products. The web container reads its database
settings from environment variables set in `docker-compose.yml`.

To stop it, press Ctrl+C, then `docker compose down`. To wipe the database and
start clean, run `docker compose down -v`.

### Option B: Manual (XAMPP or a native PHP and MySQL)

1. Create the database and load the schema:
   ```
   mysql -u root -p < database/schema.sql
   ```
2. Create a MySQL user, or set your credentials as environment variables that
   match `config/config.php` (DB_HOST, DB_NAME, DB_USER, DB_PASS).
3. Point your web server's document root at the `public/` folder. Never serve the
   project root, because that would expose `app/` and `config/`.
4. If you use PHP's built in server for a quick look, run it from `public/` with a
   router file so clean URLs work:
   ```
   php -S localhost:8080 -t public public/index.php
   ```

## How the code is organised

```
php-ecommerce-store/
├── public/               Web root. The only folder the browser can reach.
│   ├── index.php         Front controller: the single entry point.
│   ├── .htaccess         Sends every request to index.php.
│   ├── css/style.css
│   └── js/app.js
├── app/
│   ├── Core/             The framework style plumbing we wrote by hand.
│   │   ├── autoload.php  Loads classes by namespace (PSR-4 style).
│   │   ├── helpers.php   Small functions used in views (e, money, url, csrf_field).
│   │   ├── Router.php    Maps a URL to a controller method.
│   │   ├── Controller.php Base class: DB, view, CSRF check, flash.
│   │   ├── Database.php  Builds and shares one PDO connection.
│   │   ├── Csrf.php      Generates and validates the CSRF token.
│   │   ├── Flash.php     One time messages stored in the session.
│   │   ├── Env.php       Loads a .env file into the environment.
│   │   └── View.php      Renders a template inside a layout.
│   ├── Controllers/      Handle requests, call models, choose a view.
│   ├── Models/           Product, Cart, Order. The data and the rules.
│   └── Views/            Templates. HTML with small bits of PHP.
├── config/config.php     Database settings, read from the environment.
├── database/schema.sql   Tables and seed data.
├── tests/                PHPUnit unit and integration tests.
├── .github/workflows/    GitHub Actions CI.
├── docker/vhost.conf     Apache virtual host used by the Docker image.
├── Dockerfile
└── docker-compose.yml
```

Only `public/` is exposed to the web. Everything else sits above the web root, so
a browser can never request a controller, a model, or the config file directly.
That is a real security boundary, not a convention.

## The MVC flow of one request

Follow a click on a product, the URL `GET /products/5`.

1. Apache receives the request. The `.htaccess` rewrite rule sees that no file
   called `products/5` exists, so it hands the request to `public/index.php`, the
   front controller.
2. `index.php` starts the session, loads the autoloader and helpers, reads the
   config, and builds the router with the list of routes.
3. The router matches `GET /products/{id}` against the URL. The `{id}` part
   captures `5`. It creates a `ProductController` and calls its `show('5')`
   method with the captured value.
4. `ProductController::show` casts the id to an integer, then asks the model:
   `Product::find($this->db, 5)`. The model runs a prepared statement and returns
   a `Product` object, or null if there is no such product.
5. The controller calls `render('products/show', [...])`. The `View` class runs
   the `products/show` template to a string, then wraps that string in the
   `layouts/main` layout, which adds the header, cart badge, and footer.
6. The finished HTML is sent to the browser.

Each part has one job. The controller never writes SQL. The model never prints
HTML. The view never queries the database. That separation is the point of MVC,
and it is what keeps the code easy to change.

## PHP concepts used here

These are the pieces that are specific to PHP, explained for someone who knows
programming but not PHP.

**Superglobals.** Built in arrays that PHP fills for you on every request.
`$_GET` holds query string values, `$_POST` holds submitted form fields,
`$_SERVER` holds request details such as the method and URL, and `$_SESSION`
holds per visitor data. They are available in any scope without being passed in.

**Sessions.** `session_start()` gives the visitor a cookie holding a random id and
stores matching data on the server. That is how the cart survives from one page
to the next without a login or a database write. The `Cart` class wraps
`$_SESSION['cart']` so no other code touches the session directly.

**PDO and prepared statements.** PDO is PHP's database layer. A prepared statement
sends the SQL and the values in two separate steps. The database parses the query
with placeholders first, then receives the values, and it always treats those
values as data, never as SQL. That separation is what stops SQL injection. See the
long comment at the top of `app/Core/Database.php` for the full explanation and
`app/Models/Product.php` for a worked example.

**Namespaces.** A namespace such as `App\Core` is a prefix on a class name that
prevents clashes with classes of the same short name elsewhere. By convention the
namespace mirrors the folder path, so `App\Models\Product` lives at
`app/Models/Product.php`.

**Autoloading.** Instead of writing `require` for every class file, we register one
function with `spl_autoload_register`. When PHP meets a class it has not loaded, it
calls that function with the class name, and we turn the namespace into a file path
and load it. This is exactly what Composer's PSR-4 autoloader does. See
`app/Core/autoload.php`.

**Output buffering.** `ob_start()` captures printed output into a string instead of
sending it to the browser. The `View` class uses it to render a template to a
string, then place that string inside the layout. See `app/Core/View.php`.

**Escaping output.** The `e()` helper runs `htmlspecialchars` on any value before it
is printed, so text a user typed cannot inject HTML or script. Escaping on output
is the defense against cross site scripting, the same way prepared statements are
the defense against SQL injection.

**CSRF tokens.** A secret random token is stored in the session and placed in a
hidden field of every form that uses POST. A genuine submit sends the matching
token back; a request forged by another site cannot read it, so it fails. See
`app/Core/Csrf.php`. The comparison uses `hash_equals`, which runs in constant time
so it does not leak, through timing, how many characters matched.

## Design decisions

**No framework, but framework shaped.** The structure mirrors what Laravel or
Magento give you: a front controller, a router, controllers, models, and views.
Writing it by hand keeps the moving parts small and visible.

**Prices stored in pence as integers.** Money in floating point invites rounding
errors. Every price is an integer count of pence in the database and in the cart,
and it is formatted to pounds only at the moment it is shown.

**The cart snapshots product data.** When a product is added, the cart stores its
id, name, and price at that moment rather than re reading the catalogue on every
view. The cart stays fast, and the price the customer saw is the price they pay,
even if an admin changes the catalogue a minute later.

**Orders copy product details at purchase time.** `order_items` records the product
name and unit price, so an order remains an accurate record even if the product is
later renamed, repriced, or removed.

**Order writes are wrapped in a transaction.** An order is one row in `orders` plus
several rows in `order_items` plus a stock decrement on each product. A transaction
makes those writes all succeed or all fail together, so a crash can never leave a
half saved order. See `app/Models/Order.php`.

**Stock is locked during checkout.** Two customers can reach the last unit at the
same moment. Inside the order transaction each product row is read with
`SELECT ... FOR UPDATE`, which locks it until the transaction commits. The second
checkout waits, then reads the already reduced stock and correctly sees there is
none left, so the same unit is never sold twice. If a line is short, the whole
transaction rolls back and the customer is told which product sold out.

**Post then redirect then get.** Every action that changes state uses POST and then
redirects to a fresh GET page. Refreshing the result never resubmits the form, so
a customer cannot place the same order twice by pressing reload.

**Progressive enhancement.** The site works with JavaScript switched off, because
every action is a normal form submit. The JavaScript in `public/js/app.js` only
adds extras on top, such as a live cart total while typing and a confirm before
removing an item.

## Security notes

- Prepared statements on every query that takes input, so SQL injection has no way
  in.
- Output escaped with `htmlspecialchars` in the views, so cross site scripting has
  no way in.
- Prices are read from the database at add to cart time and never trusted from the
  browser, so a customer cannot change what they are charged.
- A CSRF token is required on every state changing form, so another site cannot make
  a logged in visitor's browser submit actions without their intent.
- Stock is checked and decremented under a row lock inside the order transaction, so
  the same unit cannot be oversold to two concurrent customers.
- The application code lives above the web root, so source files cannot be fetched.
- Database errors are logged and a generic message is shown, so internal details do
  not leak to visitors.

## Configuration

Settings are read from the environment, with fallbacks in `config/config.php`. For
local work you can copy `.env.example` to `.env` and set your database credentials
there; the front controller loads it at startup. The real `.env` is git ignored so
credentials are never committed. Under Docker the values come from
`docker-compose.yml` instead.

## Testing

The suite uses PHPUnit and is split in two.

- Unit tests (`tests/Unit`) cover the cart logic, the CSRF token, and the helper
  functions. They touch no database, so they run anywhere in a fraction of a second.
- Integration tests (`tests/Integration`) run the product queries against a real
  MySQL loaded with the seed data. They run when `DB_HOST` is set and skip cleanly
  when it is not.

Install the dev dependencies and run them:

```
composer install
vendor/bin/phpunit --testdox
```

To include the integration tests, point them at a database first, for example by
running inside the Docker stack with the `DB_*` variables set.

## Continuous integration

`.github/workflows/ci.yml` runs on every push and pull request. It validates
`composer.json`, installs dependencies, lints every PHP file with `php -l`, starts a
MySQL service, loads `database/schema.sql`, and runs the full test suite including
the integration tests.

## A note on Composer

`composer.json` declares the same PSR-4 autoload rule the hand written autoloader
implements. The project runs without Composer, so there is nothing to install. If
you prefer Composer's autoloader, run `composer dump-autoload` and include
`vendor/autoload.php` in `public/index.php` in place of the hand written one.

## Possible next steps

- User accounts and login
- Product categories and filtering
- An admin area for managing the catalogue
- A payment provider integration at checkout

## License

MIT
