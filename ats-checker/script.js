let currentUser = null;

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.panel').forEach(panel => panel.classList.remove('active'));
    
    if(tab === 'login') {
        document.querySelectorAll('.tab-btn')[0].classList.add('active');
        document.getElementById('loginPanel').classList.add('active');
    } else {
        document.querySelectorAll('.tab-btn')[1].classList.add('active');
        document.getElementById('registerPanel').classList.add('active');
    }
}

async function register() {
    const username = document.getElementById('regUsername').value;
    const email = document.getElementById('regEmail').value;
    const password = document.getElementById('regPassword').value;
    
    if(!username || !email || !password) {
        alert('Please fill all fields');
        return;
    }
    
    const response = await fetch('api.php?action=register', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({username, email, password})
    });
    
    const data = await response.json();
    if(data.success) {
        alert('Registration successful! Please login.');
        switchTab('login');
    } else {
        alert(data.error || 'Registration failed');
    }
}

async function login() {
    const username = document.getElementById('loginUsername').value;
    const password = document.getElementById('loginPassword').value;
    
    if(!username || !password) {
        alert('Please enter username and password');
        return;
    }
    
    const response = await fetch('api.php?action=login', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({username, password})
    });
    
    const data = await response.json();
    if(data.success) {
        currentUser = data.username;
        document.getElementById('authSection').style.display = 'none';
        document.getElementById('mainApp').style.display = 'block';
        document.getElementById('creditCount').innerText = data.credits;
        loadHistory();
    } else {
        alert(data.error || 'Login failed');
    }
}

// File upload function
async function uploadResume() {
    const fileInput = document.getElementById('resumeFile');
    const file = fileInput.files[0];
    
    if(!file) {
        alert('Please select a file first');
        return;
    }
    
    const formData = new FormData();
    formData.append('resume_file', file);
    
    const uploadBtn = document.getElementById('uploadBtn');
    uploadBtn.disabled = true;
    uploadBtn.textContent = 'Uploading...';
    
    try {
        const response = await fetch('api.php?action=upload_resume', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if(data.success) {
            document.getElementById('resumeText').value = data.text;
            alert(`File "${data.filename}" uploaded successfully!`);
        } else {
            alert('Error: ' + data.error);
        }
    } catch(error) {
        alert('Upload failed: ' + error.message);
    } finally {
        uploadBtn.disabled = false;
        uploadBtn.textContent = 'Upload Resume';
    }
}

// Drag and drop functionality
function setupDragDrop() {
    const dropZone = document.getElementById('dropZone');
    
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('drag-over');
    });
    
    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('drag-over');
    });
    
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
        
        const file = e.dataTransfer.files[0];
        if(file) {
            document.getElementById('resumeFile').files = e.dataTransfer.files;
            uploadResume();
        }
    });
}

async function analyzeResume() {
    const resumeText = document.getElementById('resumeText').value;
    const jobDesc = document.getElementById('jobDesc').value;
    
    if(!resumeText || !jobDesc) {
        alert('Please provide both resume and job description');
        return;
    }
    
    const analyzeBtn = document.querySelector('.analyze-btn');
    const originalText = analyzeBtn.textContent;
    analyzeBtn.disabled = true;
    analyzeBtn.textContent = 'Analyzing...';
    
    try {
        const response = await fetch('api.php?action=analyze', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                resume_text: resumeText,
                job_description: jobDesc
            })
        });
        
        const data = await response.json();
        
        if(data.error) {
            alert(data.error);
            return;
        }
        
        if(data.success) {
            displayResults(data.result);
            document.getElementById('creditCount').innerText = data.remaining_credits;
            loadHistory();
        }
    } catch(error) {
        alert('Error: ' + error.message);
    } finally {
        analyzeBtn.disabled = false;
        analyzeBtn.textContent = originalText;
    }
}

function displayResults(result) {
    const score = result.score;
    const circumference = 283;
    const offset = circumference - (score / 100) * circumference;
    
    document.getElementById('scoreCircle').style.strokeDashoffset = offset;
    document.getElementById('scoreText').textContent = score;
    document.getElementById('matchPercent').textContent = result.keyword_match_percent + '%';
    document.getElementById('keywordsFound').textContent = result.total_keywords_found;
    document.getElementById('totalKeywords').textContent = result.total_keywords;
    
    const matchedDiv = document.getElementById('matchedKeywords');
    matchedDiv.innerHTML = '';
    result.matched_keywords.forEach(keyword => {
        matchedDiv.innerHTML += `<span>${keyword}</span>`;
    });
    
    const missingDiv = document.getElementById('missingKeywords');
    missingDiv.innerHTML = '';
    result.missing_keywords.forEach(keyword => {
        missingDiv.innerHTML += `<span>${keyword}</span>`;
    });
    
    const suggestionsList = document.getElementById('suggestionsList');
    suggestionsList.innerHTML = '';
    result.suggestions.forEach(suggestion => {
        suggestionsList.innerHTML += `<li>${suggestion}</li>`;
    });
    
    document.getElementById('results').style.display = 'block';
    document.getElementById('results').scrollIntoView({ behavior: 'smooth' });
}

async function loadHistory() {
    const response = await fetch('api.php?action=history');
    const data = await response.json();
    
    if(data.success && data.history.length > 0) {
        document.getElementById('historySection').style.display = 'block';
        const historyDiv = document.getElementById('historyList');
        historyDiv.innerHTML = '';
        
        data.history.forEach(scan => {
            historyDiv.innerHTML += `
                <div class="history-item">
                    <strong>Score: ${scan.ats_score}/100</strong>
                    <small style="float:right">${new Date(scan.scanned_at).toLocaleString()}</small>
                    <br>
                    <small>Matched ${scan.matched_keywords.length} keywords</small>
                    <p style="margin-top:10px; font-size:14px;">${scan.suggestions[0] || 'No suggestions'}</p>
                </div>
            `;
        });
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    setupDragDrop();
});