<?php 
require_once __DIR__ . '/includes/session_boot.php'; 
include 'db.php'; 
include 'navbar.php';

// Fetch unique departure locations
$sql_dep = "SELECT DISTINCT noi_khoi_hanh FROM Tours WHERE noi_khoi_hanh IS NOT NULL AND noi_khoi_hanh != '' ORDER BY noi_khoi_hanh ASC";
$res_dep = mysqli_query($conn, $sql_dep);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sÃ¡ch tour - MIá»€NTÃ‚Y Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: #F8FAFC;
        }
        .page-header {
            background: white;
            padding: 2rem 0;
            border-bottom: 1px solid #E2E8F0;
            margin-bottom: 2rem;
        }
        .page-header h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #00284D;
            text-transform: uppercase;
            margin: 0;
        }
        .filter-sidebar {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            position: sticky;
            top: 20px;
        }
        .filter-sidebar h5 {
            font-size: 1rem;
            font-weight: 700;
            color: #0F172A;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #E2E8F0;
        }
        .filter-section {
            margin-bottom: 1.5rem;
        }
        .filter-section .filter-label {
            font-weight: 600;
            color: #1E293B;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            display: block;
        }
        .price-range-inputs {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
        }
        .price-range-inputs input {
            font-size: 0.875rem;
            padding: 0.5rem;
        }
        .price-range-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.8125rem;
            color: #00558F;
            font-weight: 600;
        }
        .filter-radio {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
        }
        .filter-radio input[type="radio"] {
            margin-right: 0.5rem;
        }
        .filter-radio label {
            font-size: 0.875rem;
            color: #475569;
            cursor: pointer;
            margin: 0;
        }
        .transport-buttons {
            display: flex;
            gap: 0.75rem;
        }
        .transport-btn {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            background: white;
            transition: all 0.2s ease;
            cursor: pointer;
            text-align: center;
            font-size: 0.875rem;
            color: #475569;
        }
        .transport-btn:hover {
            border-color: #0284C7;
            background: #F0F9FF;
        }
        .transport-btn.active {
            border-color: #00558F;
            background: #00558F;
            color: white;
        }
        .transport-btn i {
            font-size: 1.25rem;
            display: block;
            margin-bottom: 0.25rem;
        }
        .results-header {
            background: white;
            padding: 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        }
        .results-count {
            font-size: 1.125rem;
            font-weight: 700;
            color: #0F172A;
        }
        .results-count .count {
            color: #FF862E;
        }
        .view-toggle {
            display: flex;
            gap: 0.5rem;
        }
        .view-toggle button {
            width: 36px;
            height: 36px;
            border: 1px solid #E2E8F0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .view-toggle button.active {
            background: #00558F;
            color: white;
            border-color: #00558F;
        }
        .tour-grid-wrapper {
            position: relative;
            min-height: 400px;
        }
        #loading-indicator {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 100;
            text-align: center;
        }
        .btn-clear-filters {
            width: 100%;
            padding: 0.75rem;
            background: white;
            color: #DC2626;
            border: 2px solid #DC2626;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-clear-filters:hover {
            background: #DC2626;
            color: white;
        }
    </style>
</head>
<body>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Trang chá»§</a></li>
                <li class="breadcrumb-item"><a href="index.php#tour-section">Tour</a></li>
                <li class="breadcrumb-item active">Danh sÃ¡ch tour</li>
            </ol>
        </nav>
        <h1>DANH SÃCH TOUR DU Lá»ŠCH</h1>
    </div>
</div>

