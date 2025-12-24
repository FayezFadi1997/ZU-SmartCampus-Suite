<?php
class Validator {
    private $errors = [];
    
    public function validateEmail($email) {
        if (empty($email)) {
            $this->errors['email'] = "Email is required";
            return false;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors['email'] = "Invalid email format";
            return false;
        }
        
        return true;
    }
    
    public function validatePassword($password, $confirm_password = null) {
        if (empty($password)) {
            $this->errors['password'] = "Password is required";
            return false;
        }
        
        if (strlen($password) < 6) {
            $this->errors['password'] = "Password must be at least 6 characters long";
            return false;
        }
        
        if ($confirm_password !== null && $password !== $confirm_password) {
            $this->errors['password'] = "Passwords do not match";
            return false;
        }
        
        return true;
    }
    
    public function validateName($name) {
        if (empty($name)) {
            $this->errors['name'] = "Name is required";
            return false;
        }
        
        if (strlen($name) < 2) {
            $this->errors['name'] = "Name must be at least 2 characters long";
            return false;
        }
        
        return true;
    }
    
    public function validateOfficeNumber($officeno) {
        if (empty($officeno)) {
            $this->errors['officeno'] = "Office number is required";
            return false;
        }
        
        if (!preg_match('/^[0-9]{3}-[A-Z]$/', $officeno)) {
            $this->errors['officeno'] = "Invalid office number format (e.g., 123-A)";
            return false;
        }
        
        return true;
    }
    
    public function validateSpecialization($specialization) {
        if (empty($specialization)) {
            $this->errors['specialization'] = "Specialization is required";
            return false;
        }
        
        return true;
    }
    
    public function getErrors() {
        return $this->errors;
    }
    
    public function hasErrors() {
        return !empty($this->errors);
    }
    
    public function clearErrors() {
        $this->errors = [];
    }
} 