<?php
session_start();
require_once 'models/BookDonation.php';
require_once 'models/BookChat.php';
require_once 'i18n.php';

// Check if student is logged in
if(!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$bookDonation = new BookDonation();
$bookChat = new BookChat();
$student_id = $_SESSION['student_id'];

// Handle form submissions
$message = '';
$error = '';
$edit_book = null;

// Check if we're editing a book
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_book = $bookDonation->getBookById($_GET['edit']);
    if (!$edit_book || $edit_book['student_id'] != $student_id) {
        $edit_book = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_book':
            case 'edit_book':
                $image_path = null;
                
                // Handle image upload
                if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] == 0) {
                    $upload_dir = 'uploads/books/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['book_image']['name'], PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (in_array($file_extension, $allowed_extensions)) {
                        $filename = uniqid() . '.' . $file_extension;
                        $image_path = $upload_dir . $filename;
                        
                        if (!move_uploaded_file($_FILES['book_image']['tmp_name'], $image_path)) {
                            $error = t('books.failed_upload');
                            $image_path = null;
                        }
                    } else {
                        $error = t('books.invalid_format');
                    }
                }
                
                if (empty($error)) {
                    // Check if this is a publish action
                    $is_published = isset($_POST['publish']) && $_POST['publish'] == '1';
                    $status = $is_published ? 'Available' : 'Draft';
                    
                    $book_data = [
                        'student_id' => $student_id,
                        'title' => $_POST['title'],
                        'author' => $_POST['author'],
                        'course_name' => $_POST['course_name'],
                        'course_code' => $_POST['course_code'],
                        'description' => $_POST['description'],
                        'condition_rating' => $_POST['condition_rating'],
                        'price' => $_POST['price'],
                        'contact_info' => $_POST['contact_info'],
                        'image_path' => $image_path,
                        'isbn' => $_POST['isbn'],
                        'edition' => $_POST['edition'],
                        'publisher' => $_POST['publisher'],
                        'publication_year' => $_POST['publication_year'],
                        'language' => $_POST['language'],
                        'pages' => $_POST['pages'],
                        'category' => $_POST['category'],
                        'location' => $_POST['location'],
                        'status' => $status
                    ];
                    
                    if ($_POST['action'] == 'edit_book') {
                        $book_id = $_POST['book_id'];
                        // Keep existing image if no new image uploaded
                        if (!$image_path && isset($_POST['existing_image'])) {
                            $book_data['image_path'] = $_POST['existing_image'];
                        }
                        if ($bookDonation->updateBook($book_id, $book_data)) {
                            $message = t('books.updated_successfully');
                            $edit_book = null; // Clear edit mode
                        } else {
                            $error = t('books.failed_update');
                        }
                    } else {
                        if ($bookDonation->addBook($book_data)) {
                            if ($is_published) {
                                $message = t('books.published_successfully');
                            } else {
                                $message = t('books.saved_draft');
                            }
                        } else {
                            $error = t('books.failed_add');
                        }
                    }
                }
                break;
                
            case 'update_status':
                if ($bookDonation->updateBookStatus($_POST['book_id'], $_POST['status'], $student_id)) {
                    $message = t('books.status_updated');
                } else {
                    $error = t('books.failed_status_update');
                }
                break;
                
            case 'delete_book':
                if ($bookDonation->deleteBook($_POST['book_id'], $student_id)) {
                    $message = t('books.deleted_successfully');
                } else {
                    $error = t('books.failed_delete');
                }
                break;
        }
    }
}

// Get filters and sorting
$filters = [];
if (!empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}
if (!empty($_GET['category'])) {
    $filters['category'] = $_GET['category'];
}
if (!empty($_GET['condition'])) {
    $filters['condition'] = $_GET['condition'];
}
if (!empty($_GET['price_range'])) {
    $filters['price_range'] = $_GET['price_range'];
}

$sort_by = $_GET['sort'] ?? 'newest';
$filters['sort'] = $sort_by;

// Get books
$view = $_GET['view'] ?? 'all';
if ($view == 'my_books') {
    $books = $bookDonation->getBooksByStudent($student_id);
} else {
    $books = $bookDonation->getAllBooks($filters);
}

