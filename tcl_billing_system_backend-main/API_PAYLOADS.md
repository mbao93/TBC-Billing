# API Endpoints - Request & Response Payloads

## Base URL
```
http://your-domain.com/api/v1
```

## Authentication
All protected endpoints require a JWT token in the Authorization header:
```
Authorization: Bearer {your_jwt_token}
```

---

## 1. Authentication Endpoints

### 1.1 Login (Public)
**Endpoint:** `POST /api/v1/login`

**Request Payload:**
```json
{
  "email": "admin@billing.co.tz",
  "password": "adminbilling123"
}
```

**Response (200 OK):**
```json
{
  "user": {
    "id": 1,
    "full_name": "Admin Nyumbani App",
    "email": "admin@billing.co.tz",
    "staff_id": "ADMIN001",
    "position": "Admin",
    "department": "Administration",
    "employment_status": "active"
  },
  "roles": [
    {
      "id": 1,
      "name": "Admin",
      "description": "Admin role with full access to the system"
    }
  ],
  "permissions": [
    {
      "id": 1,
      "name": "Create User",
      "slug": "users.create",
      "module": "users"
    },
    {
      "id": 2,
      "name": "View Users",
      "slug": "users.view",
      "module": "users"
    }
  ],
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "message": "User logged in successfully"
}
```

**Error Response (401 Unauthorized):**
```json
{
  "error": "Unauthorized",
  "message": "Invalid credentials"
}
```

---

### 1.2 Register User
**Endpoint:** `POST /api/v1/register`  
**Required Permission:** `users.create`

**Request Payload:**
```json
{
  "full_name": "John Doe",
  "email": "john.doe@example.com",
  "password": "password123",
  "staff_id": "STAFF001",
  "position": "Finance Officer",
  "department": "Finance",
  "government_agency": "Ministry of Finance",
  "national_id": "1234567890123456",
  "office_location": "Dar es Salaam",
  "phone_number": "+255712345678",
  "emergency_contact": "+255712345679",
  "hire_date": "2024-01-15",
  "employment_status": "active"
}
```

**Minimal Required Payload:**
```json
{
  "full_name": "John Doe",
  "email": "john.doe@example.com",
  "password": "password123",
  "staff_id": "STAFF001",
  "position": "Finance Officer"
}
```

**Response (201 Created):**
```json
{
  "user": {
    "id": 2,
    "full_name": "John Doe",
    "email": "john.doe@example.com",
    "staff_id": "STAFF001",
    "position": "Finance Officer",
    "department": "Finance",
    "employment_status": "active"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "message": "User registered successfully"
}
```

**Valid Position Values:**
- `"Admin"` → Assigns Admin role
- `"Finance Officer"` → Assigns Finance Officer role
- `"Customer Support"` → Assigns Customer Support role
- `"Auditor"` → Assigns Auditor role
- Any other value → Defaults to Admin role

---

## 2. User Management Endpoints

### 2.1 Get All Users
**Endpoint:** `GET /api/v1/users`  
**Required Permission:** `users.view`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "data": [
    {
      "id": 1,
      "full_name": "Admin Nyumbani App",
      "email": "admin@billing.co.tz",
      "staff_id": "ADMIN001",
      "position": "Admin",
      "department": "Administration"
    }
  ]
}
```

---

### 2.2 Update User
**Endpoint:** `PUT /api/v1/users/{id}`  
**Required Permission:** `users.update`

**Request Payload:**
```json
{
  "full_name": "John Doe Updated",
  "department": "Finance Updated",
  "phone_number": "+255712345999",
  "employment_status": "active"
}
```

**Response (200 OK):**
```json
{
  "message": "User updated successfully",
  "user": {
    "id": 2,
    "full_name": "John Doe Updated",
    "email": "john.doe@example.com",
    "department": "Finance Updated"
  }
}
```

---

### 2.3 Delete User
**Endpoint:** `DELETE /api/v1/users/{id}`  
**Required Permission:** `users.delete`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "message": "User deleted successfully"
}
```

