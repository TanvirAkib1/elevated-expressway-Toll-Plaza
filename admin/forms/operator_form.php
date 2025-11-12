<?php
require_once dirname(dirname(__DIR__)) . '/config/database.php';
startSession();

if (!isAdminLoggedIn()) {
    exit('Unauthorized');
}

// Initialize message variable
$message = '';
?>

<style>
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .form-group-full {
        grid-column: 1 / -1;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #2c3e50;
        font-weight: 500;
    }
    
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 1rem;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        font-size: 1rem;
        transition: border-color 0.3s ease;
    }
    
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #3498db;
    }
    
    .submit-btn {
        padding: 1rem 2rem;
        background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
    }
    
    .alert {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }
    
    .alert-success {
        background: #d5f4e6;
        color: #27ae60;
        border: 1px solid #27ae60;
    }
    
    .alert-error {
        background: #ffeaea;
        color: #e74c3c;
        border: 1px solid #e74c3c;
    }
    
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div id="form-message"></div>

<form method="POST">
    <div class="form-grid">
        <div class="form-group">
            <label for="name">Operator Name *</label>
            <input type="text" id="name" name="name" required 
                   value="">
        </div>
        
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required 
                   placeholder="Enter secure password">
        </div>
        
        <div class="form-group">
            <label for="shift">Shift *</label>
            <select id="shift" name="shift" required>
                <option value="">Select Shift</option>
                <option value="Morning (6AM-2PM)">Morning (6AM-2PM)</option>
                <option value="Evening (2PM-10PM)">Evening (2PM-10PM)</option>
                <option value="Night (10PM-6AM)">Night (10PM-6AM)</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="contact">Contact Number</label>
            <input type="tel" id="contact" name="contact" 
                   placeholder="e.g., +880 1700-000000"
                   value="">
        </div>
    </div>
    
    <button type="submit" class="submit-btn">
        <i class="fas fa-user-plus"></i> Create Operator
    </button>
</form>

<script>
document.querySelector('form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = document.querySelector('.submit-btn');
    const messageDiv = document.getElementById('form-message');
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    
    // Send AJAX request
    fetch('forms/create_operator.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
            // Clear form
            document.querySelector('form').reset();
            // Reload operators list
            loadOperators();
        } else {
            messageDiv.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.innerHTML = '<div class="alert alert-error">Network error occurred. Please try again.</div>';
    })
    .finally(() => {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-user-plus"></i> Create Operator';
    });
});
</script>