<?php
// ats_engine.php - Core ATS scoring logic (no external APIs)

function calculateATSScore($resume, $jobDescription) {
    // Normalize text
    $resume = strtolower($resume);
    $jobDesc = strtolower($jobDescription);
    
    // 1. Extract keywords from job description
    $jobKeywords = extractKeywords($jobDesc);
    
    // 2. Find matches in resume
    $matches = [];
    $missing = [];
    
    foreach($jobKeywords as $keyword) {
        if(strpos($resume, $keyword) !== false) {
            $matches[] = $keyword;
        } else {
            $missing[] = $keyword;
        }
    }
    
    // 3. Calculate base score (60% weight)
    $totalKeywords = count($jobKeywords);
    $matchedCount = count($matches);
    $keywordScore = $totalKeywords > 0 ? ($matchedCount / $totalKeywords) * 60 : 60;
    
    // 4. Check for section presence (20% weight)
    $sectionScore = checkSections($resume);
    
    // 5. Check for numbers/achievements (10% weight)
    $achievementScore = checkAchievements($resume);
    
    // 6. Formatting score (10% weight)
    $formattingScore = checkFormatting($resume);
    
    // Calculate final score
    $finalScore = min(100, round($keywordScore + $sectionScore + $achievementScore + $formattingScore));
    
    // Generate suggestions
    $suggestions = generateSuggestions($matches, $missing, $sectionScore, $achievementScore);
    
    return [
        'score' => $finalScore,
        'matched_keywords' => array_slice($matches, 0, 15),
        'missing_keywords' => array_slice($missing, 0, 15),
        'suggestions' => $suggestions,
        'keyword_match_percent' => round(($matchedCount / max(1, $totalKeywords)) * 100),
        'total_keywords_found' => $matchedCount,
        'total_keywords' => $totalKeywords
    ];
}

function extractKeywords($text) {
    // Remove common stop words
    $stopWords = ['a', 'an', 'and', 'or', 'the', 'of', 'to', 'for', 'in', 'on', 'at', 'with', 'by', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'have', 'has', 'had', 'having', 'do', 'does', 'did', 'doing', 'but', 'so', 'if', 'then', 'else', 'when', 'where', 'which', 'while', 'who', 'whom', 'this', 'that', 'these', 'those', 'such', 'as'];
    
    // Extract n-grams and single words
    $words = preg_split('/\s+/', $text);
    $keywords = [];
    
    // Get skills from database
    global $pdo;
    $stmt = $pdo->query("SELECT keyword FROM skill_keywords");
    $skillKeywords = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach($skillKeywords as $skill) {
        if(strpos($text, $skill) !== false) {
            $keywords[] = $skill;
        }
    }
    
    // Also extract common technical terms
    $techTerms = ['excel', 'word', 'powerpoint', 'outlook', 'photoshop', 'illustrator', 'figma', 'sketch', 'adobe', 'salesforce', 'hubspot', 'wordpress', 'shopify', 'seo', 'sem', 'google analytics', 'tableau', 'power bi', 'spss', 'matlab', 'r language', 'scrum master', 'product owner', 'business analyst', 'data scientist', 'machine learning', 'deep learning', 'nlp', 'computer vision'];
    
    foreach($techTerms as $term) {
        if(strpos($text, $term) !== false && !in_array($term, $keywords)) {
            $keywords[] = $term;
        }
    }
    
    // Remove duplicates and limit
    $keywords = array_unique($keywords);
    
    // If no keywords found, extract significant words
    if(count($keywords) < 3) {
        foreach($words as $word) {
            $word = trim(preg_replace('/[^a-z\-]/', '', $word));
            if(strlen($word) > 3 && !in_array($word, $stopWords) && !is_numeric($word)) {
                $keywords[] = $word;
            }
        }
        $keywords = array_slice(array_unique($keywords), 0, 20);
    }
    
    return array_slice($keywords, 0, 25);
}

function checkSections($resume) {
    $sections = [
        'skills' => ['skills', 'technical skills', 'core competencies', 'technologies'],
        'experience' => ['experience', 'work history', 'employment', 'professional background'],
        'education' => ['education', 'academic background', 'degrees', 'certifications'],
        'projects' => ['projects', 'portfolio', 'personal projects']
    ];
    
    $score = 0;
    $found = 0;
    
    foreach($sections as $section => $keywords) {
        foreach($keywords as $keyword) {
            if(strpos($resume, $keyword) !== false) {
                $found++;
                break;
            }
        }
    }
    
    $score = ($found / count($sections)) * 20;
    return $score;
}

function checkAchievements($resume) {
    // Look for numbers, percentages, dollar amounts
    $patterns = [
        '/\d+\%/',           // percentages
        '/\$\d+/',           // dollar amounts
        '/\d+\+?/',          // numbers with possible plus
        '/increased|decreased|improved|reduced|saved|generated|achieved/'
    ];
    
    $matches = 0;
    foreach($patterns as $pattern) {
        if(preg_match_all($pattern, $resume, $matches_array)) {
            $matches += count($matches_array[0]);
        }
    }
    
    $score = min(10, $matches * 2);
    return $score;
}

function checkFormatting($resume) {
    $score = 0;
    
    // Check for bullet points
    if(strpos($resume, '•') !== false || strpos($resume, '-') !== false) {
        $score += 3;
    }
    
    // Check for line breaks (paragraphs)
    $lines = explode("\n", $resume);
    $nonEmptyLines = count(array_filter($lines, function($line) { return trim($line) != ''; }));
    if($nonEmptyLines > 10) {
        $score += 3;
    }
    
    // Check for email/phone (contact info)
    if(preg_match('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/', $resume)) {
        $score += 2;
    }
    if(preg_match('/\b\d{3}[-.]?\d{3}[-.]?\d{4}\b/', $resume)) {
        $score += 2;
    }
    
    return $score;
}

function generateSuggestions($matched, $missing, $sectionScore, $achievementScore) {
    $suggestions = [];
    
    if(count($missing) > 0) {
        $topMissing = array_slice($missing, 0, 5);
        $suggestions[] = "Add these keywords to your resume: " . implode(', ', $topMissing);
    }
    
    if($sectionScore < 15) {
        $suggestions[] = "Add clear sections for Skills, Experience, and Education to improve ATS parsing";
    }
    
    if($achievementScore < 5) {
        $suggestions[] = "Include quantifiable achievements (numbers, percentages, dollar amounts)";
    }
    
    if(count($matched) < 5) {
        $suggestions[] = "Customize your resume to better match the job description";
    }
    
    if(empty($suggestions)) {
        $suggestions[] = "Great job! Your resume is well-optimized for ATS";
        $suggestions[] = "Consider adding more industry-specific certifications";
    }
    
    return $suggestions;
}

// Additional helper functions
function extractSkills($text) {
    global $pdo;
    $stmt = $pdo->query("SELECT keyword FROM skill_keywords");
    $skills = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $found = [];
    foreach($skills as $skill) {
        if(strpos($text, $skill) !== false) {
            $found[] = $skill;
        }
    }
    return $found;
}

function calculateMatchQuality($resume, $jobDesc) {
    $resumeWords = str_word_count($resume, 1);
    $jobWords = str_word_count($jobDesc, 1);
    
    $uniqueJobWords = array_unique($jobWords);
    $matches = array_intersect($resumeWords, $uniqueJobWords);
    
    return count($matches) / max(1, count($uniqueJobWords)) * 100;
}
?>