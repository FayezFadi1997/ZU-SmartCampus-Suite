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

// Get book ID from URL
$book_id = $_GET['id'] ?? 0;

if ($book_id <= 0) {
    header("Location: book_donations.php");
    exit();
}

// Get book details
$book = $bookDonation->getBookDetails($book_id);

if (!$book) {
    header("Location: book_donations.php");
    exit();
}

// Check if conversation exists
$conversation_exists = $bookChat->conversationExists($book_id, $student_id, $book['student_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title']); ?> - Book Details - ZU SmartCampus Suite</title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="assets/unified.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .book-details-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .book-header {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
            background: var(--surface-primary);
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow: var(--shadow-md);
        }
        
        .book-image-container {
            position: relative;
        }
        
        .book-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }
        
        .no-image {
            width: 100%;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));
            color: var(--text-inverse);
            font-size: 4rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }
        
        .book-status-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-available {
            background: var(--success-color);
            color: var(--text-inverse);
        }
        
        .status-sold {
            background: var(--accent-color);
            color: var(--text-inverse);
        }
        
        .status-reserved {
            background: var(--warning-color);
            color: var(--text-inverse);
        }
        
        .book-info {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .book-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            line-height: 1.2;
        }
        
        .book-author {
            font-size: 1.2rem;
            color: var(--text-muted);
            font-style: italic;
            margin: 0;
        }
        
        .book-course {
            display: inline-block;
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: var(--text-inverse);
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .book-price {
            font-size: 2rem;
            font-weight: 800;
            color: var(--secondary-color);
            margin: 1rem 0;
        }
        
        .price-free {
            color: var(--success-color);
        }
        
        .book-condition {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-inverse);
        }
        
        .book-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        
        .book-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .details-card {
            background: var(--surface-primary);
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow: var(--shadow-md);
        }
        
        .details-card h3 {
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-primary);
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .detail-value {
            color: var(--text-secondary);
            text-align: right;
        }
        
        .owner-card {
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));
            color: var(--text-inverse);
        }
        
        .owner-card h3 {
            color: var(--text-inverse);
        }
        
        .owner-card .detail-item {
            border-bottom-color: rgba(255, 255, 255, 0.2);
        }
        
        .owner-card .detail-label,
        .owner-card .detail-value {
            color: var(--text-inverse);
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary-color);
            text-decoration: none;
            margin-bottom: 2rem;
            font-weight: 500;
            transition: color var(--transition-fast);
        }
        
        .back-link:hover {
            color: var(--primary-color);
        }
        
        .description-section {
            background: var(--surface-primary);
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }
        
        .description-section h3 {
            color: var(--text-primary);
            margin-bottom: 1rem;
        }
        
        .description-text {
            color: var(--text-secondary);
            line-height: 1.6;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .book-header {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .book-image {
                height: 300px;
            }
            
            .no-image {
                height: 300px;
            }
            
            .book-title {
                font-size: 2rem;
            }
            
            .book-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="header-content">
            <div class="logo">
                <h1><i class="fas fa-graduation-cap"></i> ZU SmartCampus Suite</h1>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                    <li><a href="student_profile.php"><i class="fas fa-user"></i> Profile</a></li>
                    <li><a href="index.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                    <li><a href="student_map.php"><i class="fas fa-map"></i> Bus Map</a></li>
                    <li><a href="book_donations.php" class="active"><i class="fas fa-book"></i> Books</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="book-details-container">
            <a href="book_donations.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Books
            </a>

            <div class="book-header">
                <div class="book-image-container">
                    <?php if ($book['image_path'] && file_exists($book['image_path'])): ?>
                        <img src="<?php echo htmlspecialchars($book['image_path']); ?>" alt="Book cover" class="book-image">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-book"></i>
                        </div>
                    <?php endif; ?>
                    <div class="book-status-badge status-<?php echo strtolower($book['status']); ?>">
                        <?php echo htmlspecialchars($book['status']); ?>
                    </div>
                </div>

                <div class="book-info">
                    <h1 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h1>
                    <?php if ($book['author']): ?>
                        <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                    <?php endif; ?>
                    
                    <div class="book-course">
                        <i class="fas fa-graduation-cap"></i>
                        <?php echo htmlspecialchars($book['course_name']); ?>
                        <?php if ($book['course_code']): ?>
                            (<?php echo htmlspecialchars($book['course_code']); ?>)
                        <?php endif; ?>
                    </div>

                    <div class="book-condition condition-<?php echo strtolower($book['condition_rating']); ?>">
                        <i class="fas fa-star"></i> <?php echo htmlspecialchars($book['condition_rating']); ?> Condition
                    </div>

                    <div class="book-price <?php echo $book['price'] == 0 ? 'price-free' : ''; ?>">
                        <?php if ($book['price'] > 0): ?>
                            <i class="fas fa-tag"></i> $<?php echo number_format($book['price'], 2); ?>
                        <?php else: ?>
                            <i class="fas fa-gift"></i> Free
                        <?php endif; ?>
                    </div>

                    <?php if ($book['student_id'] != $student_id): ?>
                        <div class="book-actions">
                            <button class="btn btn-primary btn-lg" onclick="startChat(<?php echo $book['id']; ?>, <?php echo $book['student_id']; ?>)">
                                <i class="fas fa-comments"></i> 
                                <?php echo $conversation_exists ? 'Continue Chat' : 'Chat with Owner'; ?>
                            </button>
                            <?php if ($book['contact_info']): ?>
                                <button class="btn btn-secondary btn-lg" onclick="showContactInfo()">
                                    <i class="fas fa-phone"></i> Contact Info
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="book-actions">
                            <button class="btn btn-secondary btn-lg" onclick="editBook(<?php echo $book['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit Book
                            </button>
                            <button class="btn btn-danger btn-lg" onclick="deleteBook(<?php echo $book['id']; ?>)">
                                <i class="fas fa-trash"></i> Delete Book
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($book['description']): ?>
                <div class="description-section">
                    <h3><i class="fas fa-align-left"></i> Description</h3>
                    <p class="description-text"><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
                </div>
            <?php endif; ?>

            <div class="book-details-grid">
                <div class="details-card">
                    <h3><i class="fas fa-info-circle"></i> Book Information</h3>
                    
                    <?php if ($book['isbn']): ?>
                        <div class="detail-item">
                            <span class="detail-label">ISBN</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['isbn']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['edition']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Edition</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['edition']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['publisher']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Publisher</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['publisher']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['publication_year']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Publication Year</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['publication_year']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['language']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Language</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['language']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['pages']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Pages</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['pages']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['category']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Category</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['category']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($book['location']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Pickup Location</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['location']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="detail-item">
                        <span class="detail-label">Listed On</span>
                        <span class="detail-value"><?php echo date('M j, Y', strtotime($book['created_at'])); ?></span>
                    </div>
                </div>

                <div class="details-card owner-card">
                    <h3><i class="fas fa-user"></i> Book Owner</h3>
                    
                    <div class="detail-item">
                        <span class="detail-label">Name</span>
                        <span class="detail-value"><?php echo htmlspecialchars($book['student_name'] ?? 'Anonymous'); ?></span>
                    </div>
                    
                    <?php if ($book['student_email'] && $book['student_id'] != $student_id): ?>
                        <div class="detail-item">
                            <span class="detail-label">Email</span>
                            <span class="detail-value"><?php echo htmlspecialchars($book['student_email']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="detail-item">
                        <span class="detail-label">Member Since</span>
                        <span class="detail-value"><?php echo date('M Y', strtotime($book['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Contact Info Modal -->
    <?php if ($book['contact_info'] && $book['student_id'] != $student_id): ?>
        <div id="contactModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2><i class="fas fa-phone"></i> Contact Information</h2>
                    <span class="close" onclick="closeContactModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <p><strong>Contact Details:</strong></p>
                    <p><?php echo nl2br(htmlspecialchars($book['contact_info'])); ?></p>
                    <p><em>Please be respectful when contacting the book owner.</em></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function startChat(bookId, ownerId) {
            window.location.href = `book_chat.php?book_id=${bookId}&owner_id=${ownerId}`;
        }

        function showContactInfo() {
            document.getElementById('contactModal').style.display = 'block';
        }

        function closeContactModal() {
            document.getElementById('contactModal').style.display = 'none';
        }

        function editBook(bookId) {
            window.location.href = `book_donations.php?view=my_books&edit=${bookId}`;
        }

        function deleteBook(bookId) {
            if (confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'book_donations.php';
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
            const modal = document.getElementById('contactModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
