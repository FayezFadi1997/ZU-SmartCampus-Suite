<?php
require_once __DIR__ . '/../config/database.php';

class Student {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function authenticate($email, $password) {
        try {
            $query = "SELECT * FROM students WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if(password_verify($password, $row['password'])) {
                    return $row;
                }
            }
            return false;
        } catch(PDOException $e) {
            error_log("Authentication error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getStudentByEmail($email) {
        try {
            $query = "SELECT * FROM students WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return false;
        } catch(PDOException $e) {
            error_log("Get student by email error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getStudentById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM students WHERE id = :id");
            $stmt->bindParam(":id", $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting student by ID: " . $e->getMessage());
            return false;
        }
    }
    
    public function registerStudent($name, $email, $password, $student_id, $department, $gender, $photo = null) {
        try {
            // Check if email already exists
            $query = "SELECT id FROM students WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                error_log("Student registration failed: Email already exists - " . $email);
                return false; // Email already exists
            }
            
            // Check if student_id already exists
            $query = "SELECT id FROM students WHERE student_id = :student_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":student_id", $student_id);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                error_log("Student registration failed: Student ID already exists - " . $student_id);
                return false; // Student ID already exists
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new student
            $query = "INSERT INTO students (name, email, password, student_id, department, gender, photo) 
                     VALUES (:name, :email, :password, :student_id, :department, :gender, :photo)";
            
            $stmt = $this->conn->prepare($query);
            
            // Bind parameters
            $stmt->bindParam(":name", $name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":student_id", $student_id);
            $stmt->bindParam(":department", $department);
            $stmt->bindParam(":gender", $gender);
            $stmt->bindParam(":photo", $photo);
            
            if($stmt->execute()) {
                error_log("Student registration successful: " . $email);
                return true;
            } else {
                error_log("Student registration failed: SQL execution failed for " . $email);
                return false;
            }
        } catch(PDOException $e) {
            error_log("Student registration error: " . $e->getMessage() . " for email: " . $email);
            return false;
        }
    }
    
    public function updatePassword($email, $hashed_password) {
        try {
            // Check if email exists
            $query = "SELECT id FROM students WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                // Update password
                $query = "UPDATE students SET password = :password WHERE email = :email";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":password", $hashed_password);
                $stmt->bindParam(":email", $email);
                
                return $stmt->execute();
            }
            return false;
        } catch(PDOException $e) {
            error_log("Password update error: " . $e->getMessage());
            return false;
        }
    }

    public function updateStudentPhoto($studentId, $photoPath) {
        try {
            $query = "UPDATE students SET photo = :photo WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":photo", $photoPath);
            $stmt->bindParam(":id", $studentId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error updating student photo: " . $e->getMessage());
            return false;
        }
    }
}