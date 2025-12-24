<?php
require_once __DIR__ . '/../config/database.php';

class BusStop {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Expect a table bus_stops(id, name, lat, lng, description, active TINYINT, route_order INT, is_final TINYINT, created_at)
    public function getActiveStops() {
        try {
            $stmt = $this->conn->query("SELECT id, name, lat, lng, description, route_order, is_final FROM bus_stops WHERE active = 1 ORDER BY route_order");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('BusStop getActiveStops error: ' . $e->getMessage());
            return [];
        }
    }

    public function getRouteFromStop($stopId) {
        try {
            // Get the clicked stop's route order
            $stmt = $this->conn->prepare("SELECT route_order FROM bus_stops WHERE id = :id AND active = 1");
            $stmt->bindParam(':id', $stopId, PDO::PARAM_INT);
            $stmt->execute();
            $clickedStop = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$clickedStop) {
                return [];
            }
            
            // Get all stops from clicked stop to final destination
            $stmt = $this->conn->prepare("SELECT id, name, lat, lng, description, route_order, is_final 
                                         FROM bus_stops 
                                         WHERE active = 1 AND route_order >= :start_order 
                                         ORDER BY route_order");
            $stmt->bindParam(':start_order', $clickedStop['route_order'], PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('BusStop getRouteFromStop error: ' . $e->getMessage());
            return [];
        }
    }

    public function getFinalDestination() {
        try {
            $stmt = $this->conn->query("SELECT id, name, lat, lng, description FROM bus_stops WHERE active = 1 AND is_final = 1 LIMIT 1");
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('BusStop getFinalDestination error: ' . $e->getMessage());
            return null;
        }
    }
}
