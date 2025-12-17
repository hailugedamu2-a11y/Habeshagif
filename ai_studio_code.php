<?php
/**
 * LearnSphere - Single Page PDF Selling Application
 * Tech Stack: PHP, MySQL, HTML, CSS, JS
 */

session_start();

// --- CONFIGURATION ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'pdf_store_v2');
define('DB_USER', 'root'); // Change to your DB username
define('DB_PASS', '');     // Change to your DB password

// --- DATABASE CONNECTION ---
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// --- DATA: COURSE LISTINGS ---
$courses = [
    1 => [
        'name' => 'Web Development Fundamentals',
        'desc' => 'Master HTML, CSS, and basic JavaScript to build the web.',
        'price' => 49,
        'image' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=600&q=80'
    ],
    2 => [
        'name' => 'Graphic Design Principles',
        'desc' => 'Learn color theory, typography, and layout design.',
        'price' => 39,
        'image' => 'https://images.unsplash.com/photo-1626785774573-4b799314346d?auto=format&fit=crop&w=600&q=80'
    ],
    3 => [
        'name' => 'Python for Data Science',
        'desc' => 'Analyze data and build models with Python & Pandas.',
        'price' => 59,
        'image' => 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?auto=format&fit=crop&w=600&q=80'
    ],
    4 => [
        'name' => 'Digital Marketing Mastery',
        'desc' => 'SEO, Social Media, and Content Marketing strategies.',
        'price' => 45,
        'image' => 'https://images.unsplash.com/photo-1432888498266-38ffec3eaf0a?auto=format&fit=crop&w=600&q=80'
    ],
    5 => [
        'name' => 'Mobile App Dev (React Native)',
        'desc' => 'Build cross-platform mobile apps efficiently.',
        'price' => 69,
        'image' => 'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?auto=format&fit=crop&w=600&q=80'
    ],
    6 => [
        'name' => 'Cybersecurity Essentials',
        'desc' => 'Protect networks and data from digital attacks.',
        'price' => 55,
        'image' => 'https://images.unsplash.com/photo-1614064641938-3e874f918fd1?auto=format&fit=crop&w=600&q=80'
    ],
    7 => [
        'name' => 'Cloud Computing with AWS',
        'desc' => 'Deploy scalable applications on the cloud.',
        'price' => 79,
        'image' => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=600&q=80'
    ],
    8 => [
        'name' => 'Project Management (PMP Prep)',
        'desc' => 'Lead projects to success with proven methodologies.',
        'price' => 89,
        'image' => 'https://images.unsplash.com/photo-1507925921958-8a62f3d1a50d?auto=format&fit=crop&w=600&q=80'
    ],
];

// --- BACKEND LOGIC ---

// 1. AJAX Cart Handling
if (isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'add_to_cart') {
    $courseId = (int)$_POST['course_id'];
    if (isset($courses[$courseId])) {
        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        $_SESSION['cart'][] = $courseId;
        echo json_encode(['status' => 'success', 'count' => count($_SESSION['cart'])]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}

// 2. Remove from Cart
if (isset($_GET['remove'])) {
    $keyToRemove = $_GET['remove'];
    if (isset($_SESSION['cart'][$keyToRemove])) {
        unset($_SESSION['cart'][$keyToRemove]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindex
    }
    header("Location: ?view=cart");
    exit;
}

// 3. User Registration
if (isset($_POST['register'])) {
    $user = trim($_POST['username']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $conf = $_POST['confirm_password'];

    if ($pass !== $conf) {
        $_SESSION['flash'] = "Passwords do not match.";
    } elseif (strlen($pass) < 6) {
        $_SESSION['flash'] = "Password must be at least 6 characters.";
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
            $stmt->execute([$user, $email, $hash]);
            $_SESSION['flash'] = "Registration successful! Please login.";
            header("Location: ?view=login");
            exit;
        } catch (PDOException $e) {
            $_SESSION['flash'] = "Username or Email already exists.";
        }
    }
}

// 4. User Login
if (isset($_POST['login'])) {
    $login = trim($_POST['login_input']); // Email or Username
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        header("Location: index.php");
        exit;
    } else {
        $_SESSION['flash'] = "Invalid credentials.";
    }
}

// 5. Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// 6. Process Payment
if (isset($_POST['confirm_purchase'])) {
    $email = $_POST['email'];
    $txnId = $_POST['transaction_id'];
    $userId = $_SESSION['user_id'] ?? null;
    
    // Calculate Total & Get Course Names
    $total = 0;
    $purchasedCourses = [];
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $id) {
            if (isset($courses[$id])) {
                $total += $courses[$id]['price'];
                $purchasedCourses[] = $courses[$id]['name'];
            }
        }
    }

    if ($total > 0 && !empty($txnId)) {
        $coursesJson = json_encode($purchasedCourses);
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, email, transaction_id, courses_purchased, total_amount, order_status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->execute([$userId, $email, $txnId, $coursesJson, $total]);
        
        unset($_SESSION['cart']);
        $_SESSION['flash'] = "Order placed successfully! Transaction ID: $txnId. Status: Pending Confirmation.";
        header("Location: index.php");
        exit;
    }
}

