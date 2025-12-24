<?php
/**
 * BuildingLocation Model
 * Handles building location data operations for ZU SmartCampus Suite
 */

require_once __DIR__ . '/../config/database.php';

class BuildingLocation {
    private $conn;
    private $table_name = "building_locations";

    public $id;
    public $building_letter;
    public $building_name;
    public $description;
    public $latitude;
    public $longitude;
    public $floor_count;
    public $building_type;
    public $is_accessible;
    public $created_at;
    public $updated_at;

    public function __construct($db = null) {
        if ($db !== null) {
            $this->conn = $db;
        } else {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
    }

    /**
     * Get all building locations
     */
    public function getAllBuildings() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY building_letter ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get building by ID
     */
    public function getBuildingById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get building by letter
     */
    public function getBuildingByLetter($letter) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE building_letter = :letter LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':letter', $letter);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Search buildings by name or letter
     */
    public function searchBuildings($search_term) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE building_letter LIKE :search 
                  OR building_name LIKE :search 
                  OR description LIKE :search 
                  ORDER BY building_letter ASC";
        $stmt = $this->conn->prepare($query);
        $search_param = '%' . $search_term . '%';
        $stmt->bindParam(':search', $search_param);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get buildings by type
     */
    public function getBuildingsByType($type) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE building_type = :type ORDER BY building_letter ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':type', $type);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add new building
     */
    public function addBuilding($data) {
        // Check which columns exist in the table
        try {
            $checkQuery = "SHOW COLUMNS FROM " . $this->table_name;
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute();
            $columns = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Build query based on available columns
            $hasExtendedColumns = in_array('description', $columns);
            
            if ($hasExtendedColumns) {
                // Full table structure
                $query = "INSERT INTO " . $this->table_name . " 
                          (building_letter, building_name, description, latitude, longitude, floor_count, building_type, is_accessible) 
                          VALUES (:building_letter, :building_name, :description, :latitude, :longitude, :floor_count, :building_type, :is_accessible)";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':building_letter', $data['building_letter']);
                $stmt->bindParam(':building_name', $data['building_name']);
                $stmt->bindParam(':description', $data['description']);
                $stmt->bindParam(':latitude', $data['latitude']);
                $stmt->bindParam(':longitude', $data['longitude']);
                $stmt->bindParam(':floor_count', $data['floor_count']);
                $stmt->bindParam(':building_type', $data['building_type']);
                $stmt->bindParam(':is_accessible', $data['is_accessible']);
            } else {
                // Simple table structure - only 4 basic fields
                $query = "INSERT INTO " . $this->table_name . " 
                          (building_letter, building_name, latitude, longitude) 
                          VALUES (:building_letter, :building_name, :latitude, :longitude)";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':building_letter', $data['building_letter']);
                $stmt->bindParam(':building_name', $data['building_name']);
                $stmt->bindParam(':latitude', $data['latitude']);
                $stmt->bindParam(':longitude', $data['longitude']);
            }
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log("Error adding building: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update building
     */
    public function updateBuilding($id, $data) {
        try {
            // Check which columns exist in the table
            $checkQuery = "SHOW COLUMNS FROM " . $this->table_name;
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute();
            $columns = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
            
            $hasExtendedColumns = in_array('description', $columns);
            
            if ($hasExtendedColumns) {
                // Full table structure
                $query = "UPDATE " . $this->table_name . " 
                          SET building_letter = :building_letter, 
                              building_name = :building_name, 
                              description = :description, 
                              latitude = :latitude, 
                              longitude = :longitude, 
                              floor_count = :floor_count, 
                              building_type = :building_type, 
                              is_accessible = :is_accessible 
                          WHERE id = :id";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':id', $id);
                $stmt->bindParam(':building_letter', $data['building_letter']);
                $stmt->bindParam(':building_name', $data['building_name']);
                $stmt->bindParam(':description', $data['description']);
                $stmt->bindParam(':latitude', $data['latitude']);
                $stmt->bindParam(':longitude', $data['longitude']);
                $stmt->bindParam(':floor_count', $data['floor_count']);
                $stmt->bindParam(':building_type', $data['building_type']);
                $stmt->bindParam(':is_accessible', $data['is_accessible']);
            } else {
                // Simple table structure
                $query = "UPDATE " . $this->table_name . " 
                          SET building_letter = :building_letter, 
                              building_name = :building_name, 
                              latitude = :latitude, 
                              longitude = :longitude 
                          WHERE id = :id";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':id', $id);
                $stmt->bindParam(':building_letter', $data['building_letter']);
                $stmt->bindParam(':building_name', $data['building_name']);
                $stmt->bindParam(':latitude', $data['latitude']);
                $stmt->bindParam(':longitude', $data['longitude']);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating building: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete building
     */
    public function deleteBuilding($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    /**
     * Get building types for dropdown
     */
    public function getBuildingTypes() {
        return [
            'Academic' => 'Academic Building',
            'Administrative' => 'Administrative Building',
            'Library' => 'Library',
            'Laboratory' => 'Laboratory',
            'Dormitory' => 'Dormitory',
            'Cafeteria' => 'Cafeteria/Food Services',
            'Sports' => 'Sports Facility',
            'Other' => 'Other'
        ];
    }

    /**
     * Validate building data
     */
    public function validateBuildingData($data) {
        $errors = [];

        if (empty($data['building_letter'])) {
            $errors[] = "Building letter is required";
        } elseif (strlen($data['building_letter']) > 10) {
            $errors[] = "Building letter must be 10 characters or less";
        }

        if (empty($data['building_name'])) {
            $errors[] = "Building name is required";
        } elseif (strlen($data['building_name']) > 200) {
            $errors[] = "Building name must be 200 characters or less";
        }

        if (!isset($data['latitude']) || $data['latitude'] === '' || !is_numeric($data['latitude'])) {
            $errors[] = "Valid latitude is required";
        } elseif ($data['latitude'] < -90 || $data['latitude'] > 90) {
            $errors[] = "Latitude must be between -90 and 90";
        }

        if (!isset($data['longitude']) || $data['longitude'] === '' || !is_numeric($data['longitude'])) {
            $errors[] = "Valid longitude is required";
        } elseif ($data['longitude'] < -180 || $data['longitude'] > 180) {
            $errors[] = "Longitude must be between -180 and 180";
        }

        if (!empty($data['floor_count']) && (!is_numeric($data['floor_count']) || $data['floor_count'] < 1)) {
            $errors[] = "Floor count must be a positive number";
        }

        return $errors;
    }

    /**
     * Check if building letter already exists (for new buildings)
     */
    public function buildingLetterExists($letter, $exclude_id = null) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE building_letter = :letter";
        if ($exclude_id) {
            $query .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':letter', $letter);
        if ($exclude_id) {
            $stmt->bindParam(':exclude_id', $exclude_id);
        }
        
        $stmt->execute();
        return $stmt->fetch() !== false;
    }

    /**
     * Get buildings within a radius (for location-based searches)
     */
    public function getBuildingsNearLocation($lat, $lng, $radius_km = 1) {
        // Using Haversine formula for distance calculation
        $query = "SELECT *, 
                  (6371 * acos(cos(radians(:lat)) * cos(radians(latitude)) * 
                  cos(radians(longitude) - radians(:lng)) + 
                  sin(radians(:lat)) * sin(radians(latitude)))) AS distance 
                  FROM " . $this->table_name . " 
                  HAVING distance < :radius 
                  ORDER BY distance ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':lat', $lat);
        $stmt->bindParam(':lng', $lng);
        $stmt->bindParam(':radius', $radius_km);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
