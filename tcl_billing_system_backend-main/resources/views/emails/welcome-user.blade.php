<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Nyumbani App</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #4F46E5;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f9fafb;
            padding: 30px;
            border: 1px solid #e5e7eb;
        }
        .credentials {
            background-color: white;
            border: 2px solid #4F46E5;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
        .password-box {
            background-color: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 15px 0;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }
        .button {
            display: inline-block;
            background-color: #4F46E5;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #6b7280;
            font-size: 12px;
        }
        .warning {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome to Nyumbani App</h1>
    </div>

    <div class="content">
        <p>Dear {{ $user->full_name }},</p>

        <p>Your account has been successfully created in the Nyumbani App system. Below are your login credentials:</p>

        <div class="credentials">
            <h3>Your Account Details:</h3>
            <p><strong>Email:</strong> {{ $user->email }}</p>
            <p><strong>Staff ID:</strong> {{ $user->staff_id }}</p>
            <p><strong>Position:</strong> {{ $user->position }}</p>
            @if($user->department)
            <p><strong>Department:</strong> {{ $user->department }}</p>
            @endif
        </div>

        <div class="password-box">
            <p style="margin: 0;">Your Default Password:</p>
            <p style="margin: 10px 0 0 0; font-size: 24px; letter-spacing: 2px;">{{ $defaultPassword }}</p>
        </div>

        <div class="warning">
            <p><strong>⚠️ Important Security Notice:</strong></p>
            <p>You are using the default password. For security reasons, you <strong>must change your password</strong> before you can access the system.</p>
        </div>

        <h3>Next Steps:</h3>
        <ol>
            <li>Login to the system using your email and the default password above</li>
            <li>You will be prompted to change your password</li>
            <li>Change your password to a secure one of your choice</li>
            <li>After changing your password, you can access all system features</li>
        </ol>

        <p style="text-align: center;">
            <a href="{{ $loginUrl }}" class="button">Login to System</a>
        </p>

        <p>If you have any questions or need assistance, please contact your system administrator.</p>

        <p>Best regards,<br>
        <strong>Nyumbani App Team</strong></p>
    </div>

    <div class="footer">
        <p>This is an automated email. Please do not reply to this message.</p>
        <p>&copy; {{ date('Y') }} Nyumbani App. All rights reserved.</p>
    </div>
</body>
</html>

