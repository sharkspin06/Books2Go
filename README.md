# Books2Go

Books2Go is a web application for the **SDO San Jose City Library Hub**. Borrowers can find books, check how many copies are available, and request several titles for a scheduled pickup. Library staff can review requests, record returns, and track overdue books.

[Setup](#run-locally) · [Screenshots](#screenshots) · [Tests](#tests)

[![Book covers, search, and category filters](Screenshots/01-Catalog.png)](Screenshots/01-Catalog.png)

## How borrowing works

1. **Find a book.** Search the catalog or filter by category. Open a book to read its synopsis and check the borrowing limits.
2. **Build a cart.** Choose the number of copies for each title. The cart tracks distinct titles separately from the total number of copies.
3. **Request a pickup.** Review the library policies, enter a Library Hub ID, and choose pickup and return dates. Check the details before submitting.
4. **Wait for approval.** Staff review the request and track the books through pickup and return.

Staff can also maintain school records, update the catalog, and configure borrowing limits and policies. Super admins can manage staff accounts.

## Run locally

The [Laravel application](library/) uses PHP, SQLite, Tailwind CSS, and Vite. Install PHP 8.2 or newer with PDO SQLite, Composer, Node.js 22.12 or newer, and npm.

### 1. Get the project

```sh
git clone https://github.com/sharkspin06/Books2Go.git
cd Books2Go/library
composer install
```

### 2. Set up the local database and assets

Run these commands from `library/` on a fresh checkout. The seeder adds 22 books, a sample school, and placeholder policies.

```sh
php -r "copy('.env.example', '.env'); touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
```

### 3. Create a super admin and start the server

```sh
php artisan library:admin admin
php artisan serve --host=127.0.0.1 --port=8123
```

Choose a password of at least 12 characters when prompted. The command creates the username `admin`.

- [Browse the catalog](http://127.0.0.1:8123/) and use Library Hub ID `DEMO001` to try checkout with the sample school.
- [Sign in as an administrator](http://127.0.0.1:8123/admin/login.php) to review requests and manage the collection.

Before accepting real requests, replace the sample policies in **System Adjustments** and configure email delivery.

## Screenshots

The public catalog above and the 18 screenshots below show the application with sample records. Expand a section and select an image to view it at full size.

[Open the screenshot folder](Screenshots/) · [Read the screenshot guide](Screenshots/Books2Go-Description.txt)

<details>
<summary><strong>Browse the collection</strong> (3 screenshots)</summary>

#### Help

[![Library user manual and quick navigation](Screenshots/04-Help.png)](Screenshots/04-Help.png)

#### Book details

[![Synopsis and borrowing limits for A Boy Named Ibrahim](Screenshots/02-Book-Details.png)](Screenshots/02-Book-Details.png)

#### Select quantity

[![Quantity picker with available copies](Screenshots/03-Select-Quantity.png)](Screenshots/03-Select-Quantity.png)

</details>

<details>
<summary><strong>Request books</strong> (5 screenshots)</summary>

#### Book cart

[![Two selected titles with quantity and removal controls](Screenshots/05-Book-Cart.png)](Screenshots/05-Book-Cart.png)

#### Library policies

[![Terms and privacy agreements before checkout](Screenshots/06-Library-Policies.png)](Screenshots/06-Library-Policies.png)

#### Review cart

[![Selected books and total copies](Screenshots/07-Review-Cart.png)](Screenshots/07-Review-Cart.png)

#### Borrower details

[![School, borrower, pickup, and return fields](Screenshots/08-Borrower-Details.png)](Screenshots/08-Borrower-Details.png)

#### Confirm borrowing

[![Final review of books and pickup details](Screenshots/09-Confirm-Borrowing.png)](Screenshots/09-Confirm-Borrowing.png)

</details>

<details>
<summary><strong>Manage the library</strong> (10 screenshots)</summary>

#### Admin login

[![Staff sign-in form](Screenshots/10-Admin-Login.png)](Screenshots/10-Admin-Login.png)

#### Dashboard

[![Admin dashboard showing collection totals, pending requests, notifications, and recent borrowing activity](Screenshots/11-Dashboard.png)](Screenshots/11-Dashboard.png)

#### Notifications

[![New borrowing requests and upcoming returns](Screenshots/12-Notifications.png)](Screenshots/12-Notifications.png)

#### Books

[![Book inventory with total and available copies](Screenshots/13-Manage-Books.png)](Screenshots/13-Manage-Books.png)

#### Borrowers

[![Borrowing requests and their current status](Screenshots/14-Manage-Borrowers.png)](Screenshots/14-Manage-Borrowers.png)

#### Schools

[![Participating schools and their Library Hub IDs](Screenshots/15-Manage-Schools.png)](Screenshots/15-Manage-Schools.png)

#### Administrators

[![Staff accounts and roles](Screenshots/16-Manage-Admins.png)](Screenshots/16-Manage-Admins.png)

#### Borrowing history

[![Loan records with date and status filters](Screenshots/17-Borrowing-History.png)](Screenshots/17-Borrowing-History.png)

#### System adjustments

[![Policy, classification, borrowing limit, and mail settings](Screenshots/18-System-Adjustments.png)](Screenshots/18-System-Adjustments.png)

#### Admin profile

[![Administrator profile and password form](Screenshots/19-Admin-Profile.png)](Screenshots/19-Admin-Profile.png)

</details>

## Tests

Run the feature tests from `library/`. They use an in-memory SQLite database.

```sh
php artisan test
```
