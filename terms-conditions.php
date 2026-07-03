<?php
include 'includes/config.php';
include 'includes/header.php';
?>

<div class="terms-container">
    <div class="terms-header">
        <h1>Terms and Conditions</h1>
    </div>
        <section class="terms-section">
            <h2>1. Booking and Usage Details</h2>
            <ul>
                <li>Each booking includes 2 bats, 3 balls, and stumps.</li>
                <li>Each cricket box can accommodate 5 to 10 people at a time.</li>
                <li>Bookings are confirmed only after full payment.</li>
                <li>Users must arrive on time and vacate promptly at the end of their session.</li>
                <li>No food, beverages, smoking, or alcohol are allowed in the cricket boxes.</li>
                <li>Users are responsible for any damage to equipment or facilities.</li>
                <li>Cancellations are eligible for a full refund</li>
            </ul>
        </section>

        <section class="terms-section">
            <h2>2. Liability and Waiver</h2>
            <p>By using our facilities, you acknowledge that cricket and related activities involve inherent risks. Users participate at their own risk and are responsible for their own safety. Cricbox is not liable for any injuries, accidents, or loss of personal belongings during the use of our facilities.</p>
        </section>

        <section class="terms-section">
            <h2>3. Contact Information</h2>
            <p>If you have any questions or concerns regarding these Terms and Conditions, please contact us at:</p>
            <p>Email: cricboxofficial1@gmail.com<br>
            Phone: +91 6354166519</p>
        </section>
    </div>
</div>

<style>
.terms-container {
    max-width: 1000px;
    margin: 100px auto 50px;
    padding: 0 20px;
    font-family: 'Arial', sans-serif;
    color: #333;
}

.terms-header {
    text-align: center;
    margin-bottom: 40px;
}

.terms-header h1 {
    color: #2c3e50;
    font-size: 2.5em;
    margin-bottom: 10px;
}

.terms-header p {
    color: #7f8c8d;
    font-size: 1em;
}

.terms-content {
    background: white;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.1);
}

.terms-section {
    margin-bottom: 30px;
}

.terms-section h2 {
    color: #2c3e50;
    font-size: 1.5em;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #ecf0f1;
}

.terms-section p {
    line-height: 1.6;
    margin-bottom: 15px;
}

.terms-section ul {
    padding-left: 20px;
}

.terms-section li {
    margin-bottom: 10px;
    line-height: 1.6;
}

@media (max-width: 768px) {
    .terms-container {
        margin-top: 80px;
    }
    
    .terms-content {
        padding: 25px;
    }
    
    .terms-header h1 {
        font-size: 2em;
    }
    
    .terms-section h2 {
        font-size: 1.3em;
    }
}
</style>

<?php include 'includes/footer.php'; ?> 