---

## 3. Role Management Endpoints

### 3.1 Create Role
**Endpoint:** `POST /api/v1/roles`  
**Required Permission:** `roles.create`

**Request Payload:**
```json
{
  "name": "Manager",
  "description": "Manager role with management access"
}
```

**Response (201 Created):**
```json
{
  "message": "Role created successfully",
  "role": {
    "id": 5,
    "name": "Manager",
    "description": "Manager role with management access",
    "permissions": []
  }
}
```

---

### 3.2 Get All Roles
**Endpoint:** `GET /api/v1/roles`  
**Required Permission:** `roles.view`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "message": "Role Retrieved Successfully",
  "roles": [
    {
      "id": 1,
      "name": "Admin",
      "description": "Admin role with full access to the system",
      "permissions": [
        {
          "id": 1,
          "name": "Create User",
          "slug": "users.create"
        }
      ]
    },
    {
      "id": 2,
      "name": "Finance Officer",
      "description": "Finance Officer role with access to the finance module",
      "permissions": []
    }
  ]
}
```

---

### 3.3 Update Role
**Endpoint:** `PUT /api/v1/roles/{id}`  
**Required Permission:** `roles.update`

**Request Payload:**
```json
{
  "name": "Senior Admin",
  "description": "Senior administrator with extended privileges"
}
```

**Response (200 OK):**
```json
{
  "message": "Role updated successfully",
  "role": {
    "id": 1,
    "name": "Senior Admin",
    "description": "Senior administrator with extended privileges",
    "permissions": []
  }
}
```

---

### 3.4 Delete Role
**Endpoint:** `DELETE /api/v1/roles/{id}`  
**Required Permission:** `roles.delete`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "message": "Role deleted successfully"
}
```

---

## 4. Permission Management Endpoints

### 4.1 Get All Permissions
**Endpoint:** `GET /api/v1/permissions`  
**Required Permission:** `permissions.view`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Create User",
      "slug": "users.create",
      "module": "users",
      "description": "Create new users",
      "roles": [
        {
          "id": 1,
          "name": "Admin"
        }
      ]
    },
    {
      "id": 2,
      "name": "View Users",
      "slug": "users.view",
      "module": "users",
      "description": "View list of users",
      "roles": []
    }
  ]
}
```

---

### 4.2 Create Permission
**Endpoint:** `POST /api/v1/permissions`  
**Required Permission:** `permissions.create`

**Request Payload:**
```json
{
  "name": "Export Reports",
  "slug": "reports.export",
  "module": "reports",
  "description": "Export reports to various formats"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Permission created successfully",
  "data": {
    "id": 25,
    "name": "Export Reports",
    "slug": "reports.export",
    "module": "reports",
    "description": "Export reports to various formats"
  }
}
```

---

### 4.3 Get Single Permission
**Endpoint:** `GET /api/v1/permissions/{id}`  
**Required Permission:** `permissions.view`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Create User",
    "slug": "users.create",
    "module": "users",
    "description": "Create new users",
    "roles": [
      {
        "id": 1,
        "name": "Admin"
      }
    ]
  }
}
```

---

### 4.4 Update Permission
**Endpoint:** `PUT /api/v1/permissions/{id}`  
**Required Permission:** `permissions.update`

**Request Payload:**
```json
{
  "name": "Create New User",
  "description": "Create and register new users in the system",
  "module": "user-management"
}
```

**Partial Update (only send fields you want to update):**
```json
{
  "description": "Updated description for creating users"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Permission updated successfully",
  "data": {
    "id": 1,
    "name": "Create New User",
    "slug": "users.create",
    "module": "user-management",
    "description": "Create and register new users in the system"
  }
}
```

---

