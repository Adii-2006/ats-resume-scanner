<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'config.php';
require_once 'ats_engine.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch($action) {
        case 'register':
            register();
            break;
        case 'login':
            login();
            break;
        case 'upload_resume':
            uploadResume();
            break;
        case 'analyze':
            analyze();
            break;
        case 'history':
            getHistory();
            break;
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
} catch(Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

function uploadResume() {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['error' => 'Please login first']);
        return;
    }
    
    if(!isset($_FILES['resume_file'])) {
        echo json_encode(['error' => 'No file uploaded']);
        return;
    }
    
    $file = $_FILES['resume_file'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    // Allowed extensions
    $allowed = ['pdf', 'docx', 'txt'];
    if(!in_array($ext, $allowed)) {
        echo json_encode(['error' => 'Only PDF, DOCX, and TXT files are allowed']);
        return;
    }
    
    // Extract text from file
    $text = extractTextFromFile($file['tmp_name'], $ext);
    
    if($text) {
        echo json_encode(['success' => true, 'text' => $text, 'filename' => $filename]);
    } else {
        echo json_encode(['error' => 'Failed to extract text from file']);
    }
}

function extractTextFromFile($filepath, $ext) {
    $text = '';
    
    if($ext == 'txt') {
        $text = file_get_contents($filepath);
    }
    elseif($ext == 'pdf') {
        // Method 1: Using PDF Parser (if installed)
        if(class_exists('Smalot\PdfParser\Parser')) {
            require_once 'vendor/autoload.php';
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filepath);
            $text = $pdf->getText();
        } 
        // Method 2: Using simple PDF extract (no library)
        else {
            $text = extractTextFromPDFSimple($filepath);
        }
    }
    elseif($ext == 'docx') {
        // Method 1: Using PHPWord (if installed)
        if(class_exists('PhpOffice\PhpWord\IOFactory')) {
            require_once 'vendor/autoload.php';
            $phpWord = \PhpOffice\PhpWord\IOFactory::load($filepath);
            $text = '';
            foreach($phpWord->getSections() as $section) {
                foreach($section->getElements() as $element) {
                    if(method_exists($element, 'getText')) {
                        $text .= $element->getText() . "\n";
                    }
                }
            }
        }
        // Method 2: Simple DOCX extract (no library)
        else {
            $text = extractTextFromDOCXSimple($filepath);
        }
    }
    
    return trim($text);
}

// Simple PDF extract without library (basic but works)
function extractTextFromPDFSimple($filepath) {
    // Try using pdftotext (if installed on server)
    $text = shell_exec("pdftotext " . escapeshellarg($filepath) . " -");
    if($text) return $text;
    
    // Fallback: Use file_get_contents (basic)
    $content = file_get_contents($filepath);
    // Remove binary data and keep only text
    $text = preg_replace('/[^\x20-\x7E\n\r]/', ' ', $content);
    return $text;
}

// Simple DOCX extract without library
function extractTextFromDOCXSimple($filepath) {
    $zip = new ZipArchive();
    if($zip->open($filepath) === true) {
        $content = $zip->getFromName('word/document.xml');
        $zip->close();
        
        // Remove XML tags
        $content = strip_tags($content);
        // Convert XML entities
        $content = html_entity_decode($content);
        return $content;
    }
    return '';
}

function analyze() {
    global $pdo;
    
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['error' => 'Please login first']);
        return;
    }
    
    $stmt = $pdo->prepare("SELECT credits FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if($user['credits'] <= 0) {
        echo json_encode(['error' => 'No credits remaining']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $resume = $data['resume_text'];
    $jobDesc = $data['job_description'];
    
    if(empty($resume) || empty($jobDesc)) {
        echo json_encode(['error' => 'Resume and job description are required']);
        return;
    }
    
    $result = calculateATSScore($resume, $jobDesc);
    
    $stmt = $pdo->prepare("UPDATE users SET credits = credits - 1 WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    $stmt = $pdo->prepare("INSERT INTO scans (user_id, resume_text, job_description, ats_score, matched_keywords, missing_keywords, suggestions) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        $resume,
        $jobDesc,
        $result['score'],
        json_encode($result['matched_keywords']),
        json_encode($result['missing_keywords']),
        json_encode($result['suggestions'])
    ]);
    
    $stmt = $pdo->prepare("SELECT credits FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $remaining = $stmt->fetch()['credits'];
    
    echo json_encode([
        'success' => true,
        'result' => $result,
        'remaining_credits' => $remaining
    ]);
}

// Rest of the functions (register, login, getHistory remain same)
function register() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $username = $data['username'];
    $email = $data['email'];
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $password]);
        echo json_encode(['success' => true, 'message' => 'Registration successful']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Username already exists']);
    }
}

function login() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$data['username']]);
    $user = $stmt->fetch();
    
    if($user && password_verify($data['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        echo json_encode([
            'success' => true, 
            'credits' => $user['credits'],
            'username' => $user['username']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
    }
}

function getHistory() {
    global $pdo;
    
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['error' => 'Please login']);
        return;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM scans WHERE user_id = ? ORDER BY scanned_at DESC LIMIT 10");
    $stmt->execute([$_SESSION['user_id']]);
    $history = $stmt->fetchAll();
    
    foreach($history as &$scan) {
        $scan['matched_keywords'] = json_decode($scan['matched_keywords'], true);
        $scan['missing_keywords'] = json_decode($scan['missing_keywords'], true);
        $scan['suggestions'] = json_decode($scan['suggestions'], true);
    }
    
    echo json_encode(['success' => true, 'history' => $history]);
}
?>