<?php
/**
 * Authentication Functions
 */

// Ensure session is started safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Register user function
if (!function_exists('register_user')) {
    function register_user($conn, $username, $email, $password) {
        $username = trim((string)$username);
        $email = trim((string)$email);

        if ($username === '' || $email === '' || (string)$password === '') {
            return array('success' => false, 'message' => 'All fields are required');
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        if ($password_hash === false) {
            return array('success' => false, 'message' => 'Could not hash password');
        }

        $stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
        if (!$stmt) {
            return array('success' => false, 'message' => 'Database Error: ' . $conn->error);
        }

        $stmt->bind_param('sss', $username, $email, $password_hash);
        try {
            $ok = $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            $stmt->close();

            // Duplicate entry (unique username/email)
            if ((int)$e->getCode() === 1062) {
                // Message often contains the index name (e.g. for key 'email')
                $msg = $e->getMessage();
                if (stripos($msg, "for key 'email'") !== false) {
                    return array('success' => false, 'message' => 'Email already exists');
                }
                if (stripos($msg, "for key 'username'") !== false) {
                    return array('success' => false, 'message' => 'Username already exists');
                }
                return array('success' => false, 'message' => 'Username or email already exists');
            }

            return array('success' => false, 'message' => 'Database Error: ' . $e->getMessage());
        }

        if ($ok) {
            $stmt->close();
            return array('success' => true, 'message' => 'User registered successfully');
        }

        $errno = $stmt->errno;
        $err = $stmt->error;
        $stmt->close();

        if ($errno === 1062) {
            return array('success' => false, 'message' => 'Username or email already exists');
        }

        return array('success' => false, 'message' => 'Database Error: ' . $err);
    }
}

// Login user function
if (!function_exists('login_user')) {
    function login_user($conn, $username, $password) {
        $username = trim((string)$username);

        if ($username === '' || (string)$password === '') {
            return array('success' => false, 'message' => 'Username and password are required');
        }

        $stmt = $conn->prepare('SELECT id, password FROM users WHERE username = ? AND is_active = TRUE LIMIT 1');
        if (!$stmt) {
            return array('success' => false, 'message' => 'Database Error: ' . $conn->error);
        }

        $stmt->bind_param('s', $username);
        try {
            if (!$stmt->execute()) {
                $err = $stmt->error;
                $stmt->close();
                return array('success' => false, 'message' => 'Database Error: ' . $err);
            }
        } catch (mysqli_sql_exception $e) {
            $stmt->close();
            return array('success' => false, 'message' => 'Database Error: ' . $e->getMessage());
        }

        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$user) {
            return array('success' => false, 'message' => 'User not found');
        }

        if (!password_verify($password, $user['password'])) {
            return array('success' => false, 'message' => 'Invalid password');
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $username;
        return array('success' => true, 'message' => 'Login successful');
    }
}

// Logout user function
if (!function_exists('logout_user')) {
    function logout_user() {
        session_destroy();
        return array('success' => true, 'message' => 'Logged out successfully');
    }
}

// Check if user is logged in
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user_id']) && isset($_SESSION['username']);
    }
}

// Get current user
if (!function_exists('get_current_user')) {
    function get_current_user() {
        if (is_logged_in()) {
            return array('id' => $_SESSION['user_id'], 'username' => $_SESSION['username']);
        }
        return null;
    }
}

// Require login
if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            header('Location: login.php');
            exit();
        }
    }
}
?>
