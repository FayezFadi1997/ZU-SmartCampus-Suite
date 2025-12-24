<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die("Database connection failed!");
}

// Language support and user authentication
session_start();
$lang = $_SESSION['language'] ?? $_GET['lang'] ?? 'ar';
if (isset($_GET['lang'])) {
    $_SESSION['language'] = $_GET['lang'];
    $lang = $_GET['lang'];
}

// Check for logged-in user (student or doctor)
$logged_user = null;
$user_name = '';
$user_email = '';
$user_id = 0;

if (isset($_SESSION['student_id'])) {
    // Student is logged in
    $user_id = $_SESSION['student_id'];
    $user_name = $_SESSION['student_name'] ?? '';
    $user_email = $_SESSION['student_email'] ?? '';
    $logged_user = 'student';
} elseif (isset($_SESSION['doctor_id'])) {
    // Doctor is logged in
    $user_id = $_SESSION['doctor_id'];
    $user_name = $_SESSION['doctor_name'] ?? '';
    $user_email = $_SESSION['doctor_email'] ?? '';
    $logged_user = 'doctor';
}

// If no session data, try to get from database
if ($logged_user && empty($user_name)) {
    if ($logged_user === 'student') {
        $stmt = $db->prepare("SELECT name, email FROM students WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch();
        if ($user_data) {
            $user_name = $user_data['name'];
            $user_email = $user_data['email'];
        }
    } elseif ($logged_user === 'doctor') {
        $stmt = $db->prepare("SELECT name, email FROM doctors WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch();
        if ($user_data) {
            $user_name = $user_data['name'];
            $user_email = $user_data['email'];
        }
    }
}

// Language translations
$translations = [
    'ar' => [
        'page_title' => 'منشئ الجدول الدراسي - ZU SmartCampus Suite',
        'home' => 'الصفحة الرئيسية',
        'schedule_generator' => 'منشئ الجدول الدراسي',
        'select_courses' => 'اختر المواد التي تريد تسجيلها وسنقوم بإنشاء جميع الجداول الممكنة',
        'create_schedules' => 'إنشاء الجداول',
        'create_desc' => 'قم بإنشاء جداول دراسية مخصصة حسب احتياجاتك',
        'current_section' => 'القسم الحالي',
        'rate_schedules' => 'تقييم الجداول',
        'rate_desc' => 'تصفح وقيم الجداول المشتركة من الطلاب الآخرين',
        'community_sharing' => 'مشاركة المجتمع',
        'interactive_discussions' => 'نقاشات تفاعلية',
        'real_ratings' => 'تقييمات حقيقية',
        'advanced_search' => 'بحث متقدم',
        'subjects_count' => 'عدد المواد في الجدول:',
        'max_results' => 'الحد الأقصى للنتائج:',
        'day_preference' => 'تفضيل الأيام:',
        'all_days' => 'جميع الأيام',
        'mwf_only' => 'ح ث خ فقط (الأحد، الثلاثاء، الخميس)',
        'tr_only' => 'ن ر فقط (الاثنين، الأربعاء)',
        'mwf_tr_pref' => 'ح ث خ أو ن ر (مفضل)',
        'time_preference' => 'تفضيل الوقت:',
        'all_times' => 'جميع الأوقات',
        'morning' => 'الصباح (8-12)',
        'afternoon' => 'بعد الظهر (12-4)',
        'early' => 'مبكر (8-10)',
        'sort_by' => 'ترتيب النتائج حسب:',
        'time' => 'الوقت',
        'hours' => 'عدد الساعات',
        'conflicts' => 'أقل تعارض',
        'compactness' => 'التجميع',
        'generate_schedules' => 'إنشاء الجداول',
        'sharing_rating' => 'مشاركة وتقييم الجداول',
        'browse_schedules' => 'تصفح الجداول',
        'share_schedule' => 'مشاركة جدولي',
        'search_placeholder' => 'البحث في الجداول...',
        'newest' => 'الأحدث',
        'highest_rated' => 'الأعلى تقييماً',
        'most_rated' => 'الأكثر تقييماً',
        'most_viewed' => 'الأكثر مشاهدة',
        'schedule_info' => 'معلومات الجدول',
        'author' => 'المؤلف:',
        'semester' => 'الفصل الدراسي:',
        'total_hours' => 'إجمالي الساعات:',
        'rating' => 'التقييم:',
        'views' => 'المشاهدات:',
        'description' => 'الوصف:',
        'schedule_details' => 'تفاصيل الجدول',
        'course' => 'المادة',
        'section' => 'الشعبة',
        'time' => 'الوقت',
        'days' => 'الأيام',
        'room' => 'القاعة',
        'instructor' => 'المدرس',
        'no_schedule_data' => 'لا توجد بيانات للجدول',
        'rate_schedule' => 'تقييم الجدول',
        'your_name' => 'اسمك',
        'your_email_optional' => 'بريدك الإلكتروني (اختياري)',
        'your_comment_optional' => 'تعليقك على الجدول (اختياري - يمكنك ترك هذا فارغاً)',
        'submit_rating' => 'إرسال التقييم',
        'comments_discussion' => 'التعليقات والنقاش',
        'write_comment' => 'اكتب تعليقك أو سؤالك...',
        'send' => 'إرسال',
        'welcome' => 'مرحباً',
        'student' => 'طالب',
        'doctor' => 'دكتور',
        'hours' => 'ساعة',
        'ratings' => 'تقييم',
        'update_previous_rating' => 'تحديث تقييمك السابق',
        'update_rating' => 'تحديث التقييم'
    ],
    'en' => [
        'page_title' => 'Schedule Generator - ZU SmartCampus Suite',
        'home' => 'Home',
        'schedule_generator' => 'Schedule Generator',
        'select_courses' => 'Select the courses you want to register and we will create all possible schedules',
        'create_schedules' => 'Create Schedules',
        'create_desc' => 'Generate custom academic schedules according to your needs',
        'current_section' => 'Current Section',
        'rate_schedules' => 'Rate Schedules',
        'rate_desc' => 'Browse and rate schedules shared by other students',
        'community_sharing' => 'Community Sharing',
        'interactive_discussions' => 'Interactive Discussions',
        'real_ratings' => 'Real Ratings',
        'advanced_search' => 'Advanced Search',
        'subjects_count' => 'Number of subjects in schedule:',
        'max_results' => 'Maximum results:',
        'day_preference' => 'Day preference:',
        'all_days' => 'All days',
        'mwf_only' => 'MWF only (Sunday, Tuesday, Thursday)',
        'tr_only' => 'TR only (Monday, Wednesday)',
        'mwf_tr_pref' => 'MWF or TR (preferred)',
        'time_preference' => 'Time preference:',
        'all_times' => 'All times',
        'morning' => 'Morning (8-12)',
        'afternoon' => 'Afternoon (12-4)',
        'early' => 'Early (8-10)',
        'sort_by' => 'Sort results by:',
        'time' => 'Time',
        'hours' => 'Hours',
        'conflicts' => 'Least conflicts',
        'compactness' => 'Compactness',
        'generate_schedules' => 'Generate Schedules',
        'sharing_rating' => 'Schedule Sharing & Rating',
        'browse_schedules' => 'Browse Schedules',
        'share_schedule' => 'Share My Schedule',
        'search_placeholder' => 'Search schedules...',
        'newest' => 'Newest',
        'highest_rated' => 'Highest Rated',
        'most_rated' => 'Most Rated',
        'most_viewed' => 'Most Viewed',
        'schedule_info' => 'Schedule Information',
        'author' => 'Author:',
        'semester' => 'Semester:',
        'total_hours' => 'Total Hours:',
        'rating' => 'Rating:',
        'views' => 'Views:',
        'description' => 'Description:',
        'schedule_details' => 'Schedule Details',
        'course' => 'Course',
        'section' => 'Section',
        'time' => 'Time',
        'days' => 'Days',
        'room' => 'Room',
        'instructor' => 'Instructor',
        'no_schedule_data' => 'No schedule data available',
        'rate_schedule' => 'Rate Schedule',
        'your_name' => 'Your name',
        'your_email_optional' => 'Your email (optional)',
        'your_comment_optional' => 'Your comment on the schedule (optional - you can leave this empty)',
        'submit_rating' => 'Submit Rating',
        'comments_discussion' => 'Comments and Discussion',
        'write_comment' => 'Write your comment or question...',
        'send' => 'Send',
        'welcome' => 'Welcome',
        'student' => 'Student',
        'doctor' => 'Doctor',
        'hours' => 'hours',
        'ratings' => 'ratings',
        'update_previous_rating' => 'Update Your Previous Rating',
        'update_rating' => 'Update Rating'
    ]
];

$t = $translations[$lang];
$dir = $lang === 'ar' ? 'rtl' : 'ltr';
$text_align = $lang === 'ar' ? 'right' : 'left';

// Fetch all courses
$coursesQuery = "SELECT * FROM courses ORDER BY course_name";
$coursesStmt = $db->prepare($coursesQuery);
$coursesStmt->execute();
$courses = $coursesStmt->fetchAll();

// Fetch all timetable entries with open status
$timetableQuery = "SELECT * FROM timetable WHERE status = 'مفتوحة' ORDER BY course_code, section";
$timetableStmt = $db->prepare($timetableQuery);
$timetableStmt->execute();
$timetable = $timetableStmt->fetchAll();

// Group timetable by course_code
$timetableGrouped = [];
foreach ($timetable as $entry) {
    $timetableGrouped[$entry['course_code']][] = $entry;
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['page_title']; ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
            font-family: <?php echo $lang === 'ar' ? "'Cairo', 'Tajawal'" : "'Cairo'"; ?>, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 20px;
            direction: <?php echo $dir; ?>;
            text-align: <?php echo $text_align; ?>;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: var(--surface);
            color: var(--text);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .header-nav {
            position: absolute;
            top: 0;
            <?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 0;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            z-index: 100;
        }

        .language-label {
            color: var(--text);
            font-size: 0.8rem;
            font-weight: 700;
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .language-label:before {
            content: '🌐';
            font-size: 1rem;
            animation: rotate 4s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .language-switcher {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.25), rgba(255, 255, 255, 0.15));
            border-radius: 25px;
            padding: 6px;
            backdrop-filter: blur(15px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 15px;
            animation: languagePulse 3s ease-in-out infinite;
        }

        @keyframes languagePulse {
            0%, 100% {
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15), 0 0 0 0 rgba(255, 255, 255, 0.4);
            }
            50% {
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15), 0 0 0 8px rgba(255, 255, 255, 0.1);
            }
        }

        .lang-btn {
            padding: 10px 16px;
            border: none;
            background: transparent;
            color: var(--text);
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 700;
            font-size: 0.9rem;
            position: relative;
            min-width: 65px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 5px;
            justify-content: center;
        }

        .lang-btn i {
            font-size: 0.8rem;
            opacity: 0.7;
            color: var(--text);
        }

        .lang-btn:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--accent-blue);
            border-radius: 20px;
            opacity: 0;
            transition: all 0.3s ease;
            z-index: -1;
        }

        .lang-btn.active {
            color: white;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            transform: translateY(-1px);
        }

        .lang-btn.active i {
            color: white;
            opacity: 1;
        }

        .lang-btn.active:before {
            opacity: 1;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .lang-btn:hover {
            color: white;
            transform: translateY(-1px);
        }

        .lang-btn:hover i {
            color: white;
            opacity: 1;
        }

        .lang-btn:hover:before {
            opacity: 0.7;
        }

        .lang-btn:not(.active) {
            background: rgba(255, 255, 255, 0.3);
        }

        .lang-btn:not(.active):hover {
            background: rgba(255, 255, 255, 0.4);
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            margin-top: 20px;
            color: var(--text);
        }

        .header p {
            font-size: 1.2rem;
            color: var(--text);
            opacity: 0.8;
        }

        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .control-group {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .control-group label {
            font-weight: 600;
            color: var(--text);
        }

        .control-group input, .control-group select {
            padding: 10px 15px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius);
            font-size: 16px;
            transition: all var(--transition-fast) ease;
            background: var(--bg);
            color: var(--text);
        }

        .control-group input:focus, .control-group select:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: var(--accent-blue);
            color: var(--button-text);
        }

        .btn-primary i {
            color: var(--button-text);
        }

        .btn-primary:hover {
            opacity: 0.85;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .btn-success {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(78, 205, 196, 0.3);
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .course-card {
            background: var(--surface);
            color: var(--text);
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
            border: 2px solid var(--border-color);
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
            border-color: var(--accent-blue);
        }

        .course-card.selected {
            border-color: var(--accent-blue);
            background: var(--surface);
        }

        .course-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .course-checkbox {
            width: 20px;
            height: 20px;
            margin-left: 15px;
            cursor: pointer;
        }

        .course-info h3 {
            color: var(--text);
            font-size: 1.3rem;
            margin-bottom: 5px;
        }

        .course-code {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .course-hours {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-right: 10px;
        }

        .sections-info {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }

        .sections-count {
            color: var(--text);
            opacity: 0.8;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .section-preview {
            background: var(--bg);
            padding: 8px 12px;
            border-radius: 8px;
            margin-bottom: 5px;
            font-size: 0.85rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid var(--border-color);
        }

        .section-time {
            color: var(--text);
            font-weight: 600;
        }

        .section-days {
            background: var(--accent-blue);
            color: #000000;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        [data-theme="dark"] .section-days {
            color: #ffffff;
        }

        .results-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid var(--border-color);
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .results-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .results-count {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(149, 165, 166, 0.3);
        }

        .schedules-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(600px, 1fr));
            gap: 20px;
        }

        .schedule-card {
            background: var(--surface);
            color: var(--text);
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .schedule-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text);
        }

        .total-hours {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .schedule-table th,
        .schedule-table td {
            padding: 10px;
            text-align: center;
            border: 1px solid var(--border-color);
            font-size: 0.9rem;
        }

        .schedule-table th {
            background: var(--accent-blue);
            color: var(--button-text);
            font-weight: 600;
        }

        .schedule-table td {
            background: var(--surface);
            color: var(--text);
        }

        [data-theme="dark"] .schedule-table td {
            background: rgba(255, 255, 255, 0.05);
        }

        .schedule-table td:nth-child(2) {
            background: var(--accent-blue) !important;
            color: var(--button-text) !important;
            font-weight: 600;
        }

        .time-slot {
            font-weight: 600;
            color: var(--text);
        }

        .course-cell {
            background: var(--accent-blue) !important;
            font-weight: 600;
            color: var(--button-text) !important;
        }

        .schedule-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .schedule-actions .btn {
            flex: 1;
            min-width: 140px;
        }

        .btn-pdf {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        .btn-pdf:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(231, 76, 60, 0.3);
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: var(--muted);
        }

        .loading i {
            font-size: 2rem;
            margin-bottom: 10px;
            animation: spin 2s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--muted);
            background: var(--bg);
            border-radius: 15px;
            border: 1px solid var(--border-color);
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--muted);
            opacity: 0.5;
        }

        /* Sharing Section Styles */
        .sharing-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid var(--border-color);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .section-header h2 {
            color: var(--text);
            font-size: 1.8rem;
            margin: 0;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .section-tabs {
            display: flex;
            gap: 10px;
        }

        .tab-btn {
            padding: 10px 20px;
            border: 2px solid var(--accent-blue);
            background: transparent;
            color: var(--accent-blue);
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .tab-btn.active, .tab-btn:hover {
            background: var(--accent-blue);
            color: var(--button-text);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13,110,253,0.3);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .browse-controls {
            margin-bottom: 30px;
        }

        .search-filters {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-filters input, .search-filters select {
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: var(--bg);
            color: var(--text);
        }

        .search-filters input {
            flex: 1;
            min-width: 300px;
        }

        .search-filters input:focus, .search-filters select:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .shared-schedules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .shared-schedule-card {
            background: var(--surface);
            color: var(--text);
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
            border: 1px solid var(--border-color);
            cursor: pointer;
        }

        .shared-schedule-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            border-color: var(--accent-blue);
        }

        .schedule-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .schedule-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 5px;
        }

        .schedule-card-author {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .schedule-rating {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .rating-stars {
            color: #feca57;
            font-size: 1.1rem;
        }

        .rating-text {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .schedule-stats {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: var(--muted);
            font-size: 0.9rem;
        }

        .stat-item i {
            color: var(--accent-blue);
        }

        .upload-form {
            background: var(--surface);
            color: var(--text);
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }

        .upload-form h3 {
            color: var(--text);
            margin-bottom: 25px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-sizing: border-box;
            background: var(--bg);
            color: var(--text);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .schedule-to-upload {
            background: var(--bg);
            border: 2px dashed var(--border-color);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }

        .upload-hint {
            color: var(--muted);
            font-style: italic;
        }

        .schedule-preview {
            background: var(--surface);
            border: 2px solid var(--accent-blue);
            border-radius: 10px;
            padding: 15px;
        }

        .schedule-preview h4 {
            color: var(--accent-blue);
            margin-bottom: 10px;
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
            background-color: var(--surface);
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border-color);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 30px;
            border-bottom: 1px solid var(--border-color);
            background: var(--accent-blue);
            color: var(--button-text);
            border-radius: 15px 15px 0 0;
            position: relative;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.5rem;
            flex: 1;
        }

        .close {
            color: var(--button-text);
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            background: transparent;
            border: none;
            padding: 0;
            line-height: 1;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .close:hover {
            transform: scale(1.1);
            background: rgba(255, 255, 255, 0.1);
        }

        .modal-body {
            padding: 30px;
            background: var(--surface);
            color: var(--text);
        }

        .schedule-info {
            margin-bottom: 30px;
        }

        .rating-section, .comments-section {
            margin-bottom: 30px;
            padding: 20px;
            background: var(--bg);
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }

        .rating-section h4, .comments-section h4 {
            color: var(--text);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stars-rating {
            display: flex;
            gap: 5px;
            margin-bottom: 15px;
            justify-content: center;
        }

        .star {
            font-size: 2rem;
            color: #ddd;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .star:hover, .star.active {
            color: #feca57;
            transform: scale(1.1);
        }

        .rating-inputs {
            display: grid;
            gap: 15px;
        }

        .rating-inputs input, .rating-inputs textarea {
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: var(--surface);
            color: var(--text);
        }

        .rating-inputs input:focus, .rating-inputs textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.1);
        }

        .comment-form {
            margin-bottom: 20px;
        }

        .comment-input-group {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .comment-input-group textarea {
            flex: 1;
            min-height: 80px;
            resize: vertical;
        }

        .comments-container {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 5px;
        }

        .comments-container::-webkit-scrollbar {
            width: 6px;
        }

        .comments-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .comments-container::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 3px;
        }

        .comments-container::-webkit-scrollbar-thumb:hover {
            background: var(--muted);
        }

        .comment-item {
            background: var(--surface);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid var(--accent-blue);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }

        .comment-item.current-user {
            background: var(--surface);
            border-left-color: #4ecdc4;
            box-shadow: 0 2px 10px rgba(78, 205, 196, 0.2);
            border: 1px solid rgba(78, 205, 196, 0.3);
        }

        [data-theme="dark"] .comment-item.current-user {
            background: rgba(78, 205, 196, 0.05);
        }

        .comment-item.current-user .comment-author {
            color: #4ecdc4;
            font-weight: 700;
        }

        .comment-item.current-user .comment-author i {
            color: #4ecdc4;
            margin-right: 5px;
        }

        .comment-item.current-user .comment-author small {
            color: #44a08d;
            font-weight: 600;
        }

        [data-theme="dark"] .comment-item.current-user .comment-author small {
            color: #4ecdc4;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .comment-author {
            font-weight: 600;
            color: var(--text);
        }

        .comment-date {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .comment-text {
            color: var(--text);
            line-height: 1.6;
        }

        /* User Info Styles */
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: var(--bg);
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid var(--accent-blue);
            border: 1px solid var(--border-color);
        }

        .user-info i {
            color: var(--accent-blue);
            font-size: 1.2rem;
        }

        .user-info span {
            color: var(--text);
            font-size: 0.95rem;
        }

        .chat-user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            background: var(--bg);
            border-radius: 12px;
            margin-bottom: 15px;
            border-left: 4px solid #4ecdc4;
            border: 1px solid var(--border-color);
        }

        [data-theme="dark"] .chat-user-info {
            background: rgba(78, 205, 196, 0.05);
            border-color: rgba(78, 205, 196, 0.2);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-details strong {
            color: var(--text);
            font-size: 1rem;
            margin-bottom: 2px;
        }

        .user-details small {
            color: var(--muted);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* My Schedules Section Styles */
        .my-schedules-section {
            padding: 20px;
        }

        .my-schedules-header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 15px;
            border-left: 4px solid #667eea;
        }

        .my-schedules-header h3 {
            color: #333;
            font-size: 1.5rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .my-schedules-header p {
            color: #666;
            margin: 0;
            font-size: 1rem;
        }

        .my-schedules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .my-schedule-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
        }

        .my-schedule-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border-color: #4ecdc4;
        }

        .my-schedule-card.owner {
            border-left: 4px solid #4ecdc4;
            background: linear-gradient(135deg, rgba(78, 205, 196, 0.05), rgba(68, 160, 141, 0.05));
        }

        .my-schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .my-schedule-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .my-schedule-date {
            color: #666;
            font-size: 0.9rem;
        }

        .owner-badge {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .my-schedule-stats {
            display: flex;
            gap: 15px;
            margin: 15px 0;
            padding: 10px 0;
            border-top: 1px solid #e0e0e0;
            border-bottom: 1px solid #e0e0e0;
        }

        .my-schedule-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #ee5a52, #e74c3c);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(238, 90, 82, 0.3);
        }

        .btn-info {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-info:hover {
            background: linear-gradient(135deg, #764ba2, #667eea);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .empty-my-schedules {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-my-schedules i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-my-schedules h3 {
            color: #999;
            margin-bottom: 10px;
        }

        .empty-my-schedules p {
            color: #666;
            margin-bottom: 20px;
        }

        /* Upload User Info Styles */
        .upload-user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: linear-gradient(135deg, rgba(78, 205, 196, 0.1), rgba(68, 160, 141, 0.1));
            border-radius: 15px;
            margin-bottom: 25px;
            border-left: 4px solid #4ecdc4;
        }

        .upload-user-info .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
        }

        .upload-user-info .user-details {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .upload-user-info .user-details strong {
            color: #333;
            font-size: 1.1rem;
            font-weight: 700;
        }

        .upload-user-info .user-details small {
            color: #4ecdc4;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .upload-user-info .user-email {
            color: #666;
            font-size: 0.9rem;
            font-style: italic;
        }

        /* File Upload Styles */
        .file-upload-area {
            position: relative;
            border: 2px dashed #667eea;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: #4ecdc4;
            background: linear-gradient(135deg, rgba(78, 205, 196, 0.1), rgba(68, 160, 141, 0.05));
        }

        .file-upload-area.dragover {
            border-color: #4ecdc4;
            background: linear-gradient(135deg, rgba(78, 205, 196, 0.15), rgba(68, 160, 141, 0.1));
            transform: scale(1.02);
        }

        .file-upload-area input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .file-upload-content {
            pointer-events: none;
        }

        .file-upload-content i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 15px;
        }

        .file-upload-content p {
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .file-upload-content small {
            color: #666;
            font-size: 0.9rem;
        }

        .file-selected {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: linear-gradient(135deg, rgba(78, 205, 196, 0.1), rgba(68, 160, 141, 0.1));
            border-radius: 10px;
            border: 2px solid #4ecdc4;
        }

        .file-selected i {
            font-size: 2rem;
            color: #e74c3c;
        }

        .file-selected span {
            flex: 1;
            font-weight: 600;
            color: #333;
        }

        .remove-file {
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .remove-file:hover {
            background: #c0392b;
            transform: scale(1.1);
        }

        .upload-description {
            background: rgba(102, 126, 234, 0.1);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            color: #555;
            font-size: 0.95rem;
            line-height: 1.6;
            border-left: 4px solid #667eea;
        }

        /* PDF Schedule Display Styles */
        .pdf-schedule-container {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.05));
            border-radius: 15px;
            padding: 25px;
            border: 2px solid rgba(231, 76, 60, 0.2);
            text-align: center;
        }

        .pdf-info {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .pdf-info i {
            font-size: 4rem;
            color: #e74c3c;
        }

        .pdf-details h5 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .pdf-details p {
            color: #666;
            margin: 0;
            font-size: 1rem;
        }

        .pdf-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .pdf-btn {
            padding: 12px 20px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 140px;
            justify-content: center;
        }

        .pdf-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }

        /* PDF Viewer Modal */
        .pdf-viewer-modal {
            display: none;
            position: fixed;
            z-index: 10002;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
        }

        .pdf-viewer-content {
            position: relative;
            margin: 2% auto;
            width: 95%;
            height: 95%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .pdf-viewer-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .pdf-viewer-header h3 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pdf-viewer-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .pdf-viewer-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .pdf-iframe {
            width: 100%;
            height: calc(100% - 70px);
            border: none;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .pagination button {
            padding: 8px 16px;
            border: 2px solid #667eea;
            background: transparent;
            color: #667eea;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .pagination button:hover, .pagination button.active {
            background: #667eea;
            color: white;
        }

        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Quick Navigation Styles */
        .quick-nav-section {
            margin-bottom: 40px;
            padding: 25px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 20px;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }

        .nav-card-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .nav-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .nav-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.5s ease;
        }

        .nav-card:hover::before {
            left: 100%;
        }

        .nav-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .generator-card {
            border-color: #4ecdc4;
        }

        .generator-card.active {
            background: linear-gradient(135deg, rgba(78, 205, 196, 0.1), rgba(68, 160, 141, 0.1));
        }

        .rating-card:hover {
            border-color: #feca57;
            background: linear-gradient(135deg, rgba(254, 202, 87, 0.1), rgba(255, 107, 107, 0.1));
        }

        .nav-card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 1.5rem;
            color: white;
        }

        .generator-card .nav-card-icon {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
        }

        .rating-card .nav-card-icon {
            background: linear-gradient(135deg, #feca57, #ff6b6b);
        }

        .nav-card-content h3 {
            color: #333;
            font-size: 1.3rem;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .nav-card-content p {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .nav-card-action {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .current-section {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .nav-card-action i {
            color: #feca57;
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }

        .rating-card:hover .nav-card-action i {
            transform: translateX(-5px);
        }

        .features-highlight {
            display: flex;
            justify-content: space-around;
            align-items: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }

        .feature-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: #667eea;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .feature-item i {
            font-size: 1.5rem;
            margin-bottom: 5px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        @media (max-width: 768px) {
            .nav-card-container {
                grid-template-columns: 1fr;
            }
            
            .features-highlight {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .feature-item i {
                font-size: 1.2rem;
            }
            
            .language-switcher {
                margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 10px;
                padding: 4px;
            }
            
            .lang-btn {
                padding: 8px 12px;
                min-width: 55px;
                font-size: 0.8rem;
            }
            
            .language-label {
                font-size: 0.7rem;
                margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 6px;
            }
        }

        @media (max-width: 768px) {
            .courses-grid {
                grid-template-columns: 1fr;
            }
            
            .schedules-container {
                grid-template-columns: 1fr;
            }
            
            .controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .control-group {
                justify-content: space-between;
            }

            .header-nav {
                position: static;
                text-align: center;
                margin-bottom: 20px;
            }

            .results-header {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }

            .results-actions {
                justify-content: space-between;
            }

            .header h1 {
                font-size: 2rem;
                margin-top: 10px;
            }

            .schedule-actions {
                flex-direction: column;
                gap: 8px;
            }

            .schedule-actions .btn {
                min-width: auto;
                width: 100%;
            }

            .shared-schedules-grid {
                grid-template-columns: 1fr;
            }

            .section-header {
                flex-direction: column;
                align-items: stretch;
            }

            .section-tabs {
                justify-content: center;
            }

            .search-filters {
                flex-direction: column;
            }

            .search-filters input {
                min-width: auto;
            }

            .modal-content {
                width: 95%;
                margin: 5% auto;
            }

            .comment-input-group {
                flex-direction: column;
            }

            .comment-input-group textarea {
                margin-bottom: 10px;
            }
            
            .chat-user-info {
                flex-direction: column;
                text-align: center;
                gap: 8px;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .my-schedules-grid {
                grid-template-columns: 1fr;
            }
            
            .my-schedule-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
            
            .my-schedule-actions {
                flex-direction: column;
            }
            
            .upload-user-info {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .upload-user-info .user-avatar {
                width: 45px;
                height: 45px;
                font-size: 1.1rem;
            }
            
            .pdf-info {
                flex-direction: column;
                gap: 15px;
            }
            
            .pdf-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .pdf-btn {
                min-width: 200px;
            }
            
            .pdf-viewer-content {
                width: 98%;
                height: 98%;
                margin: 1% auto;
            }
        }

        /* Sidebar Integration - Ensure proper content positioning with RTL support */
        .main-content {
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
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
    <div class="container">
        <div class="header">
            <div class="header-nav">
                <!-- Language switcher removed -->
            </div>
            <h1><i class="fas fa-calendar-alt"></i> <?php echo $t['schedule_generator']; ?></h1>
            <p><?php echo $t['select_courses']; ?></p>
        </div>

        <!-- Quick Navigation Section -->
        <div class="quick-nav-section">
            <div class="nav-card-container">
                <div class="nav-card generator-card active">
                    <div class="nav-card-icon">
                        <i class="fas fa-magic"></i>
                    </div>
                    <div class="nav-card-content">
                        <h3><?php echo $t['create_schedules']; ?></h3>
                        <p><?php echo $t['create_desc']; ?></p>
                    </div>
                    <div class="nav-card-action">
                        <span class="current-section"><?php echo $t['current_section']; ?></span>
                    </div>
                </div>
                
                <div class="nav-card rating-card" onclick="scrollToRatingSection()">
                    <div class="nav-card-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="nav-card-content">
                        <h3><?php echo $t['rate_schedules']; ?></h3>
                        <p><?php echo $t['rate_desc']; ?></p>
                    </div>
                    <div class="nav-card-action">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                    </div>
                </div>
            </div>
            
            <div class="features-highlight">
                <div class="feature-item">
                    <i class="fas fa-users"></i>
                    <span><?php echo $t['community_sharing']; ?></span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-comments"></i>
                    <span><?php echo $t['interactive_discussions']; ?></span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-line"></i>
                    <span><?php echo $t['real_ratings']; ?></span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-search"></i>
                    <span><?php echo $t['advanced_search']; ?></span>
                </div>
            </div>
        </div>

        <div class="controls">
            <div class="control-group">
                <label for="maxSubjects"><?php echo $t['subjects_count']; ?></label>
                <input type="number" id="maxSubjects" min="1" max="8" value="5">
            </div>
            <div class="control-group">
                <label for="maxResults"><?php echo $t['max_results']; ?></label>
                <input type="number" id="maxResults" min="10" max="500" value="50">
            </div>
            <div class="control-group">
                <label for="dayPreference"><?php echo $t['day_preference']; ?></label>
                <select id="dayPreference">
                    <option value="all"><?php echo $t['all_days']; ?></option>
                    <option value="mwf"><?php echo $t['mwf_only']; ?></option>
                    <option value="tr"><?php echo $t['tr_only']; ?></option>
                    <option value="mwf_tr"><?php echo $t['mwf_tr_pref']; ?></option>
                </select>
            </div>
            <div class="control-group">
                <label for="timePreference"><?php echo $t['time_preference']; ?></label>
                <select id="timePreference">
                    <option value="all"><?php echo $t['all_times']; ?></option>
                    <option value="morning"><?php echo $t['morning']; ?></option>
                    <option value="afternoon"><?php echo $t['afternoon']; ?></option>
                    <option value="early"><?php echo $t['early']; ?></option>
                </select>
            </div>
            <div class="control-group">
                <label for="sortBy"><?php echo $t['sort_by']; ?></label>
                <select id="sortBy">
                    <option value="time"><?php echo $t['time']; ?></option>
                    <option value="hours"><?php echo $t['hours']; ?></option>
                    <option value="conflicts"><?php echo $t['conflicts']; ?></option>
                    <option value="compactness"><?php echo $t['compactness']; ?></option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="generateSchedules()">
                <i class="fas fa-magic"></i> <?php echo $t['generate_schedules']; ?>
            </button>
        </div>

        <div class="courses-grid" id="coursesGrid">
            <?php foreach ($courses as $course): ?>
                <div class="course-card" data-course-code="<?php echo htmlspecialchars($course['course_code']); ?>">
                    <div class="course-header">
                        <input type="checkbox" class="course-checkbox" 
                               data-course-code="<?php echo htmlspecialchars($course['course_code']); ?>"
                               onchange="toggleCourseSelection(this)">
                        <div class="course-info">
                            <h3><?php echo htmlspecialchars($course['course_name']); ?></h3>
                            <div style="margin-top: 8px;">
                                <span class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></span>
                                <span class="course-hours"><?php echo $course['hours']; ?> ساعة</span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (isset($timetableGrouped[$course['course_code']])): ?>
                        <div class="sections-info">
                            <div class="sections-count">
                                <i class="fas fa-users"></i> 
                                <?php echo count($timetableGrouped[$course['course_code']]); ?> شعبة متاحة
                            </div>
                            <?php foreach ($timetableGrouped[$course['course_code']] as $section): ?>
                                <div class="section-preview">
                                    <span>شعبة <?php echo htmlspecialchars($section['section']); ?></span>
                                    <span class="section-time"><?php echo htmlspecialchars($section['time_range'] ?? 'غير محدد'); ?></span>
                                    <span class="section-days"><?php echo htmlspecialchars($section['days'] ?? 'غير محدد'); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="sections-info">
                            <div style="color: #dc3545; font-size: 0.9rem;">
                                <i class="fas fa-exclamation-triangle"></i> لا توجد شعب متاحة حالياً
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="results-section" id="resultsSection" style="display: none;">
            <div class="results-header">
                <h2><i class="fas fa-list"></i> الجداول المقترحة</h2>
                <div class="results-actions">
                    <div class="results-count" id="resultsCount">0 جدول</div>
                    <button class="btn btn-secondary" onclick="scrollToTop()">
                        <i class="fas fa-arrow-up"></i> العودة للأعلى
                    </button>
                </div>
            </div>
            <div id="schedulesContainer" class="schedules-container"></div>
        </div>

        <!-- Schedule Sharing and Rating Section -->
        <div class="sharing-section" id="sharingSection">
            <div class="section-header">
                <h2><i class="fas fa-share-alt"></i> <?php echo $t['sharing_rating']; ?></h2>
                <div class="section-tabs">
                    <button class="tab-btn active" onclick="switchTab('browse')">
                        <i class="fas fa-search"></i> <?php echo $t['browse_schedules']; ?>
                    </button>
                    <button class="tab-btn" onclick="switchTab('upload')">
                        <i class="fas fa-upload"></i> <?php echo $t['share_schedule']; ?>
                    </button>
                    <button class="tab-btn" onclick="switchTab('uploadPdf')">
                        <i class="fas fa-file-pdf"></i> <?php echo $lang === 'ar' ? 'رفع جدول PDF' : 'Upload PDF Schedule'; ?>
                    </button>
                    <?php if ($logged_user): ?>
                    <button class="tab-btn" onclick="switchTab('mySchedules')">
                        <i class="fas fa-user-cog"></i> <?php echo $lang === 'ar' ? 'جداولي المشتركة' : 'My Shared Schedules'; ?>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Browse Schedules Tab -->
            <div class="tab-content active" id="browseTab">
                <div class="browse-controls">
                    <div class="search-filters">
                        <input type="text" id="searchInput" placeholder="<?php echo $t['search_placeholder']; ?>" onkeyup="searchSchedules()">
                        <select id="sortFilter" onchange="loadSharedSchedules()">
                            <option value="created_at"><?php echo $t['newest']; ?></option>
                            <option value="average_rating"><?php echo $t['highest_rated']; ?></option>
                            <option value="total_ratings"><?php echo $t['most_rated']; ?></option>
                            <option value="view_count"><?php echo $t['most_viewed']; ?></option>
                        </select>
                    </div>
                </div>
                <div id="sharedSchedulesContainer" class="shared-schedules-grid"></div>
                <div id="schedulePagination" class="pagination"></div>
            </div>

            <!-- My Schedules Tab -->
            <?php if ($logged_user): ?>
            <div class="tab-content" id="mySchedulesTab">
                <div class="my-schedules-section">
                    <div class="my-schedules-header">
                        <h3><i class="fas fa-user-cog"></i> <?php echo $lang === 'ar' ? 'جداولي المشتركة' : 'My Shared Schedules'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إدارة الجداول التي شاركتها مع الطلاب الآخرين' : 'Manage the schedules you have shared with other students'; ?></p>
                    </div>
                    <div id="mySchedulesContainer" class="my-schedules-grid"></div>
                    <div id="mySchedulesPagination" class="pagination"></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Upload PDF Schedule Tab -->
            <div class="tab-content" id="uploadPdfTab">
                <div class="upload-form">
                    <h3><i class="fas fa-file-pdf"></i> <?php echo $lang === 'ar' ? 'رفع جدول PDF ومشاركته' : 'Upload and Share PDF Schedule'; ?></h3>
                    <p class="upload-description"><?php echo $lang === 'ar' ? 'يمكنك رفع جدولك المحفوظ كملف PDF ومشاركته مع الطلاب الآخرين للحصول على تقييماتهم وتعليقاتهم.' : 'You can upload your saved schedule as a PDF file and share it with other students to get their ratings and comments.'; ?></p>
                    
                    <form id="uploadPdfForm" enctype="multipart/form-data">
                        <?php if ($logged_user): ?>
                            <div class="upload-user-info">
                                <div class="user-avatar">
                                    <i class="fas fa-<?php echo $logged_user === 'student' ? 'user-graduate' : 'user-tie'; ?>"></i>
                                </div>
                                <div class="user-details">
                                    <strong><?php echo htmlspecialchars($user_name); ?></strong>
                                    <small><?php echo $logged_user === 'student' ? ($lang === 'ar' ? 'طالب' : 'Student') : ($lang === 'ar' ? 'دكتور' : 'Doctor'); ?></small>
                                    <span class="user-email"><?php echo htmlspecialchars($user_email); ?></span>
                                </div>
                            </div>
                            <input type="hidden" id="pdfStudentName" name="student_name" value="<?php echo htmlspecialchars($user_name); ?>">
                            <input type="hidden" id="pdfStudentEmail" name="student_email" value="<?php echo htmlspecialchars($user_email); ?>">
                        <?php else: ?>
                            <div class="form-group">
                                <label for="pdfStudentName"><?php echo $lang === 'ar' ? 'اسمك:' : 'Your name:'; ?></label>
                                <input type="text" id="pdfStudentName" name="student_name" required>
                            </div>
                            <div class="form-group">
                                <label for="pdfStudentEmail"><?php echo $lang === 'ar' ? 'بريدك الإلكتروني:' : 'Your email:'; ?></label>
                                <input type="email" id="pdfStudentEmail" name="student_email">
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="pdfFile"><?php echo $lang === 'ar' ? 'ملف الجدول (PDF):' : 'Schedule File (PDF):'; ?></label>
                            <div class="file-upload-area" id="fileUploadArea">
                                <input type="file" id="pdfFile" name="pdf_file" accept=".pdf" required>
                                <div class="file-upload-content">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p><?php echo $lang === 'ar' ? 'انقر هنا لاختيار ملف PDF أو اسحبه وأفلته' : 'Click here to select PDF file or drag and drop'; ?></p>
                                    <small><?php echo $lang === 'ar' ? 'الحد الأقصى: 20 ميجابايت' : 'Maximum size: 20MB'; ?></small>
                                </div>
                                <div class="file-selected" id="fileSelected" style="display: none;">
                                    <i class="fas fa-file-pdf"></i>
                                    <span id="fileName"></span>
                                    <button type="button" class="remove-file" onclick="removeSelectedFile()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="pdfScheduleTitle"><?php echo $lang === 'ar' ? 'عنوان الجدول:' : 'Schedule title:'; ?></label>
                            <input type="text" id="pdfScheduleTitle" name="title" placeholder="<?php echo $lang === 'ar' ? 'مثال: جدولي للفصل الأول' : 'Example: My Fall Semester Schedule'; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="pdfScheduleDescription"><?php echo $lang === 'ar' ? 'وصف الجدول:' : 'Schedule description:'; ?></label>
                            <textarea id="pdfScheduleDescription" name="description" placeholder="<?php echo $lang === 'ar' ? 'اكتب وصفاً مختصراً عن جدولك...' : 'Write a brief description of your schedule...'; ?>"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="pdfTotalHours"><?php echo $lang === 'ar' ? 'إجمالي الساعات:' : 'Total hours:'; ?></label>
                            <input type="number" id="pdfTotalHours" name="total_hours" min="0" max="30" placeholder="<?php echo $lang === 'ar' ? 'مثال: 15' : 'Example: 15'; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="pdfScheduleSemester"><?php echo $lang === 'ar' ? 'الفصل الدراسي:' : 'Academic semester:'; ?></label>
                            <select id="pdfScheduleSemester" name="semester">
                                <option value="Fall 2024"><?php echo $lang === 'ar' ? 'خريف 2024' : 'Fall 2024'; ?></option>
                                <option value="Spring 2025"><?php echo $lang === 'ar' ? 'ربيع 2025' : 'Spring 2025'; ?></option>
                                <option value="Summer 2025"><?php echo $lang === 'ar' ? 'صيف 2025' : 'Summer 2025'; ?></option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" id="uploadPdfBtn">
                            <i class="fas fa-file-upload"></i> <?php echo $lang === 'ar' ? 'رفع ومشاركة الجدول' : 'Upload and Share Schedule'; ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Upload Schedule Tab -->
            <div class="tab-content" id="uploadTab">
                <div class="upload-form">
                    <h3><i class="fas fa-upload"></i> <?php echo $lang === 'ar' ? 'شارك جدولك مع الطلاب الآخرين' : 'Share your schedule with other students'; ?></h3>
                    <form id="uploadScheduleForm">
                        <?php if ($logged_user): ?>
                            <div class="upload-user-info">
                                <div class="user-avatar">
                                    <i class="fas fa-<?php echo $logged_user === 'student' ? 'user-graduate' : 'user-tie'; ?>"></i>
                                </div>
                                <div class="user-details">
                                    <strong><?php echo htmlspecialchars($user_name); ?></strong>
                                    <small><?php echo $logged_user === 'student' ? ($lang === 'ar' ? 'طالب' : 'Student') : ($lang === 'ar' ? 'دكتور' : 'Doctor'); ?></small>
                                    <span class="user-email"><?php echo htmlspecialchars($user_email); ?></span>
                                </div>
                            </div>
                            <input type="hidden" id="studentName" name="student_name" value="<?php echo htmlspecialchars($user_name); ?>">
                            <input type="hidden" id="studentEmail" name="student_email" value="<?php echo htmlspecialchars($user_email); ?>">
                        <?php else: ?>
                            <div class="form-group">
                                <label for="studentName"><?php echo $lang === 'ar' ? 'اسمك:' : 'Your name:'; ?></label>
                                <input type="text" id="studentName" name="student_name" required>
                            </div>
                            <div class="form-group">
                                <label for="studentEmail"><?php echo $lang === 'ar' ? 'بريدك الإلكتروني:' : 'Your email:'; ?></label>
                                <input type="email" id="studentEmail" name="student_email" required>
                            </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="scheduleTitle"><?php echo $lang === 'ar' ? 'عنوان الجدول:' : 'Schedule title:'; ?></label>
                            <input type="text" id="scheduleTitle" name="title" placeholder="<?php echo $lang === 'ar' ? 'مثال: جدولي للفصل الأول' : 'Example: My Fall Semester Schedule'; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="scheduleDescription"><?php echo $lang === 'ar' ? 'وصف الجدول:' : 'Schedule description:'; ?></label>
                            <textarea id="scheduleDescription" name="description" placeholder="<?php echo $lang === 'ar' ? 'اكتب وصفاً مختصراً عن جدولك...' : 'Write a brief description of your schedule...'; ?>"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="scheduleSemester"><?php echo $lang === 'ar' ? 'الفصل الدراسي:' : 'Academic semester:'; ?></label>
                            <select id="scheduleSemester" name="semester">
                                <option value="Fall 2024"><?php echo $lang === 'ar' ? 'خريف 2024' : 'Fall 2024'; ?></option>
                                <option value="Spring 2025"><?php echo $lang === 'ar' ? 'ربيع 2025' : 'Spring 2025'; ?></option>
                                <option value="Summer 2025"><?php echo $lang === 'ar' ? 'صيف 2025' : 'Summer 2025'; ?></option>
                            </select>
                        </div>
                        <div class="schedule-to-upload" id="scheduleToUpload">
                            <p class="upload-hint"><?php echo $lang === 'ar' ? 'قم بإنشاء جدول أولاً، ثم اختر الجدول الذي تريد مشاركته' : 'Create a schedule first, then select the schedule you want to share'; ?></p>
                        </div>
                        <button type="submit" class="btn btn-primary" disabled id="uploadBtn">
                            <i class="fas fa-share-alt"></i> <?php echo $lang === 'ar' ? 'مشاركة الجدول' : 'Share Schedule'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Schedule Details Modal -->
        <div id="scheduleModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="modalTitle"></h3>
                    <span class="close" onclick="closeModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="schedule-info" id="modalScheduleInfo"></div>
                    <div class="rating-section">
                        <h4><i class="fas fa-star"></i> <?php echo $t['rate_schedule']; ?></h4>
                        <div class="rating-form">
                            <div class="stars-rating" id="starsRating">
                                <span class="star" data-rating="1">★</span>
                                <span class="star" data-rating="2">★</span>
                                <span class="star" data-rating="3">★</span>
                                <span class="star" data-rating="4">★</span>
                                <span class="star" data-rating="5">★</span>
                            </div>
                            <div class="rating-inputs">
                                <?php if ($logged_user): ?>
                                    <div class="user-info">
                                        <i class="fas fa-user"></i>
                                        <span><?php echo $lang === 'ar' ? 'مرحباً' : 'Welcome'; ?>, <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
                                    </div>
                                    <input type="hidden" id="ratingName" value="<?php echo htmlspecialchars($user_name); ?>">
                                    <input type="hidden" id="ratingEmail" value="<?php echo htmlspecialchars($user_email); ?>">
                                <?php else: ?>
                                    <input type="text" id="ratingName" placeholder="<?php echo $t['your_name']; ?>" required>
                                    <input type="email" id="ratingEmail" placeholder="<?php echo $t['your_email_optional']; ?>">
                                <?php endif; ?>
                                <textarea id="ratingComment" placeholder="<?php echo $t['your_comment_optional']; ?>"></textarea>
                                <button class="btn btn-primary" onclick="submitRating()">
                                    <i class="fas fa-star"></i> <?php echo $t['submit_rating']; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="comments-section">
                        <h4><i class="fas fa-comments"></i> <?php echo $t['comments_discussion']; ?></h4>
                        <div class="comment-form">
                            <?php if ($logged_user): ?>
                                <div class="chat-user-info">
                                    <div class="user-avatar">
                                        <i class="fas fa-<?php echo $logged_user === 'student' ? 'user-graduate' : 'user-tie'; ?>"></i>
                                    </div>
                                    <div class="user-details">
                                        <strong><?php echo htmlspecialchars($user_name); ?></strong>
                                        <small><?php echo $logged_user === 'student' ? ($lang === 'ar' ? 'طالب' : 'Student') : ($lang === 'ar' ? 'دكتور' : 'Doctor'); ?></small>
                                    </div>
                                </div>
                                <input type="hidden" id="commentName" value="<?php echo htmlspecialchars($user_name); ?>">
                                <input type="hidden" id="commentEmail" value="<?php echo htmlspecialchars($user_email); ?>">
                            <?php else: ?>
                                <input type="text" id="commentName" placeholder="<?php echo $t['your_name']; ?>" required>
                                <input type="email" id="commentEmail" placeholder="<?php echo $lang === 'ar' ? 'بريدك الإلكتروني' : 'Your email'; ?>" required>
                            <?php endif; ?>
                            <div class="comment-input-group">
                                <textarea id="commentText" placeholder="<?php echo $t['write_comment']; ?>"></textarea>
                                <button class="btn btn-success" onclick="addComment()">
                                    <i class="fas fa-paper-plane"></i> <?php echo $t['send']; ?>
                                </button>
                            </div>
                        </div>
                        <div id="commentsContainer" class="comments-container"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- PDF Viewer Modal -->
        <div id="pdfViewerModal" class="pdf-viewer-modal">
            <div class="pdf-viewer-content">
                <div class="pdf-viewer-header">
                    <h3>
                        <i class="fas fa-file-pdf"></i>
                        <span id="pdfViewerTitle"><?php echo $lang === 'ar' ? 'عارض PDF' : 'PDF Viewer'; ?></span>
                    </h3>
                    <button class="pdf-viewer-close" onclick="closePdfViewer()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <iframe id="pdfIframe" class="pdf-iframe" src=""></iframe>
            </div>
        </div>
    </div>

    <script>
        // Store all data
        const coursesData = <?php echo json_encode($courses); ?>;
        const timetableData = <?php echo json_encode($timetable); ?>;
        
        // User authentication data
        const loggedUser = <?php echo json_encode($logged_user); ?>;
        const userId = <?php echo json_encode($user_id); ?>;
        const userName = <?php echo json_encode($user_name); ?>;
        const userEmail = <?php echo json_encode($user_email); ?>;
        
        // Group timetable by course code
        const timetableGrouped = {};
        timetableData.forEach(entry => {
            if (!timetableGrouped[entry.course_code]) {
                timetableGrouped[entry.course_code] = [];
            }
            timetableGrouped[entry.course_code].push(entry);
        });

        let selectedCourses = new Set();

        function toggleCourseSelection(checkbox) {
            const courseCode = checkbox.dataset.courseCode;
            const courseCard = checkbox.closest('.course-card');
            const currentLang = '<?php echo $lang; ?>';
            
            console.log('Toggling course:', courseCode, 'checked:', checkbox.checked);
            
            if (checkbox.checked) {
                // Check if course has available sections
                const availableSections = timetableGrouped[courseCode];
                if (!availableSections || availableSections.length === 0) {
                    // No sections available for this course
                    const message = currentLang === 'ar' ? 
                        `لا توجد شعب متاحة حالياً لمادة ${courseCode}. يرجى اختيار مادة أخرى.` :
                        `No sections are currently available for course ${courseCode}. Please select another course.`;
                    
                    showNotification(message, 'warning');
                    checkbox.checked = false; // Uncheck the checkbox
                    return;
                }
                
                selectedCourses.add(courseCode);
                courseCard.classList.add('selected');
            } else {
                selectedCourses.delete(courseCode);
                courseCard.classList.remove('selected');
            }
            
            console.log('Selected courses now:', Array.from(selectedCourses));
        }

        function parseTimeRange(timeRange) {
            if (!timeRange) return null;
            
            // Handle Arabic AM/PM
            timeRange = timeRange.replace(/ص/g, 'AM').replace(/م/g, 'PM');
            
            const parts = timeRange.split('-');
            if (parts.length !== 2) return null;
            
            const startTime = parseTime(parts[0].trim());
            const endTime = parseTime(parts[1].trim());
            
            return startTime && endTime ? { start: startTime, end: endTime } : null;
        }

        function parseTime(timeStr) {
            // Handle both Arabic and English AM/PM
            timeStr = timeStr.replace(/ص/g, 'AM').replace(/م/g, 'PM');
            
            const match = timeStr.match(/(\d{1,2}):(\d{2})\s*(AM|PM)?/i);
            if (!match) return null;
            
            let hours = parseInt(match[1]);
            const minutes = parseInt(match[2]);
            const ampm = match[3];
            
            if (ampm) {
                if (ampm.toUpperCase() === 'PM' && hours !== 12) hours += 12;
                if (ampm.toUpperCase() === 'AM' && hours === 12) hours = 0;
            }
            
            return hours * 60 + minutes; // Return minutes from midnight
        }

        function parseDays(daysStr) {
            if (!daysStr) return [];
            return daysStr.trim().split(/\s+/);
        }

        function hasTimeConflict(section1, section2) {
            const time1 = parseTimeRange(section1.time_range);
            const time2 = parseTimeRange(section2.time_range);
            
            if (!time1 || !time2) return false;
            
            const days1 = parseDays(section1.days);
            const days2 = parseDays(section2.days);
            
            // Check if they share any days
            const sharedDays = days1.some(day => days2.includes(day));
            if (!sharedDays) return false;
            
            // Check time overlap
            return !(time1.end <= time2.start || time2.end <= time1.start);
        }

        function generateScheduleCombinations(selectedCoursesList, maxSubjects, maxResults = 50) {
            const combinations = [];
            const dayPreference = document.getElementById('dayPreference').value;
            const timePreference = document.getElementById('timePreference').value;
            
            // Limit to maxSubjects courses
            const coursesToProcess = selectedCoursesList.slice(0, maxSubjects);
            
            function backtrack(index, currentSchedule, usedCourses) {
                // Stop if we have enough results
                if (combinations.length >= maxResults) {
                    return;
                }
                
                if (index === coursesToProcess.length) {
                    if (currentSchedule.length > 0) {
                        combinations.push([...currentSchedule]);
                    }
                    return;
                }
                
                const courseCode = coursesToProcess[index];
                let sections = timetableGrouped[courseCode] || [];
                
                // Apply day and time filters to sections
                sections = filterSections(sections, dayPreference, timePreference);
                
                // Try each section of this course
                for (const section of sections) {
                    // Check for conflicts with current schedule
                    let hasConflict = false;
                    for (const scheduledSection of currentSchedule) {
                        if (hasTimeConflict(section, scheduledSection)) {
                            hasConflict = true;
                            break;
                        }
                    }
                    
                    if (!hasConflict) {
                        currentSchedule.push(section);
                        usedCourses.add(courseCode);
                        backtrack(index + 1, currentSchedule, usedCourses);
                        currentSchedule.pop();
                        usedCourses.delete(courseCode);
                    }
                }
                
                // Also try skipping this course (if we have enough courses already)
                if (currentSchedule.length >= Math.min(maxSubjects - (coursesToProcess.length - index - 1), maxSubjects)) {
                    backtrack(index + 1, currentSchedule, usedCourses);
                }
            }
            
            backtrack(0, [], new Set());
            return combinations;
        }

        function filterSections(sections, dayPreference, timePreference) {
            return sections.filter(section => {
                // Apply day filter
                if (!matchesDayPreference(section, dayPreference)) {
                    return false;
                }
                
                // Apply time filter
                if (!matchesTimePreference(section, timePreference)) {
                    return false;
                }
                
                return true;
            });
        }

        function matchesDayPreference(section, dayPreference) {
            if (dayPreference === 'all') return true;
            
            const days = parseDays(section.days);
            
            switch (dayPreference) {
                case 'mwf': // ح ث خ only
                    return days.every(day => ['ح', 'ث', 'خ'].includes(day));
                    
                case 'tr': // ن ر only
                    return days.every(day => ['ن', 'ر'].includes(day));
                    
                case 'mwf_tr': // Prefer ح ث خ or ن ر patterns
                    const isMWF = days.every(day => ['ح', 'ث', 'خ'].includes(day));
                    const isTR = days.every(day => ['ن', 'ر'].includes(day));
                    return isMWF || isTR;
                    
                default:
                    return true;
            }
        }

        function matchesTimePreference(section, timePreference) {
            if (timePreference === 'all') return true;
            
            const timeRange = parseTimeRange(section.time_range);
            if (!timeRange) return true; // If we can't parse time, include it
            
            const startHour = Math.floor(timeRange.start / 60);
            
            switch (timePreference) {
                case 'morning': // 8 AM - 12 PM
                    return startHour >= 8 && startHour < 12;
                    
                case 'afternoon': // 12 PM - 4 PM
                    return startHour >= 12 && startHour < 16;
                    
                case 'early': // 8 AM - 10 AM
                    return startHour >= 8 && startHour < 10;
                    
                default:
                    return true;
            }
        }

        function generateSchedules() {
            console.log('Generate schedules called');
            console.log('Selected courses:', selectedCourses);
            
            if (selectedCourses.size === 0) {
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 
                    'يرجى اختيار مادة واحدة على الأقل' :
                    'Please select at least one course';
                alert(message);
                return;
            }
            
            const maxSubjects = parseInt(document.getElementById('maxSubjects').value);
            const maxResults = parseInt(document.getElementById('maxResults').value);
            const selectedCoursesList = Array.from(selectedCourses);
            
            console.log('Max subjects:', maxSubjects);
            console.log('Max results:', maxResults);
            console.log('Selected courses list:', selectedCoursesList);
            
            // Show loading
            document.getElementById('resultsSection').style.display = 'block';
            document.getElementById('schedulesContainer').innerHTML = `
                <div class="loading">
                    <i class="fas fa-spinner"></i>
                    <p>جاري إنشاء الجداول...</p>
                </div>
            `;
            
            // Smooth scroll to results section
            setTimeout(() => {
                document.getElementById('resultsSection').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }, 100);
            
            // Generate combinations with a small delay to show loading
            setTimeout(() => {
                try {
                    console.log('Starting schedule generation...');
                    const combinations = generateScheduleCombinations(selectedCoursesList, maxSubjects, maxResults);
                    console.log('Generated combinations:', combinations.length);
                    displaySchedules(combinations);
                } catch (error) {
                    console.error('Error generating schedules:', error);
                    document.getElementById('schedulesContainer').innerHTML = `
                        <div class="no-results">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h3>حدث خطأ</h3>
                            <p>حدث خطأ أثناء إنشاء الجداول. يرجى المحاولة مرة أخرى.</p>
                        </div>
                    `;
                }
            }, 500);
        }

        function displaySchedules(schedules) {
            const container = document.getElementById('schedulesContainer');
            const resultsCount = document.getElementById('resultsCount');
            
            // Store schedules globally for PDF export
            window.currentSchedules = schedules;
            
            resultsCount.textContent = `${schedules.length} جدول`;
            
            if (schedules.length === 0) {
                container.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-calendar-times"></i>
                        <h3>لا توجد جداول متاحة</h3>
                        <p>لا يمكن إنشاء جداول بدون تعارض للمواد المختارة. جرب تقليل عدد المواد أو اختيار مواد أخرى.</p>
                    </div>
                `;
                return;
            }
            
            // Sort schedules
            const sortBy = document.getElementById('sortBy').value;
            schedules.sort((a, b) => {
                if (sortBy === 'hours') {
                    const hoursA = a.reduce((sum, section) => sum + (section.hours || 3), 0);
                    const hoursB = b.reduce((sum, section) => sum + (section.hours || 3), 0);
                    return hoursB - hoursA;
                } else if (sortBy === 'time') {
                    const earliestA = Math.min(...a.map(s => parseTimeRange(s.time_range)?.start || 999));
                    const earliestB = Math.min(...b.map(s => parseTimeRange(s.time_range)?.start || 999));
                    return earliestA - earliestB;
                } else if (sortBy === 'compactness') {
                    // Sort by how compact the schedule is (fewer days, closer times)
                    const compactnessA = calculateCompactness(a);
                    const compactnessB = calculateCompactness(b);
                    return compactnessB - compactnessA; // Higher compactness first
                }
                return 0;
            });
            
            container.innerHTML = schedules.map((schedule, index) => {
                const totalHours = schedule.reduce((sum, section) => sum + (section.hours || 3), 0);
                
                return `
                    <div class="schedule-card">
                        <div class="schedule-header">
                            <div class="schedule-title">الجدول ${index + 1}</div>
                            <div class="total-hours">${totalHours} ساعة</div>
                        </div>
                        
                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th>المادة</th>
                                    <th>الشعبة</th>
                                    <th>الوقت</th>
                                    <th>الأيام</th>
                                    <th>القاعة</th>
                                    <th>المدرس</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${schedule.map(section => `
                                    <tr>
                                        <td class="course-cell">${section.course_name}</td>
                                        <td>${section.section}</td>
                                        <td class="time-slot">${section.time_range || 'غير محدد'}</td>
                                        <td class="section-days">${section.days || 'غير محدد'}</td>
                                        <td>${section.room || 'غير محدد'}</td>
                                        <td>${section.instructor || 'غير محدد'}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                        
                        <div class="schedule-actions">
                            <button class="btn btn-success" onclick="saveScheduleAsPDF(${index})">
                                <i class="fas fa-file-pdf"></i> حفظ كـ PDF
                            </button>
                            <button class="btn btn-primary" onclick="saveSchedule(${index})">
                                <i class="fas fa-save"></i> حفظ الجدول
                            </button>
                            <button class="btn btn-secondary" onclick="selectScheduleForSharing(${index})">
                                <i class="fas fa-share-alt"></i> مشاركة الجدول
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function calculateCompactness(schedule) {
            // Calculate how compact a schedule is
            let compactness = 0;
            
            // Get all unique days
            const allDays = new Set();
            schedule.forEach(section => {
                const days = parseDays(section.days);
                days.forEach(day => allDays.add(day));
            });
            
            // Fewer days = more compact
            compactness += (7 - allDays.size) * 10;
            
            // Calculate time spread (smaller spread = more compact)
            const times = schedule.map(section => {
                const timeRange = parseTimeRange(section.time_range);
                return timeRange ? timeRange.start : 0;
            }).filter(time => time > 0);
            
            if (times.length > 1) {
                const minTime = Math.min(...times);
                const maxTime = Math.max(...times);
                const spread = maxTime - minTime;
                compactness += Math.max(0, 480 - spread) / 10; // 480 minutes = 8 hours
            }
            
            return compactness;
        }

        function saveSchedule(scheduleIndex) {
            // This would typically save to database or local storage
            alert(`تم حفظ الجدول ${scheduleIndex + 1} بنجاح!`);
        }

        function saveScheduleAsPDF(scheduleIndex) {
            try {
                // Get the schedule data
                const schedules = window.currentSchedules || [];
                if (!schedules[scheduleIndex]) {
                    alert('خطأ: لم يتم العثور على بيانات الجدول');
                    return;
                }

                const schedule = schedules[scheduleIndex];
                const totalHours = schedule.reduce((sum, section) => sum + (section.hours || 3), 0);

                // Create a temporary container for PDF content
                const tempContainer = document.createElement('div');
                tempContainer.style.cssText = `
                    position: absolute;
                    top: -9999px;
                    left: -9999px;
                    width: 1200px;
                    background: white;
                    padding: 40px;
                    font-family: 'Arial', sans-serif;
                    direction: rtl;
                    text-align: right;
                `;

                // Create PDF content with proper Arabic support
                tempContainer.innerHTML = `
                    <div style="text-align: center; margin-bottom: 30px;">
                        <h1 style="color: #667eea; font-size: 28px; margin-bottom: 10px;">ZU SmartCampus Suite</h1>
                        <h2 style="color: #333; font-size: 22px; margin-bottom: 10px;">الجدول الدراسي ${scheduleIndex + 1}</h2>
                        <p style="color: #666; font-size: 16px;">إجمالي الساعات: ${totalHours} ساعة</p>
                        <p style="color: #666; font-size: 14px;">تاريخ الإنشاء: ${new Date().toLocaleDateString('ar-SA')}</p>
                    </div>
                    
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 14px;">
                        <thead>
                            <tr style="background: #667eea; color: white;">
                                <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">المادة</th>
                                <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">الشعبة</th>
                                <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">الوقت</th>
                                <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">الأيام</th>
                                <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">القاعة</th>
                                <th style="padding: 12px; border: 1px solid #ddd; text-align: center;">المدرس</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${schedule.map((section, index) => `
                                <tr style="background: ${index % 2 === 0 ? '#f8f9fa' : 'white'};">
                                    <td style="padding: 10px; border: 1px solid #ddd; text-align: center;">${section.course_name || section.course_code || 'غير محدد'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd; text-align: center;">${section.section || 'غير محدد'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd; text-align: center;">${section.time_range || 'غير محدد'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd; text-align: center;">${section.days || 'غير محدد'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd; text-align: center;">${section.room || 'غير محدد'}</td>
                                    <td style="padding: 10px; border: 1px solid #ddd; text-align: center;">${section.instructor || 'غير محدد'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 40px;">
                        <h3 style="color: #4ecdc4; font-size: 20px; margin-bottom: 20px; text-align: center;">الجدول الأسبوعي</h3>
                        ${generateWeeklyScheduleHTML(schedule)}
                    </div>
                    
                    <div style="margin-top: 30px; text-align: center; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 15px;">
                        <p>تم إنشاؤه بواسطة ZU SmartCampus Suite - منشئ الجداول الدراسية</p>
                        <p>الصفحة 1 من 1</p>
                    </div>
                `;

                document.body.appendChild(tempContainer);

                // Show loading notification
                showNotification('جاري إنشاء ملف PDF...', 'info');

                // Use html2canvas to capture the content
                html2canvas(tempContainer, {
                    scale: 2,
                    useCORS: true,
                    allowTaint: true,
                    backgroundColor: '#ffffff',
                    width: 1200,
                    height: tempContainer.scrollHeight
                }).then(canvas => {
                    // Remove temporary container
                    document.body.removeChild(tempContainer);

                    // Initialize jsPDF
                    const { jsPDF } = window.jspdf;
                    const doc = new jsPDF({
                        orientation: 'portrait',
                        unit: 'mm',
                        format: 'a4'
                    });

                    // Calculate dimensions
                    const imgWidth = 210; // A4 width in mm
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;
                    
                    // Add image to PDF
                    const imgData = canvas.toDataURL('image/png');
                    
                    if (imgHeight <= 297) { // Single page
                        doc.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
                    } else { // Multiple pages
                        let position = 0;
                        const pageHeight = 297; // A4 height in mm
                        
                        while (position < imgHeight) {
                            if (position > 0) {
                                doc.addPage();
                            }
                            
                            doc.addImage(imgData, 'PNG', 0, -position, imgWidth, imgHeight);
                            position += pageHeight;
                        }
                    }

                    // Generate filename with timestamp
                    const timestamp = new Date().toISOString().slice(0, 19).replace(/:/g, '-');
                    const filename = `Schedule-${scheduleIndex + 1}-${timestamp}.pdf`;

                    // Save the PDF
                    doc.save(filename);

                    // Show success message
                    showNotification('تم حفظ الجدول كملف PDF بنجاح!', 'success');

                }).catch(error => {
                    // Remove temporary container on error
                    if (document.body.contains(tempContainer)) {
                        document.body.removeChild(tempContainer);
                    }
                    console.error('Error generating PDF:', error);
                    showNotification('حدث خطأ أثناء إنشاء ملف PDF. يرجى المحاولة مرة أخرى.', 'error');
                });

            } catch (error) {
                console.error('Error generating PDF:', error);
                showNotification('حدث خطأ أثناء إنشاء ملف PDF. يرجى المحاولة مرة أخرى.', 'error');
            }
        }

        function generateWeeklyScheduleHTML(schedule) {
            const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            const dayMapping = {
                'ح': 'الأحد',
                'ن': 'الاثنين', 
                'ث': 'الثلاثاء',
                'ر': 'الأربعاء',
                'خ': 'الخميس',
                'ج': 'الجمعة',
                'س': 'السبت'
            };

            // Get all unique time slots
            const timeSlots = [...new Set(schedule.map(s => s.time_range).filter(t => t))].sort();
            
            if (timeSlots.length === 0) {
                return '<p style="text-align: center; color: #666;">لا توجد أوقات محددة</p>';
            }

            let html = `
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                    <thead>
                        <tr style="background: #4ecdc4; color: white;">
                            <th style="padding: 10px; border: 1px solid #ddd; text-align: center;">الوقت</th>
                            ${days.map(day => `<th style="padding: 10px; border: 1px solid #ddd; text-align: center;">${day}</th>`).join('')}
                        </tr>
                    </thead>
                    <tbody>
            `;

            timeSlots.forEach(timeSlot => {
                html += `<tr>`;
                html += `<td style="padding: 8px; border: 1px solid #ddd; text-align: center; background: #f0f0f0; font-weight: bold;">${timeSlot}</td>`;
                
                days.forEach(day => {
                    const dayCode = Object.keys(dayMapping).find(key => dayMapping[key] === day);
                    const courseInSlot = schedule.find(section => 
                        section.time_range === timeSlot && 
                        section.days && section.days.includes(dayCode)
                    );
                    
                    if (courseInSlot) {
                        html += `<td style="padding: 8px; border: 1px solid #ddd; text-align: center; background: #e8f5e8;">
                            <strong>${courseInSlot.course_name || courseInSlot.course_code}</strong><br>
                            <small>(${courseInSlot.section})</small>
                        </td>`;
                    } else {
                        html += `<td style="padding: 8px; border: 1px solid #ddd; text-align: center;">-</td>`;
                    }
                });
                
                html += `</tr>`;
            });

            html += `</tbody></table>`;
            return html;
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 10px;
                color: white;
                font-weight: 600;
                z-index: 10001;
                animation: slideInRight 0.3s ease;
                max-width: 350px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            `;
            
            if (type === 'success') {
                notification.style.background = 'linear-gradient(45deg, #2ecc71, #27ae60)';
            } else if (type === 'error') {
                notification.style.background = 'linear-gradient(45deg, #e74c3c, #c0392b)';
            } else if (type === 'warning') {
                notification.style.background = 'linear-gradient(45deg, #f39c12, #e67e22)';
            } else {
                notification.style.background = 'linear-gradient(45deg, #3498db, #2980b9)';
            }
            
            const iconMap = {
                'success': 'check-circle',
                'error': 'exclamation-circle',
                'warning': 'exclamation-triangle',
                'info': 'info-circle'
            };
            
            notification.innerHTML = `<i class="fas fa-${iconMap[type] || 'info-circle'}"></i> ${message}`;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 4000);
        }

        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Scroll to rating section
        function scrollToRatingSection() {
            const ratingSection = document.getElementById('sharingSection');
            if (ratingSection) {
                ratingSection.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Switch to browse tab automatically
                setTimeout(() => {
                    const browseTab = document.querySelector('.tab-btn:first-child');
                    if (browseTab && !browseTab.classList.contains('active')) {
                        browseTab.click();
                    }
                }, 500);
                
                // Show notification
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 
                    'مرحباً بك في قسم تقييم الجداول! يمكنك تصفح وتقييم الجداول المشتركة' :
                    'Welcome to the Schedule Rating section! You can browse and rate shared schedules';
                showNotification(message, 'success');
            }
        }

        // Language switching function
        function switchLanguage(lang) {
            const currentUrl = new URL(window.location);
            currentUrl.searchParams.set('lang', lang);
            window.location.href = currentUrl.toString();
        }

        // Schedule sharing and rating functionality
        let currentScheduleId = null;
        let selectedRating = 0;
        let currentPage = 1;
        let selectedScheduleForUpload = null;

        // Tab switching
        function switchTab(tabName) {
            // Remove active class from all tabs and content
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            // Add active class to selected tab and content
            event.target.classList.add('active');
            document.getElementById(tabName + 'Tab').classList.add('active');
            
            // Load data based on tab
            if (tabName === 'browse') {
                loadSharedSchedules();
            } else if (tabName === 'mySchedules') {
                loadMySchedules();
            }
        }

        // Load shared schedules
        async function loadSharedSchedules(page = 1) {
            try {
                const sortBy = document.getElementById('sortFilter').value;
                const url = `schedule_sharing_api.php?action=get_schedules&page=${page}&sort=${sortBy}&order=DESC`;
                console.log('Loading schedules from:', url);
                
                const response = await fetch(url);
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('API Response:', result);
                
                if (result.success) {
                    displaySharedSchedules(result.data);
                    displayPagination(result.pagination);
                } else {
                    console.error('API Error:', result.message);
                    showNotification('خطأ في تحميل الجداول: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Error loading schedules:', error);
                showNotification('حدث خطأ في تحميل الجداول: ' + error.message, 'error');
            }
        }

        // Display shared schedules
        function displaySharedSchedules(schedules) {
            const container = document.getElementById('sharedSchedulesContainer');
            
            if (schedules.length === 0) {
                container.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-calendar-times"></i>
                        <h3>لا توجد جداول مشتركة</h3>
                        <p>كن أول من يشارك جدوله مع الطلاب الآخرين!</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = schedules.map(schedule => {
                const rating = parseFloat(schedule.average_rating) || 0;
                const stars = generateStarsDisplay(rating);
                
                return `
                    <div class="shared-schedule-card" onclick="openScheduleModal(${schedule.id})">
                        <div class="schedule-card-header">
                            <div>
                                <div class="schedule-card-title">${schedule.title}</div>
                                <div class="schedule-card-author">بواسطة: ${schedule.student_name}</div>
                            </div>
                            <div class="schedule-rating">
                                <div class="rating-stars">${stars}</div>
                                <div class="rating-text">(${schedule.total_ratings})</div>
                            </div>
                        </div>
                        <div class="schedule-stats">
                            <div class="stat-item">
                                <i class="fas fa-clock"></i>
                                <span>${schedule.total_hours} ساعة</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-eye"></i>
                                <span>${schedule.view_count} مشاهدة</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-comments"></i>
                                <span>${schedule.total_comments} تعليق</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-calendar"></i>
                                <span>${schedule.semester}</span>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Generate stars display
        function generateStarsDisplay(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= rating) {
                    stars += '★';
                } else if (i - 0.5 <= rating) {
                    stars += '☆';
                } else {
                    stars += '☆';
                }
            }
            return stars;
        }

        // Display pagination
        function displayPagination(pagination) {
            const container = document.getElementById('schedulePagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '';
            
            // Previous button
            if (pagination.current_page > 1) {
                html += `<button onclick="loadSharedSchedules(${pagination.current_page - 1})">السابق</button>`;
            }
            
            // Page numbers
            for (let i = 1; i <= pagination.total_pages; i++) {
                const active = i === pagination.current_page ? 'active' : '';
                html += `<button class="${active}" onclick="loadSharedSchedules(${i})">${i}</button>`;
            }
            
            // Next button
            if (pagination.current_page < pagination.total_pages) {
                html += `<button onclick="loadSharedSchedules(${pagination.current_page + 1})">التالي</button>`;
            }
            
            container.innerHTML = html;
        }

        // Search schedules
        function searchSchedules() {
            // Implement search functionality
            loadSharedSchedules(1);
        }

        // Open schedule modal
        async function openScheduleModal(scheduleId) {
            currentScheduleId = scheduleId;
            
            try {
                const response = await fetch(`schedule_sharing_api.php?action=get_schedule_details&schedule_id=${scheduleId}`);
                const result = await response.json();
                
                if (result.success) {
                    displayScheduleModal(result.data);
                    loadComments(scheduleId);
                    loadUserRating(scheduleId); // Load user's existing rating
                } else {
                    const currentLang = '<?php echo $lang; ?>';
                    const errorPrefix = currentLang === 'ar' ? 'خطأ في تحميل تفاصيل الجدول: ' : 'Error loading schedule details: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error loading schedule details:', error);
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'حدث خطأ في تحميل تفاصيل الجدول' : 'An error occurred while loading schedule details';
                showNotification(message, 'error');
            }
            
            document.getElementById('scheduleModal').style.display = 'block';
        }
        
        function displayScheduleModal(schedule) {
            console.log('Displaying schedule modal with data:', schedule);
            
            document.getElementById('modalTitle').textContent = schedule.title;
            
            const scheduleInfo = document.getElementById('modalScheduleInfo');
            const rating = parseFloat(schedule.average_rating) || 0;
            const stars = generateStarsDisplay(rating);
            const currentLang = '<?php echo $lang; ?>';
            
            // Parse schedule data if it's a string
            let scheduleData = schedule.schedule_data;
            if (typeof scheduleData === 'string') {
                try {
                    scheduleData = JSON.parse(scheduleData);
                } catch (e) {
                    console.error('Error parsing schedule data:', e);
                    scheduleData = null;
                }
            }
            
            console.log('Parsed schedule data:', scheduleData);
            
            // Handle different schedule types
            let courses = [];
            let isPdfSchedule = schedule.schedule_type === 'pdf_upload';
            
            if (!isPdfSchedule && scheduleData) {
                if (Array.isArray(scheduleData)) {
                    courses = scheduleData;
                } else if (scheduleData.courses && Array.isArray(scheduleData.courses)) {
                    courses = scheduleData.courses;
                } else if (Array.isArray(scheduleData.schedule)) {
                    courses = scheduleData.schedule;
                }
            }
            
            console.log('Extracted courses:', courses);
            
            // Create translations object for JavaScript
            const translations = {
                ar: {
                    schedule_info: 'معلومات الجدول',
                    author: 'المؤلف:',
                    semester: 'الفصل الدراسي:',
                    total_hours: 'إجمالي الساعات:',
                    rating: 'التقييم:',
                    views: 'المشاهدات:',
                    description: 'الوصف:',
                    schedule_details: 'تفاصيل الجدول',
                    course: 'المادة',
                    section: 'الشعبة',
                    time: 'الوقت',
                    days: 'الأيام',
                    room: 'القاعة',
                    instructor: 'المدرس',
                    no_schedule_data: 'لا توجد بيانات للجدول',
                    hours: 'ساعة',
                    ratings: 'تقييم',
                    not_specified: 'غير محدد'
                },
                en: {
                    schedule_info: 'Schedule Information',
                    author: 'Author:',
                    semester: 'Semester:',
                    total_hours: 'Total Hours:',
                    rating: 'Rating:',
                    views: 'Views:',
                    description: 'Description:',
                    schedule_details: 'Schedule Details',
                    course: 'Course',
                    section: 'Section',
                    time: 'Time',
                    days: 'Days',
                    room: 'Room',
                    instructor: 'Instructor',
                    no_schedule_data: 'No schedule data available',
                    hours: 'hours',
                    ratings: 'ratings',
                    not_specified: 'Not specified'
                }
            };
            
            const t = translations[currentLang] || translations.ar;
            
            scheduleInfo.innerHTML = `
                <div style="margin-bottom: 20px;">
                    <h4>${t.schedule_info}</h4>
                    <p><strong>${t.author}</strong> ${schedule.student_name}</p>
                    <p><strong>${t.semester}</strong> ${schedule.semester}</p>
                    <p><strong>${t.total_hours}</strong> ${schedule.total_hours} ${t.hours}</p>
                    <p><strong>${t.rating}</strong> ${stars} (${rating.toFixed(1)}/5 - ${schedule.total_ratings} ${t.ratings})</p>
                    <p><strong>${t.views}</strong> ${schedule.view_count}</p>
                    ${schedule.description ? `<p><strong>${t.description}</strong> ${schedule.description}</p>` : ''}
                </div>
                
                <div class="schedule-content-container">
                    <h4>${t.schedule_details}</h4>
                    ${isPdfSchedule ? `
                        <div class="pdf-schedule-container">
                            <div class="pdf-info">
                                <i class="fas fa-file-pdf"></i>
                                <div class="pdf-details">
                                    <h5>${currentLang === 'ar' ? 'جدول PDF' : 'PDF Schedule'}</h5>
                                    <p>${currentLang === 'ar' ? 'يمكنك تحميل الملف لعرض تفاصيل الجدول' : 'You can download the file to view schedule details'}</p>
                                </div>
                            </div>
                            <div class="pdf-actions">
                                <a href="${schedule.pdf_file_path}" target="_blank" class="btn btn-primary pdf-btn">
                                    <i class="fas fa-download"></i> ${currentLang === 'ar' ? 'تحميل PDF' : 'Download PDF'}
                                </a>
                                <button class="btn btn-info pdf-btn" onclick="viewPdfInModal('${schedule.pdf_file_path}')">
                                    <i class="fas fa-eye"></i> ${currentLang === 'ar' ? 'عرض PDF' : 'View PDF'}
                                </button>
                            </div>
                        </div>
                    ` : `
                        <table class="schedule-table">
                            <thead>
                                <tr>
                                    <th>${t.course}</th>
                                    <th>${t.section}</th>
                                    <th>${t.time}</th>
                                    <th>${t.days}</th>
                                    <th>${t.room}</th>
                                    <th>${t.instructor}</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${courses && courses.length > 0 ? courses.map(course => `
                                    <tr>
                                        <td class="course-cell">${course.course_name || course.course_code || course.name || t.not_specified}</td>
                                        <td>${course.section || course.section_number || t.not_specified}</td>
                                        <td class="time-slot">${course.time_range || course.time || (course.start_time && course.end_time ? course.start_time + '-' + course.end_time : t.not_specified)}</td>
                                        <td class="section-days">${course.days || course.day || t.not_specified}</td>
                                        <td>${course.room || course.classroom || t.not_specified}</td>
                                        <td>${course.instructor || course.teacher || t.not_specified}</td>
                                    </tr>
                                `).join('') : `<tr><td colspan="6" style="text-align: center; padding: 20px; color: #999;">${t.no_schedule_data}</td></tr>`}
                            </tbody>
                        </table>
                    `}
                </div>
            `;
            
            // Reset rating form (will be populated by loadUserRating if user has existing rating)
            selectedRating = 0;
            document.querySelectorAll('.star').forEach(star => star.classList.remove('active'));
            
            // Re-initialize star event listeners
            setTimeout(() => {
                initializeStars();
            }, 100);
            
            if (!loggedUser) {
                document.getElementById('ratingName').value = '';
                document.getElementById('ratingEmail').value = '';
            }
            document.getElementById('ratingComment').value = '';
            document.getElementById('ratingComment').value = '';
            
            // Reset comment form
            document.getElementById('commentName').value = '';
            document.getElementById('commentEmail').value = '';
            document.getElementById('commentText').value = '';
            
            document.getElementById('scheduleModal').style.display = 'block';
        }

        // Close modal
        function closeModal() {
            document.getElementById('scheduleModal').style.display = 'none';
            currentScheduleId = null;
        }

        // Star rating functionality
        function initializeStars() {
            const stars = document.querySelectorAll('.star');
            
            // Remove existing event listeners by cloning and replacing
            stars.forEach(star => {
                const newStar = star.cloneNode(true);
                star.parentNode.replaceChild(newStar, star);
            });
            
            // Get the new stars after replacement
            const newStars = document.querySelectorAll('.star');
            
            newStars.forEach(star => {
                star.addEventListener('click', function() {
                    selectedRating = parseInt(this.dataset.rating);
                    updateStarsDisplay();
                });
                
                star.addEventListener('mouseover', function() {
                    const rating = parseInt(this.dataset.rating);
                    highlightStars(rating);
                });
            });
            
            const starsContainer = document.getElementById('starsRating');
            if (starsContainer) {
                starsContainer.addEventListener('mouseleave', function() {
                    updateStarsDisplay();
                });
            }
        }

        // Initialize stars on page load
        document.addEventListener('DOMContentLoaded', function() {
            initializeStars();
        });

        function highlightStars(rating) {
            const stars = document.querySelectorAll('.star');
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }

        function updateStarsDisplay() {
            highlightStars(selectedRating);
        }

        // Submit rating
        async function submitRating() {
            if (!currentScheduleId) {
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'خطأ: لم يتم تحديد الجدول' : 'Error: Schedule not selected';
                showNotification(message, 'error');
                return;
            }
            
            if (selectedRating === 0) {
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'يرجى اختيار تقييم من 1 إلى 5 نجوم' : 'Please select a rating from 1 to 5 stars';
                showNotification(message, 'error');
                return;
            }
            
            // Comment is optional - no validation needed for comment field
            
            let name, email;
            const comment = document.getElementById('ratingComment').value.trim();
            
            // For logged-in users, use their data; for anonymous users, get from form
            if (loggedUser) {
                name = userName;
                email = userEmail;
            } else {
                name = document.getElementById('ratingName').value.trim();
                email = document.getElementById('ratingEmail').value.trim();
                
                if (!name) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'يرجى إدخال الاسم' : 'Please enter your name';
                    showNotification(message, 'error');
                    return;
                }
            }
            
            try {
                const formData = new FormData();
                formData.append('action', 'rate_schedule');
                formData.append('schedule_id', currentScheduleId);
                formData.append('student_id', userId || 0);
                formData.append('student_name', name);
                formData.append('student_email', email);
                formData.append('rating', selectedRating);
                formData.append('comment', comment);
                
                const response = await fetch('schedule_sharing_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'تم إرسال التقييم بنجاح!' : 'Rating submitted successfully!';
                    showNotification(message, 'success');
                    // Refresh the modal data
                    openScheduleModal(currentScheduleId);
                } else {
                    const currentLang = '<?php echo $lang; ?>';
                    const errorPrefix = currentLang === 'ar' ? 'خطأ في إرسال التقييم: ' : 'Error submitting rating: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error submitting rating:', error);
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'حدث خطأ في إرسال التقييم' : 'An error occurred while submitting the rating';
                showNotification(message, 'error');
            }
        }

        // Add comment
        async function addComment() {
            if (!currentScheduleId) {
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'خطأ: لم يتم تحديد الجدول' : 'Error: Schedule not selected';
                showNotification(message, 'error');
                return;
            }
            
            let name, email;
            const comment = document.getElementById('commentText').value.trim();
            
            // For logged-in users, use their data; for anonymous users, get from form
            if (loggedUser) {
                // Use logged-in user data
                name = userName;
                email = userEmail;
                
                // Only comment text is required for logged-in users
                if (!comment) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'يرجى إدخال تعليقك' : 'Please enter your comment';
                    showNotification(message, 'error');
                    return;
                }
            } else {
                // Get data from form fields for anonymous users
                name = document.getElementById('commentName').value.trim();
                email = document.getElementById('commentEmail').value.trim();
                
                // All fields required for anonymous users
                if (!name || !email || !comment) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'يرجى إدخال جميع البيانات المطلوبة' : 'Please enter all required information';
                    showNotification(message, 'error');
                    return;
                }
            }
            
            try {
                const formData = new FormData();
                formData.append('action', 'add_comment');
                formData.append('schedule_id', currentScheduleId);
                formData.append('student_id', userId || 0);
                formData.append('student_name', name);
                formData.append('student_email', email);
                formData.append('comment', comment);
                
                const response = await fetch('schedule_sharing_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'تم إضافة التعليق بنجاح!' : 'Comment added successfully!';
                    showNotification(message, 'success');
                    document.getElementById('commentText').value = '';
                    loadComments(currentScheduleId);
                } else {
                    const currentLang = '<?php echo $lang; ?>';
                    const errorPrefix = currentLang === 'ar' ? 'خطأ في إضافة التعليق: ' : 'Error adding comment: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error adding comment:', error);
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'حدث خطأ في إضافة التعليق' : 'An error occurred while adding the comment';
                showNotification(message, 'error');
            }
        }

        // Load comments
        async function loadComments(scheduleId) {
            try {
                const response = await fetch(`schedule_sharing_api.php?action=get_comments&schedule_id=${scheduleId}`);
                const result = await response.json();
                
                if (result.success) {
                    displayComments(result.data);
                } else {
                    console.error('Error loading comments:', result.message);
                }
            } catch (error) {
                console.error('Error loading comments:', error);
            }
        }

        // Display comments
        function displayComments(comments) {
            const container = document.getElementById('commentsContainer');
            const currentLang = '<?php echo $lang; ?>';
            
            if (comments.length === 0) {
                const message = currentLang === 'ar' ? 'لا توجد تعليقات بعد. كن أول من يعلق!' : 'No comments yet. Be the first to comment!';
                container.innerHTML = `<p style="text-align: center; color: #666; padding: 20px;">${message}</p>`;
                return;
            }
            
            container.innerHTML = comments.map(comment => {
                const date = new Date(comment.created_at).toLocaleDateString(currentLang === 'ar' ? 'ar-SA' : 'en-US');
                const isCurrentUser = loggedUser && comment.student_name === userName;
                const userClass = isCurrentUser ? 'current-user' : '';
                
                return `
                    <div class="comment-item ${userClass}">
                        <div class="comment-header">
                            <div class="comment-author">
                                ${isCurrentUser ? '<i class="fas fa-user-check"></i> ' : ''}
                                ${comment.student_name}
                                ${isCurrentUser ? ` <small>(${currentLang === 'ar' ? 'أنت' : 'You'})</small>` : ''}
                            </div>
                            <div class="comment-date">${date}</div>
                        </div>
                        <div class="comment-text">${comment.comment}</div>
                    </div>
                `;
            }).join('');
        }

        // Upload schedule functionality
        document.addEventListener('DOMContentLoaded', function() {
            const uploadForm = document.getElementById('uploadScheduleForm');
            if (uploadForm) {
                uploadForm.addEventListener('submit', handleScheduleUpload);
            }
            
            // PDF Upload functionality
            const uploadPdfForm = document.getElementById('uploadPdfForm');
            if (uploadPdfForm) {
                uploadPdfForm.addEventListener('submit', handlePdfUpload);
            }
            
            // File upload area functionality
            setupFileUpload();
        });

        async function handleScheduleUpload(event) {
            event.preventDefault();
            
            if (!selectedScheduleForUpload) {
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'يرجى اختيار جدول للمشاركة أولاً' : 'Please select a schedule to share first';
                showNotification(message, 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'upload_schedule');
            
            // For logged-in users, use their authenticated data
            if (loggedUser) {
                formData.append('student_id', userId || 0);
                formData.append('student_name', userName);
                formData.append('student_email', userEmail);
            } else {
                formData.append('student_name', document.getElementById('studentName').value);
                formData.append('student_email', document.getElementById('studentEmail').value);
            }
            
            formData.append('title', document.getElementById('scheduleTitle').value);
            formData.append('description', document.getElementById('scheduleDescription').value);
            formData.append('semester', document.getElementById('scheduleSemester').value);
            formData.append('schedule_data', JSON.stringify(selectedScheduleForUpload.courses));
            formData.append('total_hours', selectedScheduleForUpload.totalHours || 0);
            
            try {
                const response = await fetch('schedule_sharing_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'تم رفع الجدول بنجاح!' : 'Schedule uploaded successfully!';
                    showNotification(message, 'success');
                    
                    // Clear form fields (but not hidden fields for logged users)
                    document.getElementById('scheduleTitle').value = '';
                    document.getElementById('scheduleDescription').value = '';
                    selectedScheduleForUpload = null;
                    updateUploadPreview();
                    
                    // If user is logged in, switch to their schedules tab
                    if (loggedUser) {
                        setTimeout(() => {
                            switchTab('mySchedules');
                        }, 1000);
                    } else {
                        // For anonymous users, switch to browse tab
                        switchTab('browse');
                    }
                } else {
                    const currentLang = '<?php echo $lang; ?>';
                    const errorPrefix = currentLang === 'ar' ? 'خطأ في رفع الجدول: ' : 'Error uploading schedule: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error uploading schedule:', error);
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'حدث خطأ في رفع الجدول' : 'An error occurred while uploading the schedule';
                showNotification(message, 'error');
            }
        }

        // Setup file upload functionality
        function setupFileUpload() {
            const fileUploadArea = document.getElementById('fileUploadArea');
            const fileInput = document.getElementById('pdfFile');
            const fileUploadContent = document.querySelector('.file-upload-content');
            const fileSelected = document.getElementById('fileSelected');
            const fileName = document.getElementById('fileName');
            
            if (!fileUploadArea || !fileInput) return;
            
            // Handle file selection
            fileInput.addEventListener('change', function(e) {
                handleFileSelect(e.target.files[0]);
            });
            
            // Handle drag and drop
            fileUploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                fileUploadArea.classList.add('dragover');
            });
            
            fileUploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('dragover');
            });
            
            fileUploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    handleFileSelect(files[0]);
                }
            });
            
            function handleFileSelect(file) {
                if (!file) return;
                
                // Validate file type
                if (file.type !== 'application/pdf') {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 
                        'يرجى اختيار ملف PDF فقط' : 
                        'Please select a PDF file only';
                    showNotification(message, 'error');
                    return;
                }
                
                // Validate file size (20MB)
                const maxSize = 20 * 1024 * 1024;
                if (file.size > maxSize) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 
                        'حجم الملف يجب أن يكون أقل من 20 ميجابايت' : 
                        'File size must be less than 20MB';
                    showNotification(message, 'error');
                    return;
                }
                
                // Update file input
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                fileInput.files = dataTransfer.files;
                
                // Show selected file
                fileName.textContent = file.name;
                fileUploadContent.style.display = 'none';
                fileSelected.style.display = 'flex';
            }
        }
        
        // Remove selected file
        function removeSelectedFile() {
            const fileInput = document.getElementById('pdfFile');
            const fileUploadContent = document.querySelector('.file-upload-content');
            const fileSelected = document.getElementById('fileSelected');
            
            fileInput.value = '';
            fileUploadContent.style.display = 'block';
            fileSelected.style.display = 'none';
        }
        
        // Handle PDF upload
        async function handlePdfUpload(event) {
            event.preventDefault();
            
            const currentLang = '<?php echo $lang; ?>';
            const fileInput = document.getElementById('pdfFile');
            
            if (!fileInput.files || fileInput.files.length === 0) {
                const message = currentLang === 'ar' ? 
                    'يرجى اختيار ملف PDF' : 
                    'Please select a PDF file';
                showNotification(message, 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'upload_pdf_schedule');
            
            // Add user data
            if (loggedUser) {
                formData.append('student_id', userId || 0);
                formData.append('student_name', userName);
                formData.append('student_email', userEmail);
            } else {
                formData.append('student_name', document.getElementById('pdfStudentName').value);
                formData.append('student_email', document.getElementById('pdfStudentEmail').value);
            }
            
            // Add form fields
            formData.append('title', document.getElementById('pdfScheduleTitle').value);
            formData.append('description', document.getElementById('pdfScheduleDescription').value);
            formData.append('total_hours', document.getElementById('pdfTotalHours').value || 0);
            formData.append('semester', document.getElementById('pdfScheduleSemester').value);
            formData.append('pdf_file', fileInput.files[0]);
            
            const uploadBtn = document.getElementById('uploadPdfBtn');
            const originalText = uploadBtn.innerHTML;
            
            try {
                // Show loading state
                uploadBtn.disabled = true;
                uploadBtn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${currentLang === 'ar' ? 'جاري الرفع...' : 'Uploading...'}`;
                
                const response = await fetch('schedule_sharing_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const message = currentLang === 'ar' ? 
                        'تم رفع الجدول بنجاح!' : 
                        'Schedule uploaded successfully!';
                    showNotification(message, 'success');
                    
                    // Clear form
                    document.getElementById('pdfScheduleTitle').value = '';
                    document.getElementById('pdfScheduleDescription').value = '';
                    document.getElementById('pdfTotalHours').value = '';
                    removeSelectedFile();
                    
                    // Switch to appropriate tab
                    if (loggedUser) {
                        setTimeout(() => {
                            switchTab('mySchedules');
                        }, 1000);
                    } else {
                        setTimeout(() => {
                            switchTab('browse');
                        }, 1000);
                    }
                } else {
                    const errorPrefix = currentLang === 'ar' ? 
                        'خطأ في رفع الجدول: ' : 
                        'Error uploading schedule: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error uploading PDF:', error);
                const message = currentLang === 'ar' ? 
                    'حدث خطأ في رفع الملف' : 
                    'An error occurred while uploading the file';
                showNotification(message, 'error');
            } finally {
                // Reset button
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = originalText;
            }
        }

        // Update upload preview
        function updateUploadPreview() {
            const container = document.getElementById('scheduleToUpload');
            const uploadBtn = document.getElementById('uploadBtn');
            
            if (selectedScheduleForUpload) {
                container.innerHTML = `
                    <div class="schedule-preview">
                        <h4>الجدول المحدد للمشاركة</h4>
                        <p><strong>عدد المواد:</strong> ${selectedScheduleForUpload.courses ? selectedScheduleForUpload.courses.length : 0}</p>
                        <p><strong>إجمالي الساعات:</strong> ${selectedScheduleForUpload.totalHours || 0} ساعة</p>
                        <button type="button" class="btn btn-secondary" onclick="clearSelectedSchedule()">إلغاء الاختيار</button>
                    </div>
                `;
                uploadBtn.disabled = false;
            } else {
                container.innerHTML = '<p class="upload-hint">قم بإنشاء جدول أولاً، ثم اختر الجدول الذي تريد مشاركته</p>';
                uploadBtn.disabled = true;
            }
        }

        // Clear selected schedule
        function clearSelectedSchedule() {
            selectedScheduleForUpload = null;
            updateUploadPreview();
        }

        // Load user's own schedules
        async function loadMySchedules(page = 1) {
            if (!loggedUser) {
                console.error('User not logged in');
                return;
            }
            
            try {
                const url = `schedule_sharing_api.php?action=get_my_schedules&page=${page}`;
                console.log('Loading my schedules from:', url);
                
                const response = await fetch(url);
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('My Schedules API Response:', result);
                
                if (result.success) {
                    displayMySchedules(result.data);
                    displayMySchedulesPagination(result.pagination);
                } else {
                    console.error('API Error:', result.message);
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 'خطأ في تحميل جداولك: ' + result.message : 'Error loading your schedules: ' + result.message;
                    showNotification(message, 'error');
                }
            } catch (error) {
                console.error('Error loading my schedules:', error);
                const currentLang = '<?php echo $lang; ?>';
                const message = currentLang === 'ar' ? 'حدث خطأ في تحميل جداولك' : 'An error occurred while loading your schedules';
                showNotification(message, 'error');
            }
        }

        // Display user's own schedules
        function displayMySchedules(schedules) {
            const container = document.getElementById('mySchedulesContainer');
            const currentLang = '<?php echo $lang; ?>';
            
            if (schedules.length === 0) {
                container.innerHTML = `
                    <div class="empty-my-schedules">
                        <i class="fas fa-calendar-times"></i>
                        <h3>${currentLang === 'ar' ? 'لم تشارك أي جداول بعد' : 'No shared schedules yet'}</h3>
                        <p>${currentLang === 'ar' ? 'قم بإنشاء جدول ومشاركته مع الطلاب الآخرين' : 'Create a schedule and share it with other students'}</p>
                        <button class="btn btn-primary" onclick="switchTab('upload')">
                            <i class="fas fa-upload"></i> ${currentLang === 'ar' ? 'مشاركة جدول' : 'Share Schedule'}
                        </button>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = schedules.map(schedule => {
                const rating = parseFloat(schedule.average_rating) || 0;
                const stars = generateStarsDisplay(rating);
                const date = new Date(schedule.created_at).toLocaleDateString(currentLang === 'ar' ? 'ar-SA' : 'en-US');
                
                return `
                    <div class="my-schedule-card owner">
                        <div class="my-schedule-header">
                            <div>
                                <div class="my-schedule-title">${schedule.title}</div>
                                <div class="my-schedule-date">${currentLang === 'ar' ? 'تم النشر في' : 'Published on'}: ${date}</div>
                            </div>
                            <div class="owner-badge">
                                <i class="fas fa-crown"></i>
                                ${currentLang === 'ar' ? 'ملكي' : 'Yours'}
                            </div>
                        </div>
                        
                        <div class="my-schedule-stats">
                            <div class="stat-item">
                                <i class="fas fa-eye"></i>
                                <span>${schedule.view_count} ${currentLang === 'ar' ? 'مشاهدة' : 'views'}</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-star"></i>
                                <span>${stars} (${schedule.total_ratings})</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-comments"></i>
                                <span>${schedule.total_comments} ${currentLang === 'ar' ? 'تعليق' : 'comments'}</span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-clock"></i>
                                <span>${schedule.total_hours} ${currentLang === 'ar' ? 'ساعة' : 'hours'}</span>
                            </div>
                        </div>
                        
                        <div class="my-schedule-actions">
                            <button class="btn btn-info" onclick="openScheduleModal(${schedule.id})">
                                <i class="fas fa-eye"></i> ${currentLang === 'ar' ? 'عرض' : 'View'}
                            </button>
                            <button class="btn btn-danger" onclick="deleteMySchedule(${schedule.id}, '${schedule.title}')">
                                <i class="fas fa-trash"></i> ${currentLang === 'ar' ? 'حذف' : 'Delete'}
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Display pagination for my schedules
        function displayMySchedulesPagination(pagination) {
            const container = document.getElementById('mySchedulesPagination');
            const currentLang = '<?php echo $lang; ?>';
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '';
            
            // Previous button
            if (pagination.current_page > 1) {
                const prevText = currentLang === 'ar' ? 'السابق' : 'Previous';
                html += `<button onclick="loadMySchedules(${pagination.current_page - 1})">${prevText}</button>`;
            }
            
            // Page numbers
            for (let i = 1; i <= pagination.total_pages; i++) {
                const active = i === pagination.current_page ? 'active' : '';
                html += `<button class="${active}" onclick="loadMySchedules(${i})">${i}</button>`;
            }
            
            // Next button
            if (pagination.current_page < pagination.total_pages) {
                const nextText = currentLang === 'ar' ? 'التالي' : 'Next';
                html += `<button onclick="loadMySchedules(${pagination.current_page + 1})">${nextText}</button>`;
            }
            
            container.innerHTML = html;
        }

        // Load user's existing rating for a schedule
        async function loadUserRating(scheduleId) {
            try {
                let url = `schedule_sharing_api.php?action=get_user_rating&schedule_id=${scheduleId}`;
                
                // For anonymous users, add user name if available
                if (!loggedUser) {
                    const nameField = document.getElementById('ratingName');
                    if (nameField && nameField.value.trim()) {
                        url += `&user_name=${encodeURIComponent(nameField.value.trim())}`;
                    }
                }
                
                const response = await fetch(url);
                const result = await response.json();
                
                if (result.success && result.data) {
                    // User has an existing rating - populate the form
                    const existingRating = result.data;
                    
                    // Set the star rating
                    selectedRating = existingRating.rating;
                    updateStarsDisplay();
                    
                    // Set the comment
                    document.getElementById('ratingComment').value = existingRating.comment || '';
                    
                    // Show update message
                    const currentLang = '<?php echo $lang; ?>';
                    const ratingSection = document.querySelector('.rating-section h4');
                    if (ratingSection) {
                        const updateText = currentLang === 'ar' ? 
                            ' (تحديث تقييمك السابق)' : 
                            ' (Update Your Previous Rating)';
                        ratingSection.innerHTML = ratingSection.innerHTML.split('(')[0] + updateText;
                    }
                    
                    // Update submit button text
                    const submitBtn = document.querySelector('.rating-section .btn-primary');
                    if (submitBtn) {
                        const updateBtnText = currentLang === 'ar' ? 
                            'تحديث التقييم' : 
                            'Update Rating';
                        submitBtn.innerHTML = `<i class="fas fa-edit"></i> ${updateBtnText}`;
                    }
                }
            } catch (error) {
                console.error('Error loading user rating:', error);
                // Don't show error to user - just continue with empty form
            }
        }

        // Setup file upload functionality
        function setupFileUpload() {
            const fileUploadArea = document.getElementById('fileUploadArea');
            const fileInput = document.getElementById('pdfFile');
            const fileUploadContent = document.querySelector('.file-upload-content');
            const fileSelected = document.getElementById('fileSelected');
            const fileName = document.getElementById('fileName');
            
            if (!fileUploadArea || !fileInput) return;
            
            // Handle file selection
            fileInput.addEventListener('change', function(e) {
                handleFileSelect(e.target.files[0]);
            });
            
            // Handle drag and drop
            fileUploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                fileUploadArea.classList.add('dragover');
            });
            
            fileUploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('dragover');
            });
            
            fileUploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    handleFileSelect(files[0]);
                }
            });
            
            function handleFileSelect(file) {
                if (!file) return;
                
                // Validate file type
                if (file.type !== 'application/pdf') {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 
                        'يرجى اختيار ملف PDF فقط' : 
                        'Please select a PDF file only';
                    showNotification(message, 'error');
                    return;
                }
                
                // Validate file size (20MB)
                const maxSize = 20 * 1024 * 1024;
                if (file.size > maxSize) {
                    const currentLang = '<?php echo $lang; ?>';
                    const message = currentLang === 'ar' ? 
                        'حجم الملف يجب أن يكون أقل من 20 ميجابايت' : 
                        'File size must be less than 20MB';
                    showNotification(message, 'error');
                    return;
                }
                
                // Update file input
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                fileInput.files = dataTransfer.files;
                
                // Show selected file
                fileName.textContent = file.name;
                fileUploadContent.style.display = 'none';
                fileSelected.style.display = 'flex';
            }
        }
        
        // Remove selected file
        function removeSelectedFile() {
            const fileInput = document.getElementById('pdfFile');
            const fileUploadContent = document.querySelector('.file-upload-content');
            const fileSelected = document.getElementById('fileSelected');
            
            fileInput.value = '';
            fileUploadContent.style.display = 'block';
            fileSelected.style.display = 'none';
        }
        
        // Handle PDF upload
        async function handlePdfUpload(event) {
            event.preventDefault();
            
            const currentLang = '<?php echo $lang; ?>';
            const fileInput = document.getElementById('pdfFile');
            
            if (!fileInput.files || fileInput.files.length === 0) {
                const message = currentLang === 'ar' ? 
                    'يرجى اختيار ملف PDF' : 
                    'Please select a PDF file';
                showNotification(message, 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'upload_pdf_schedule');
            
            // Add user data
            if (loggedUser) {
                formData.append('student_id', userId || 0);
                formData.append('student_name', userName);
                formData.append('student_email', userEmail);
            } else {
                formData.append('student_name', document.getElementById('pdfStudentName').value);
                formData.append('student_email', document.getElementById('pdfStudentEmail').value);
            }
            
            // Add form fields
            formData.append('title', document.getElementById('pdfScheduleTitle').value);
            formData.append('description', document.getElementById('pdfScheduleDescription').value);
            formData.append('total_hours', document.getElementById('pdfTotalHours').value || 0);
            formData.append('semester', document.getElementById('pdfScheduleSemester').value);
            formData.append('pdf_file', fileInput.files[0]);
            
            const uploadBtn = document.getElementById('uploadPdfBtn');
            const originalText = uploadBtn.innerHTML;
            
            try {
                // Show loading state
                uploadBtn.disabled = true;
                uploadBtn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${currentLang === 'ar' ? 'جاري الرفع...' : 'Uploading...'}`;
                
                const response = await fetch('schedule_sharing_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const message = currentLang === 'ar' ? 
                        'تم رفع الجدول بنجاح!' : 
                        'Schedule uploaded successfully!';
                    showNotification(message, 'success');
                    
                    // Clear form
                    document.getElementById('pdfScheduleTitle').value = '';
                    document.getElementById('pdfScheduleDescription').value = '';
                    document.getElementById('pdfTotalHours').value = '';
                    removeSelectedFile();
                    
                    // Switch to appropriate tab
                    if (loggedUser) {
                        setTimeout(() => {
                            switchTab('mySchedules');
                        }, 1000);
                    } else {
                        setTimeout(() => {
                            switchTab('browse');
                        }, 1000);
                    }
                } else {
                    const errorPrefix = currentLang === 'ar' ? 
                        'خطأ في رفع الجدول: ' : 
                        'Error uploading schedule: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error uploading PDF:', error);
                const message = currentLang === 'ar' ? 
                    'حدث خطأ في رفع الملف' : 
                    'An error occurred while uploading the file';
                showNotification(message, 'error');
            } finally {
                // Reset button
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = originalText;
            }
        }

        // PDF Viewer Functions
        function viewPdfInModal(pdfPath) {
            const modal = document.getElementById('pdfViewerModal');
            const iframe = document.getElementById('pdfIframe');
            
            // Set the PDF source
            iframe.src = pdfPath;
            
            // Show the modal
            modal.style.display = 'block';
            
            // Prevent body scrolling
            document.body.style.overflow = 'hidden';
        }
        
        function closePdfViewer() {
            const modal = document.getElementById('pdfViewerModal');
            const iframe = document.getElementById('pdfIframe');
            
            // Hide the modal
            modal.style.display = 'none';
            
            // Clear the iframe source
            iframe.src = '';
            
            // Restore body scrolling
            document.body.style.overflow = 'auto';
        }
        
        // Close PDF viewer when clicking outside
        document.getElementById('pdfViewerModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePdfViewer();
            }
        });
        
        // Close PDF viewer with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('pdfViewerModal');
                if (modal.style.display === 'block') {
                    closePdfViewer();
                }
            }
        });

        // Delete user's own schedule
        async function deleteMySchedule(scheduleId, scheduleTitle) {
            const currentLang = '<?php echo $lang; ?>';
            const confirmMessage = currentLang === 'ar' ? 
                `هل أنت متأكد من حذف الجدول "${scheduleTitle}"؟\n\nهذا الإجراء لا يمكن التراجع عنه.` :
                `Are you sure you want to delete the schedule "${scheduleTitle}"?\n\nThis action cannot be undone.`;
            
            if (!confirm(confirmMessage)) {
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('action', 'delete_schedule');
                formData.append('schedule_id', scheduleId);
                formData.append('student_email', userEmail);
                
                const response = await fetch('schedule_sharing_api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const message = currentLang === 'ar' ? 'تم حذف الجدول بنجاح!' : 'Schedule deleted successfully!';
                    showNotification(message, 'success');
                    loadMySchedules(); // Reload the list
                } else {
                    const errorPrefix = currentLang === 'ar' ? 'خطأ في حذف الجدول: ' : 'Error deleting schedule: ';
                    showNotification(errorPrefix + result.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting schedule:', error);
                const message = currentLang === 'ar' ? 'حدث خطأ في حذف الجدول' : 'An error occurred while deleting the schedule';
                showNotification(message, 'error');
            }
        }

        // Select schedule for sharing
        function selectScheduleForSharing(scheduleIndex) {
            const schedules = window.currentSchedules || [];
            if (!schedules[scheduleIndex]) {
                showNotification('خطأ: لم يتم العثور على بيانات الجدول', 'error');
                return;
            }
            
            const schedule = schedules[scheduleIndex];
            const totalHours = schedule.reduce((sum, section) => sum + (section.hours || 3), 0);
            
            // Convert schedule to the format expected by the API
            selectedScheduleForUpload = {
                courses: schedule.map(section => ({
                    course_name: section.course_name || section.course_code,
                    course_code: section.course_code,
                    section: section.section,
                    time_range: section.time_range,
                    days: section.days,
                    room: section.room,
                    instructor: section.instructor,
                    hours: section.hours || 3
                })),
                totalHours: totalHours
            };
            
            updateUploadPreview();
            
            // Switch to upload tab
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            document.querySelector('.tab-btn:nth-child(2)').classList.add('active');
            document.getElementById('uploadTab').classList.add('active');
            
            // Scroll to sharing section
            document.getElementById('sharingSection').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            
            showNotification('تم اختيار الجدول للمشاركة! املأ البيانات المطلوبة أدناه.', 'success');
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            const currentLang = '<?php echo $lang; ?>';
            console.log(currentLang === 'ar' ? 'تم تحميل الصفحة بنجاح' : 'Page loaded successfully');
            console.log(`${currentLang === 'ar' ? 'عدد المواد' : 'Number of courses'}: ${coursesData.length}`);
            console.log(`${currentLang === 'ar' ? 'عدد الشعب' : 'Number of sections'}: ${timetableData.length}`);
            console.log('Courses data:', coursesData);
            console.log('Timetable data:', timetableData);
            console.log('Timetable grouped:', timetableGrouped);
            
            // Test the generate button
            const generateBtn = document.querySelector('button[onclick="generateSchedules()"]');
            if (generateBtn) {
                console.log('Generate button found');
            } else {
                console.error('Generate button not found!');
            }
            
            // Load shared schedules on page load
            loadSharedSchedules();
        });
    </script>
    </div>
</body>
</html>
