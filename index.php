<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Simple routing
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

switch($page) {
    case 'features':
        $pageTitle = 'Features';
        $contentFile = 'features.php';
        break;
    case 'how-it-works':
        $pageTitle = 'How It Works';
        $contentFile = 'how-it-works.php';
        break;
    case 'home':
    default:
        $pageTitle = 'Home';
        $contentFile = 'home.php';
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Basic Meta -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - <?php echo $pageTitle; ?></title>
    <meta name="description" content="Creators Family - Empowering creators and users to build amazing communities together. Join us and grow your audience, monetize your content, and connect with real fans.">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>assets/images/logo.png">
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>assets/images/logo.png">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo SITE_NAME; ?> - <?php echo $pageTitle; ?>">
    <meta property="og:description" content="Creators Family - Empowering creators and users to build amazing communities together. Join us and grow your audience, monetize your content, and connect with real fans.">
    <meta property="og:image" content="<?php echo SITE_URL; ?>assets/images/logo.png">
    <meta property="og:url" content="<?php echo SITE_URL; ?>">
    <meta property="og:site_name" content="Creators Family">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo SITE_NAME; ?> - <?php echo $pageTitle; ?>">
    <meta name="twitter:description" content="Creators Family - Empowering creators and users to build amazing communities together. Join us and grow your audience, monetize your content, and connect with real fans.">
    <meta name="twitter:image" content="<?php echo SITE_URL; ?>assets/images/logo.png">
    <meta name="twitter:site" content="@CreatorsFamily">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    
    <main>
        <?php include $contentFile; ?>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>