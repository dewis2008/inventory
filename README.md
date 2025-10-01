# Inventory Management System

A comprehensive PHP-based inventory management system with multi-tenancy support, built with modern MVC architecture and real-time features.

## Features

- 📦 **Product Management**: Track products with SKU, pricing, stock levels, categories, and suppliers
- 🏷️ **Category Management**: Organize products with hierarchical categories
- 🚚 **Supplier Management**: Manage supplier information and relationships
- 📊 **Stock Movement Tracking**: Record and monitor stock adjustments (in/out/adjustment)
- 🔐 **Multi-Tenant Support**: Isolated data per user/organization
- 🔍 **Advanced Search & Filtering**: Real-time AJAX search with pagination
- 📱 **Responsive Design**: Mobile-friendly interface with grid/table views
- 📈 **Dashboard Analytics**: Real-time statistics and insights
- 🖼️ **Image Management**: Secure image upload for products, categories, and suppliers
- 🎨 **Modern UI**: Clean, intuitive interface with SweetAlert notifications

## Technology Stack

### Backend

- **PHP 8.1+**: Modern PHP with strict typing
- **PDO**: Secure database access with prepared statements
- **PSR-4 Autoloading**: via Composer

### Frontend

- **Vanilla JavaScript**: No framework dependencies
- **AJAX**: Dynamic content loading without page refreshes
- **CSS3**: Modern responsive design

### Development Tools

- **Browser-sync**: Live reloading during development
- **Grunt**: Task automation
- **Composer**: PHP dependency management
- **npm**: Frontend package management

## Project Structure

```
inventory/
├── app/
│   ├── Controllers/          # MVC Controllers
│   │   ├── AuthController.php
│   │   ├── BaseController.php
│   │   ├── CategoryController.php
│   │   ├── ProductController.php
│   │   ├── SupplierController.php
│   │   └── StockMovementController.php
│   ├── Models/               # Data Models
│   │   ├── Category.php
│   │   ├── Product.php
│   │   ├── Supplier.php
│   │   ├── StockMovement.php
│   │   └── Dashboard.php
│   ├── Views/                # View Templates
│   ├── Traits/               # Reusable Traits
│   │   ├── AjaxTrait.php
│   │   ├── CrudOperationsTrait.php
│   │   ├── ImageHandler.php
│   │   ├── RequiresAuth.php
│   │   └── ResponseHandler.php
│   └── Helpers/              # Helper Classes
│       ├── ActivityLogger.php
│       ├── DataNormalizer.php
│       ├── FileValidationHelper.php
│       ├── FilterBuilder.php
│       ├── ImageUploader.php
│       ├── PaginationBuilder.php
│       ├── ValidationHelper.php
│       └── ...
├── config/
│   ├── database.php          # Database configuration
│   └── security.php          # Security settings
├── public/                   # Web root
│   ├── css/                  # Stylesheets
│   ├── js/                   # JavaScript files
│   ├── uploads/              # User uploaded files
│   └── index.php             # Entry point
└── vendor/                   # Composer dependencies
```

## Installation

### Prerequisites

- PHP 8.1 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Composer
- Node.js and npm (for development)
- Apache/Nginx web server

### Setup Steps

1. **Clone the repository**

   ```bash
   git clone <repository-url>
   cd inventory
   ```

2. **Install PHP dependencies**

   ```bash
   composer install
   ```

3. **Install Node.js dependencies** (for development)

   ```bash
   npm install
   ```

4. **Configure database**

   Create `config/database.php`:

   ```php
   <?php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'inventory_db');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_CHARSET', 'utf8mb4');
   ```

   Create `config/user_database.php` (if using multi-database setup):

   ```php
   <?php
   define('USER_DB_HOST', 'localhost');
   define('USER_DB_NAME', 'users_db');
   define('USER_DB_USER', 'your_username');
   define('USER_DB_PASS', 'your_password');
   ```

5. **Import database schema**

   ```bash
   mysql -u your_username -p inventory_db < database/schema.sql
   ```

6. **Set permissions**

   ```bash
   chmod 755 public/uploads
   chmod 755 public/uploads/products
   chmod 755 public/uploads/categories
   chmod 755 public/uploads/suppliers
   ```

7. **Configure web server**

   **Apache (.htaccess already included)**:

   - Point document root to `public/` directory
   - Ensure `mod_rewrite` is enabled

   **Nginx**:

   ```nginx
   server {
       listen 80;
       server_name your-domain.com;
       root /path/to/inventory/public;
       index index.php;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
           fastcgi_index index.php;
           include fastcgi_params;
       }
   }
   ```

## Development

### Running Development Server

```bash
npm run dev
```

This starts Browser-sync on `http://localhost:3000` with live reloading.

