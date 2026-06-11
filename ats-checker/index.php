<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATS Score Checker - Upload Resume (PDF/DOCX)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎯 ATS Score Checker</h1>
            <p>Upload Resume (PDF/DOCX) & Paste Job Description</p>
        </div>

        <!-- Login/Register Section -->
        <div id="authSection" class="auth-section">
            <div class="tabs">
                <button class="tab-btn active" onclick="switchTab('login')">Login</button>
                <button class="tab-btn" onclick="switchTab('register')">Register</button>
            </div>
            
            <div id="loginPanel" class="panel active">
                <input type="text" id="loginUsername" placeholder="Username" class="input-field">
                <input type="password" id="loginPassword" placeholder="Password" class="input-field">
                <button onclick="login()" class="btn btn-primary">Login</button>
            </div>
            
            <div id="registerPanel" class="panel">
                <input type="text" id="regUsername" placeholder="Username" class="input-field">
                <input type="email" id="regEmail" placeholder="Email" class="input-field">
                <input type="password" id="regPassword" placeholder="Password" class="input-field">
                <button onclick="register()" class="btn btn-primary">Register</button>
            </div>
        </div>

        <!-- Main App -->
        <div id="mainApp" style="display:none;">
            <div class="credits-bar">
                <span>⭐ Credits Available: <strong id="creditCount">0</strong></span>
                <span class="info-text">Each analysis uses 1 credit</span>
            </div>

            <div class="input-grid">
                <div class="input-card">
                    <h3>📄 Upload Resume</h3>
                    
                    <!-- File Upload Area -->
                    <div id="dropZone" class="upload-area">
                        <div class="upload-icon">📁</div>
                        <p>Drag & Drop your resume here</p>
                        <p>or</p>
                        <input type="file" id="resumeFile" accept=".pdf,.docx,.txt" style="display:none">
                        <button onclick="document.getElementById('resumeFile').click()" class="upload-btn">Choose File</button>
                        <button id="uploadBtn" onclick="uploadResume()" class="upload-submit">Upload Resume</button>
                        <p class="file-info">Supported: PDF, DOCX, TXT (Max 5MB)</p>
                    </div>
                    
                    <!-- OR Paste Text -->
                    <div class="or-divider">OR</div>
                    
                    <h3>📝 Or Paste Resume Text</h3>
                    <textarea id="resumeText" placeholder="Paste your resume text here..."></textarea>
                </div>
                
                <div class="input-card">
                    <h3>💼 Job Description</h3>
                    <textarea id="jobDesc" placeholder="Paste the job description here..."></textarea>
                    <div class="upload-hint">💡 Tip: Copy the full job posting for better analysis</div>
                </div>
            </div>

            <button onclick="analyzeResume()" class="analyze-btn">🔍 Analyze ATS Score</button>

            <!-- Results -->
            <div id="results" style="display:none;">
                <div class="result-card">
                    <div class="score-container">
                        <div class="score-circle">
                            <svg viewBox="0 0 100 100">
                                <circle cx="50" cy="50" r="45" fill="none" stroke="#e0e0e0" stroke-width="10"/>
                                <circle id="scoreCircle" cx="50" cy="50" r="45" fill="none" stroke="#4caf50" stroke-width="10" stroke-dasharray="283" stroke-dashoffset="283"/>
                                <text x="50" y="55" text-anchor="middle" font-size="20" fill="#333" font-weight="bold" id="scoreText">0</text>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="stats">
                        <div class="stat-box">
                            <span class="stat-label">Keyword Match</span>
                            <span class="stat-value" id="matchPercent">0%</span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-label">Keywords Found</span>
                            <span class="stat-value" id="keywordsFound">0</span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-label">Total Keywords</span>
                            <span class="stat-value" id="totalKeywords">0</span>
                        </div>
                    </div>
                    
                    <div class="keywords-section">
                        <div class="matched-box">
                            <h4>✅ Matched Keywords</h4>
                            <div id="matchedKeywords" class="keyword-list"></div>
                        </div>
                        <div class="missing-box">
                            <h4>⚠️ Missing Keywords</h4>
                            <div id="missingKeywords" class="keyword-list"></div>
                        </div>
                    </div>
                    
                    <div class="suggestions-box">
                        <h4>💡 Suggestions to Improve</h4>
                        <ul id="suggestionsList"></ul>
                    </div>
                </div>
            </div>

            <!-- History -->
            <div id="historySection" style="display:none;">
                <h3>📊 Recent Scans</h3>
                <div id="historyList"></div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>