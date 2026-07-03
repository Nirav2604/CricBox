<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - CricBox</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-color: var(--light);
        }

        .contact-container {
            padding: 20px;
            margin-top: 80px;
            min-height: auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            background-color: var(--light);
            gap: 15px;
            overflow: hidden; /* Prevent scrolling */
        }

        .contact-wrapper {
            max-width: 500px;
            width: 100%;
        }

        .contact-form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 20px; /* Add space at bottom */
        }

        /* Form Styles - Adjusted for better fit */
        .form-group {
            margin-bottom: 12px; /* Reduced margin */
        }

        .form-group label {
            display: block;
            margin-bottom: 4px; /* Reduced margin */
            color: var(--primary);
            font-weight: 500;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            transition: var(--transition);
            font-size: 14px;
        }

        textarea.form-control {
            min-height: 70px; /* Reduced height */
            max-height: 70px; /* Fixed height */
            resize: none; /* Prevent resizing */
        }

        .section-title {
            color: var(--primary);
            font-size: 22px;
            margin-bottom: 20px;
            position: relative;
            text-align: center;
        }

        .section-title::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: -8px;
            width: 40px;
            height: 2px;
            background: var(--secondary);
            transform: translateX(-50%);
        }

        .submit-btn {
            background: var(--secondary);
            color: white;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: var(--transition);
            width: 100%;
            margin-top: 10px;
        }

        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            font-size: 14px;
        }

        .alert-success {
            background-color: var(--success);
            color: white;
        }

        .alert-danger {
            background-color: var(--danger);
            color: white;
        }

        /* Alert Styles */
        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            font-size: 14px;
        }

        .alert-success {
            background-color: var(--success);
            color: white;
        }

        .alert-danger {
            background-color: var(--danger);
            color: white;
        }

        /* Contact Form Box Styles */
        .contact-form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 20px; /* Add space at bottom */
        }

        /* Section Title Styles */
        .section-title {
            color: var(--primary);
            font-size: 22px;
            margin-bottom: 25px;
            position: relative;
            text-align: center;
        }

        .section-title::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: -8px;
            width: 40px;
            height: 2px;
            background: var(--secondary);
            transform: translateX(-50%);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: var(--primary);
            font-weight: 500;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            transition: var(--transition);
            font-size: 14px;
        }

        .form-control:focus {
            border-color: var(--accent);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        textarea.form-control {
            min-height: 80px;
            max-height: 150px;
            resize: vertical;
        }

        /* Button Styles */
        .submit-btn {
            background: var(--secondary);
            color: white;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: var(--transition);
            width: 100%;
            margin-top: 10px;
        }

        .submit-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .contact-container {
                padding: 30px 15px;
            }

            .contact-form {
                padding: 25px;
            }

            .section-title {
                font-size: 22px;
            }
        }

        /* Additional Mobile Adjustments */
        @media (max-width: 480px) {
            .contact-container {
                padding: 20px 15px;
            }

            .contact-form {
                padding: 20px;
            }

            .section-title {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="contact-container">
        <?php 
        // Check for message in session
        if (isset($_SESSION['contact_message'])): ?>
            <div class="alert <?php echo $_SESSION['contact_status'] === 'success' ? 'alert-success' : 'alert-danger'; ?>">
                <?php echo $_SESSION['contact_message']; ?>
            </div>
            <?php 
            // Clear the message after displaying
            unset($_SESSION['contact_message']);
            unset($_SESSION['contact_status']);
        endif; 
        ?>
        
        <div class="contact-wrapper">
            <div class="contact-form">
                <h2 class="section-title">Send Message</h2>
                <form action="process_contact.php" method="POST">
                    <div class="form-group">
                        <label for="name">Your Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" class="form-control" id="subject" name="subject" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea class="form-control" id="message" name="message" required></textarea>
                    </div>
                    <button type="submit" class="submit-btn">Send Message</button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const subject = document.getElementById('subject').value.trim();
            const message = document.getElementById('message').value.trim();
            
            if (!name || !email || !subject || !message) {
                e.preventDefault();
                alert('Please fill in all fields');
            }
        });
    </script>
</body>
</html>
