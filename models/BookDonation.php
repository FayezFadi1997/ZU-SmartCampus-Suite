<?php
require_once __DIR__ . '/../config/database.php';

class BookDonation {
    private $conn;
    private $table_name = "book_donations";
    private $images_table = "book_images";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Get all books with optional filters
    public function getAllBooks($filters = []) {
        try {
            $query = "SELECT bd.*, s.name as student_name, s.email as student_email 
                     FROM " . $this->table_name . " bd 
                     LEFT JOIN students s ON bd.student_id = s.id 
                     WHERE bd.status != 'Removed'";
            
            $params = [];
            
            if (!empty($filters['search'])) {
                $query .= " AND (bd.title LIKE ? OR bd.author LIKE ? OR bd.course_name LIKE ? OR bd.course_code LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            }
            
            if (!empty($filters['category'])) {
                $query .= " AND bd.category = ?";
                $params[] = $filters['category'];
            }
            
            if (!empty($filters['condition'])) {
                $query .= " AND bd.condition_rating = ?";
                $params[] = $filters['condition'];
            }
            
            if (!empty($filters['status'])) {
                $query .= " AND bd.status = ?";
                $params[] = $filters['status'];
            }
            
            $query .= " ORDER BY bd.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting books: " . $e->getMessage());
            return [];
        }
    }

    // Get books by student ID
    public function getBooksByStudent($student_id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " WHERE student_id = ? ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$student_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting student books: " . $e->getMessage());
            return [];
        }
    }

    // Get book by ID
    public function getBookById($id) {
        try {
            $query = "SELECT bd.*, s.name as student_name, s.email as student_email 
                     FROM " . $this->table_name . " bd 
                     LEFT JOIN students s ON bd.student_id = s.id 
                     WHERE bd.id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting book: " . $e->getMessage());
            return false;
        }
    }

    // Add new book
    public function addBook($data) {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                     (student_id, title, author, course_name, course_code, description, 
                      condition_rating, price, contact_info, image_path, isbn, edition, 
                      publisher, publication_year, language, pages, category, location) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                $data['student_id'],
                $data['title'],
                $data['author'] ?? null,
                $data['course_name'],
                $data['course_code'] ?? null,
                $data['description'] ?? null,
                $data['condition_rating'] ?? 'Good',
                $data['price'] ?? 0.00,
                $data['contact_info'] ?? null,
                $data['image_path'] ?? null,
                $data['isbn'] ?? null,
                $data['edition'] ?? null,
                $data['publisher'] ?? null,
                $data['publication_year'] ?? null,
                $data['language'] ?? 'English',
                $data['pages'] ?? null,
                $data['category'] ?? null,
                $data['location'] ?? null
            ]);
            
            if ($result) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            error_log("Error adding book: " . $e->getMessage());
            return false;
        }
    }

    // Update book
    public function updateBook($id, $data) {
        try {
            $query = "UPDATE " . $this->table_name . " SET 
                     title = ?, author = ?, course_name = ?, course_code = ?, 
                     description = ?, condition_rating = ?, price = ?, contact_info = ?, 
                     isbn = ?, edition = ?, publisher = ?, publication_year = ?, 
                     language = ?, pages = ?, category = ?, location = ?, updated_at = NOW()
                     WHERE id = ? AND student_id = ?";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                $data['title'],
                $data['author'] ?? null,
                $data['course_name'],
                $data['course_code'] ?? null,
                $data['description'] ?? null,
                $data['condition_rating'] ?? 'Good',
                $data['price'] ?? 0.00,
                $data['contact_info'] ?? null,
                $data['isbn'] ?? null,
                $data['edition'] ?? null,
                $data['publisher'] ?? null,
                $data['publication_year'] ?? null,
                $data['language'] ?? 'English',
                $data['pages'] ?? null,
                $data['category'] ?? null,
                $data['location'] ?? null,
                $id,
                $data['student_id']
            ]);
        } catch (PDOException $e) {
            error_log("Error updating book: " . $e->getMessage());
            return false;
        }
    }

    // Update book status
    public function updateBookStatus($id, $status, $student_id) {
        try {
            $query = "UPDATE " . $this->table_name . " SET status = ?, updated_at = NOW() WHERE id = ? AND student_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$status, $id, $student_id]);
        } catch (PDOException $e) {
            error_log("Error updating book status: " . $e->getMessage());
            return false;
        }
    }

    // Delete book
    public function deleteBook($id, $student_id) {
        try {
            // First delete associated images
            $this->deleteBookImages($id);
            
            // Then delete the book
            $query = "DELETE FROM " . $this->table_name . " WHERE id = ? AND student_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$id, $student_id]);
        } catch (PDOException $e) {
            error_log("Error deleting book: " . $e->getMessage());
            return false;
        }
    }

    // Add book image
    public function addBookImage($book_id, $image_path, $is_primary = 0) {
        try {
            $query = "INSERT INTO " . $this->images_table . " (book_id, image_path, is_primary) VALUES (?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$book_id, $image_path, $is_primary]);
        } catch (PDOException $e) {
            error_log("Error adding book image: " . $e->getMessage());
            return false;
        }
    }

    // Get book images
    public function getBookImages($book_id) {
        try {
            $query = "SELECT * FROM " . $this->images_table . " WHERE book_id = ? ORDER BY is_primary DESC, created_at ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$book_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting book images: " . $e->getMessage());
            return [];
        }
    }

    // Delete book images
    public function deleteBookImages($book_id) {
        try {
            // Get image paths first to delete files
            $images = $this->getBookImages($book_id);
            foreach ($images as $image) {
                if (file_exists($image['image_path'])) {
                    unlink($image['image_path']);
                }
            }
            
            // Delete from database
            $query = "DELETE FROM " . $this->images_table . " WHERE book_id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$book_id]);
        } catch (PDOException $e) {
            error_log("Error deleting book images: " . $e->getMessage());
            return false;
        }
    }

    // Search books
    public function searchBooks($search_term, $filters = []) {
        return $this->getAllBooks(array_merge($filters, ['search' => $search_term]));
    }

    // Get book details with images
    public function getBookDetails($id) {
        $book = $this->getBookById($id);
        if ($book) {
            $book['images'] = $this->getBookImages($id);
        }
        return $book;
    }
}
