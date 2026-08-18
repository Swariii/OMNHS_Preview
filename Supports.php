<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Oriental Mindoro National High School - Support & Help Center</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Official Website of Oriental Mindoro National High School (OMNHS). Latest news, announcements, and resources for students and parents.">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="style.css">
    <style>
        .support-header {
        text-align: center;
        margin-bottom: 40px;
        padding: 20px;
        background-color: #f8f9fa;
        border-radius: 8px;
        }

        .support-header h1 {
        font-family: 'Inter', sans-serif;
        font-size: 2.5rem;
        color: #0056b3;
        margin-bottom: 10px;
        }

        .support-header p {
        font-size: 1.2rem;
        color: #666;
        }

        .faq-section, .form-section, .rating-section, .contact-section, .privacy-section, .terms-section {
        margin-bottom: 40px;
        padding: 20px;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .faq-item {
        border-bottom: 1px solid #ddd;
        margin-bottom: 10px;
        }

        .faq-question {
        background-color: #e9ecef;
        padding: 15px;
        cursor: pointer;
        font-weight: 600;
        display: flex;
        justify-content: space-between;
        align-items: center;
        }

        .faq-answer {
        display: none;
        padding: 15px;
        background-color: #f8f9fa;
        }

        .form-group {
        margin-bottom: 15px;
        }

        .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
        }

        .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-family: 'Inter', sans-serif;
        }

        .rating-stars {
        display: flex;
        justify-content: center;
        margin-bottom: 10px;
        }

        .rating-stars i {
        font-size: 2rem;
        color: #ddd;
        cursor: pointer;
        }

        .rating-stars i.active {
        color: #ffc107;
        }

        .rating-display {
        text-align: center;
        margin-bottom: 20px;
        }

        .contact-section {
        margin-bottom: 40px;
        padding: 20px;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: box-shadow 0.3s ease;
        }

        .contact-section:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }

        .contact-section h2 {
        text-align: center;
        margin-bottom: 20px;
        font-family: 'Inter', sans-serif;
        font-size: 1.8rem;
        color: #0056b3;
        }

        .contact-info {
        display: flex; /* make its content horizontal again */
        gap: 3rem; /* spacing between phone & email */
        align-items: center; /* vertically center icons and text */
        }


        .contact-item {
        text-align: center;
        padding: 15px;
        background-color: #f8f9fa;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        width: 100%; /* Full width within grid cell */
        max-width: 280px; /* Prevent items from being too wide */
        }

        .contact-item:hover {
        transform: translateY(-5px); /* Subtle lift on hover */
        box-shadow: 0 3px 6px rgba(0,0,0,0.15);
        }

        .contact-item i {
        font-size: 2rem;
        color: #0056b3;
        margin-bottom: 10px;
        transition: color 0.2s ease;
        }

        .contact-item:hover i {
        color: #004494; /* Darker blue on hover */
        }

        .contact-item p {
        margin: 0;
        font-family: 'Inter', sans-serif;
        font-size: 0.95rem;
        color: #333;
        }

        .map-container {
        width: 100%; /* Maximize width to fill the section */
        text-align: center;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: box-shadow 0.3s ease, opacity 0.5s ease;
        opacity: 0;
        animation: fadeIn 0.5s ease 0.2s forwards;
        margin-top: 20px;
        }

        .map-container:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .map-container iframe {
        width: 100%; /* Ensure iframe takes full width of container */
        height: 500px;
        border-radius: 8px;
        display: block;
        padding: 4%;
        }

        .view-larger-map {
        display: inline-block;
        margin-top: 15px;
        padding: 10px 20px;
        background-color: #0056b3;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        font-family: 'Inter', sans-serif;
        font-size: 0.9rem;
        font-weight: 600;
        transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .view-larger-map:hover {
        background-color: #004494;
        transform: scale(1.05);
        }

        @keyframes fadeIn {
        to {
        opacity: 1;
        }
        }

        /* Responsive adjustments for map */
        @media (max-width: 768px) {
        .map-container iframe {
        height: 250px;
        }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar">
        <!-- Top Header -->
        <div class="header-top">
            <div class="nav-left">
                <img src="omnhs logo.jpg" alt="OMNHS Logo" class="logo">
                <div class="school-title">
                    <h1>Oriental Mindoro National High School</h1>
                    <p>OMNHS - San Vicente East, Calapan City, Oriental Mindoro</p>
                </div>
            </div>

        </div>

        <!-- Centered Navigation Links -->
        <div class="nav-links-container">
            <div class="nav-links">
                <a href="HomePage.html"><i class="fas fa-home"></i> Home</a>
                <div class="dropdown">
                    <a href="#" class="dropdown-toggle"><i class="fas fa-newspaper"></i> News <i class="fas fa-caret-down"></i></a>
                    <ul class="dropdown-menu">
                        <li><a href="BalitangOrminians.html"><i class="fas fa-book-open"></i> Balitang Orminians</a></li>
                        <li><a href="Announcements.html"><i class="fas fa-bullhorn"></i> Announcements</a></li>
                    </ul>
                </div>
                <a href="Specializations.html"><i class="fas fa-graduation-cap"></i> Specializations</a>
                <a href="index.php"><i class="fas fa-file-alt"></i>Request Form 137</a>
                <a href="#virtual-card"><i class="fas fa-file-alt"></i> Virtual Report Card</a>
                <a href="#enrollment"><i class="fas fa-edit"></i> E-enrollment</a>
            </div>

        </div>
    </nav>

    <!-- Main Content - Support Page -->
    <main class="main-content ">
        <!-- Help Center Header -->
        <section class="support-header animate" id="support-header">
            <i class="fas fa-headset" style="font-size: 3rem; color: #0056b3; margin-bottom: 20px;"></i>
            <h1>Support & Help Center</h1>
            <p>“We’re here to assist students, parents, and the OMNHS community.”</p>
        </section>

        <!-- Frequently Asked Questions -->
        <section class="faq-section animate" id="faq-section">
            <h2>FAQs</h2>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    How can I access my Virtual Report Card? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    To access your Virtual Report Card, log in using your student ID and password provided by the school. For Junior High, visit the JHS Virtual Card link; for Senior High, use the SHS Virtual Card link. If you forget your credentials, contact the school registrar.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    I forgot my login credentials. What should I do? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    If you forgot your login details, please visit the school registrar's office or email OMNHS-School.org.ph with your full name, grade level, and section. We will assist you in resetting your credentials securely.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    How do I request Form 137 or student records? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    To request Form 137 or other student records, fill out the online request form available on our website. Provide your details, purpose of request, and any required documents. Processing may take 3-5 working days.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    Who can use the Online Enrollment system? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    The Online Enrollment system is available for new and returning students of OMNHS. Parents or guardians can assist minors. Ensure you have all required documents like birth certificate and previous school records.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    What browsers are supported by the website? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Our website is optimized for Google Chrome, Mozilla Firefox, Safari, and Microsoft Edge. For the best experience, use the latest version of your browser and ensure JavaScript is enabled.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    How long does it take to process document requests? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Document requests like Form 137 are typically processed within 3-5 working days. You will receive an email confirmation once ready for pickup or download.
                </div>
            </div>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    Is my personal data secure on this website? <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Yes, we prioritize data security. All personal information is encrypted and stored securely. We comply with Philippine data privacy laws and do not share data without consent. For more details, refer to our Privacy Policy.
                </div>
            </div>
        </section>

        <!-- Feedback Form -->
        <section class="form-section animate">
            <h2>Feedback Form</h2>
            <form id="concernForm">
                <div class="form-group">
                    <label for="fullName">Full Name</label>
                    <input type="text" id="fullName" name="fullName" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="userType">User Type</label>
                    <select id="userType" name="userType" required>
                        <option value="">Select...</option>
                        <option value="Student">Student</option>
                        <option value="Parent">Parent</option>
                        <option value="Alumni">Alumni</option>
                        <option value="Teacher">Teacher</option>
                        <option value="Visitor">Visitor</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="category">Concern Category</label>
                    <select id="category" name="category" required>
                        <option value="">Select...</option>
                        <option value="Website Issue">Website Issue</option>
                        <option value="Enrollment">Enrollment</option>
                        <option value="Records">Records</option>
                        <option value="Grades">Grades</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="message">Message / Concern</label>
                    <textarea id="message" name="message" rows="5" required></textarea>
                </div>
                <button type="submit" style="padding: 10px 20px; background-color: #0056b3; color: white; border: none; border-radius: 4px; cursor: pointer;">Submit</button>
            </form>
            <div id="successMessage" style="display: none; margin-top: 20px; color: green;">Thank you for your submission! We will get back to you soon.</div>
        </section>

        <!-- User Rating Area -->
        <section class="rating-section animate">
            <h2>User Rating Area</h2>
            <div class="rating-display">
                <p id="averageRating">Average Rating: ★★★★☆ 4.5/5 (Based on 10 ratings)</p>
            </div>
            <div class="rating-stars">
                <i class="fas fa-star" data-rating="1"></i>
                <i class="fas fa-star" data-rating="2"></i>
                <i class="fas fa-star" data-rating="3"></i>
                <i class="fas fa-star" data-rating="4"></i>
                <i class="fas fa-star" data-rating="5"></i>
            </div>
            <div class="form-group">
                <label for="ratingComment">Optional Comment</label>
                <textarea id="ratingComment" name="ratingComment" rows="3"></textarea>
            </div>
            <button id="submitRating" style="padding: 10px 20px; background-color: #0056b3; color: white; border: none; border-radius: 4px; cursor: pointer;">Submit Rating</button>
        </section>

        <!-- Contacts -->
        <section class="contact-section animate" id="contact-section">
            <h2>Contacts</h2>
            <div class="contact-info">
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <p><strong>Phone:</strong> (043) 288-0028</p>
                </div>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <p><strong>Email:</strong> OMNHS-School.org.ph</p>
                </div>
                <div class="contact-item">
                    <i class="fas fa-clock"></i>
                    <p><strong>Office Hours:</strong> Monday-Friday, 8:00 AM - 5:00 PM</p>
                </div>
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <p><strong>Address:</strong> San Vicente East, Calapan City, Oriental Mindoro</p>
                </div>
            </div>
        </section>

        <!-- Google Map Section -->
        <section class="map-section animate" id="map-section">
            <h2>Find Us on the Map</h2>
            <div class="map-container">
                <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d1090.5540383333596!2d121.17980937340438!3d13.408251589802694!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33bce9007c75d399%3A0x27e3adcb28d10747!2sOriental%20Mindoro%20National%20High%20School%20Grandstand!5e1!3m2!1sen!2sph!4v1767865355828!5m2!1sen!2sph"
                        height="300"
                        style="border:0; border-radius: 8px;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                </iframe>
                <a href="https://www.google.com/maps/search/?api=1&query=Oriental+Mindoro+National+High+School,+San+Vicente+East,+Calapan+City,+Oriental+Mindoro"
                   target="_blank"
                   class="view-larger-map">View Larger Map</a>
                <p></p>
            </div>
        </section>


        <!-- Privacy Policy -->
        <section class="privacy-section animate" id="privacy-policy">
            <h2>Privacy Policy</h2>
            <p>At Oriental Mindoro National High School (OMNHS), we are committed to protecting your privacy. This Privacy Policy explains how we collect, use, and safeguard your personal information when you use our website and services.</p>
            <p><strong>Information We Collect:</strong> We may collect personal details such as name, email, student ID, and contact information for enrollment, report cards, and support requests.</p>
            <p><strong>How We Use It:</strong> Information is used solely for educational purposes, such as processing enrollments, providing grades, and responding to inquiries. We do not sell or share data with third parties without consent.</p>
            <p><strong>Data Security:</strong> We use encryption and secure servers to protect your data. Access is limited to authorized school personnel.</p>
            <p><strong>Your Rights:</strong> You can request access, correction, or deletion of your data by contacting us. For more details, email OMNHS-School.org.ph.</p>
            <p>This policy complies with the Philippine Data Privacy Act of 2012.</p>
        </section>

        <!-- Terms of Use -->
        <section class="terms-section animate" id="terms-of-use">
            <h2>Terms of Use</h2>
            <p>By accessing the OMNHS website, you agree to these Terms of Use. Please read them carefully.</p>
            <p><strong>Acceptance:</strong> Use of this site constitutes acceptance of these terms. If you do not agree, do not use the site.</p>
            <p><strong>Use of Services:</strong> The website is for educational purposes only. Users must provide accurate information and not misuse services like enrollment or report cards.</p>
            <p><strong>Liability:</strong> OMNHS is not liable for any damages from website use. We strive for accuracy but do not guarantee error-free content.</p>
            <p><strong>Intellectual Property:</strong> All content is owned by OMNHS. Unauthorized use is prohibited.</p>
            <p><strong>Changes:</strong> We may update these terms at any time. Continued use implies acceptance.</p>
            <p>For questions, contact us at OMNHS-School.org.ph.</p>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <div class="footer-section">
                <h4>Services</h4>
                <a href="HomePage.html#virtual-card">Virtual Report Card</a>
                <a href="HomePage.html#enrollment">E-enrollment</a>
                <a href="index.php">Form 137 Request</a>
            </div>
            <div class="footer-section">
                <h4>About</h4>
                <a href="about-website.html#about-us">About Us</a>
                <a href="about-website.html#mission">Our Mission</a>
                <a href="about-website.html#team">Our Team</a>
                <a href="about-website.html#history">History</a>
            </div>
            <div class="footer-section">
                <h4>Support</h4>
                <a href="Supports.php">FAQs</a>
                <a href="Supports.php#contact-section">Contact</a>
                <a href="Supports.php#support-header">Help Center</a>
                <a href="Supports.php#privacy-policy">Privacy Policy</a>
                <a href="Supports.php#terms-of-use">Terms of Use</a>
            </div>
            <div class="footer-section">
                <h4>Social Media</h4>
                <a href="https://www.facebook.com/omnhsofficialpage"><i class="fab fa-facebook"></i> Facebook</a>
            </div>
        </div>
        <p>&copy; 2026 Oriental Mindoro National High School. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>

    <script>
        // JavaScript for FAQ toggle
        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('i');
            if (answer.style.display === 'block') {
                answer.style.display = 'none';
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            } else {
                answer.style.display = 'block';
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
            }
        }
    </script>

    <!--Feedback-->
    <script>
    document.getElementById('concernForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const fullName = document.getElementById('fullName').value.trim();
    const email = document.getElementById('email').value.trim();
    const userType = document.getElementById('userType').value;
    const category = document.getElementById('category').value;
    const message = document.getElementById('message').value.trim();

    if (!fullName || !email || !userType || !category || !message) {
        alert('Please fill in all required fields.');
        return;
    }

    fetch('support_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            action: 'feedback',
            fullName: fullName,
            email: email,
            userType: userType,
            category: category,
            message: message
        })
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message || 'Report Submitted!');

        if (data.success) {
            document.getElementById('successMessage').style.display = 'block';
            document.getElementById('concernForm').reset();

            setTimeout(() => {
                document.getElementById('successMessage').style.display = 'none';
            }, 5000);
        }
    })
    .catch(error => {
        console.error(error);
        alert('Server error. Please try again later.');
    });
});
    </script>
    <!--Ratings-->
    <script>
        let currentRating = 0;
const stars = document.querySelectorAll('.rating-stars i');

stars.forEach(star => {
    star.addEventListener('click', () => {
        currentRating = parseInt(star.dataset.rating);

        stars.forEach(s => s.classList.remove('active'));
        for (let i = 0; i < currentRating; i++) {
            stars[i].classList.add('active');
        }
    });
});

document.getElementById('submitRating').addEventListener('click', () => {

    const comment = document.getElementById('ratingComment').value.trim();

    if (currentRating === 0) {
        alert('Please select a rating.');
        return;
    }

    fetch('support_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'rating',
            rating: currentRating,
            comment: comment
        })
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message || 'Rating Submitted, thank you!');

        if (data.success) {
            currentRating = 0;
            stars.forEach(s => s.classList.remove('active'));
            document.getElementById('ratingComment').value = '';
        }
    })
    .catch(() => alert('Server error.'));
});

    </script>
</body>
</html>
