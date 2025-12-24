<?php
require_once __DIR__ . '/../config/database.php';

class Doctor {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAllDoctors() {
        try {
            $stmt = $this->conn->query("SELECT * FROM doctors");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting all doctors: " . $e->getMessage());
            return [];
        }
    }

    public function authenticate($email, $password) {
        try {
            $identifier = trim($email);
            $query = "SELECT * FROM doctors 
                      WHERE LOWER(email) = LOWER(:identifier) 
                         OR LOWER(name) = LOWER(:identifier)
                      LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":identifier", $identifier);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                // First, attempt to verify against hashed password
                if(password_verify($password, $row['password'])) {
                    return $row;
                }
                
                // Backward compatibility: some seed data may be stored in plain text.
                // If plain text matches, upgrade to hashed password transparently.
                if ($password === $row['password']) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    try {
                        $upgrade = $this->conn->prepare("UPDATE doctors SET password = :password WHERE id = :id");
                        $upgrade->bindParam(":password", $newHash);
                        $upgrade->bindParam(":id", $row['id']);
                        $upgrade->execute();
                        // Reflect change locally
                        $row['password'] = $newHash;
                    } catch (PDOException $e) {
                        error_log("Password upgrade error: " . $e->getMessage());
                    }
                    return $row;
                }
            }
            return false;
        } catch(PDOException $e) {
            error_log("Authentication error: " . $e->getMessage());
            return false;
        }
    }

    public function getDoctorById($id) {
        try {
            $query = "SELECT * FROM doctors WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting doctor by ID: " . $e->getMessage());
            return false;
        }
    }

    public function getDoctorByEmail($email) {
        try {
            $query = "SELECT * FROM doctors WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting doctor by email: " . $e->getMessage());
            return false;
        }
    }

    public function updateDoctorStatus($id, $status) {
        try {
            error_log("Doctor Model: Updating doctor ID $id to status '$status'");
            
            $query = "UPDATE doctors SET status = :status WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":status", $status);
            $stmt->bindParam(":id", $id);
            
            $result = $stmt->execute();
            $rowCount = $stmt->rowCount();
            
            error_log("Doctor Model: Execute result: " . ($result ? 'true' : 'false') . ", Rows affected: $rowCount");
            
            return $result;
        } catch(PDOException $e) {
            error_log("Error updating doctor status: " . $e->getMessage());
            return false;
        }
    }

    public function updateLecturer($id, $data) {
        try {
            $query = "UPDATE lecturers SET name = :name, email = :email, officeno = :officeno, 
                     specialization = :specialization WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":name", $data['name']);
            $stmt->bindParam(":email", $data['email']);
            $stmt->bindParam(":officeno", $data['officeno']);
            $stmt->bindParam(":specialization", $data['specialization']);
            $stmt->bindParam(":id", $id);
            
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error updating lecturer: " . $e->getMessage());
            return false;
        }
    }

    public function updatePassword($email, $hashed_password) {
        try {
            // Check if email exists
            $query = "SELECT id FROM doctors WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                // Update password
                $query = "UPDATE doctors SET password = :password WHERE email = :email";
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

    public function verifyPassword($email, $password) {
        try {
            $query = "SELECT * FROM doctors WHERE email = :email";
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
            error_log("Password verification error: " . $e->getMessage());
            return false;
        }
    }

    public function registerDoctor($name, $email, $password, $officeno, $specialization, $gender, $photo = null) {
        try {
            // Check if email already exists
            $query = "SELECT id FROM doctors WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                return false; // Email already exists
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new doctor
            $query = "INSERT INTO doctors (name, email, password, officeno, specialization, gender, photo) 
                     VALUES (:name, :email, :password, :officeno, :specialization, :gender, :photo)";
            
            $stmt = $this->conn->prepare($query);
            
            // Bind parameters
            $stmt->bindParam(":name", $name);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":password", $hashed_password);
            $stmt->bindParam(":officeno", $officeno);
            $stmt->bindParam(":specialization", $specialization);
            $stmt->bindParam(":gender", $gender);
            $stmt->bindParam(":photo", $photo);
            
            if($stmt->execute()) {
                return true;
            }
            return false;
        } catch(PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            return false;
        }
    }

    public function updateAutoSchedule($doctorId, $enabled) {
        try {
            $query = "UPDATE doctors SET auto_schedule_enabled = :enabled WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":enabled", $enabled, PDO::PARAM_BOOL);
            $stmt->bindParam(":id", $doctorId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error updating auto schedule: " . $e->getMessage());
            return false;
        }
    }

    public function updateDoctorPhoto($doctorId, $photoPath) {
        try {
            $query = "UPDATE doctors SET photo = :photo WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":photo", $photoPath);
            $stmt->bindParam(":id", $doctorId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error updating doctor photo: " . $e->getMessage());
            return false;
        }
    }

}