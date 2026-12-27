<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background: rgba(102, 126, 234, 0.95); backdrop-filter: blur(10px);">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fas fa-mobile-alt me-2"></i>Tsflix
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#features">Features</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#about">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#contact">Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link btn btn-light text-primary ms-2 px-3" href="login.php">Login</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content">
                    <h1 class="hero-title"><?php echo htmlspecialchars($homepageContent['hero_title']); ?></h1>
                    <h2 class="hero-subtitle"><?php echo htmlspecialchars($homepageContent['hero_subtitle']); ?></h2>
                    <p class="hero-description"><?php echo htmlspecialchars($homepageContent['hero_description']); ?></p>
                    <a href="<?php echo htmlspecialchars($homepageContent['hero_button_link']); ?>" class="btn-hero">
                        <i class="fas fa-arrow-right me-2"></i><?php echo htmlspecialchars($homepageContent['hero_button_text']); ?>
                    </a>
                    <a href="download-app.php" class="btn-hero ms-3" style="background: rgba(255,255,255,0.1); border: 2px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-download me-2"></i>Download App
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-mobile-alt" style="font-size: 15rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Floating Elements -->
    <div class="floating-elements">
        <div class="floating-element"></div>
        <div class="floating-element"></div>
        <div class="floating-element"></div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="features-section">
    <div class="container">
        <h2 class="section-title"><?php echo htmlspecialchars($homepageContent['features_title']); ?></h2>
        <p class="section-subtitle"><?php echo htmlspecialchars($homepageContent['features_subtitle']); ?></p>
        <div class="row">
            <?php foreach ($features as $feature): ?>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="<?php echo htmlspecialchars($feature['icon']); ?>"></i>
                    </div>
                    <h3 class="feature-title"><?php echo htmlspecialchars($feature['title']); ?></h3>
                    <p class="feature-description"><?php echo htmlspecialchars($feature['description']); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <?php foreach ($stats as $stat): ?>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="<?php echo htmlspecialchars($stat['icon']); ?>"></i>
                    </div>
                    <div class="stat-value"><?php echo htmlspecialchars($stat['value']); ?></div>
                    <div class="stat-title"><?php echo htmlspecialchars($stat['title']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="about-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title"><?php echo htmlspecialchars($homepageContent['about_title']); ?></h2>
                <p class="about-content"><?php echo htmlspecialchars($homepageContent['about_content']); ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <h2 class="section-title">What Our Customers Say</h2>
        <p class="section-subtitle">Don't just take our word for it - hear from our satisfied customers</p>
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="testimonial-card">
                    <p class="testimonial-text">"Tsflix has revolutionized how I manage my mobile recharges and bill payments. The interface is intuitive and the service is lightning fast!"</p>
                    <div class="testimonial-author">Sarah Johnson</div>
                    <div class="testimonial-role">Business Owner</div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="testimonial-card">
                    <p class="testimonial-text">"I've been using Tsflix for over a year now. The commission system is transparent and the support team is always helpful."</p>
                    <div class="testimonial-author">Michael Chen</div>
                    <div class="testimonial-role">Retailer</div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="testimonial-card">
                    <p class="testimonial-text">"The best part about Tsflix is the reliability. I've never had a failed transaction, and the money is always credited instantly."</p>
                    <div class="testimonial-author">Priya Sharma</div>
                    <div class="testimonial-role">Distributor</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="contact" class="contact-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title"><?php echo htmlspecialchars($homepageContent['contact_title']); ?></h2>
                <div class="row mt-5">
                    <div class="col-md-4">
                        <div class="contact-item justify-content-center">
                            <i class="fas fa-envelope contact-icon"></i>
                            <span class="contact-text"><?php echo htmlspecialchars($homepageContent['contact_email']); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="contact-item justify-content-center">
                            <i class="fas fa-phone contact-icon"></i>
                            <span class="contact-text"><?php echo htmlspecialchars($homepageContent['contact_phone']); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="contact-item justify-content-center">
                            <i class="fas fa-map-marker-alt contact-icon"></i>
                            <span class="contact-text"><?php echo htmlspecialchars($homepageContent['contact_address']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content">
            <h2 class="cta-title">Ready to Get Started?</h2>
            <p class="cta-subtitle">Join thousands of satisfied customers and start your journey with Tsflix today</p>
            <a href="login.php" class="btn-cta">
                <i class="fas fa-rocket me-2"></i>Start Your Journey
            </a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-links">
                <a href="#features" class="footer-link">Features</a>
                <a href="#about" class="footer-link">About</a>
                <a href="#contact" class="footer-link">Contact</a>
                <a href="login.php" class="footer-link">Login</a>
                <a href="register.php" class="footer-link">Register</a>
            </div>
            
            <div class="social-links">
                <a href="#" class="social-link" title="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="social-link" title="Twitter">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="social-link" title="LinkedIn">
                    <i class="fab fa-linkedin-in"></i>
                </a>
                <a href="#" class="social-link" title="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
            </div>
            
            <p class="mb-0"><?php echo htmlspecialchars($homepageContent['footer_text']); ?></p>
        </div>
    </div>
</footer>
