# API Documentation - Firebase API

## Base URL
```
http://localhost:8000/api
```

## CORS Configuration
The API is configured to accept cross-origin requests from any origin (`*`). This allows Ionic applications running on different ports (like `http://localhost:8100`) to access the API without CORS issues.

## Authentication
The API uses Laravel Sanctum for authentication. Include the Bearer token in the Authorization header:
```
Authorization: Bearer {token}
```

## Response Format
All responses follow this structure:
```json
{
    "success": boolean,
    "data": object|array,
    "message": string (optional),
    "errors": object (optional),
    "pagination": object (optional, for paginated endpoints)
}
```

## Pagination Format
Paginated endpoints include pagination metadata:
```json
{
    "success": true,
    "data": [...],
    "pagination": {
        "current_page": 1,
        "per_page": 15,
        "total": 100,
        "last_page": 7,
        "from": 1,
        "to": 15,
        "has_more_pages": true
    }
}
```

## Endpoints

### Authentication

#### Register User
- **POST** `/auth/register`
- **Description**: Register a new user
- **Body**:
```json
{
    "name": "string (required)",
    "email": "string (required, unique)",
    "password": "string (required, min:8)",
    "password_confirmation": "string (required)",
    "phone": "string (optional)",
    "address": "string (optional)",
    "role": "customer|admin (optional, default: customer)"
}
```
- **Response**: User object with authentication token

#### Login
- **POST** `/auth/login`
- **Description**: Authenticate user
- **Body**:
```json
{
    "email": "string (required)",
    "password": "string (required)"
}
```
- **Response**: User object with authentication token

#### Get Profile
- **GET** `/auth/profile`
- **Description**: Get authenticated user profile
- **Auth**: Required
- **Response**: User object

#### Update Profile
- **PUT** `/auth/profile`
- **Description**: Update user profile
- **Auth**: Required
- **Body**:
```json
{
    "name": "string (optional)",
    "phone": "string (optional)",
    "address": "string (optional)"
}
```

#### Change Password
- **PUT** `/auth/change-password`
- **Description**: Change user password
- **Auth**: Required
- **Body**:
```json
{
    "current_password": "string (required)",
    "new_password": "string (required, min:8)",
    "new_password_confirmation": "string (required)"
}
```

#### Logout
- **POST** `/auth/logout`
- **Description**: Logout user (revoke token)
- **Auth**: Required

### Public Endpoints

#### Categories

##### Get All Categories
- **GET** `/public/categories`
- **Description**: Get all active categories
- **Response**: Array of category objects

##### Get Category by ID
- **GET** `/public/categories/{id}`
- **Description**: Get specific category
- **Response**: Category object

##### Get Active Categories with Products
- **GET** `/public/categories/active/with-products`
- **Description**: Get active categories with their products
- **Response**: Array of category objects with products

#### Products

##### Get All Products
- **GET** `/public/products`
- **Description**: Get paginated list of active products
- **Query Parameters**:
  - `page`: Page number (optional)
  - `per_page`: Items per page (optional, default: 15)
- **Response**: Paginated product objects

##### Get Product by ID
- **GET** `/public/products/{id}`
- **Description**: Get specific product with category information
- **Response**: Product object with category

##### Get Products by Category
- **GET** `/public/products/category/{categoryId}`
- **Description**: Get products filtered by category
- **Response**: Array of product objects

### Protected Endpoints (Admin Only)

#### Category Management
- **POST** `/categories` - Create category
- **PUT** `/categories/{id}` - Update category
- **DELETE** `/categories/{id}` - Delete category

#### Product Management
- **POST** `/products` - Create product
- **PUT** `/products/{id}` - Update product
- **DELETE** `/products/{id}` - Delete product

#### Order Management
- **GET** `/orders` - Get all orders
- **GET** `/orders/{id}` - Get specific order
- **PUT** `/orders/{id}/status` - Update order status

### Protected Endpoints (Customer)

#### Orders
- **GET** `/my-orders` - Get user's orders
- **POST** `/orders` - Create new order
- **GET** `/orders/{id}` - Get specific order (own orders only)

## Data Models

### User
```json
{
    "id": 1,
    "name": "string",
    "email": "string",
    "phone": "string",
    "address": "string",
    "role": "customer|admin",
    "is_active": boolean,
    "created_at": "datetime",
    "updated_at": "datetime"
}
```

### Category
```json
{
    "id": 1,
    "name": "string",
    "description": "string",
    "image_url": "string",
    "is_active": boolean,
    "products_count": number,
    "products": [Product],
    "created_at": "datetime",
    "updated_at": "datetime"
}
```

### Product
```json
{
    "id": 1,
    "name": "string",
    "description": "string",
    "price": "decimal",
    "stock": number,
    "sku": "string",
    "images": ["string"],
    "category_id": number,
    "category": Category,
    "is_active": boolean,
    "weight": "decimal",
    "specifications": object,
    "created_at": "datetime",
    "updated_at": "datetime"
}
```

### Order
```json
{
    "id": 1,
    "order_number": "string",
    "user_id": number,
    "user": User,
    "status": "pending|processing|shipped|delivered|cancelled",
    "subtotal": "decimal",
    "tax": "decimal",
    "shipping_cost": "decimal",
    "total": "decimal",
    "shipping_address": "string",
    "billing_address": "string",
    "notes": "string",
    "items": [OrderItem],
    "payment": Payment,
    "shipped_at": "datetime",
    "delivered_at": "datetime",
    "created_at": "datetime",
    "updated_at": "datetime"
}
```

## Test Data

### Admin User
- **Email**: admin@ecommerce.com
- **Password**: admin123

### Regular Users
- **Email**: juan.perez@email.com, **Password**: password123
- **Email**: maria.garcia@email.com, **Password**: password123
- **Email**: carlos.rodriguez@email.com, **Password**: password123

### Categories
- Electrónicos
- Ropa y Accesorios
- Hogar y Jardín
- Deportes y Recreación
- Libros y Medios
- Salud y Belleza
- Juguetes y Juegos
- Automóviles

### Sample Products
The database includes 12 sample products across different categories with complete information including images, specifications, and stock levels.

## Error Codes

- **200**: Success
- **201**: Created
- **400**: Bad Request
- **401**: Unauthorized
- **403**: Forbidden
- **404**: Not Found
- **405**: Method Not Allowed
- **422**: Validation Error
- **500**: Internal Server Error