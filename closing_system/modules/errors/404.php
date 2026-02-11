<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .error-container {
            background: white;
            padding: 50px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
        }
        .error-code {
            font-size: 120px;
            font-weight: bold;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
        }
        .error-message {
            font-size: 24px;
            margin: 20px 0;
            color: #333;
        }
        .error-description {
            color: #666;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">404</div>
        <h2 class="error-message">Page Not Found</h2>
        <p class="error-description">
            The page you are looking for might have been removed, 
            had its name changed, or is temporarily unavailable.
        </p>
        <div class="row">
            <div class="col-md-6 mb-2">
                <a href="../dashboard/index.php" class="btn btn-primary w-100">
                    <i class="fas fa-home"></i> Go to Dashboard
                </a>
            </div>
            <div class="col-md-6 mb-2">
                <a href="javascript:history.back()" class="btn btn-secondary w-100">
                    <i class="fas fa-arrow-left"></i> Go Back
                </a>
            </div>
        </div>
        <hr class="my-4">
        <small class="text-muted">
            If you believe this is an error, please contact the system administrator.
        </small>
    </div>
</body>
</html>