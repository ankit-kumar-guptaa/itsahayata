<?php
namespace App\Models;

use Core\Model;

class User extends Model {
    protected $table = 'users';
    
    public function findByEmail($email) {
        return $this->first('email', '=', $email);
    }
    
    public function getByType($type) {
        return $this->where('user_type', '=', $type, 'name ASC');
    }
    
    public function authenticate($email, $password) {
        $user = $this->findByEmail($email);
        
        if ($user && password_verify($password, $user['password']) && $user['status'] === 'active') {
            return $user;
        }
        
        return false;
    }
    
    public function createUser($data) {
        if (!isset($data['password'])) {
            $data['password'] = 'user123';
        }
        
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        
        return $this->create($data);
    }
    
    public function updatePassword($userId, $newPassword) {
        return $this->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_BCRYPT)
        ]);
    }
    
    public function getActiveUsers($type = null) {
        if ($type) {
            return $this->where('user_type', '=', $type) + $this->where('status', '=', 'active');
        }
        
        return $this->where('status', '=', 'active', 'name ASC');
    }
}
