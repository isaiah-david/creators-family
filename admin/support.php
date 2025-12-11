<?php
// If you have authentication for admin, include it here:
// require_once '../includes/auth_admin.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Center - Admin</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            background: #f2f5fc;
            font-family: "Segoe UI", sans-serif;
        }

        .support-container {
            max-width: 900px;
            margin: 50px auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.07);
            animation: fadeIn 0.5s ease-in-out;
        }

        .support-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .support-header h2 {
            font-weight: 700;
            color: #2c3e50;
        }

        .support-header p {
            color: #555;
            font-size: 16px;
        }

        .support-box {
            background: #f9f9f9;
            border-left: 5px solid #007bff;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .support-box p {
            margin: 0;
            line-height: 1.7;
            font-size: 16px;
            color: #444;
        }

        .contact-box {
            margin-top: 20px;
            padding: 20px;
            background: #eef5ff;
            border-radius: 10px;
        }

        .contact-box h5 {
            font-weight: bold;
            color: #1e3c72;
        }

        .contact-box p {
            color: #333;
            margin-bottom: 5px;
        }

        .footer-note {
            text-align: center;
            margin-top: 30px;
            color: #777;
            font-size: 14px;
        }

        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }

        @media (max-width: 600px) {
            .support-container {
                margin: 20px;
                padding: 25px;
            }
        }
    </style>
</head>

<body>

    <!-- Page Wrapper -->
    <div class="support-container">

        <div class="support-header">
            <h2><i class="fas fa-headset text-primary"></i> Support Center</h2>
            <p>Your hub for communication and creator assistance</p>
        </div>

        <div class="support-box">
            <p>
                <strong>Hey Admin, welcome to Creators Family Support!</strong><br><br>
                To view your support messages and interact with users, kindly visit the 
                <strong>Smartupps App</strong>, built specifically for the support system and developed by 
                <strong>Bitpi Connect Developer</strong>.
            </p>
        </div>

        <div class="support-box">
            <p>
                Please check the <strong>User Guide</strong> forwarded to you or visit the user dashboard 
                to understand how to properly use the support system.
            </p>
        </div>

        <div class="contact-box">
            <h5><i class="fas fa-envelope-circle-check"></i> Need Extra Help?</h5>
            <p>Thank you for choosing Pelvin Nero Company.</p>
            <p>
                For more projects or inquiries, always contact us at:
            </p>
            <p><strong>🌐 Website:</strong> pelvinnerocompany.com.ng</p>
            <p><strong>📧 Email:</strong> pelvinnerocompany@gmail.com</p>
            <p><strong>📧 Support Email:</strong> info@pelvinnerocompany.com.ng</p>
        </div>

        <div class="footer-note">
            &copy; <?php echo date('Y'); ?> Pelvin Nero Company — All Rights Reserved.
        </div>

    </div>

    <!-- Footer -->
    <footer class="text-center py-4 mt-4">
        <p class="text-muted mb-0">
            Built with ❤️ by Bitpi Connect Developer
        </p>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
