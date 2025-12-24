<?php
session_start();
require_once 'config/database.php';
require_once 'models/BuildingLocation.php';
require_once 'i18n.php';

// Initialize building model
$buildingModel = new BuildingLocation();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'add_building':
                error_log("Add building request received");
                error_log("POST data: " . print_r($_POST, true));
                
                $data = [
                    'building_letter' => trim($_POST['building_letter']),
                    'building_name' => trim($_POST['building_name']),
                    'description' => '',
                    'latitude' => floatval($_POST['latitude']),
                    'longitude' => floatval($_POST['longitude']),
                    'floor_count' => 1,
                    'building_type' => 'Other',
                    'is_accessible' => 1
                ];
                
                error_log("Data array: " . print_r($data, true));
                
                // Validate data
                $errors = $buildingModel->validateBuildingData($data);
                
                if (!empty($errors)) {
                    error_log("Validation errors: " . print_r($errors, true));
                }
                
                // Check if building letter already exists
                if (empty($errors) && $buildingModel->buildingLetterExists($data['building_letter'])) {
                    $errors[] = "Building letter already exists";
                    error_log("Building letter already exists");
                }
                
                if (empty($errors)) {
                    $result = $buildingModel->addBuilding($data);
                    if ($result) {
                        error_log("Building added successfully with ID: " . $result);
                        echo json_encode(['success' => true, 'message' => 'Building added successfully', 'id' => $result]);
                    } else {
                        error_log("Failed to add building to database");
                        echo json_encode(['success' => false, 'message' => 'Failed to add building to database']);
                    }
                } else {
                    echo json_encode(['success' => false, 'errors' => $errors]);
                }
                exit;
            
        case 'update_building':
            $id = intval($_POST['id']);
            // Get existing building data first
            $existing = $buildingModel->getBuildingById($id);
            $data = [
                'building_letter' => trim($_POST['building_letter']),
                'building_name' => trim($_POST['building_name']),
                'description' => $existing['description'] ?? '',
                'latitude' => floatval($_POST['latitude']),
                'longitude' => floatval($_POST['longitude']),
                'floor_count' => $existing['floor_count'] ?? 1,
                'building_type' => $existing['building_type'] ?? 'Other',
                'is_accessible' => $existing['is_accessible'] ?? 1
            ];
            
            // Validate data
            $errors = $buildingModel->validateBuildingData($data);
            
            // Check if building letter already exists (excluding current building)
            if (empty($errors) && $buildingModel->buildingLetterExists($data['building_letter'], $id)) {
                $errors[] = "Building letter already exists";
            }
            
            if (empty($errors)) {
                $result = $buildingModel->updateBuilding($id, $data);
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Building updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update building']);
                }
            } else {
                echo json_encode(['success' => false, 'errors' => $errors]);
            }
            exit;
            
        case 'delete_building':
            $id = intval($_POST['id']);
            $result = $buildingModel->deleteBuilding($id);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Building deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete building']);
            }
            exit;
            
        case 'get_building':
            $id = intval($_POST['id']);
            $building = $buildingModel->getBuildingById($id);
            if ($building) {
                echo json_encode(['success' => true, 'building' => $building]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Building not found']);
            }
            exit;
        }
    } catch (Exception $e) {
        error_log("Exception in buildings.php: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
}

// Get all buildings for display
$buildings = $buildingModel->getAllBuildings();
$buildingTypes = $buildingModel->getBuildingTypes();
?>

<!DOCTYPE html>
<html lang="<?php echo $__LANG; ?>" dir="<?php echo $__LANG === 'ar' ? 'rtl' : 'ltr'; ?>" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo t('buildings.page_title'); ?> - <?php echo t('app.name'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    
    <!-- Theme Manager -->
    <script src="assets/theme-manager.js"></script>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Leaflet Routing Machine CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode */
            --bg: #f8f9fa;
            --surface: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
            
            /* Status colors */
            --success-color: #2ECC71;
            --error-color: #E63946;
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
            line-height: 1.6;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        .header {
            background: var(--surface);
            border-bottom: 1px solid var(--bg);
            box-shadow: var(--card-shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all var(--transition-fast) ease;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent-blue);
        }

        .logo i {
            font-size: 1.6rem;
            color: var(--accent-blue);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--text);
            font-size: 2.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .page-title i {
            color: var(--accent-blue);
            font-size: 2.2rem;
        }

        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-box {
            display: flex;
            gap: 0.5rem;
            flex: 1;
            max-width: 400px;
        }

        .search-box input {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid var(--bg);
            border-radius: 8px;
            font-size: 1rem;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(79, 112, 156, 0.1);
        }

        .btn {
            padding: 0.8rem 1.2rem;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: var(--accent-blue);
            color: var(--surface);
            border: 2px solid var(--bg);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .btn-primary:hover {
            opacity: 0.85;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--bg);
        }

        .btn-secondary:hover {
            background: var(--text);
            color: var(--surface);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .btn-success {
            background: linear-gradient(145deg, var(--success-color), #27ae60);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(145deg, var(--error-color), #c0392b);
            color: white;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .map-container {
            background: var(--surface);
            color: var(--text);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 2px solid var(--bg);
            backdrop-filter: blur(20px);
            transition: all 0.4s ease;
        }

        .map-container h3 {
            color: var(--text);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        #map {
            height: 500px;
            border-radius: 16px;
            border: 2px solid var(--bg);
        }

        .buildings-list {
            background: var(--surface);
            color: var(--text);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 2px solid var(--bg);
            backdrop-filter: blur(20px);
            max-height: 600px;
            overflow-y: auto;
            transition: all 0.4s ease;
        }

        .buildings-list h3 {
            color: var(--text);
            margin-bottom: 1.5rem;
            font-weight: 700;
        }

        .building-card {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid var(--bg);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .building-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s;
        }

        .building-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            border-color: var(--accent-blue);
        }

        .building-card:hover::before {
            left: 100%;
        }

        .building-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }



        .building-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.6rem;
            font-size: 0.875rem;
            border-radius: 8px;
        }

        .building-type {
            display: inline-block;
            background: var(--accent-blue);
            color: var(--surface);
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid var(--bg);
        }

        .building-card h4 {
            color: var(--text);
            font-weight: 700;
            margin-bottom: 0.8rem;
            font-size: 1.3rem;
            line-height: 1.3;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .building-name-main {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .building-card p {
            color: var(--muted);
            margin-bottom: 0.5rem;
        }

        .building-card small {
            color: var(--muted);
            opacity: 0.8;
        }

        .building-letter-inline {
            background: var(--accent-blue);
            color: var(--surface);
            padding: 0.3rem 0.6rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 700;
            margin-right: 0.5rem;
            display: inline-block;
        }

        .building-info {
            margin-top: 1rem;
        }

        .location-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.8rem;
            padding: 0.6rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px solid var(--bg);
        }

        .location-info i {
            color: var(--accent-blue);
            font-size: 1.1rem;
        }

        .location-text {
            font-size: 0.9rem;
            color: var(--muted);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background: var(--surface);
            color: var(--text);
            margin: 5% auto;
            padding: 2.5rem;
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            border: 2px solid var(--bg);
            backdrop-filter: blur(20px);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--bg);
        }

        .modal-header h2 {
            color: var(--text);
            font-weight: 700;
        }

        .close {
            color: var(--muted);
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close:hover {
            color: var(--text);
            background: rgba(255, 255, 255, 0.1);
            transform: scale(1.1);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.8rem;
            font-weight: 600;
            color: var(--text);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--bg);
            border-radius: 12px;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(79, 112, 156, 0.1);
            background: rgba(255, 255, 255, 0.2);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin: 0;
        }

        .alert {
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            border: 2px solid;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(145deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.05));
            color: var(--success-color);
            border-color: rgba(46, 204, 113, 0.3);
        }

        .alert-error {
            background: linear-gradient(145deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.05));
            color: var(--error-color);
            border-color: rgba(231, 76, 60, 0.3);
        }

        .alert-info {
            background: linear-gradient(145deg, rgba(79, 112, 156, 0.1), rgba(33, 53, 85, 0.05));
            color: var(--accent-blue);
            border-color: rgba(79, 112, 156, 0.3);
        }

        /* Hide routing instructions panel */
        .leaflet-routing-container {
            display: none !important;
        }

        .leaflet-routing-alternatives-container {
            display: none !important;
        }

        /* Animations for coordinate selection feedback */
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.7; }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes slideInFromTop {
            0% { transform: translateY(-20px); opacity: 0; }
            100% { transform: translateY(0); opacity: 1; }
        }

        @keyframes slideOutToTop {
            0% { transform: translateY(0); opacity: 1; }
            100% { transform: translateY(-20px); opacity: 0; }
        }

        /* Enhanced temporary marker styling */
        .temp-marker {
            z-index: 1000 !important;
        }

        /* Crosshair cursor for coordinate selection */
        .coordinate-selection-mode {
            cursor: crosshair !important;
        }

        /* Enhanced coordinate input styling */
        .coordinate-highlight {
            border: 3px solid var(--success-color) !important;
            box-shadow: 0 0 15px rgba(46, 204, 113, 0.3) !important;
            transition: all 0.3s ease !important;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 0.5rem;
                margin: 1rem auto;
            }

            .page-title {
                font-size: 1.8rem;
                margin-bottom: 1.5rem;
                flex-direction: column;
                gap: 0.5rem;
            }

            .page-title i {
                font-size: 1.5rem;
            }

            .content-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                margin-bottom: 1rem;
            }
            
            .controls {
                flex-direction: column;
                align-items: stretch;
                gap: 0.8rem;
                margin-bottom: 1.5rem;
            }
            
            .search-box {
                max-width: none;
                flex-direction: column;
                gap: 0.5rem;
            }

            .search-box input {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 0.8rem;
            }

            .search-box button {
                width: 100%;
                justify-content: center;
            }

            .controls > div:last-child {
                flex-direction: column;
                gap: 0.5rem;
            }

            .controls > div:last-child button {
                width: 100%;
                justify-content: center;
            }

            .map-container, .buildings-list {
                padding: 1rem;
                border-radius: 15px;
            }

            #map {
                height: 300px;
            }

            .buildings-list {
                max-height: none;
                overflow-y: visible;
            }

            .building-card {
                padding: 1rem;
                margin-bottom: 0.8rem;
            }

            .building-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.8rem;
            }



            .building-actions {
                width: 100%;
                justify-content: space-between;
            }

            .building-card h4 {
                font-size: 1.1rem;
                margin-bottom: 0.6rem;
            }

            .building-name-main {
                font-size: 1.2rem;
            }

            .building-letter-inline {
                font-size: 0.8rem;
                padding: 0.2rem 0.5rem;
            }

            .location-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.3rem;
                padding: 0.5rem;
            }

            .location-text {
                font-size: 0.85rem;
                word-break: break-all;
            }

            .building-type {
                font-size: 0.75rem;
                padding: 0.3rem 0.6rem;
                margin-right: 0.3rem;
                margin-bottom: 0.3rem;
                display: inline-block;
            }

            .modal-content {
                margin: 2% auto;
                padding: 1.5rem;
                width: 95%;
                max-height: 90vh;
                border-radius: 15px;
            }

            .modal-header h2 {
                font-size: 1.3rem;
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 0.8rem;
            }

            .btn {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                width: 100%;
                justify-content: center;
            }

            .btn-sm {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
                width: auto;
                min-width: 44px; /* Touch target size */
            }

            .header-content {
                padding: 0 1rem;
                flex-direction: column;
                gap: 0.5rem;
                text-align: center;
            }

            .logo {
                font-size: 1.2rem;
            }

            /* Improve touch targets */
            .building-card {
                min-height: 44px;
            }

            .close {
                width: 44px;
                height: 44px;
                font-size: 1.5rem;
            }

            /* Better spacing for mobile */
            .building-info {
                margin-top: 0.8rem;
            }

            /* Responsive text */
            .alert {
                padding: 1rem;
                font-size: 0.9rem;
            }

            /* Stack form elements on mobile */
            .modal-content form > div[style*="grid"] {
                display: block !important;
            }

            .modal-content form > div[style*="grid"] .form-group {
                margin-bottom: 1rem;
            }

            /* Better button layout in modal */
            .modal-content form > div[style*="flex-end"] {
                flex-direction: column !important;
                gap: 0.5rem !important;
            }
        }

        /* Extra small screens */
        @media (max-width: 480px) {
            .container {
                padding: 0 0.25rem;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .building-card {
                padding: 0.8rem;
            }

            .building-name-main {
                font-size: 1.1rem;
            }

            .map-container, .buildings-list {
                padding: 0.8rem;
            }

            #map {
                height: 250px;
            }

            .modal-content {
                padding: 1rem;
                margin: 1% auto;
                width: 98%;
            }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                ZU SmartCampus Suite
            </div>
            <nav style="display: flex; align-items: center; gap: 1rem;">
            </nav>
        </div>
    </header>

    <div class="container">
        <h1 class="page-title">
            <i class="fas fa-building"></i>
            <?php echo t('buildings.page_title'); ?>
        </h1>

        <div class="controls">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="<?php echo t('buildings.search_placeholder'); ?>" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
                <button class="btn btn-secondary" onclick="searchBuildings()">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <button class="btn btn-secondary" onclick="clearRoute()" id="clearRouteBtn" disabled>
                    <i class="fas fa-times"></i>
                    <?php echo t('buildings.clear_route'); ?>
                </button>
            </div>
        </div>

        <div class="content-grid">
            <div class="map-container">
                <h3><i class="fas fa-map-marker-alt"></i> <?php echo t('buildings.campus_map'); ?></h3>
                <div id="map"></div>
            </div>

            <div class="buildings-list">
                <h3>
                    <i class="fas fa-list"></i> <?php echo t('buildings.buildings_list'); ?>
                    <span id="searchResults" style="font-size: 0.9rem; font-weight: 400; color: var(--muted);"></span>
                </h3>
                <div id="buildingsList">
                    <?php foreach ($buildings as $building): ?>
                    <div class="building-card" data-id="<?php echo $building['id']; ?>">
                        <div class="building-header">
                        </div>
                        
                        <div class="building-info">
                            <h4>
                                <span class="building-letter-inline">Building <?php echo htmlspecialchars($building['building_letter']); ?></span>
                                <span class="building-name-main"><?php echo htmlspecialchars($building['building_name']); ?></span>
                            </h4>
                            <p class="text-muted"><?php echo htmlspecialchars($building['description'] ?? ''); ?></p>
                            
                            <div class="location-info">
                                <i class="fas fa-map-marker-alt"></i>
                                <span class="location-text">
                                    <strong>Location:</strong> 
                                    <a href="#" onclick="showRouteToBuilding(<?php echo $building['latitude']; ?>, <?php echo $building['longitude']; ?>, '<?php echo htmlspecialchars($building['building_name']); ?>', '<?php echo htmlspecialchars($building['building_letter']); ?>'); return false;" 
                                       style="color: var(--accent-blue); text-decoration: underline; cursor: pointer; font-weight: 600;">
                                        <?php echo number_format($building['latitude'], 6); ?>, <?php echo number_format($building['longitude'], 6); ?>
                                    </a>
                                </span>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1rem;">
                            <span class="building-type"><?php echo htmlspecialchars($building['building_type'] ?? 'Other'); ?></span>
                            <?php if (isset($building['is_accessible']) && $building['is_accessible']): ?>
                                <span class="building-type" style="background: var(--success-color); color: white;">
                                    <i class="fas fa-wheelchair"></i> Accessible
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Building Modal -->
    <div id="buildingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Building</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <div id="alertContainer"></div>
            
            <form id="buildingForm">
                <input type="hidden" id="buildingId" name="id">
                
                <div class="form-group">
                    <label for="buildingLetter">Building Letter *</label>
                    <input type="text" id="buildingLetter" name="building_letter" maxlength="10" required placeholder="e.g., A, B, C1">
                </div>
                
                <div class="form-group">
                    <label for="buildingName">Building Name *</label>
                    <input type="text" id="buildingName" name="building_name" maxlength="200" required placeholder="e.g., Engineering Building">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="latitude">Latitude *</label>
                        <input type="number" id="latitude" name="latitude" step="any" required placeholder="32.073">
                    </div>
                    
                    <div class="form-group">
                        <label for="longitude">Longitude *</label>
                        <input type="number" id="longitude" name="longitude" step="any" required placeholder="36.099">
                    </div>
                </div>

                <div class="alert alert-success" style="font-size: 0.9rem; padding: 1rem;">
                    <i class="fas fa-info-circle"></i>
                    <strong>Tip:</strong> Click anywhere on the map to automatically fill in coordinates!
                </div>

                <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                    <button type="button" class="btn btn-secondary" onclick="centerMapOnUniversity()" style="flex: 1;">
                        <i class="fas fa-university"></i>
                        Center on University
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="getCurrentLocation()" style="flex: 1;">
                        <i class="fas fa-location-arrow"></i>
                        Use My Location
                    </button>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Save Building
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Leaflet Routing Machine JS -->
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    
    <script>
        let map;
        let markers = [];
        let buildings = <?php echo json_encode($buildings); ?>;
        let routingControl = null;
        let userLocation = null;
        let tempMarker = null; // For temporary coordinate selection marker
        let isSelectingCoordinates = false;

        // Initialize map
        function initMap() {
            // Center on Zarqa University (approximate coordinates)
            map = L.map('map').setView([32.073, 36.099], 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Add building markers
            addBuildingMarkers();

            // Enhanced click event for coordinate selection
            map.on('click', function(e) {
                if (document.getElementById('buildingModal').style.display === 'block') {
                    // Update coordinate inputs
                    document.getElementById('latitude').value = e.latlng.lat.toFixed(6);
                    document.getElementById('longitude').value = e.latlng.lng.toFixed(6);
                    
                    // Remove previous temporary marker
                    if (tempMarker) {
                        map.removeLayer(tempMarker);
                    }
                    
                    // Add temporary marker at clicked location
                    tempMarker = L.marker([e.latlng.lat, e.latlng.lng], {
                        icon: L.divIcon({
                            className: 'temp-marker',
                            html: '<div style="background: #ff6b35; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3); animation: pulse 2s infinite;"><i class="fas fa-plus"></i></div>',
                            iconSize: [30, 30],
                            iconAnchor: [15, 15]
                        })
                    }).addTo(map).bindPopup(`
                        <div style="text-align: center;">
                            <strong>📍 Selected Location</strong><br>
                            <small>Lat: ${e.latlng.lat.toFixed(6)}<br>
                            Lng: ${e.latlng.lng.toFixed(6)}</small><br>
                            <em>Coordinates copied to form!</em>
                        </div>
                    `).openPopup();
                    
                    // Show success feedback
                    showCoordinateAlert('📍 Coordinates selected successfully!', 'success');
                    
                    // Highlight the coordinate inputs briefly
                    highlightCoordinateInputs();
                }
            });

            // Change cursor when modal is open
            map.on('mouseover', function() {
                if (document.getElementById('buildingModal').style.display === 'block') {
                    map.getContainer().style.cursor = 'crosshair';
                }
            });

            map.on('mouseout', function() {
                map.getContainer().style.cursor = '';
            });
        }

        function addBuildingMarkers() {
            // Clear existing markers
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];

            // Create custom icon using campus.gif
            const buildingIcon = L.divIcon({
                className: 'building-marker',
                html: '<div style="width: 32px; height: 32px; border: 3px solid white; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.3); overflow: hidden; display: flex; align-items: center; justify-content: center; background: transparent;"><img src="assets/animated logo/campus.gif" style="width: 120%; height: 120%; object-fit: cover; transform: scale(1.1);"></div>',
                iconSize: [32, 32],
                iconAnchor: [16, 16],
                popupAnchor: [0, -16]
            });

            buildings.forEach(building => {
                const marker = L.marker([building.latitude, building.longitude], {icon: buildingIcon})
                    .addTo(map)
                    .bindPopup(`
                        <div style="text-align: center;">
                            <h4>${building.building_letter} - ${building.building_name}</h4>
                            <p>${building.description || ''}</p>
                            <p><strong>Type:</strong> ${building.building_type || 'Other'}</p>
                            <p><strong>Floors:</strong> ${building.floor_count || 1}</p>
                            ${building.is_accessible == 1 ? '<p><i class="fas fa-wheelchair"></i> Accessible</p>' : ''}
                        </div>
                    `);
                markers.push(marker);
            });
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Building';
            document.getElementById('buildingForm').reset();
            document.getElementById('buildingId').value = '';
            document.getElementById('buildingModal').style.display = 'block';
            clearAlerts();
            
            // Clear any existing temporary marker
            if (tempMarker) {
                map.removeLayer(tempMarker);
                tempMarker = null;
            }
            
            // Show instruction alert
            showCoordinateAlert('💡 Click anywhere on the map to select coordinates for the new building!', 'info');
        }

        function editBuilding(id) {
            fetch('buildings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_building&id=${id}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const building = data.building;
                    document.getElementById('modalTitle').textContent = 'Edit Building';
                    document.getElementById('buildingId').value = building.id;
                    document.getElementById('buildingLetter').value = building.building_letter;
                    document.getElementById('buildingName').value = building.building_name;
                    document.getElementById('latitude').value = building.latitude;
                    document.getElementById('longitude').value = building.longitude;
                    document.getElementById('buildingModal').style.display = 'block';
                    clearAlerts();
                    
                    // Clear any existing temporary marker
                    if (tempMarker) {
                        map.removeLayer(tempMarker);
                        tempMarker = null;
                    }
                    
                    // Show current building location on map
                    showBuildingLocationOnMap(building.latitude, building.longitude, building.building_letter);
                    
                    // Show instruction alert for editing
                    showCoordinateAlert('💡 Click on the map to update the building coordinates, or keep the current location.', 'info');
                } else {
                    showAlert('Error loading building data', 'error');
                }
            });
        }

        function deleteBuilding(id) {
            if (confirm('Are you sure you want to delete this building?')) {
                fetch('buildings.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_building&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert(data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert(data.message, 'error');
                    }
                });
            }
        }

        function closeModal() {
            document.getElementById('buildingModal').style.display = 'none';
            
            // Clear temporary marker when closing modal
            if (tempMarker) {
                map.removeLayer(tempMarker);
                tempMarker = null;
            }
            
            // Reset cursor
            map.getContainer().style.cursor = '';
        }

        function showAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            alertContainer.innerHTML = `
                <div class="alert alert-${type}">
                    ${message}
                </div>
            `;
        }

        function clearAlerts() {
            document.getElementById('alertContainer').innerHTML = '';
        }

        // Show coordinate-specific alerts
        function showCoordinateAlert(message, type) {
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = message;
            alertDiv.style.animation = 'slideInFromTop 0.3s ease-out';
            
            alertContainer.innerHTML = '';
            alertContainer.appendChild(alertDiv);
            
            // Auto-dismiss after 3 seconds for coordinate alerts
            if (type === 'success' || type === 'info') {
                setTimeout(() => {
                    alertDiv.style.animation = 'slideOutToTop 0.3s ease-in';
                    setTimeout(() => {
                        if (alertDiv.parentNode) {
                            alertDiv.parentNode.removeChild(alertDiv);
                        }
                    }, 300);
                }, 3000);
            }
        }

        // Highlight coordinate inputs briefly
        function highlightCoordinateInputs() {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            
            // Add highlight class
            latInput.style.border = '3px solid #28a745';
            lngInput.style.border = '3px solid #28a745';
            latInput.style.boxShadow = '0 0 10px rgba(40, 167, 69, 0.5)';
            lngInput.style.boxShadow = '0 0 10px rgba(40, 167, 69, 0.5)';
            
            // Remove highlight after 2 seconds
            setTimeout(() => {
                latInput.style.border = '';
                lngInput.style.border = '';
                latInput.style.boxShadow = '';
                lngInput.style.boxShadow = '';
            }, 2000);
        }

        // Show building location on map when editing
        function showBuildingLocationOnMap(lat, lng, buildingLetter) {
            // Center map on building location
            map.setView([lat, lng], 18);
            
            // Add temporary marker to show current location
            tempMarker = L.marker([lat, lng], {
                icon: L.divIcon({
                    className: 'temp-marker',
                    html: `<div style="background: #4F709C; color: white; border-radius: 50%; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3); animation: pulse 2s infinite;">${buildingLetter}</div>`,
                    iconSize: [35, 35],
                    iconAnchor: [17.5, 17.5]
                })
            }).addTo(map).bindPopup(`
                <div style="text-align: center;">
                    <strong>📍 Current Location</strong><br>
                    <strong>Building ${buildingLetter}</strong><br>
                    <small>Lat: ${lat}<br>
                    Lng: ${lng}</small><br>
                    <em>Click elsewhere to change location</em>
                </div>
            `).openPopup();
        }

        // Center map on university location
        function centerMapOnUniversity() {
            map.setView([32.073, 36.099], 16);
            showCoordinateAlert('🏫 Map centered on Zarqa University campus', 'info');
        }

        // Get user's current location
        function getCurrentLocation() {
            if (navigator.geolocation) {
                showCoordinateAlert('📍 Getting your current location...', 'info');
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        
                        // Center map on user location
                        map.setView([lat, lng], 18);
                        
                        // Fill coordinate inputs if modal is open
                        if (document.getElementById('buildingModal').style.display === 'block') {
                            document.getElementById('latitude').value = lat.toFixed(6);
                            document.getElementById('longitude').value = lng.toFixed(6);
                            
                            // Remove previous temporary marker
                            if (tempMarker) {
                                map.removeLayer(tempMarker);
                            }
                            
                            // Add temporary marker at user location
                            tempMarker = L.marker([lat, lng], {
                                icon: L.divIcon({
                                    className: 'temp-marker',
                                    html: '<div style="background: #28a745; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3); animation: pulse 2s infinite;"><i class="fas fa-user"></i></div>',
                                    iconSize: [30, 30],
                                    iconAnchor: [15, 15]
                                })
                            }).addTo(map).bindPopup(`
                                <div style="text-align: center;">
                                    <strong>📍 Your Current Location</strong><br>
                                    <small>Lat: ${lat.toFixed(6)}<br>
                                    Lng: ${lng.toFixed(6)}</small><br>
                                    <em>Coordinates copied to form!</em>
                                </div>
                            `).openPopup();
                            
                            highlightCoordinateInputs();
                        }
                        
                        showCoordinateAlert('✅ Current location found and set!', 'success');
                    },
                    function(error) {
                        let errorMessage = 'Could not get your location. ';
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMessage += 'Location access denied by user.';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMessage += 'Location information unavailable.';
                                break;
                            case error.TIMEOUT:
                                errorMessage += 'Location request timed out.';
                                break;
                            default:
                                errorMessage += 'Unknown error occurred.';
                                break;
                        }
                        showCoordinateAlert(errorMessage, 'error');
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 300000
                    }
                );
            } else {
                showCoordinateAlert('❌ Geolocation is not supported by this browser.', 'error');
            }
        }

        function searchBuildings() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
            const buildingCards = document.querySelectorAll('.building-card');
            let visibleCount = 0;
            
            buildingCards.forEach(card => {
                if (searchTerm === '') {
                    // Show all cards if search is empty
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    // Get building name and letter from the card
                    const buildingName = card.querySelector('h4').textContent.toLowerCase();
                    const buildingLetter = card.querySelector('.building-letter').textContent.toLowerCase();
                    const buildingType = card.querySelector('.building-type').textContent.toLowerCase();
                    const description = card.querySelector('p').textContent.toLowerCase();
                    
                    // Check if search term matches building letter, name, type, or description
                    const matchesLetter = buildingLetter.includes(searchTerm);
                    const matchesName = buildingName.includes(searchTerm);
                    const matchesType = buildingType.includes(searchTerm);
                    const matchesDescription = description.includes(searchTerm);
                    
                    if (matchesLetter || matchesName || matchesType || matchesDescription) {
                        card.style.display = 'block';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                }
            });

            // Update search results counter
            const searchResults = document.getElementById('searchResults');
            if (searchTerm === '') {
                searchResults.textContent = `(${visibleCount} buildings)`;
            } else {
                searchResults.textContent = `(${visibleCount} result${visibleCount !== 1 ? 's' : ''} for "${searchTerm}")`;
            }
        }

        // Focus on building location when coordinates are clicked
        function focusOnBuilding(lat, lng, buildingName) {
            // Zoom to the location
            map.setView([lat, lng], 18);
            
            // Find and open the marker popup for this building
            markers.forEach(marker => {
                const markerLatLng = marker.getLatLng();
                if (Math.abs(markerLatLng.lat - lat) < 0.0001 && Math.abs(markerLatLng.lng - lng) < 0.0001) {
                    marker.openPopup();
                }
            });
            
            // Smooth scroll to map
            document.getElementById('map').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        // Show route to building
        function showRouteToBuilding(lat, lng, buildingName, buildingLetter) {
            // First, try to get user's current location
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        userLocation = [position.coords.latitude, position.coords.longitude];
                        createRoute(userLocation, [lat, lng], buildingName, buildingLetter);
                    },
                    function(error) {
                        // If geolocation fails, use university center as starting point
                        console.log('Geolocation error:', error);
                        userLocation = [32.073, 36.099]; // University center
                        createRoute(userLocation, [lat, lng], buildingName, buildingLetter);
                        showAlert('Using university center as starting point. Please enable location access for accurate routing.', 'info');
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 300000
                    }
                );
            } else {
                // Geolocation not supported, use university center
                userLocation = [32.073, 36.099];
                createRoute(userLocation, [lat, lng], buildingName, buildingLetter);
                showAlert('Geolocation not supported. Using university center as starting point.', 'info');
            }
        }

        // Create route between two points
        function createRoute(startPoint, endPoint, buildingName, buildingLetter) {
            // Remove existing route if any
            if (routingControl) {
                map.removeControl(routingControl);
            }

            // Create new routing control
            routingControl = L.Routing.control({
                waypoints: [
                    L.latLng(startPoint[0], startPoint[1]),
                    L.latLng(endPoint[0], endPoint[1])
                ],
                routeWhileDragging: true,
                addWaypoints: false,
                show: false,
                createMarker: function(i, waypoint, n) {
                    let marker;
                    if (i === 0) {
                        // Start marker (user location)
                        marker = L.marker(waypoint.latLng, {
                            icon: L.divIcon({
                                className: 'custom-div-icon',
                                html: '<div style="background: #28a745; color: white; border-radius: 50%; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3);"><i class="fas fa-user"></i></div>',
                                iconSize: [30, 30],
                                iconAnchor: [15, 15]
                            })
                        }).bindPopup('<strong>Your Location</strong><br>Starting point');
                    } else {
                        // End marker (building)
                        marker = L.marker(waypoint.latLng, {
                            icon: L.divIcon({
                                className: 'custom-div-icon',
                                html: `<div style="background: var(--accent-color, #4F709C); color: white; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3); font-size: 14px;">${buildingLetter}</div>`,
                                iconSize: [40, 40],
                                iconAnchor: [20, 20]
                            })
                        }).bindPopup(`<strong>Building ${buildingLetter}</strong><br>${buildingName}<br>Destination`);
                    }
                    return marker;
                },
                lineOptions: {
                    styles: [
                        {color: '#6FA1EC', weight: 8, opacity: 0.7},
                        {color: '#4F709C', weight: 5, opacity: 1}
                    ]
                }
            }).addTo(map);

            // Handle routing events
            routingControl.on('routesfound', function(e) {
                const routes = e.routes;
                const summary = routes[0].summary;
                const distance = (summary.totalDistance / 1000).toFixed(2);
                const time = Math.round(summary.totalTime / 60);
                
                showAlert(`Route found! Distance: ${distance} km, Estimated time: ${time} minutes`, 'success');
                
                // Show clear route button
                document.getElementById('clearRouteBtn').style.display = 'inline-flex';
                
                // Fit map to show entire route
                const group = new L.featureGroup([
                    L.marker(startPoint),
                    L.marker(endPoint)
                ]);
                map.fitBounds(group.getBounds().pad(0.1));
            });

            routingControl.on('routingerror', function(e) {
                showAlert('Could not find route. Please try again.', 'error');
            });

            // Smooth scroll to map
            document.getElementById('map').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        // Clear route
        function clearRoute() {
            if (routingControl) {
                map.removeControl(routingControl);
                routingControl = null;
                document.getElementById('clearRouteBtn').style.display = 'none';
                showAlert('Route cleared', 'info');
            }
        }

        // Form submission
        document.getElementById('buildingForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            console.log('Form submitted');
            
            const formData = new FormData(this);
            const isEdit = document.getElementById('buildingId').value !== '';
            formData.append('action', isEdit ? 'update_building' : 'add_building');
            
            // Log form data for debugging
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            
            fetch('buildings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    showAlert(data.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    if (data.errors) {
                        showAlert(data.errors.join('<br>'), 'error');
                    } else {
                        showAlert(data.message || 'An error occurred', 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showAlert('Error: ' + error.message, 'error');
            });
        });

        // Search on Enter key and real-time search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchBuildings();
            }
        });

        // Real-time search as user types
        document.getElementById('searchInput').addEventListener('input', function(e) {
            searchBuildings();
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('buildingModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            // Initialize search results counter
            searchBuildings();
        });
    </script>
    </div>
</body>
</html>
