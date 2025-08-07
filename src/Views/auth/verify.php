<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title">Verify Login</h1>
        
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
        
        <div class="auth-message">
            <p>
                A secure login link has been sent to your email address. 
                Click the link in your email to complete the login process.
            </p>
            
            <?php if (isset($token) && $this->config('app.environment') === 'dev'): ?>
            <div class="dev-info">
                <p class="dev-notice">Development Mode Information:</p>
                <p>
                    <strong>Token:</strong> <?= $this->escape($token ?? 'No token provided') ?>
                </p>
                <div class="auth-actions">
                    <a href="/auth/verify/<?= $this->escape($token ?? '') ?>" class="btn btn-primary btn-block">Complete Login</a>
                </div>
            </div>
            <?php else: ?>
            <p>
                If you don't see the email in your inbox, please check your spam folder.
                The login link will expire in 24 hours for security reasons.
            </p>
            <?php endif; ?>
        </div>
        
        <div class="auth-actions">
            <a href="/auth/login" class="btn btn-secondary btn-block">Back to Login</a>
        </div>
        
        <div class="auth-footer">
            <p>
                <a href="/auth/login">Back to Login</a> | <a href="/">Return to Home</a>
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
    
    .auth-message {
        margin-bottom: 1.5rem;
        color: #666;
    }
    
    .auth-actions {
        margin-bottom: 1.5rem;
    }
    
    .btn {
        padding: 0.75rem;
        font-size: 1rem;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }
    
    .btn-primary {
        background-color: #3498db;
        color: white;
        border: none;
    }
    
    .btn-block {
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
    
    .dev-info {
        margin-top: 1.5rem;
        padding: 1rem;
        background-color: #fff3cd;
        border: 1px dashed #ffeeba;
        border-radius: 4px;
    }
    
    .dev-notice {
        font-weight: bold;
        color: #856404;
        margin-bottom: 0.5rem;
    }
    
    .btn-secondary {
        background-color: #6c757d;
        color: white;
        border: none;
    }
</style>