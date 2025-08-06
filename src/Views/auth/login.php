<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title">Login</h1>
        
        <?php if ($this->hasFlash('error')): ?>
            <div class="alert alert-danger">
                <?= $this->escape($this->flash('error')) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($this->hasFlash('success')): ?>
            <div class="alert alert-success">
                <?= $this->escape($this->flash('success')) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($this->hasFlash('info')): ?>
            <div class="alert alert-info">
                <?= $this->escape($this->flash('info')) ?>
            </div>
        <?php endif; ?>
        
        <p class="auth-description">
            Enter your email address to receive a login link.
            No password required.
        </p>
        
        <form action="/auth/login" method="post" class="auth-form">
            <?= $this->csrf() ?>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required autofocus>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">Send Login Link</button>
            </div>
        </form>
        
        <div class="auth-footer">
            <p>
                <a href="/">Return to Home</a>
            </p>
        </div>
    </div>
</div>

<style>
    .auth-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 80vh;
    }
    
    .auth-card {
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        padding: 2rem;
        width: 100%;
        max-width: 400px;
    }
    
    .auth-title {
        text-align: center;
        margin-bottom: 1.5rem;
        color: #333;
    }
    
    .auth-description {
        text-align: center;
        margin-bottom: 1.5rem;
        color: #666;
    }
    
    .auth-form .form-group {
        margin-bottom: 1.5rem;
    }
    
    .auth-form label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
    }
    
    .auth-form .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
    }
    
    .auth-form .btn {
        padding: 0.75rem;
        font-size: 1rem;
        border-radius: 4px;
        cursor: pointer;
    }
    
    .auth-form .btn-primary {
        background-color: #3498db;
        color: white;
        border: none;
    }
    
    .auth-form .btn-block {
        width: 100%;
        display: block;
    }
    
    .auth-footer {
        text-align: center;
        margin-top: 1.5rem;
    }
    
    .auth-footer a {
        color: #3498db;
        text-decoration: none;
    }
    
    .auth-footer a:hover {
        text-decoration: underline;
    }
    
    .alert {
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        border-radius: 4px;
    }
    
    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .alert-info {
        background-color: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
</style>