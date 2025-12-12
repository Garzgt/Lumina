<?php
session_start();

// Get user info if logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? 'User';
$userRole = $_SESSION['role'] ?? 'guest';

// Determine redirect based on role
$redirectUrl = 'index.php'; // Default to login
if ($isLoggedIn) {
    switch ($userRole) {
        case 'admin':
            $redirectUrl = 'admin/index.php';
            break;
        case 'teacher':
            $redirectUrl = 'teacher/index.php';
            break;
        case 'student':
            $redirectUrl = 'student/index.php';
            break;
    }
}

// Get referrer if available
$referrer = $_SERVER['HTTP_REFERER'] ?? null;
$attemptedUrl = $_GET['url'] ?? 'this page';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - LUMINA</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --lumina-maroon: #A50000;
            --lumina-dark-maroon: #8B0000;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        
        .access-denied-container {
            max-width: 600px;
            width: 100%;
        }
        
        .access-denied-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            overflow: hidden;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .access-denied-header {
            background: linear-gradient(135deg, var(--lumina-maroon) 0%, var(--lumina-dark-maroon) 100%);
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .access-denied-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 3s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.3; }
        }
        
        .access-denied-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .access-denied-icon i {
            font-size: 60px;
            color: white;
        }
        
        .access-denied-title {
            color: white;
            font-size: 32px;
            font-weight: bold;
            margin: 0 0 10px 0;
            position: relative;
        }
        
        .access-denied-code {
            color: rgba(255,255,255,0.9);
            font-size: 18px;
            font-weight: 500;
            margin: 0;
            position: relative;
        }
        
        .access-denied-body {
            padding: 40px 30px;
        }
        
        .access-denied-message {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .access-denied-message h2 {
            font-size: 22px;
            color: #2c3e50;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .access-denied-message p {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
            margin: 0 0 10px 0;
        }
        
        .access-denied-details {
            background: #f8f9fa;
            border-left: 4px solid var(--lumina-maroon);
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .access-denied-details-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 14px;
            color: #555;
        }
        
        .access-denied-details-item:last-child {
            margin-bottom: 0;
        }
        
        .access-denied-details-item i {
            color: var(--lumina-maroon);
            font-size: 16px;
        }
        
        .access-denied-details-label {
            font-weight: 600;
            min-width: 100px;
        }
        
        .access-denied-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .access-denied-btn {
            flex: 1;
            min-width: 140px;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            font-size: 15px;
        }
        
        .access-denied-btn-primary {
            background: linear-gradient(135deg, var(--lumina-maroon) 0%, var(--lumina-dark-maroon) 100%);
            color: white;
        }
        
        .access-denied-btn-primary:hover {
            background: linear-gradient(135deg, var(--lumina-dark-maroon) 0%, #6B0000 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(165,0,0,0.3);
            color: white;
        }
        
        .access-denied-btn-secondary {
            background: white;
            color: #555;
            border: 2px solid #dee2e6;
        }
        
        .access-denied-btn-secondary:hover {
            background: #f8f9fa;
            border-color: #adb5bd;
            transform: translateY(-2px);
            color: #333;
        }
        
        .access-denied-help {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 10px;
            padding: 15px;
            margin-top: 25px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .access-denied-help i {
            color: #856404;
            font-size: 20px;
            flex-shrink: 0;
            margin-top: 2px;
        }
        
        .access-denied-help-text {
            flex: 1;
        }
        
        .access-denied-help-text h4 {
            font-size: 14px;
            font-weight: 600;
            color: #856404;
            margin: 0 0 5px 0;
        }
        
        .access-denied-help-text p {
            font-size: 13px;
            color: #856404;
            margin: 0;
            line-height: 1.5;
        }
        
        .access-denied-footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        
        .access-denied-footer p {
            margin: 0;
            font-size: 13px;
            color: #999;
        }
        
        .access-denied-footer a {
            color: var(--lumina-maroon);
            text-decoration: none;
            font-weight: 600;
        }
        
        .access-denied-footer a:hover {
            text-decoration: underline;
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .access-denied-header {
                padding: 30px 20px;
            }
            
            .access-denied-icon {
                width: 100px;
                height: 100px;
            }
            
            .access-denied-icon i {
                font-size: 50px;
            }
            
            .access-denied-title {
                font-size: 26px;
            }
            
            .access-denied-body {
                padding: 30px 20px;
            }
            
            .access-denied-actions {
                flex-direction: column;
            }
            
            .access-denied-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="access-denied-container">
        <div class="access-denied-card">
            
            <!-- Header -->
            <div class="access-denied-header">
                <div class="access-denied-icon">
                    <i class="bi bi-shield-x"></i>
                </div>
                <h1 class="access-denied-title">Access Denied</h1>
                <p class="access-denied-code">Error 403 - Forbidden</p>
            </div>
            
            <!-- Body -->
            <div class="access-denied-body">
                
                <!-- Message -->
                <div class="access-denied-message">
                    <h2>
                        <?php if ($isLoggedIn): ?>
                            You Don't Have Permission to Access This Resource
                        <?php else: ?>
                            Authentication Required
                        <?php endif; ?>
                    </h2>
                    <p>
                        <?php if ($isLoggedIn): ?>
                            The page or resource you're trying to access is restricted to users with specific permissions.
                        <?php else: ?>
                            Please log in to access this resource.
                        <?php endif; ?>
                    </p>
                </div>
                
                <!-- Details -->
                <div class="access-denied-details">
                    <?php if ($isLoggedIn): ?>
                        <div class="access-denied-details-item">
                            <i class="bi bi-person-fill"></i>
                            <span class="access-denied-details-label">Logged in as:</span>
                            <span><?= htmlspecialchars($userName) ?></span>
                        </div>
                        <div class="access-denied-details-item">
                            <i class="bi bi-shield-fill"></i>
                            <span class="access-denied-details-label">Your Role:</span>
                            <span><?= ucfirst(htmlspecialchars($userRole)) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="access-denied-details-item">
                        <i class="bi bi-link-45deg"></i>
                        <span class="access-denied-details-label">Attempted URL:</span>
                        <span style="word-break: break-all;"><?= htmlspecialchars($attemptedUrl) ?></span>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="access-denied-actions">
                    <a href="<?= htmlspecialchars($redirectUrl) ?>" class="access-denied-btn access-denied-btn-primary">
                        <i class="bi bi-house-door-fill"></i>
                        <?php if ($isLoggedIn): ?>
                            Go to Dashboard
                        <?php else: ?>
                            Go to Login
                        <?php endif; ?>
                    </a>
                    
                    <?php if ($referrer && $referrer !== $_SERVER['REQUEST_URI']): ?>
                        <a href="<?= htmlspecialchars($referrer) ?>" class="access-denied-btn access-denied-btn-secondary">
                            <i class="bi bi-arrow-left"></i>
                            Go Back
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Help -->
                <div class="access-denied-help">
                    <i class="bi bi-info-circle-fill"></i>
                    <div class="access-denied-help-text">
                        <h4>Why am I seeing this?</h4>
                        <p>
                            <?php if ($isLoggedIn): ?>
                                This area is restricted to users with specific roles or permissions. If you believe you should have access, please contact your system administrator.
                            <?php else: ?>
                                You need to be logged in to access this resource. Please log in with your credentials and try again.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
            </div>
            
            <!-- Footer -->
            <div class="access-denied-footer">
                <p>
                    Need help? Contact 
                    <a href="mailto:support@pampangastateu.edu.ph">support@pampangastateu.edu.ph</a>
                </p>
                <p style="margin-top: 10px;">
                    <a href="index.php">← Back to LUMINA Home</a>
                </p>
            </div>
            
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>