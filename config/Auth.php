<?php
/**
 * Authentication Helper Class
 */
class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Universal login method
    public function loginWithRole($email, $password, $role = null) {
        $sql = "SELECT * FROM users WHERE email = ? AND status = 'Active'";
        $params = [$email];
        
        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $this->startSession($user);
            return $user;
        }
        return false;
    }
    
public function register($data, $role) {
    
    $plainPassword = $data['password'] ?? null;

    if (!$plainPassword) {
        return false; 
    }

    $data['password_hash'] = password_hash($plainPassword, PASSWORD_DEFAULT);

    unset($data['password']);

    $data['role'] = $role;
    $data['status'] = 'Pending';

    $columns = implode(', ', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    $sql = "INSERT INTO users ($columns) VALUES ($placeholders)";

    $stmt = $this->db->prepare($sql);

    if ($stmt->execute($data)) {
        $userId = $this->db->lastInsertId();

        if ($role === 'Artisan') {
            $this->createArtisanProfile($userId);
        }

        return $userId;
    }

    return false;
}
  
    private function createArtisanProfile($userId) {
        $sql = "INSERT INTO artisans (user_id, business_name) VALUES (?, ?)";
        $this->db->prepare($sql)->execute([$userId, 'New Business']);
    }
    
    // Admin approval method
    public function approveUser($userId) {
        $sql = "UPDATE users SET status = 'Active' WHERE id = ?";
        return $this->db->prepare($sql)->execute([$userId]);
    }
    
    // Password reset by admin
    public function adminResetPassword($userId, $newPassword) {
        $passwordHash = password_hash($newPassword, PASSWORD_ALGO, PASSWORD_OPTIONS);
        $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
        return $this->db->prepare($sql)->execute([$passwordHash, $userId]);
    }
    
    // Password change by user
    public function changePassword($userId, $currentPassword, $newPassword) {
        $user = $this->getUserById($userId);
        
        if ($user && password_verify($currentPassword, $user['password_hash'])) {
            $passwordHash = password_hash($newPassword, PASSWORD_ALGO, PASSWORD_OPTIONS);
            $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
            return $this->db->prepare($sql)->execute([$passwordHash, $userId]);
        }
        return false;
    }
    
    // Forgot password - generate token
    public function createPasswordToken($email) {
        $user = $this->getUserByEmail($email);
        if (!$user) return false;
        
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        
        $sql = "INSERT INTO user_remember_tokens (user_id, token, expires_at) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE token = ?, expires_at = ?";
                
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$user['id'], $token, $expires, $token, $expires]);
    }
    
    // Validate password token
    public function validatePasswordToken($token) {
        $sql = "SELECT * FROM user_remember_tokens WHERE token = ? AND expires_at > NOW()";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$token]);
        return $stmt->fetch();
    }
    
    // Complete password reset
    public function resetPasswordWithToken($token, $newPassword) {
        $tokenData = $this->validatePasswordToken($token);
        if (!$tokenData) return false;
        
        $passwordHash = password_hash($newPassword, PASSWORD_ALGO, PASSWORD_OPTIONS);
        $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
        $success = $this->db->prepare($sql)->execute([$passwordHash, $tokenData['user_id']]);
        
        if ($success) {
            $this->clearPasswordToken($tokenData['user_id']);
        }
        
        return $success;
    }
    
    private function clearPasswordToken($userId) {
        $sql = "DELETE FROM user_remember_tokens WHERE user_id = ?";
        $this->db->prepare($sql)->execute([$userId]);
    }
    
    // Helper methods
    private function getUserById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function getUserByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    
public function login($email, $password) {
    $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $this->startSession($user);
        return $user; // return full user array instead of just true
    }
    
    return false;
}

    
    public function logout() {
        $this->endSession();
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function getUser() {
        if ($this->isLoggedIn()) {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } else {
            return null;
        }
    }

    public function isAdmin() {
        $user = $this->getUser();
        return $user && $user['role'] === 'Admin';
    }
    
    public function isArtisan() {
        $user = $this->getUser();
        return $user && $user['role'] === 'Artisan';
    }
    
    public function isCustomer() {
        $user = $this->getUser();
        return $user && $user['role'] === 'Customer';
    }
    
private function startSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['last_activity'] = time();
}
   
    private function endSession() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }
}