### Code Organization

#### Controllers

Controllers extend `BaseController` which provides:

- Authentication (`requireAuth()`)
- Request helpers (`isPostRequest()`, `isAjaxRequest()`)
- Response handlers (`jsonSuccess()`, `jsonError()`, `redirectWithSuccess()`)
- Pagination, filtering, and sorting helpers

**Example:**

```php
class ProductController extends BaseController
{
    public function index()
    {
        $userId = $this->requireAuth();
        // ... logic
        $this->render('products/index.php', $data);
    }
}
```

#### Traits

**CrudOperationsTrait**: Provides common CRUD operations

- `handleBulkDelete()`: Bulk deletion with logging
- `handleDetails()`: Fetch and display entity details
- `handleSearchAjax()`: AJAX search with pagination

**ResponseHandler**: Standardized response methods

- `jsonSuccess()`, `jsonError()`: JSON responses
- `redirectWithSuccess()`, `redirectWithError()`: Redirects with flash messages
- `handleResponse()`, `handleError()`: Unified response handling

#### Helpers

**ValidationHelper**: Centralized validation

```php
ValidationHelper::validateEmail($email);
ValidationHelper::validatePhone($phone, $required);
ValidationHelper::validateNumeric($value, $fieldName, $min, $max);
```

**DataNormalizer**: Data type normalization for consistent API responses

```php
$normalized = DataNormalizer::normalizeArray($records, $schema);
```

**ImageUploader**: Secure image upload handling

```php
$uploader = new ImageUploader('products');
$path = $uploader->upload($_FILES['image']);
```

### Database Schema

#### Core Tables

- `users`: User accounts and authentication
- `products`: Product inventory
- `categories`: Product categories
- `suppliers`: Supplier information
- `stock_movements`: Stock adjustment history
- `activity_log`: Audit trail

### Security Features

- ✅ Prepared statements (SQL injection prevention)
- ✅ CSRF token validation
- ✅ File upload validation and sanitization
- ✅ Password hashing (bcrypt)
- ✅ Session security
- ✅ Input validation and sanitization
- ✅ Multi-tenant data isolation

## API Endpoints

### Products

- `GET /products` - List products
- `GET /products/new` - Create product form
- `POST /products/create` - Create product
- `GET /products/edit/{id}` - Edit product form
- `POST /products/edit/{id}` - Update product
- `DELETE /products/delete/{id}` - Delete product
- `POST /products/bulk-delete` - Bulk delete
- `GET /products/search-ajax` - AJAX search
- `GET /products/details/{id}` - Get product details

### Categories

Similar endpoints structure as Products

### Suppliers

Similar endpoints structure as Products

### Stock Movements

- `GET /stock-movements` - List movements
- `GET /stock-movements/new` - Create movement form
- `POST /stock-movements/create` - Create movement
- `GET /stock-movements/search-ajax` - AJAX search

## Contributing

### Code Standards

- Follow PSR-12 coding standards
- Use type declarations for PHP 8.1+
- Document all public methods with PHPDoc
- Write meaningful commit messages

### Adding New Entities

1. Create Model in `app/Models/`
2. Create Controller extending `BaseController` in `app/Controllers/`
3. Use traits for common operations (`CrudOperationsTrait`, `ResponseHandler`)
4. Create views in `app/Views/{entity}/`
5. Add routes in `public/index.php`

### Testing Checklist

- [ ] Authentication works correctly
- [ ] CRUD operations function properly
- [ ] Search and filtering work
- [ ] Pagination displays correctly
- [ ] File uploads are validated
- [ ] Responsive design works on mobile
- [ ] AJAX operations don't cause errors
- [ ] Data isolation between tenants

## Performance Optimization

- Database queries use proper indexing
- Pagination limits result sets
- AJAX reduces full page reloads
- Images are validated for size
- Prepared statements are cached

## Troubleshooting

### Common Issues

**Images not uploading**

- Check `public/uploads/` directory permissions (755)
- Verify PHP `upload_max_filesize` and `post_max_size` settings
- Check `config/security.php` for allowed file types

**Session issues**

- Ensure session save path is writable
- Check PHP session configuration

**Database connection errors**

- Verify `config/database.php` credentials
- Ensure MySQL service is running
- Check database user permissions

**AJAX requests failing**

- Check browser console for errors
- Verify endpoint URLs in JavaScript
- Ensure proper JSON response format

## License

[Your License Here]

## Credits

Developed with ❤️ using modern PHP and JavaScript best practices.

## Support

For issues and questions, please open an issue on GitHub or contact [your-email@example.com].

---

**Note**: Remember to keep your `config/database.php` and `config/user_database.php` files secure and never commit them to version control. Template files are provided as `.example` files.