<div class="container pb-5">
    <div class="row">
        <!-- Left Sidebar Filter -->
        <aside class="col-lg-3 col-md-4 mb-4">
            <div class="filter-sidebar">
                <h5>NgÃ¢n sÃ¡ch</h5>
                
                <!-- Price Range -->
                <div class="filter-section">
                    <div class="price-range-inputs">
                        <input type="number" id="price-min" class="form-control form-control-sm" placeholder="0Ä‘" value="0" min="0">
                        <span style="color: #94A3B8;">-</span>
                        <input type="number" id="price-max" class="form-control form-control-sm" placeholder="80,000,000Ä‘" value="80000000" min="0">
                    </div>
                    <div class="price-range-labels">
                        <span id="price-min-label">0Ä‘</span>
                        <span id="price-max-label">80,000,000Ä‘</span>
                    </div>
                </div>

                <h5 class="mt-4">Sáº¯p xáº¿p káº¿t quáº£</h5>
                
                <!-- Sort Options -->
                <div class="filter-section">
                    <div class="filter-radio">
                        <input type="radio" id="sort-best" name="sort" value="best_match" checked>
                        <label for="sort-best">PhÃ¹ há»£p nháº¥t</label>
                    </div>
                    <div class="filter-radio">
                        <input type="radio" id="sort-price-asc" name="sort" value="price_asc">
                        <label for="sort-price-asc">GiÃ¡ tháº¥p nháº¥t</label>
                    </div>
                    <div class="filter-radio">
                        <input type="radio" id="sort-price-desc" name="sort" value="price_desc">
                        <label for="sort-price-desc">GiÃ¡ cao nháº¥t</label>
                    </div>
                    <div class="filter-radio">
                        <input type="radio" id="sort-newest" name="sort" value="newest">
                        <label for="sort-newest">Má»›i nháº¥t</label>
                    </div>
                </div>

                <h5 class="mt-4">Äiá»ƒm khá»Ÿi hÃ nh</h5>
                
                <!-- Departure Location -->
                <div class="filter-section">
                    <select id="departure-select" class="form-select form-select-sm">
                        <option value="">Há»“ ChÃ­ Minh</option>
                        <?php 
                        mysqli_data_seek($res_dep, 0);
                        while($row = mysqli_fetch_assoc($res_dep)): 
                        ?>
                            <option value="<?php echo htmlspecialchars($row['noi_khoi_hanh']); ?>">
                                <?php echo htmlspecialchars($row['noi_khoi_hanh']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <h5 class="mt-4">Äiá»ƒm Ä‘áº¿n</h5>
                
                <!-- Destination Region -->
                <div class="filter-section">
                    <select id="destination-select" class="form-select form-select-sm">
                        <option value="">NÆ°á»›c NgoÃ i</option>
                        <option value="Báº¯c">Miá»n Báº¯c</option>
                        <option value="Trung">Miá»n Trung</option>
                        <option value="Nam">Miá»n Nam</option>
                    </select>
                </div>

                <h5 class="mt-4">ThÃ¡ng khá»Ÿi hÃ nh</h5>
                
                <!-- Departure Month -->
                <div class="filter-section">
                    <select id="month-select" class="form-select form-select-sm">
                        <option value="">Báº¥t ká»³ thÃ¡ng nÃ o</option>
                        <?php for($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>">ThÃ¡ng <?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <h5 class="mt-4">PhÆ°Æ¡ng tiá»‡n</h5>
                
                <!-- Transport Method -->
                <div class="filter-section">
                    <div class="transport-buttons">
                        <button type="button" class="transport-btn" data-transport="bus">
                            <i class="bi bi-bus-front"></i>
                            Xe
                        </button>
                        <button type="button" class="transport-btn" data-transport="airplane">
                            <i class="bi bi-airplane"></i>
                            MÃ¡y bay
                        </button>
                    </div>
                </div>

                <!-- Clear All Filters -->
                <button type="button" id="clear-all-filters" class="btn-clear-filters mt-4">
                    XÃ³a bá»™ lá»c
                </button>
            </div>
        </aside>

        <!-- Right Column - Tour Grid -->
        <main class="col-lg-9 col-md-8">
            <!-- Results Header -->
            <div class="results-header">
                <div class="results-count">
                    <span id="result-count-display">Äang táº£i...</span>
                </div>
                <div class="view-toggle">
                    <button class="active" title="LÆ°á»›i"><i class="bi bi-grid-3x3-gap-fill"></i></button>
                    <button title="Danh sÃ¡ch"><i class="bi bi-list-ul"></i></button>
                </div>
            </div>

            <div class="tour-grid-wrapper">
                <!-- Loading Indicator -->
                <div id="loading-indicator" style="display: none;">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Äang táº£i...</span>
                    </div>
                    <p class="mt-3 text-muted fw-semibold">Äang tÃ¬m kiáº¿m tour...</p>
                </div>

                <!-- Tour Cards Container -->
                <div id="tour-cards-container" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                    <!-- Tours will be loaded here via AJAX -->
                </div>
            </div>

            <!-- Pagination -->
            <nav aria-label="Tour pagination" class="mt-5">
                <ul class="pagination justify-content-center" id="pagination-container">
                    <!-- Pagination will be generated here -->
                </ul>
            </nav>
        </main>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
// Filter State Management
const FilterState = {
    search: '',
    price_min: 0,
    price_max: 80000000,
    sort: 'best_match',
    departure: '',
    destination: '',
    month: '',
    transport: [],
    page: 1
};

// Initialize from URL on page load
function initializeFromURL() {
    const params = new URLSearchParams(window.location.search);
    FilterState.search = params.get('search') || '';
    FilterState.price_min = parseInt(params.get('price_min')) || 0;
    FilterState.price_max = parseInt(params.get('price_max')) || 80000000;
    FilterState.sort = params.get('sort') || 'best_match';
    FilterState.departure = params.get('departure') || '';
    FilterState.destination = params.get('destination') || '';
    FilterState.month = params.get('month') || '';
    FilterState.page = parseInt(params.get('page')) || 1;
    const transportParam = params.get('transport');
    FilterState.transport = transportParam ? transportParam.split(',') : [];
}

// Update URL with current filter state
function updateURL() {
    const params = new URLSearchParams();
    if (FilterState.search) params.append('search', FilterState.search);
    if (FilterState.price_min > 0) params.append('price_min', FilterState.price_min);
    if (FilterState.price_max < 80000000) params.append('price_max', FilterState.price_max);
    if (FilterState.sort !== 'best_match') params.append('sort', FilterState.sort);
    if (FilterState.departure) params.append('departure', FilterState.departure);
    if (FilterState.destination) params.append('destination', FilterState.destination);
    if (FilterState.month) params.append('month', FilterState.month);
    if (FilterState.transport.length > 0) params.append('transport', FilterState.transport.join(','));
    if (FilterState.page > 1) params.append('page', FilterState.page);
    
    const queryString = params.toString();
    const newURL = queryString ? `?${queryString}` : window.location.pathname;
    window.history.pushState({ filterState: FilterState }, '', newURL);
}

// Fetch filtered tours via AJAX
async function fetchTours() {
    const params = new URLSearchParams();
    if (FilterState.search) params.append('search', FilterState.search);
    if (FilterState.price_min > 0) params.append('price_min', FilterState.price_min);
    if (FilterState.price_max < 80000000) params.append('price_max', FilterState.price_max);
    params.append('sort', FilterState.sort);
    if (FilterState.departure) params.append('departure', FilterState.departure);
    if (FilterState.destination) params.append('destination', FilterState.destination);
    if (FilterState.month) params.append('month', FilterState.month);
    if (FilterState.transport.length > 0) params.append('transport', FilterState.transport.join(','));
    params.append('page', FilterState.page);
    
    // Show loading
    document.getElementById('loading-indicator').style.display = 'block';
    document.getElementById('tour-cards-container').style.opacity = '0.5';
    
    try {
        const response = await fetch(`ajax_filter_tours.php?${params.toString()}`);
        const html = await response.text();
        
        // Hide loading
        document.getElementById('loading-indicator').style.display = 'none';
        document.getElementById('tour-cards-container').style.opacity = '1';
        
        // Parse and update content
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        
        const newCards = doc.getElementById('tour-cards-container');
        const currentCards = document.getElementById('tour-cards-container');
        if (newCards && currentCards) {
            currentCards.innerHTML = newCards.innerHTML;
        }
        
        const newCount = doc.getElementById('result-count-display');
        const currentCount = document.getElementById('result-count-display');
        if (newCount && currentCount) {
            currentCount.innerHTML = newCount.innerHTML;
        }
        
        const newPagination = doc.getElementById('pagination-container');
        const currentPagination = document.getElementById('pagination-container');
        if (newPagination && currentPagination) {
            currentPagination.innerHTML = newPagination.innerHTML;
            attachPaginationListeners();
        }
        
    } catch (error) {
        console.error('Error fetching tours:', error);
        document.getElementById('loading-indicator').style.display = 'none';
        document.getElementById('tour-cards-container').style.opacity = '1';
    }
}

// Attach pagination listeners
function attachPaginationListeners() {
    document.querySelectorAll('.page-link[data-page]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            FilterState.page = parseInt(link.dataset.page);
            updateURL();
            fetchTours();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
}

// Sync UI with filter state
function syncUI() {
    document.getElementById('price-min').value = FilterState.price_min;
    document.getElementById('price-max').value = FilterState.price_max;
    document.getElementById('departure-select').value = FilterState.departure;
    document.getElementById('destination-select').value = FilterState.destination;
    document.getElementById('month-select').value = FilterState.month;
    
    // Update sort radio buttons
    document.querySelectorAll('input[name="sort"]').forEach(radio => {
        radio.checked = (radio.value === FilterState.sort);
    });
    
    // Update price labels
    document.getElementById('price-min-label').textContent = FilterState.price_min.toLocaleString('vi-VN') + 'Ä‘';
    document.getElementById('price-max-label').textContent = FilterState.price_max.toLocaleString('vi-VN') + 'Ä‘';
    
    // Update transport buttons
    document.querySelectorAll('.transport-btn').forEach(btn => {
        if (FilterState.transport.includes(btn.dataset.transport)) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
}

// Initialize page
document.addEventListener('DOMContentLoaded', () => {
    initializeFromURL();
    syncUI();
    fetchTours();
    
    // Price inputs
    document.getElementById('price-min').addEventListener('change', (e) => {
        FilterState.price_min = parseInt(e.target.value) || 0;
        FilterState.page = 1;
        updateURL();
        fetchTours();
        syncUI();
    });
    
    document.getElementById('price-max').addEventListener('change', (e) => {
        FilterState.price_max = parseInt(e.target.value) || 80000000;
        FilterState.page = 1;
        updateURL();
        fetchTours();
        syncUI();
    });
    
    // Sort radio buttons
    document.querySelectorAll('input[name="sort"]').forEach(radio => {
        radio.addEventListener('change', (e) => {
            FilterState.sort = e.target.value;
            FilterState.page = 1;
            updateURL();
            fetchTours();
        });
    });
    
    // Departure dropdown
    document.getElementById('departure-select').addEventListener('change', (e) => {
        FilterState.departure = e.target.value;
        FilterState.page = 1;
        updateURL();
        fetchTours();
    });
    
    // Destination dropdown
    document.getElementById('destination-select').addEventListener('change', (e) => {
        FilterState.destination = e.target.value;
        FilterState.page = 1;
        updateURL();
        fetchTours();
    });
    
    // Month selector
    document.getElementById('month-select').addEventListener('change', (e) => {
        FilterState.month = e.target.value;
        FilterState.page = 1;
        updateURL();
        fetchTours();
    });
    
    // Transport buttons
    document.querySelectorAll('.transport-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const transport = btn.dataset.transport;
            const index = FilterState.transport.indexOf(transport);
            
            if (index > -1) {
                FilterState.transport.splice(index, 1);
                btn.classList.remove('active');
            } else {
                FilterState.transport.push(transport);
                btn.classList.add('active');
            }
            
            FilterState.page = 1;
            updateURL();
            fetchTours();
        });
    });
    
    // Clear all filters
    document.getElementById('clear-all-filters').addEventListener('click', () => {
        FilterState.search = '';
        FilterState.price_min = 0;
        FilterState.price_max = 80000000;
        FilterState.sort = 'best_match';
        FilterState.departure = '';
        FilterState.destination = '';
        FilterState.month = '';
        FilterState.transport = [];
        FilterState.page = 1;
        syncUI();
        updateURL();
        fetchTours();
    });
    
    // Browser back/forward
    window.addEventListener('popstate', (e) => {
        if (e.state && e.state.filterState) {
            Object.assign(FilterState, e.state.filterState);
        } else {
            initializeFromURL();
        }
        syncUI();
        fetchTours();
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
