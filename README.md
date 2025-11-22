# SMS API - Laravel Backend Assessment

An SMS API built with Laravel 12, featuring interface-based architecture, multiple SMS providers, queue-based scheduling, and comprehensive testing.

## Features

- Send SMS messages immediately
- Schedule SMS messages for future delivery
- Check SMS delivery status
- List SMS messages with filtering
- Multiple SMS providers (Termii, Twilio)
- Interface-based architecture with SOLID principles
- Queue-based processing with retry mechanisms
- Comprehensive unit and feature tests
- Request validation and error handling
- Rate limiting and authentication ready

## Requirements

- PHP 8.2+
- Laravel 12
- SQLite
- Composer

## Installation

1. Clone the repository:
```bash
git clone https://github.com/Praiseike/sms-backend-assessment.git
cd sms-backend-assessment
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Configure your environment variables in `.env`:
```env

# SMS Configuration
SMS_PROVIDER=simulate

# Termii (Primary - Nigeria)
TERMII_API_KEY=your_termii_api_key
TERMII_SENDER_ID=N-Alert

# Twilio (Secondary)
TWILIO_ACCOUNT_SID=your_twilio_account_sid
TWILIO_AUTH_TOKEN=your_twilio_auth_token
TWILIO_FROM_NUMBER=+1234567890

# Queue
QUEUE_CONNECTION=database
```

5. Generate application key:
```bash
php artisan key:generate
```

6. Run migrations:
```bash
php artisan migrate
```

7. (Optional) Seed the database:
```bash
php artisan db:seed
```

8. Start the queue worker:
```bash
php artisan queue:work
```

9. Start the development server:
```bash
php artisan serve
```

## Configuration

### SMS Providers

The application supports three SMS providers:

- **Termii**: Primary provider optimized for Nigeria
- **Twilio**: Secondary provider for international coverage
- **Simulate**: Development/testing provider that simulates SMS responses

Switch providers by changing `SMS_PROVIDER` in your `.env` file:
- `SMS_PROVIDER=termii`
- `SMS_PROVIDER=twilio`
- `SMS_PROVIDER=simulate` (default for testing)

### API Keys Setup

#### Termii
1. Sign up at [Termii](https://termii.com/)
2. Get your API key from the dashboard
3. Set `TERMII_API_KEY` and `TERMII_SENDER_ID` in `.env`

#### Twilio
1. Sign up at [Twilio](https://twilio.com/)
2. Get Account SID, Auth Token, and purchase a phone number
3. Set `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, and `TWILIO_FROM_NUMBER` in `.env`

#### Simulate (Development/Testing)
1. Set `SMS_PROVIDER=simulate` in `.env`
2. Configure `SIMULATE_SUCCESS_RATE` (default: 0.9) to control success probability
3. No real SMS will be sent - responses are simulated for the case of demonstrations


## API Documentation

### Base URL
```
http://localhost:8000
```

### Endpoints

#### 1. Send SMS Immediately
Send an SMS message immediately.

**POST** `/api/sms/send`

**Request Body:**
```json
{
  "recipient": "+2348102030404",
  "message": "Your message content here"
}
```

**Response (Success):**
```json
{
  "id": 1,
  "status": "sent",
  "message": "SMS sent successfully"
}
```

**Response (Error):**
```json
{
  "message": "Failed to send SMS",
  "errors": {
    "recipient": ["The recipient field is required."]
  }
}
```

#### 2. Schedule SMS
Schedule an SMS message for future delivery.

**POST** `/api/sms/schedule`

**Request Body:**
```json
{
  "recipient": "+2348102030404",
  "message": "Your scheduled message",
  "scheduled_at": "2025-11-22T12:20:00+01:00"
}
```

**Response:**
```json
{
  "id": 2,
  "status": "scheduled",
  "scheduled_at": "2025-11-22T12:20:00+01:00",
  "message": "SMS scheduled successfully"
}
```

#### 3. Get SMS Status
Retrieve the status of a specific SMS message.

**GET** `/api/sms/{id}`

**Response:**
```json
{
  "id": 1,
  "recipient": "+2348102030404",
  "message": "Your message content",
  "status": "sent",
  "scheduled_at": null,
  "sent_at": "2025-11-22T10:00:00.000000Z",
  "external_status": "delivered",
  "delivered": true
}
```

#### 4. List SMS Messages
Retrieve a paginated list of SMS messages with optional filtering.

**GET** `/api/sms?status=sent&page=1`

**Query Parameters:**
- `status` (optional): Filter by status (`pending`, `scheduled`, `sent`, `failed`)
- `page` (optional): Page number for pagination

**Response:**
```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "recipient": "+2348102030404",
      "message_content": "Message content",
      "status": "sent",
      "scheduled_at": null,
      "sent_at": "2025-11-22T10:00:00.000000Z",
      "created_at": "2025-11-22T09:59:00.000000Z",
      "updated_at": "2025-11-22T10:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/sms?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/sms?page=1",
  "next_page_url": null,
  "path": "http://localhost:8000/api/sms",
  "per_page": 20,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

## Validation Rules

- **recipient**: Required, string, valid international phone number format
- **message**: Required, string, max 160 characters
- **scheduled_at**: Required for scheduling, valid datetime, must be in the future

## Error Handling

The API returns appropriate HTTP status codes:
- `200`: Success
- `422`: Validation errors
- `404`: Resource not found
- `500`: Internal server error

Error responses include detailed messages and validation errors.

## Testing

Run the test suite:

```bash
# Run all tests
php artisan test

# Run unit tests only
php artisan test --testsuite=Unit

# Run feature tests only
php artisan test --testsuite=Feature

# Run with coverage
php artisan test --coverage
```

### Test Coverage

- **Unit Tests**: SMS service providers with mocked HTTP calls
- **Feature Tests**: All API endpoints with database testing
- **Factories**: Test data generation for SMS messages


## Architecture

### Interface-Based Design
- `MessageServiceInterface`: Defines SMS operations
- `AbstractSmsProvider`: Common functionality for providers
- `TermiiSmsProvider` & `TwilioSmsProvider`: Concrete implementations

### SOLID Principles
- **Single Responsibility**: Each class has one job
- **Open/Closed**: Easy to add new providers without modifying existing code
- **Liskov Substitution**: All providers implement the same interface
- **Interface Segregation**: Clean, focused interfaces
- **Dependency Inversion**: High-level modules don't depend on low-level modules

### Queue Processing
- Scheduled SMS uses Laravel queues with database driver
- Exponential backoff retry mechanism (1min, 5min, 15min delays)
- Maximum 3 retry attempts before marking as failed
- Background processing for better performance

## Database Schema

### sms_messages table
```sql
CREATE TABLE sms_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recipient VARCHAR(255) NOT NULL,
  message_content TEXT NOT NULL,
  status ENUM('pending', 'scheduled', 'sent', 'failed') DEFAULT 'pending',
  scheduled_at TIMESTAMP NULL,
  sent_at TIMESTAMP NULL,
  error_message TEXT NULL,
  external_message_id VARCHAR(255) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_status (status),
  INDEX idx_scheduled_at (scheduled_at)
);
```