### 4.5 Delete Permission
**Endpoint:** `DELETE /api/v1/permissions/{id}`  
**Required Permission:** `permissions.delete`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Permission deleted successfully"
}
```

---

### 4.6 Assign Permissions to Role
**Endpoint:** `POST /api/v1/roles/{roleId}/permissions`  
**Required Permission:** `permissions.assign`

**Request Payload:**
```json
{
  "permission_ids": [1, 2, 3, 5, 8]
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Permissions assigned to role successfully",
  "data": {
    "id": 2,
    "name": "Finance Officer",
    "description": "Finance Officer role with access to the finance module",
    "permissions": [
      {
        "id": 1,
        "name": "Create User",
        "slug": "users.create"
      },
      {
        "id": 2,
        "name": "View Users",
        "slug": "users.view"
      },
      {
        "id": 3,
        "name": "Update User",
        "slug": "users.update"
      }
    ]
  }
}
```

**Note:** This endpoint uses `sync()`, which means it will replace all existing permissions with the provided ones. To add permissions without removing existing ones, you would need to modify the controller.

---

### 4.7 Get Role Permissions
**Endpoint:** `GET /api/v1/roles/{roleId}/permissions`  
**Required Permission:** `permissions.view`

**Request:** No payload required

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Create User",
      "slug": "users.create",
      "module": "users",
      "description": "Create new users"
    },
    {
      "id": 2,
      "name": "View Users",
      "slug": "users.view",
      "module": "users",
      "description": "View list of users"
    }
  ]
}
```

---

## Error Responses

### 401 Unauthorized
```json
{
  "error": "Unauthorized",
  "message": "User not authenticated"
}
```

### 403 Forbidden
```json
{
  "error": "Forbidden",
  "message": "You do not have permission to access this resource. Required permission(s): users.create"
}
```

### 422 Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "The email has already been taken."
    ],
    "staff_id": [
      "The staff id has already been taken."
    ]
  }
}
```

### 404 Not Found
```json
{
  "message": "No query results for model [App\\Models\\Auth\\Permission] 123"
}
```

---

## Example cURL Commands

### Login
```bash
curl -X POST http://your-domain.com/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@billing.co.tz",
    "password": "adminbilling123"
  }'
```

### Register User (with token)
```bash
curl -X POST http://your-domain.com/api/v1/register \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{
    "full_name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "staff_id": "STAFF001",
    "position": "Finance Officer"
  }'
```

### Get All Roles (with token)
```bash
curl -X GET http://your-domain.com/api/v1/roles \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### Create Permission (with token)
```bash
curl -X POST http://your-domain.com/api/v1/permissions \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{
    "name": "Export Reports",
    "slug": "reports.export",
    "module": "reports",
    "description": "Export reports to various formats"
  }'
```

### Assign Permissions to Role (with token)
```bash
curl -X POST http://your-domain.com/api/v1/roles/2/permissions \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -d '{
    "permission_ids": [1, 2, 3, 5, 8]
  }'
```

---

## Testing with Postman/Insomnia

1. **Login first** to get your JWT token
2. **Copy the token** from the login response
3. **Set Authorization Header** in subsequent requests:
   - Type: `Bearer Token`
   - Token: `{paste your token here}`
4. **Set Content-Type Header**: `application/json`
5. **Use the payload examples** above for request bodies

---

## Permission Slugs Reference

### User Management
- `users.create` - Create new users
- `users.view` - View users list
- `users.update` - Update user information
- `users.delete` - Delete users

### Role Management
- `roles.create` - Create new roles
- `roles.view` - View roles list
- `roles.update` - Update role information
- `roles.delete` - Delete roles

### Permission Management
- `permissions.create` - Create new permissions
- `permissions.view` - View permissions list
- `permissions.update` - Update permission information
- `permissions.delete` - Delete permissions
- `permissions.assign` - Assign permissions to roles

### Finance Module
- `finance.view` - View finance reports
- `finance.create` - Create finance entries
- `finance.update` - Update finance entries
- `finance.delete` - Delete finance entries
- `finance.approve` - Approve finance entries

### Support Module
- `support.view` - View support tickets
- `support.create` - Create support tickets
- `support.update` - Update support tickets
- `support.close` - Close support tickets

### Audit Module
- `audit.view` - View audit logs
- `audit.export` - Export audit logs