// 7. Admin: Confirm Order
if (isset($_POST['confirm_order']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $orderId = $_POST['order_id'];
    $stmt = $pdo->prepare("UPDATE transactions SET order_status = 'Confirmed' WHERE id = ?");
    $stmt->execute([$orderId]);
    header("Location: ?view=admin");
    exit;
}

// --- VIEW ROUTING ---
$view = $_GET['view'] ?? 'home';
$cartCount = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LearnSphere | Premium PDF Courses</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        /* --- CSS VARIABLES & RESET --- */
        :root {
            --primary: #2C3E50;
            --secondary: #E74C3C;
            --accent: #3498DB;
            --bg-light: #F9FAFB;
            --text-dark: #2C3E50;
            --text-light: #7F8C8D;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0,0,0,0.1);
            --radius: 8px;
            --pill: 50px;
        }
        * { box-sizing: border_box; margin: 0; padding: 0; }
        body { font-family: 'Open Sans', sans-serif; background: var(--bg-light); color: var(--text-dark); line-height: 1.6; padding-top: 70px; }
        a { text-decoration: none; color: inherit; transition: 0.3s; }
        ul { list-style: none; }
        
        /* --- LAYOUT UTILS --- */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .section-title { font-size: 2rem; margin-bottom: 2rem; text-align: center; position: relative; }
        .section-title::after { content: ''; display: block; width: 60px; height: 3px; background: var(--secondary); margin: 10px auto 0; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: var(--pill); font-weight: 600; cursor: pointer; border: none; transition: all 0.3s ease; }
        .btn-primary { background: var(--secondary); color: var(--white); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4); }
        .btn-outline { border: 2px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background: var(--primary); color: var(--white); }
        
        /* --- HEADER --- */
        header { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); position: fixed; top: 0; width: 100%; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .nav-wrapper { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-size: 1.5rem; font-weight: 700; color: var(--primary); }
        .logo span { color: var(--secondary); }
        .nav-links { display: flex; gap: 20px; align-items: center; }
        .nav-links a { font-weight: 600; font-size: 0.95rem; }
        .nav-links a:hover { color: var(--secondary); }
        .cart-badge { background: var(--secondary); color: white; font-size: 0.75rem; padding: 2px 6px; border-radius: 50%; vertical-align: top; margin-left: 2px; }

        /* --- HERO SLIDER --- */
        .hero { position: relative; height: 500px; overflow: hidden; margin-bottom: 40px; background: #000; }
        .slide { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; transition: opacity 1s ease-in-out; background-size: cover; background-position: center; display: flex; align-items: center; justify-content: center; }
        .slide.active { opacity: 1; }
        .slide::before { content: ''; position: absolute; inset: 0; background: rgba(0,0,0,0.5); }
        .slide-content { position: relative; z-index: 2; text-align: center; color: white; max-width: 800px; padding: 20px; }
        .slide-title { font-size: 3rem; font-weight: 700; margin-bottom: 1rem; animation: fadeInUp 0.8s forwards; }
        .slide-desc { font-size: 1.2rem; margin-bottom: 2rem; animation: fadeInUp 1s forwards; }

        /* --- COURSE GRID --- */
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 30px; padding-bottom: 50px; }
        .card { background: var(--white); border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); transition: transform 0.3s, box-shadow 0.3s; opacity: 0; transform: translateY(30px); }
        .card.visible { animation: fadeInUp 0.6s forwards; }
        .card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.15); }
        .card-img { height: 180px; width: 100%; object-fit: cover; }
        .card-body { padding: 20px; display: flex; flex-direction: column; height: calc(100% - 180px); }
        .card-title { font-size: 1.2rem; margin-bottom: 10px; color: var(--primary); }
        .card-desc { font-size: 0.9rem; color: var(--text-light); margin-bottom: 15px; flex-grow: 1; }
        .card-footer { display: flex; justify-content: space-between; align-items: center; margin-top: auto; border-top: 1px solid #eee; padding-top: 15px; }
        .price { font-size: 1.25rem; font-weight: 700; color: var(--primary); }

        /* --- FORMS --- */
        .auth-box { max-width: 400px; margin: 60px auto; background: white; padding: 40px; border-radius: var(--radius); box-shadow: var(--shadow); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--primary); }
        .form-control { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; transition: border 0.3s; }
        .form-control:focus { outline: none; border-color: var(--secondary); }

        /* --- CART & TABLE --- */
        .cart-table { width: 100%; border-collapse: collapse; background: white; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); margin-bottom: 20px; }
        .cart-table th, .cart-table td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        .cart-table th { background: var(--primary); color: white; font-weight: 600; }
        .cart-summary { text-align: right; font-size: 1.5rem; font-weight: 700; margin-bottom: 20px; }

        /* --- PAYMENT --- */
        .payment-layout { display: flex; flex-wrap: wrap; gap: 40px; justify-content: center; }
        .qr-section, .payment-form { background: white; padding: 30px; border-radius: var(--radius); box-shadow: var(--shadow); flex: 1; min-width: 300px; }
        .qr-code { display: block; margin: 20px auto; max-width: 200px; }

        /* --- FLASH MESSAGE --- */
        .alert { padding: 15px; background: #D4EDDA; color: #155724; border-radius: 6px; margin-bottom: 20px; text-align: center; }
        .alert-error { background: #F8D7DA; color: #721C24; }

        /* --- ANIMATIONS --- */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* --- RESPONSIVE --- */
        @media (max-width: 768px) {
            .hero { height: 350px; }
            .slide-title { font-size: 2rem; }
            .nav-links a:not(.btn) { display: none; } /* Simplified mobile nav */
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header>
        <div class="container nav-wrapper">
            <a href="?view=home" class="logo">Learn<span>Sphere</span></a>
            <nav class="nav-links">
                <a href="?view=home">Courses</a>
                <a href="?view=cart">Cart <span class="cart-badge" id="cart-count"><?php echo $cartCount; ?></span></a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="#">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></a>
                    <?php if($_SESSION['role'] === 'admin'): ?>
                        <a href="?view=admin" style="color: var(--secondary);">Admin</a>
                    <?php endif; ?>
                    <a href="?logout=true">Logout</a>
                <?php else: ?>
                    <a href="?view=login">Login</a>
                    <a href="?view=register" class="btn btn-primary" style="color:white; padding: 5px 15px; font-size: 0.85rem;">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <!-- Flash Messages -->
        <?php if(isset($_SESSION['flash'])): ?>
            <div class="container" style="margin-top: 20px;">
                <div class="alert"><?php echo $_SESSION['flash']; unset($_SESSION['flash']); ?></div>
            </div>
        <?php endif; ?>

        <?php if ($view == 'home'): ?>
            <!-- Hero Slider -->
            <div class="hero">
                <?php 
                $slides = array_slice($courses, 0, 3, true); 
                $i = 0;
                foreach($slides as $id => $course): 
                ?>
                <div class="slide <?php echo $i===0 ? 'active' : ''; ?>" style="background-image: url('<?php echo $course['image']; ?>');">
                    <div class="slide-content">
                        <h1 class="slide-title"><?php echo $course['name']; ?></h1>
                        <p class="slide-desc"><?php echo $course['desc']; ?></p>
                        <a href="#course-<?php echo $id; ?>" class="btn btn-primary">View Course</a>
                    </div>
                </div>
                <?php $i++; endforeach; ?>
            </div>

            <!-- Course Listings -->
            <div class="container">
                <h2 class="section-title">Our Courses</h2>
                <div class="grid">
                    <?php foreach($courses as $id => $course): ?>
                    <div class="card" id="course-<?php echo $id; ?>">
                        <img src="<?php echo $course['image']; ?>" alt="<?php echo $course['name']; ?>" class="card-img">
                        <div class="card-body">
                            <h3 class="card-title"><?php echo $course['name']; ?></h3>
                            <p class="card-desc"><?php echo $course['desc']; ?></p>
                            <div class="card-footer">
                                <span class="price">₹<?php echo $course['price']; ?></span>
                                <button class="btn btn-outline add-to-cart" data-id="<?php echo $id; ?>">Add to Cart</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        <?php elseif ($view == 'cart'): ?>
            <div class="container" style="margin-top: 40px;">
                <h2 class="section-title">Shopping Cart</h2>
                <?php if (empty($_SESSION['cart'])): ?>
                    <p style="text-align:center; margin-top:20px;">Your cart is empty. <a href="?view=home" style="color:var(--secondary);">Go Shopping</a></p>
                <?php else: ?>
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Course</th>
                                <th>Price</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total = 0;
                            foreach($_SESSION['cart'] as $key => $id): 
                                if(isset($courses[$id])):
                                    $c = $courses[$id];
                                    $total += $c['price'];
                            ?>
                            <tr>
                                <td><img src="<?php echo $c['image']; ?>" width="50" height="50" style="object-fit:cover; border-radius:4px;"></td>
                                <td><?php echo $c['name']; ?></td>
                                <td>₹<?php echo $c['price']; ?></td>
                                <td><a href="?remove=<?php echo $key; ?>" style="color:red; font-weight:bold;">&times; Remove</a></td>
                            </tr>
                            <?php endif; endforeach; ?>
                        </tbody>
                    </table>
                    <div class="cart-summary">Total: ₹<?php echo $total; ?></div>
                    <div style="text-align: right;">
                        <a href="?view=home" class="btn btn-outline" style="margin-right: 10px;">Continue Shopping</a>
                        <a href="?view=payment" class="btn btn-primary">Proceed to Payment</a>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($view == 'payment'): ?>
            <?php 
            // Calculate Total again for display and QR
            $total = 0;
            if(!empty($_SESSION['cart'])) {
                foreach($_SESSION['cart'] as $id) { if(isset($courses[$id])) $total += $courses[$id]['price']; }
            }
            if($total == 0) echo "<script>window.location.href='?view=home';</script>";
            ?>
            <div class="container" style="margin-top: 40px;">
                <h2 class="section-title">Checkout</h2>
                <div class="payment-layout">
                    <!-- QR Section -->
                    <div class="qr-section" style="text-align: center;">
                        <h3>Scan to Pay</h3>
                        <p style="margin-top: 10px; color: var(--text-light);">Scan using any UPI App</p>
                        <!-- Simulated QR with Amount -->
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=upi://pay?pa=learnsphere@upi&pn=LearnSphere&am=<?php echo $total; ?>&cu=INR" alt="QR Code" class="qr-code">
                        <h2 style="color: var(--primary);">₹<?php echo $total; ?></h2>
                    </div>

                    <!-- Details Form -->
                    <div class="payment-form">
                        <h3>Payment Details</h3>
                        <form method="POST" action="index.php">
                            <div class="form-group">
                                <label>Email Address (for PDF Delivery)</label>
                                <input type="email" name="email" class="form-control" required 
                                       value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Transaction ID (from your UPI app)</label>
                                <input type="text" name="transaction_id" class="form-control" placeholder="e.g., T1234567890" required>
                            </div>
                            <div class="form-group" style="margin-top: 30px; display:flex; justify-content:space-between;">
                                <a href="?view=cart" class="btn btn-outline">Back to Cart</a>
                                <button type="submit" name="confirm_purchase" class="btn btn-primary">Confirm Purchase</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif ($view == 'login'): ?>
            <div class="auth-box">
                <h2 style="text-align: center; margin-bottom: 20px;">Login</h2>
                <form method="POST" action="index.php">
                    <div class="form-group">
                        <label>Email or Username</label>
                        <input type="text" name="login_input" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary" style="width: 100%;">Login</button>
                </form>
                <p style="text-align: center; margin-top: 15px; font-size: 0.9rem;">
                    Don't have an account? <a href="?view=register" style="color: var(--secondary);">Register</a>
                </p>
            </div>

        <?php elseif ($view == 'register'): ?>
            <div class="auth-box">
                <h2 style="text-align: center; margin-bottom: 20px;">Register</h2>
                <form method="POST" action="index.php">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" name="register" class="btn btn-primary" style="width: 100%;">Register</button>
                </form>
            </div>

        <?php elseif ($view == 'admin'): ?>
            <?php 
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
                echo "<script>window.location.href='?view=login';</script>";
                exit;
            }
            // Fetch Transactions
            $stmt = $pdo->query("SELECT t.*, u.username FROM transactions t LEFT JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC");
            $orders = $stmt->fetchAll();
            ?>
            <div class="container" style="margin-top: 40px;">
                <h2 class="section-title">Admin Dashboard</h2>
                <div style="overflow-x: auto;">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Courses</th>
                                <th>Amount</th>
                                <th>Txn ID</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($orders as $order): ?>
                            <tr>
                                <td><?php echo $order['id']; ?></td>
                                <td><?php echo $order['username'] ? $order['username'] : 'Guest'; ?></td>
                                <td><?php echo htmlspecialchars($order['email']); ?></td>
                                <td>
                                    <?php 
                                    $coursesArr = json_decode($order['courses_purchased'], true);
                                    echo implode(", ", $coursesArr); 
                                    ?>
                                </td>
                                <td>₹<?php echo $order['total_amount']; ?></td>
                                <td><?php echo htmlspecialchars($order['transaction_id']); ?></td>
                                <td>
                                    <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; background: <?php echo $order['order_status']=='Confirmed'?'#D4EDDA':'#FFF3CD'; ?>; color: <?php echo $order['order_status']=='Confirmed'?'#155724':'#856404'; ?>;">
                                        <?php echo $order['order_status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($order['order_status'] === 'Pending'): ?>
                                    <form method="POST" action="index.php">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" name="confirm_order" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8rem;">Confirm</button>
                                    </form>
                                    <?php else: ?>
                                        <span style="color: grey;">Done</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
    </main>

    <footer style="background: var(--primary); color: white; padding: 40px 0; margin-top: 60px; text-align: center;">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> LearnSphere. All rights reserved.</p>
            <p style="font-size: 0.8rem; color: #BDC3C7;">Simulated Educational PDF Store</p>
        </div>
    </footer>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        // 1. AJAX Add To Cart
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const formData = new FormData();
                formData.append('ajax_action', 'add_to_cart');
                formData.append('course_id', id);

                fetch('index.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        document.getElementById('cart-count').innerText = data.count;
                        const originalText = this.innerText;
                        this.innerText = 'Added!';
                        this.style.background = '#27ae60';
                        this.style.color = 'white';
                        setTimeout(() => {
                            window.location.href = '?view=cart';
                        }, 500);
                    }
                });
            });
        });

        // 2. Slider Logic
        const slides = document.querySelectorAll('.slide');
        let currentSlide = 0;
        if(slides.length > 0) {
            setInterval(() => {
                slides[currentSlide].classList.remove('active');
                currentSlide = (currentSlide + 1) % slides.length;
                slides[currentSlide].classList.add('active');
            }, 5000);
        }

        // 3. Scroll Animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.card').forEach((el) => observer.observe(el));
    </script>
</body>
</html>