// Get unread message count
$unread_count = $bookChat->getUnreadCount($student_id);
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('books.title'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode - Soft and comfortable */
            --bg: #f8f9fa;
            --surface: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg: #1a1d23;
            --surface: #252932;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.3);
            --button-text: #ffffff;
            --border-color: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        /* RTL Support for Arabic */
        [dir="rtl"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [dir="rtl"] .modal-header {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .close {
            order: 1;
        }

        [dir="rtl"] .modal-header h2 {
            order: 2;
            text-align: right;
        }

        [dir="rtl"] .form-row {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .form-group {
            text-align: right;
        }

        [dir="rtl"] .form-group label {
            text-align: right;
        }

        [dir="rtl"] .form-group input,
        [dir="rtl"] .form-group select,
        [dir="rtl"] .form-group textarea {
            text-align: right;
        }

        [dir="rtl"] .form-actions {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .btn {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .btn i {
            margin-left: 0.5rem;
            margin-right: 0;
        }

        /* Arabic Font Improvements */
        [lang="ar"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [lang="ar"] .modal-header h2 {
            font-weight: 600;
        }

        [lang="ar"] .form-group label {
            font-weight: 500;
        }

        [lang="ar"] .btn {
            font-weight: 500;
        }

        [lang="ar"] .form-group input,
        [lang="ar"] .form-group select,
        [lang="ar"] .form-group textarea {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        /* Header Styling */
        header {
            background: var(--surface) !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1) !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 100 !important;
        }

        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .logo h1 {
            color: var(--text) !important;
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            transition: color var(--transition-fast) ease;
        }

        .logo h1 i {
            color: var(--accent-blue) !important;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 1rem;
            align-items: center;
        }

        .nav-links a {
            color: var(--text) !important;
            text-decoration: none !important;
            font-weight: 500 !important;
            padding: 0.75rem 1.25rem !important;
            border-radius: 25px !important;
            transition: all 0.3s ease !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.5rem !important;
            border: 2px solid transparent !important;
        }

        .nav-links a:hover {
            background: rgba(245, 239, 231, 0.2);
            border-color: var(--text);
            transform: translateY(-2px);
        }

        .nav-links a.active {
            background: var(--text);
            color: var(--bg);
            border-color: var(--text);
        }

        .logout-link {
            background: linear-gradient(45deg, #e74c3c, #c0392b) !important;
            color: white !important;
            border-color: #e74c3c !important;
        }

        .logout-link:hover {
            background: linear-gradient(45deg, #c0392b, #a93226) !important;
            border-color: #c0392b !important;
        }

        /* Main Content - Ensure proper sidebar integration with RTL support */
        .main-content {
            padding: 2rem;
            margin-left: 300px !important;
            margin-right: 0 !important;
            width: calc(100% - 300px) !important;
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        .main-content.expanded {
            margin-left: 80px !important;
            width: calc(100% - 80px) !important;
        }

        /* RTL Support - Arabic language */
        [dir="rtl"] .main-content {
            margin-left: 0 !important;
            margin-right: 300px !important;
            transition: margin-right 0.4s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        [dir="rtl"] .main-content.expanded {
            margin-left: 0 !important;
            margin-right: 80px !important;
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .main-content,
            .main-content.expanded {
                margin-left: 0 !important;
                width: 100% !important;
            }
            
            [dir="rtl"] .main-content,
            [dir="rtl"] .main-content.expanded {
                margin-left: 0 !important;
                margin-right: 0 !important;
                width: 100% !important;
            }
        }

        .container {
            background: var(--surface);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            color: var(--text);
            transition: all var(--transition-fast) ease;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: var(--text);
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            transition: color var(--transition-fast) ease;
        }

        .page-header p {
            color: var(--muted);
            font-size: 1.1rem;
            transition: color var(--transition-fast) ease;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--accent-blue);
            color: var(--button-text);
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .btn-primary i {
            color: var(--button-text);
        }

        .btn-primary:hover {
            opacity: 0.85;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .btn-secondary {
            background: var(--surface);
            color: #000000 !important;
            border: 1px solid var(--border-color);
        }

        .btn-secondary i {
            color: #000000 !important;
        }

        .btn-secondary:hover {
            opacity: 0.85;
            transform: translateY(-2px);
        }

        [data-theme="dark"] .btn-secondary {
            color: var(--text) !important;
        }

        [data-theme="dark"] .btn-secondary i {
            color: var(--text) !important;
        }

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }

        .btn-outline-secondary {
            background: transparent;
            color: var(--text);
            border: 2px solid var(--border-color);
        }

        .btn-outline-secondary:hover {
            background: var(--accent-blue);
            color: var(--button-text);
        }

        .btn-outline-primary {
            background: transparent;
            color: var(--text);
            border: 2px solid var(--border-color);
        }

        .btn-outline-primary:hover {
            background: var(--accent-blue);
            color: var(--button-text);
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.1));
            border: 1px solid #2ecc71;
            color: #27ae60;
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.1));
            border: 1px solid #e74c3c;
            color: #c0392b;
        }

        /* Book Controls */
        .book-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .view-tabs {
            display: flex;
            gap: 0.5rem;
        }

        .tab {
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            color: var(--text);
            border: 2px solid var(--border-color);
            transition: all var(--transition-fast) ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .tab.active,
        .tab:hover {
            background: var(--accent-blue);
            color: var(--button-text);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .badge {
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }

        /* Search and Filters */
        .search-filters {
            background: rgba(255, 255, 255, 0.1);
            padding: 1.5rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }

        .search-input-group {
            position: relative;
            margin-bottom: 1rem;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 1rem;
            background: var(--bg);
            color: var(--text);
            transition: all var(--transition-fast) ease;
        }

        .search-input::placeholder {
            color: var(--muted);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .clear-search {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text);
            cursor: pointer;
            padding: 0.25rem;
            border-radius: 50%;
            transition: all var(--transition-fast) ease;
        }

        .clear-search:hover {
            background: rgba(33, 53, 85, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
        }

        .filters-row {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .filters-row select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: var(--radius);
            background: var(--bg);
            color: var(--text);
            font-size: 1rem;
            transition: all var(--transition-fast) ease;
        }

        .filters-row select:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .filters-row select option {
            background: var(--surface);
            color: var(--text);
        }

        /* Results Summary */
        .results-summary {
            background: var(--bg);
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            border-left: 4px solid var(--accent-blue);
            border: 1px solid var(--border-color);
        }

        .results-summary p {
            color: var(--text);
            margin: 0;
            font-weight: 500;
        }

        .results-summary strong {
            color: var(--text);
            font-weight: 700;
        }

        .results-summary em {
            color: var(--muted);
            font-style: italic;
        }

        /* No Books Message */
        .no-books {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text);
            background: var(--bg);
            border-radius: 15px;
            border: 1px solid var(--border-color);
        }

        .no-books i {
            font-size: 4rem;
            color: var(--muted);
            margin-bottom: 1rem;
        }

        .no-books h3 {
            color: var(--text);
            margin-bottom: 1rem;
        }

        .no-books p {
            color: var(--muted);
        }

        /* Books Grid */
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .book-card {
            background: var(--surface);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
            border: 1px solid var(--border-color);
        }

        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
            border-color: var(--accent-blue);
        }

        .book-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-gradient);
            color: var(--text);
            font-size: 3rem;
        }

        .book-status {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-available {
            background: #2ecc71;
            color: white;
        }

        .status-reserved {
            background: #f39c12;
            color: white;
        }

        .status-sold {
            background: #e74c3c;
            color: white;
        }

        .book-info {
            padding: 1.5rem;
            color: var(--text);
        }

        .book-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text);
            transition: color var(--transition-fast) ease;
        }

        .book-author {
            color: var(--muted);
            margin-bottom: 0.75rem;
            transition: color var(--transition-fast) ease;
        }

        .book-course {
            color: var(--text);
            font-weight: 600;
            margin-bottom: 1rem;
            transition: color var(--transition-fast) ease;
        }

        .book-course i {
            color: var(--accent-blue);
        }

        .book-description {
            color: var(--muted);
            margin: 1rem 0;
            font-size: 0.9rem;
            line-height: 1.4;
            transition: color var(--transition-fast) ease;
        }

        .book-meta {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(33, 53, 85, 0.1);
        }

        .book-meta small {
            color: var(--muted);
            display: flex;
            gap: 1rem;
            align-items: center;
            transition: color var(--transition-fast) ease;
        }

        .book-meta i {
            color: var(--muted);
            margin-right: 0.25rem;
        }

        .book-details {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .condition {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .condition-excellent {
            background: #2ecc71;
            color: white;
        }

        .condition-good {
            background: #27ae60;
            color: white;
        }

        .condition-fair {
            background: #f39c12;
            color: white;
        }

        .condition-poor {
            background: #e74c3c;
            color: white;
        }

        .price {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-weight: 600;
            background: var(--accent-blue);
            color: var(--button-text);
        }

        .price.free {
            background: #2ecc71;
            color: white;
        }

        .book-actions {
            padding: 1rem 1.5rem;
            background: var(--bg);
            display: flex;
            gap: 0.75rem;
            justify-content: center;
            flex-wrap: wrap;
            border-top: 1px solid var(--border-color);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .book-actions .btn-secondary {
            background: var(--surface);
            color: #000000 !important;
            border: 1px solid var(--border-color);
        }

        .book-actions .btn-secondary i {
            color: #000000 !important;
        }

        [data-theme="dark"] .book-actions .btn-secondary {
            color: var(--text) !important;
        }

        [data-theme="dark"] .book-actions .btn-secondary i {
            color: var(--text) !important;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: var(--surface);
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--card-shadow);
            color: var(--text);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-color);
            background: var(--surface);
            color: var(--text);
            border-radius: 15px 15px 0 0;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .close {
            color: var(--text);
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close:hover {
            transform: scale(1.1);
        }

        /* Form Styles */
        .book-form {
            padding: 2rem;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            flex: 1;
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text);
            transition: color var(--transition-fast) ease;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 1rem;
            background: var(--bg);
            color: var(--text);
            transition: all var(--transition-fast) ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group select option {
            background: var(--surface);
            color: var(--text);
        }

        .form-group small {
            color: var(--muted);
            font-size: 0.85rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        /* Dark Mode Overrides */
        [data-theme="dark"] header {
            background: var(--surface) !important;
        }

        [data-theme="dark"] .logo h1 {
            color: var(--text) !important;
        }

        [data-theme="dark"] .logo h1 i {
            color: var(--accent-blue) !important;
        }

        [data-theme="dark"] .nav-links a {
            color: var(--text) !important;
        }

        [data-theme="dark"] .nav-links a:hover {
            background: rgba(33, 53, 85, 0.2) !important;
            border-color: var(--text) !important;
        }

        [data-theme="dark"] .nav-links a.active {
            background: var(--text) !important;
            color: var(--bg) !important;
        }

        [data-theme="dark"] .container {
            background: var(--surface);
            color: var(--text);
        }

        [data-theme="dark"] .page-header h1 {
            color: var(--text) !important;
        }

        [data-theme="dark"] .page-header p {
            color: var(--text) !important;
        }

        [data-theme="dark"] .book-info,
        [data-theme="dark"] .book-title,
        [data-theme="dark"] .book-author,
        [data-theme="dark"] .book-course,
        [data-theme="dark"] .book-description,
        [data-theme="dark"] .book-meta small {
            color: var(--text) !important;
        }

        [data-theme="dark"] .form-group label {
            color: var(--text) !important;
        }

        [data-theme="dark"] .form-group input,
        [data-theme="dark"] .form-group select,
        [data-theme="dark"] .form-group textarea {
            color: var(--text);
            background: rgba(33, 53, 85, 0.1);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .form-group small {
            color: var(--text);
        }

        [data-theme="dark"] .search-input {
            color: var(--text);
            background: rgba(33, 53, 85, 0.1);
        }

        [data-theme="dark"] .search-input::placeholder {
            color: var(--text);
            opacity: 0.7;
        }

        [data-theme="dark"] .search-icon,
        [data-theme="dark"] .clear-search {
            color: var(--text);
        }

        [data-theme="dark"] .filters-row select {
            color: var(--text);
            background: rgba(33, 53, 85, 0.1);
        }

        [data-theme="dark"] .results-summary {
            border-left-color: var(--text);
        }

        [data-theme="dark"] .results-summary p,
        [data-theme="dark"] .results-summary strong,
        [data-theme="dark"] .results-summary em {
            color: var(--text) !important;
        }

        [data-theme="dark"] .no-books {
            color: var(--text);
        }

        [data-theme="dark"] .no-books i,
        [data-theme="dark"] .no-books h3,
        [data-theme="dark"] .no-books p {
            color: var(--text) !important;
        }

        [data-theme="dark"] .tab {
            color: var(--text);
            border-color: var(--text);
        }

        [data-theme="dark"] .tab.active,
        [data-theme="dark"] .tab:hover {
            background: var(--text);
            color: var(--bg);
        }

        /* Mobile Responsiveness */
        .mobile-menu-toggle {
            display: none;
            flex-direction: column;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
        }

        .mobile-menu-toggle span {
            width: 25px;
            height: 3px;
            background: var(--text);
            margin: 3px 0;
            transition: var(--transition-fast);
        }

        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: flex;
            }

            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--surface);
                flex-direction: column;
                padding: 1rem;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            }

            .nav-links.show {
                display: flex;
            }

            .books-grid {
                grid-template-columns: 1fr;
            }

            .book-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .filters-row {
                flex-direction: column;
            }

            .form-row {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
        <header>
            <nav>
                <div class="logo">
                    <h1><i class="fas fa-book"></i> <?php echo t('books.donations'); ?></h1>
                </div>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                <ul class="nav-links" id="navLinks">
                </ul>
            </nav>
        </header>

        <main>
        <div class="container" style="max-width: 100%; padding: 0;">
            <div class="page-header">
                <h1><i class="fas fa-book"></i> <?php echo t('books.donations'); ?></h1>
                <p><?php echo t('books.share_textbooks'); ?></p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="book-controls">
                <div class="view-tabs">
                    <a href="?view=all" class="tab <?php echo $view == 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-list"></i> <?php echo t('books.all_books'); ?>
                    </a>
                    <a href="?view=my_books" class="tab <?php echo $view == 'my_books' ? 'active' : ''; ?>">
                        <i class="fas fa-user"></i> <?php echo t('books.my_books'); ?>
                    </a>
                </div>

                <div class="action-buttons">
                    <?php if ($edit_book): ?>
                        <a href="book_donations.php?view=<?php echo $view; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> <?php echo t('books.cancel_edit'); ?>
                        </a>
                    <?php else: ?>
                        <button class="btn btn-primary" onclick="openAddBookModal()">
                            <i class="fas fa-plus"></i> <?php echo t('books.add_book'); ?>
                        </button>
                    <?php endif; ?>
                    <a href="book_conversations.php" class="btn btn-secondary">
                        <i class="fas fa-comments"></i> <?php echo t('books.messages'); ?>
                        <?php if ($unread_count > 0): ?>
                            <span class="badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <?php if ($view == 'all'): ?>
            <div class="search-filters">
                <form method="GET" class="filter-form" id="filterForm">
                    <input type="hidden" name="view" value="all">
                    <div class="search-row">
                        <div class="search-input-group">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" placeholder="<?php echo t('books.search_placeholder'); ?>" 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                                   class="search-input" id="searchInput">
                            <button type="button" class="clear-search" onclick="clearSearch()" 
                                    style="display: <?php echo !empty($_GET['search']) ? 'block' : 'none'; ?>">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="filters-row">
                        <select name="category" onchange="this.form.submit()">
                            <option value=""><?php echo t('books.all_categories'); ?></option>
                            <option value="Computer Science" <?php echo ($_GET['category'] ?? '') == 'Computer Science' ? 'selected' : ''; ?>><?php echo t('books.computer_science'); ?></option>
                            <option value="Mathematics" <?php echo ($_GET['category'] ?? '') == 'Mathematics' ? 'selected' : ''; ?>><?php echo t('books.mathematics'); ?></option>
                            <option value="Physics" <?php echo ($_GET['category'] ?? '') == 'Physics' ? 'selected' : ''; ?>><?php echo t('books.physics'); ?></option>
                            <option value="Chemistry" <?php echo ($_GET['category'] ?? '') == 'Chemistry' ? 'selected' : ''; ?>><?php echo t('books.chemistry'); ?></option>
                            <option value="Engineering" <?php echo ($_GET['category'] ?? '') == 'Engineering' ? 'selected' : ''; ?>><?php echo t('books.engineering'); ?></option>
                            <option value="Business" <?php echo ($_GET['category'] ?? '') == 'Business' ? 'selected' : ''; ?>><?php echo t('books.business'); ?></option>
                            <option value="Literature" <?php echo ($_GET['category'] ?? '') == 'Literature' ? 'selected' : ''; ?>><?php echo t('books.literature'); ?></option>
                            <option value="History" <?php echo ($_GET['category'] ?? '') == 'History' ? 'selected' : ''; ?>><?php echo t('books.history'); ?></option>
                            <option value="Other" <?php echo ($_GET['category'] ?? '') == 'Other' ? 'selected' : ''; ?>><?php echo t('books.other'); ?></option>
                        </select>
                        <select name="condition" onchange="this.form.submit()">
                            <option value=""><?php echo t('books.all_conditions'); ?></option>
                            <option value="Excellent" <?php echo ($_GET['condition'] ?? '') == 'Excellent' ? 'selected' : ''; ?>><?php echo t('books.excellent'); ?></option>
                            <option value="Good" <?php echo ($_GET['condition'] ?? '') == 'Good' ? 'selected' : ''; ?>><?php echo t('books.good'); ?></option>
                            <option value="Fair" <?php echo ($_GET['condition'] ?? '') == 'Fair' ? 'selected' : ''; ?>><?php echo t('books.fair'); ?></option>
                            <option value="Poor" <?php echo ($_GET['condition'] ?? '') == 'Poor' ? 'selected' : ''; ?>><?php echo t('books.poor'); ?></option>
                        </select>
                        <select name="price_range" onchange="this.form.submit()">
                            <option value=""><?php echo t('books.all_prices'); ?></option>
                            <option value="free" <?php echo ($_GET['price_range'] ?? '') == 'free' ? 'selected' : ''; ?>><?php echo t('books.free'); ?></option>
                            <option value="0-25" <?php echo ($_GET['price_range'] ?? '') == '0-25' ? 'selected' : ''; ?>>$0 - $25</option>
                            <option value="25-50" <?php echo ($_GET['price_range'] ?? '') == '25-50' ? 'selected' : ''; ?>>$25 - $50</option>
                            <option value="50-100" <?php echo ($_GET['price_range'] ?? '') == '50-100' ? 'selected' : ''; ?>>$50 - $100</option>
                            <option value="100+" <?php echo ($_GET['price_range'] ?? '') == '100+' ? 'selected' : ''; ?>>$100+</option>
                        </select>
                        <select name="sort" onchange="this.form.submit()">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>><?php echo t('books.newest_first'); ?></option>
                            <option value="oldest" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>><?php echo t('books.oldest_first'); ?></option>
                            <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>><?php echo t('books.price_low_high'); ?></option>
                            <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>><?php echo t('books.price_high_low'); ?></option>
                            <option value="title" <?php echo $sort_by == 'title' ? 'selected' : ''; ?>><?php echo t('books.title_az'); ?></option>
                        </select>
                        <?php if (!empty($_GET['search']) || !empty($_GET['category']) || !empty($_GET['condition']) || !empty($_GET['price_range'])): ?>
                            <a href="?view=all" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times"></i> <?php echo t('books.clear_all'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Results Summary -->
            <?php if ($view == 'all' && !empty($books)): ?>
                <div class="results-summary">
                    <p><strong><?php echo count($books); ?></strong> <?php echo count($books) != 1 ? t('books.books') : t('books.book'); ?> <?php echo t('books.found'); ?>
                    <?php if (!empty($_GET['search'])): ?>
                        <?php echo t('books.for'); ?> "<em><?php echo htmlspecialchars($_GET['search']); ?></em>"
                    <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="books-grid" id="booksGrid">
                <?php if (empty($books)): ?>
                    <div class="no-books">
                        <i class="fas fa-book-open"></i>
                        <h3><?php echo $view == 'my_books' ? t('books.no_books_added') : t('books.no_books_found'); ?></h3>
                        <?php if ($view == 'my_books'): ?>
                            <button class="btn btn-primary" onclick="openAddBookModal()">
                                <i class="fas fa-plus"></i> <?php echo t('books.add_first_book'); ?>
                            </button>
                        <?php else: ?>
                            <p><?php echo t('books.adjust_search'); ?></p>
                            <a href="?view=all" class="btn btn-outline-primary">
                                <i class="fas fa-refresh"></i> <?php echo t('books.show_all_books'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($books as $book): ?>
                        <div class="book-card">
                            <div class="book-image">
                                <?php if ($book['image_path'] && file_exists($book['image_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($book['image_path']); ?>" alt="Book cover">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-book"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="book-status status-<?php echo strtolower($book['status']); ?>">
                                    <?php echo $book['status']; ?>
                                </div>
                            </div>
                            
                            <div class="book-info">
                                <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                                <p class="book-author">by <?php echo htmlspecialchars($book['author'] ?? 'Unknown Author'); ?></p>
                                <p class="book-course">
                                    <i class="fas fa-graduation-cap"></i>
                                    <?php echo htmlspecialchars($book['course_name']); ?>
                                    <?php if ($book['course_code']): ?>
                                        (<?php echo htmlspecialchars($book['course_code']); ?>)
                                    <?php endif; ?>
                                </p>
                                
                                <div class="book-details">
                                    <span class="condition condition-<?php echo strtolower($book['condition_rating']); ?>">
                                        <i class="fas fa-star"></i> <?php echo $book['condition_rating']; ?>
                                    </span>
                                    <?php if ($book['price'] > 0): ?>
                                        <span class="price">
                                            <i class="fas fa-tag"></i> $<?php echo number_format($book['price'], 2); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="price free">
                                            <i class="fas fa-gift"></i> Free
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($book['description']): ?>
                                    <p class="book-description"><?php echo htmlspecialchars(substr($book['description'], 0, 100)); ?>...</p>
                                <?php endif; ?>
                                
                                <div class="book-meta">
                                    <small>
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($book['student_name'] ?? 'Anonymous'); ?>
                                        <i class="fas fa-clock"></i> <?php echo date('M j, Y', strtotime($book['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="book-actions">
                                <?php if ($view == 'my_books' || $book['student_id'] == $student_id): ?>
                                    <button class="btn btn-sm btn-secondary" onclick="editBook(<?php echo $book['id']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteBook(<?php echo $book['id']; ?>)">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-primary" onclick="startChat(<?php echo $book['id']; ?>, <?php echo $book['student_id']; ?>)">
                                        <i class="fas fa-comments"></i> Chat with Owner
                                    </button>
                                    <button class="btn btn-sm btn-secondary" onclick="viewBookDetails(<?php echo $book['id']; ?>)">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add/Edit Book Modal -->
    <div id="addBookModal" class="modal" <?php echo $edit_book ? 'style="display: flex;"' : ''; ?>>
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-<?php echo $edit_book ? 'edit' : 'plus'; ?>"></i> <?php echo $edit_book ? t('books.edit_book') : t('books.add_new_book'); ?></h2>
                <span class="close" onclick="closeAddBookModal()">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data" class="book-form">
                <input type="hidden" name="action" value="<?php echo $edit_book ? 'edit_book' : 'add_book'; ?>">
                <?php if ($edit_book): ?>
                    <input type="hidden" name="book_id" value="<?php echo $edit_book['id']; ?>">
                    <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit_book['image_path'] ?? ''); ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="title"><?php echo t('books.title'); ?> *</label>
                        <input type="text" id="title" name="title" required value="<?php echo $edit_book ? htmlspecialchars($edit_book['title']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="author"><?php echo t('books.author'); ?></label>
                        <input type="text" id="author" name="author" value="<?php echo $edit_book ? htmlspecialchars($edit_book['author'] ?? '') : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="course_name"><?php echo t('books.course_name'); ?> *</label>
                        <input type="text" id="course_name" name="course_name" required value="<?php echo $edit_book ? htmlspecialchars($edit_book['course_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="course_code"><?php echo t('books.course_code'); ?></label>
                        <input type="text" id="course_code" name="course_code" placeholder="e.g., CS101" value="<?php echo $edit_book ? htmlspecialchars($edit_book['course_code'] ?? '') : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="isbn"><?php echo t('books.isbn'); ?></label>
                        <input type="text" id="isbn" name="isbn" placeholder="ISBN10 or ISBN13" value="<?php echo $edit_book ? htmlspecialchars($edit_book['isbn'] ?? '') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="edition"><?php echo t('books.edition'); ?></label>
                        <input type="text" id="edition" name="edition" placeholder="1st, 2nd, etc." value="<?php echo $edit_book ? htmlspecialchars($edit_book['edition'] ?? '') : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="publisher"><?php echo t('books.publisher'); ?></label>
                        <input type="text" id="publisher" name="publisher" value="<?php echo $edit_book ? htmlspecialchars($edit_book['publisher'] ?? '') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="publication_year"><?php echo t('books.publication_year'); ?></label>
                        <input type="number" id="publication_year" name="publication_year" min="1900" max="2024" value="<?php echo $edit_book ? htmlspecialchars($edit_book['publication_year'] ?? '') : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="category"><?php echo t('books.category'); ?></label>
                        <select id="category" name="category">
                            <option value="">Select Category</option>
                            <option value="Computer Science" <?php echo ($edit_book && $edit_book['category'] == 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                            <option value="Mathematics" <?php echo ($edit_book && $edit_book['category'] == 'Mathematics') ? 'selected' : ''; ?>>Mathematics</option>
                            <option value="Physics" <?php echo ($edit_book && $edit_book['category'] == 'Physics') ? 'selected' : ''; ?>>Physics</option>
                            <option value="Chemistry" <?php echo ($edit_book && $edit_book['category'] == 'Chemistry') ? 'selected' : ''; ?>>Chemistry</option>
                            <option value="Engineering" <?php echo ($edit_book && $edit_book['category'] == 'Engineering') ? 'selected' : ''; ?>>Engineering</option>
                            <option value="Business" <?php echo ($edit_book && $edit_book['category'] == 'Business') ? 'selected' : ''; ?>>Business</option>
                            <option value="Literature" <?php echo ($edit_book && $edit_book['category'] == 'Literature') ? 'selected' : ''; ?>>Literature</option>
                            <option value="History" <?php echo ($edit_book && $edit_book['category'] == 'History') ? 'selected' : ''; ?>>History</option>
                            <option value="Other" <?php echo ($edit_book && $edit_book['category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="language"><?php echo t('books.language'); ?></label>
                        <select id="language" name="language">
                            <option value="English" <?php echo (!$edit_book || $edit_book['language'] == 'English') ? 'selected' : ''; ?>>English</option>
                            <option value="Arabic" <?php echo ($edit_book && $edit_book['language'] == 'Arabic') ? 'selected' : ''; ?>>Arabic</option>
                            <option value="French" <?php echo ($edit_book && $edit_book['language'] == 'French') ? 'selected' : ''; ?>>French</option>
                            <option value="Other" <?php echo ($edit_book && $edit_book['language'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="condition_rating"><?php echo t('books.condition'); ?> *</label>
                        <select id="condition_rating" name="condition_rating" required>
                            <option value="Excellent" <?php echo ($edit_book && $edit_book['condition_rating'] == 'Excellent') ? 'selected' : ''; ?>>Excellent - Like new</option>
                            <option value="Good" <?php echo (!$edit_book || $edit_book['condition_rating'] == 'Good') ? 'selected' : ''; ?>>Good - Minor wear</option>
                            <option value="Fair" <?php echo ($edit_book && $edit_book['condition_rating'] == 'Fair') ? 'selected' : ''; ?>>Fair - Moderate wear</option>
                            <option value="Poor" <?php echo ($edit_book && $edit_book['condition_rating'] == 'Poor') ? 'selected' : ''; ?>>Poor - Heavy wear</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="price"><?php echo t('books.price'); ?> ($)</label>
                        <input type="number" id="price" name="price" min="0" step="0.01" value="<?php echo $edit_book ? $edit_book['price'] : '0.00'; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="pages"><?php echo t('books.pages'); ?></label>
                        <input type="number" id="pages" name="pages" min="1" value="<?php echo $edit_book ? htmlspecialchars($edit_book['pages'] ?? '') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="location"><?php echo t('books.pickup_location'); ?></label>
                        <input type="text" id="location" name="location" placeholder="e.g., Campus Library" value="<?php echo $edit_book ? htmlspecialchars($edit_book['location'] ?? '') : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description"><?php echo t('books.description'); ?></label>
                    <textarea id="description" name="description" rows="3" placeholder="Additional details about the book condition, notes, etc."><?php echo $edit_book ? htmlspecialchars($edit_book['description'] ?? '') : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="contact_info"><?php echo t('books.contact_info'); ?></label>
                    <input type="text" id="contact_info" name="contact_info" placeholder="Email or phone number" value="<?php echo $edit_book ? htmlspecialchars($edit_book['contact_info'] ?? '') : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="book_image"><?php echo t('books.book_image'); ?></label>
                    <input type="file" id="book_image" name="book_image" accept="image/*">
                    <small><?php echo t('books.image_requirements'); ?></small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddBookModal()">
                        <i class="fas fa-times"></i> <?php echo t('common.cancel'); ?>
                    </button>
                    <?php if (!$edit_book): ?>
                        <button type="submit" class="btn btn-outline-primary" name="draft" value="1">
                            <i class="fas fa-save"></i> <?php echo t('books.save_draft'); ?>
                        </button>
                        <button type="submit" class="btn btn-success btn-publish" name="publish" value="1">
                            <i class="fas fa-paper-plane"></i> <?php echo t('books.publish_now'); ?>
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo t('books.update_book'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddBookModal() {
            const modal = document.getElementById('addBookModal');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeAddBookModal() {
            const modal = document.getElementById('addBookModal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function startChat(bookId, ownerId) {
            window.location.href = `book_chat.php?book_id=${bookId}&owner_id=${ownerId}`;
        }

        function viewBookDetails(bookId) {
            window.location.href = `book_details.php?id=${bookId}`;
        }

        function editBook(bookId) {
            window.location.href = `book_donations.php?view=my_books&edit=${bookId}`;
        }

        function deleteBook(bookId) {
            if (confirm('<?php echo t("books.confirm_delete"); ?>')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_book">
                    <input type="hidden" name="book_id" value="${bookId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addBookModal');
            if (event.target == modal) {
                closeAddBookModal();
            }
        }

        // Handle escape key to close modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAddBookModal();
            }
        });

        // Search functionality
        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('filterForm').submit();
        }

        // Live search with debounce
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                if (this.value.length >= 3 || this.value.length === 0) {
                    document.getElementById('filterForm').submit();
                }
            }, 500);
        });

        // Show/hide clear search button
        document.getElementById('searchInput').addEventListener('input', function() {
            const clearBtn = document.querySelector('.clear-search');
            clearBtn.style.display = this.value ? 'block' : 'none';
        });

        // Initialize modal display on page load
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($edit_book): ?>
                document.body.style.overflow = 'hidden';
            <?php endif; ?>
        });
    </script>
    <!-- All conflicting styles removed -->
    
    <style>
        .nav-links a:not(.logout-link):not(.active):hover i {
            color: white !important;
        }
        
        .logout-link {
            background: linear-gradient(145deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1)) !important;
            border: 2px solid rgba(239, 68, 68, 0.3) !important;
            color: #dc2626 !important;
        }
        
        .logout-link:hover {
            background: linear-gradient(145deg, #dc2626, #b91c1c) !important;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 38, 38, 0.3);
        }
        
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(248, 250, 252, 0.9));
            padding: 3rem 2rem;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #5ee6b9, #6dcdfb);
            background-size: 300% 100%;
            animation: gradientShift 6s ease-in-out infinite;
        }
        
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            background: none;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }
        
        .page-header h1 i {
            background: none;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .page-header p {
            font-size: 1.2rem;
            color: #64748b;
            font-weight: 500;
            margin: 0;
        }
        
        .book-donations-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .book-donations-container {
                margin: 1rem auto;
                padding: 0 0.5rem;
            }
            
            .books-grid {
                grid-template-columns: 1fr !important;
                gap: 1rem;
            }
            
            .book-form {
                padding: 1rem;
            }
            
            .form-row {
                flex-direction: column;
            }
            
            .form-group {
                margin-bottom: 1rem;
            }
            
            .book-card {
                padding: 1rem;
            }
            
            .book-image {
                height: 200px;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background-color: var(--surface);
                flex-direction: column;
                padding: 1rem;
                box-shadow: var(--shadow);
                border-top: 1px solid var(--border-color);
                z-index: 1000;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links a {
                padding: 1rem;
                border-bottom: 1px solid var(--border-color);
                text-align: center;
            }
            
            .nav-links a:last-child {
                border-bottom: none;
            }
        }
        
        @media (max-width: 480px) {
            .book-donations-container {
                margin: 0.5rem auto;
                padding: 0 0.25rem;
            }
            
            .book-form {
                padding: 0.75rem;
            }
            
            .form-group input,
            .form-group select,
            .form-group textarea {
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .book-card h3 {
                font-size: 1.1rem;
            }
            
            .book-actions {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .book-actions button {
                width: 100%;
            }
        }

        /* Ensure proper badge styling */
        .badge {
            background: #e74c3c !important;
            color: white !important;
        }

        /* Dark mode override for duplicate logo styles - REMOVED (using theme variables above) */

        /* OVERRIDE ALL CONFLICTING STYLES */
        body {
            background: var(--bg) !important;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
        }

        header {
            background: var(--surface) !important;
        }

        .logo h1 {
            color: var(--text) !important;
            background: none !important;
            -webkit-background-clip: unset !important;
            -webkit-text-fill-color: unset !important;
            background-clip: unset !important;
        }

        .logo h1 i {
            color: var(--accent-blue) !important;
            background: none !important;
            -webkit-background-clip: unset !important;
            -webkit-text-fill-color: unset !important;
            background-clip: unset !important;
        }

        .page-header h1 {
            color: var(--text) !important;
            background: none !important;
            -webkit-background-clip: unset !important;
            -webkit-text-fill-color: unset !important;
            background-clip: unset !important;
        }

        .page-header h1 i {
            color: var(--accent-blue) !important;
            background: none !important;
            -webkit-background-clip: unset !important;
            -webkit-text-fill-color: unset !important;
            background-clip: unset !important;
        }

        /* Dark mode overrides */
        [data-theme="dark"] .logo h1 {
            color: var(--text) !important;
        }

        [data-theme="dark"] .logo h1 i {
            color: var(--accent-blue) !important;
        }

        [data-theme="dark"] .page-header h1 {
            color: var(--text) !important;
        }

        [data-theme="dark"] .page-header h1 i {
            color: var(--accent-blue) !important;
        }

        [data-theme="dark"] body {
            background: var(--bg) !important;
        }

        [data-theme="dark"] header {
            background: var(--surface) !important;
        }

        /* Additional overrides for remaining conflicting styles */
        .page-header {
            background: var(--surface) !important;
            backdrop-filter: none !important;
            border: 1px solid var(--border-color) !important;
        }

        .page-header::before {
            display: none !important;
        }

        .nav-links a {
            background: none !important;
            border: none !important;
            color: var(--text) !important;
        }

        .nav-links a:hover {
            background: rgba(79, 112, 156, 0.1) !important;
            color: var(--text) !important;
        }

        .nav-links a:hover i {
            color: var(--text) !important;
        }

        .logout-link {
            background: linear-gradient(45deg, #e74c3c, #c0392b) !important;
            color: white !important;
            border: 1px solid #e74c3c !important;
        }

        .logout-link:hover {
            background: linear-gradient(45deg, #c0392b, #a93226) !important;
            color: white !important;
            border: 1px solid #c0392b !important;
        }

        /* Dark mode additional overrides */
        [data-theme="dark"] .page-header {
            background: var(--surface) !important;
        }

        [data-theme="dark"] .nav-links a {
            color: var(--text) !important;
        }

        [data-theme="dark"] .nav-links a:hover {
            background: rgba(216, 196, 182, 0.1) !important;
            color: var(--text) !important;
        }

        /* FINAL COMPLETE OVERRIDE - ELIMINATE ALL CONFLICTING STYLES */
        .page-header h1 {
            -webkit-text-fill-color: unset !important;
            -webkit-background-clip: unset !important;
            background-clip: unset !important;
            background: none !important;
        }

        .page-header h1 i {
            -webkit-text-fill-color: unset !important;
            -webkit-background-clip: unset !important;
            background-clip: unset !important;
            background: none !important;
        }

        /* Remove all gradient animations and effects */
        .page-header::before,
        .page-header::after {
            display: none !important;
        }

        @keyframes gradientShift {
            0%, 100% { display: none !important; }
            50% { display: none !important; }
        }

        /* Force remove any remaining webkit text effects */
        * {
            -webkit-text-fill-color: unset !important;
            -webkit-background-clip: unset !important;
            background-clip: unset !important;
        }

        .logo h1,
        .logo h1 i,
        .page-header h1,
        .page-header h1 i {
            -webkit-text-fill-color: unset !important;
            -webkit-background-clip: unset !important;
            background-clip: unset !important;
            background: none !important;
        }

    </style>

    <script>
        // Theme initialization - ensure compatibility with theme manager
        document.addEventListener('DOMContentLoaded', function() {
            // Theme manager will handle initialization automatically
            // Just ensure compatibility with existing body.dark class system
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            document.body.classList.toggle('dark', currentTheme === 'dark');
        });

        // Mobile menu toggle function
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            navLinks.classList.toggle('show');
            toggle.classList.toggle('active');
            
            // Animate hamburger menu
            const spans = toggle.querySelectorAll('span');
            if (toggle.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        }

        // Close mobile menu when clicking on a link
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-links a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const navLinksContainer = document.getElementById('navLinks');
                    const toggle = document.querySelector('.mobile-menu-toggle');
                    
                    if (navLinksContainer.classList.contains('show')) {
                        toggleMobileMenu();
                    }
                });
            });

            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const navLinks = document.getElementById('navLinks');
                const toggle = document.querySelector('.mobile-menu-toggle');
                
                if (!navLinks.contains(event.target) && !toggle.contains(event.target)) {
                    if (navLinks.classList.contains('show')) {
                        toggleMobileMenu();
                    }
                }
            });
        });
    </script>

        <?php include 'chatbot_widget.php'; ?>
        </main>
    </div>
</body>
</html>
