<?php
include 'includes/config.php';
include 'includes/header.php';

// Updated query to get average rating per venue
$query = "SELECT 
    v.*,
    COUNT(DISTINCT b.Box_id) as box_count,
    MIN(b.Price) as min_price,
    MAX(b.Price) as max_price,
    AVG(COALESCE(f.Rating, 0)) as venue_rating,
    COUNT(DISTINCT f.Feedback_id) as review_count
FROM Venue_details_tbl v
LEFT JOIN Box_details_tbl b ON v.Venue_id = b.Venue_id
LEFT JOIN Feedback_details_tbl f ON b.Box_id = f.Box_id
GROUP BY v.Venue_id
ORDER BY venue_rating DESC";

$venues = mysqli_query($conn, $query);
?>

<style>
/* Main Container */
.venues-container {
    max-width: 1200px; /* Reduced max-width for better readability */
    margin: 20px auto 40px auto; /* Adjusted top margin */
    padding: 0 20px;
}

/* Filter Style */
.filter-section {
    background: white;
    padding: 20px 0; /* Adjust padding */
    box-shadow: var(--shadow);
    z-index: 100;
    margin-top: 80px; /* Increased margin to push it below the header */
}

.filter-wrapper {
    max-width: 1200px; /* Match container width */
    margin: 0 auto; /* Center the filter wrapper */
    padding: 0 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* Combined Search and Filter Style */
.filter-combined {
    display: flex;
    align-items: center;
    gap: 15px; /* Space between search and filter */
    width: 100%; /* Full width */
}

/* Search Input Style */
.search-box {
    flex: 1; /* Allow search box to take available space */
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 15px 20px 15px 50px; /* Adjusted padding for compactness */
    font-size: 1rem;
    color: var(--primary);
    background-color: var(--light);
    border: 2px solid transparent;
    border-radius: 30px;
    transition: var(--transition);
}

.search-box input:focus {
    outline: none;
    background-color: white;
    border-color: var(--accent);
}

.search-box i {
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray);
    font-size: 1.1rem;
}

/* Filter Dropdown Style */
.filter-item {
    position: relative;
    width: 200px; /* Adjusted width for compactness */
}

.filter-item select {
    width: 100%;
    padding: 15px 45px 15px 20px; /* Adjusted padding for compactness */
    font-size: 1rem;
    color: var(--primary);
    background-color: var(--light);
    border: 2px solid transparent;
    border-radius: 30px;
    cursor: pointer;
    appearance: none;
    transition: var(--transition);
}

.filter-item::after {
    content: '\f107';
    font-family: 'Font Awesome 5 Free';
    font-weight: 900;
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary);
    pointer-events: none;
}

.filter-item select:hover,
.filter-item select:focus {
    background-color: white;
    border-color: var(--accent);
    outline: none;
}

/* Venue Grid */
.venue-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 30px;
    padding: 60px 0;
}

/* Venue Card */
.venue-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.venue-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
}

.venue-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.venue-card:hover img {
    transform: scale(1.1);
}

.venue-info {
    padding: 20px;
}

.venue-info h3 {
    color: var(--primary);
    font-size: 1.3rem;
    margin-bottom: 12px;
    font-weight: 600;
}

.venue-meta {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    color: var(--gray);
    font-size: 0.9rem;
}

.venue-meta i {
    color: var(--secondary);
}

.venue-info p {
    color: var(--gray);
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.btn-view-venue {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 10px 25px;
    background: transparent;
    color: var(--dark);
    border: 2px solid var(--dark);
    border-radius: 25px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-view-venue i {
    transition: transform 0.3s ease;
}

.btn-view-venue:hover {
    background: var(--dark);
    color: var(--light);
}

.btn-view-venue:hover i {
    transform: translateX(5px);
}

@media (max-width: 768px) {
    .filter-wrapper {
        flex-direction: column;
        padding: 0 15px;
    }
    
    .search-box,
    .filter-item {
        width: 100%;
        max-width: 100%;
    }

    .venues-container {
        margin-top: 180px;
    }
    
    .venue-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
</style>

<div class="filter-section">
    <div class="filter-wrapper">
        <div class="filter-combined">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search by venue name or location...">
            </div>
            <div class="filter-item">
                <select id="areaFilter">
                    <option value="">All Areas</option>
                    <?php
                    $areaQuery = "SELECT DISTINCT Address FROM Venue_details_tbl ORDER BY Address";
                    $areaResult = mysqli_query($conn, $areaQuery);
                    while($area = mysqli_fetch_assoc($areaResult)) {
                        $addressParts = explode(',', $area['Address']);
                        $areaName = trim($addressParts[0]);
                        if(!empty($areaName)) {
                            echo '<option value="' . htmlspecialchars($areaName) . '">' . htmlspecialchars($areaName) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="venues-container">
    <div class="venue-grid">
        <?php while($venue = mysqli_fetch_assoc($venues)): ?>
            <div class="venue-card" data-rating="<?php echo $venue['venue_rating']; ?>">
                <img 
                    src="assets/images/venues/<?php echo htmlspecialchars($venue['V_Picture']); ?>" 
                    alt="<?php echo htmlspecialchars($venue['VName']); ?>"
                    onerror="this.src='assets/images/venues/default-venue.jpg';"
                >
                <div class="venue-info">
                    <h3><?php echo htmlspecialchars($venue['VName']); ?></h3>
                    
                    <div class="venue-meta">
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($venue['Address']); ?></span>
                    </div>
                    
                    <p><?php echo htmlspecialchars($venue['Description']); ?></p>
                    
                    <a href="venue-details.php?id=<?php echo $venue['Venue_id']; ?>" class="btn-view-venue">
                        View Venue <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('input', filterVenues);
document.getElementById('areaFilter').addEventListener('change', filterVenues);

function filterVenues() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const selectedArea = document.getElementById('areaFilter').value.toLowerCase();
    let visibleCount = 0;
    
    document.querySelectorAll('.venue-card').forEach(card => {
        const venueName = card.querySelector('.venue-info h3').textContent.toLowerCase();
        const venueLocation = card.querySelector('.venue-meta').textContent.toLowerCase();
        
        const searchMatch = !searchTerm || 
            venueName.includes(searchTerm) || 
            venueLocation.includes(searchTerm);
        const areaMatch = !selectedArea || venueLocation.includes(selectedArea);
        
        if (searchMatch && areaMatch) {
            card.style.display = 'block'; // Keep the original display type
            card.style.width = ''; // Reset width to CSS default
            card.style.maxWidth = ''; // Reset max-width
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Ensure grid layout is maintained when filtering
    const venueGrid = document.querySelector('.venue-grid');
    if (visibleCount > 0) {
        venueGrid.style.display = 'grid'; // Ensure grid display is used
        venueGrid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(300px, 1fr))'; // Restore grid template
    }
}
</script>

<?php include 'includes/footer.php'; ?>