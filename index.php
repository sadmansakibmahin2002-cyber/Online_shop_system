<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="theme-color" content="#f7fbf4">
        <title>FreshCart — good food, made easy</title>
        <meta name="description" content="Fresh groceries delivered to your door.">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        <link href="assets/css/style.css" rel="stylesheet">
    </head>
    <body>
        
        <div class="announcement">
            <i class="bi bi-truck"></i> Fresh to your door, every day <span>•</span> Free delivery over ৳1,500
        </div>
        <header class="site-header sticky-top">
            <nav class="navbar container py-3">
                <a class="brand" href="#">
                <span class="brand-mark">
                <i class="bi bi-basket2-fill">
                </i>
                </span>
                <span>fresh<span>cart</span>
                <small>GOOD FOOD, MADE EASY</small>
                </span>
                </a>
                <div class="header-search d-none d-md-flex">
                    <i class="bi bi-search"></i><input id="searchInput" type="search" placeholder="Search apples, milk, bread..." aria-label="Search"><kbd>⌘ K</kbd>
                </div>
                <div class="header-actions">
                    <span class="location-button d-none d-lg-flex">
                    <i class="bi bi-geo-alt">
                    </i>
                    <span>
                    <small>Deliver to</small>
                    <strong>Dhaka, Bangladesh</strong>
                    </span>
                    </span>
                    <button class="cart-button" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartPanel">
                    <i class="bi bi-bag">
                    </i>
                    <span class="cart-button-copy">My basket</span>
                    <span id="cartCount" class="cart-count">0</span>
                    </button>
                </div>
            </nav>
            <div class="mobile-search container d-md-none">
                <i class="bi bi-search"></i><input id="mobileSearchInput" type="search" placeholder="Search groceries..." aria-label="Search">
            </div>
        </header>
        
        <main>
            <section class="hero container">
                <div class="hero-copy">
                    <div class="eyebrow">
                        <i></i> YOUR NEIGHBOURHOOD MARKET
                    </div>
                    <h1>
                        A little more<br><em>fresh</em> in your day.
                    </h1>
                    <p>
                        Farm-fresh picks and everyday favourites, delivered with care right to your door.
                    </p>
                    <a class="btn btn-forest" href="#shop">Shop fresh picks <i class="bi bi-arrow-down-right"></i></a>
                    <div class="hero-proof">
                        <span class="avatar-set"><b>R</b><b>S</b><b>A</b><b>+</b></span><span><strong>4.9/5</strong> from happy neighbours</span>
                    </div>
                </div>
                <div class="hero-art">
                    <div class="hero-sun">
                    </div>
                    <span class="fruit apple">🍎</span><span class="fruit orange">🍊</span><span class="fruit avocado">🥑</span><span class="fruit carrot">🥕</span>
                    <div class="hero-label">
                        <i class="bi bi-stars"></i><span><strong>Picked with care</strong><small>Freshness you can taste</small></span>
                    </div>
                </div>
            </section>
            
            <section class="promise-strip container">
                <div>
                    <i class="bi bi-flower1"></i><span><strong>Farm fresh</strong><small>Picked at their best</small></span>
                </div>
                <div>
                    <i class="bi bi-clock-history"></i><span><strong>Same day delivery</strong><small>At a time that suits you</small></span>
                </div>
                <div>
                    <i class="bi bi-heart"></i><span><strong>Good food, fair price</strong><small>Little joys for less</small></span>
                </div>
            </section>
            
            <section id="shop" class="shop-section container">
                <div class="section-heading">
                    <div>
                        <div class="eyebrow">
                            A MARKET ON YOUR SCREEN
                        </div>
                        <h2>
                            Shop the good stuff<span>.</span>
                        </h2>
                        <p>
                            All the little things that make home feel like home.
                        </p>
                    </div>
                    <div class="shop-count">
                        <span id="resultCount">0</span> lovely finds
                    </div>
                </div>
                <div id="categoryList" class="category-list">
                </div>
                <div class="filter-row">
                    <label>
                        <i class="bi bi-sort-down">
                        </i> <select id="sortSelect" aria-label="Sort">
                        <option value="featured">Featured</option>
                        <option value="price-low">Price: low to high</option>
                        <option value="price-high">Price: high to low</option>
                        <option value="name">Name: A to Z</option>
                        </select>
                    </label>
                    <label class="stock-filter">
                        <input id="inStockOnly" type="checkbox"><span>✓</span> In stock only
                    </label>
                    <button id="clearFilters" class="clear-filter">Clear filters</button>
                </div>
                <div id="productGrid" class="product-grid" aria-live="polite">
                </div>
                <div id="emptyState" class="empty-state d-none">
                    <span>🧺</span>
                    <h3>
                        No matches just yet
                    </h3>
                    <p>
                        Try another search or browse another aisle.
                    </p>
                    <button class="btn btn-outline-forest" id="resetSearch">Show everything</button>
                </div>
                <div id="loadError" class="load-error d-none">
                    We couldn’t load the market. Check PHP and MySQL, then refresh.
                </div>
            </section>
            
            <section class="newsletter container">
                <div>
                    <div class="eyebrow">
                        A FRESH NOTE FROM US
                    </div>
                    <h2>
                        Good things are<br>growing.
                    </h2>
                    <p>
                        Seasonal picks, easy recipes and little treats for your inbox.
                    </p>
                </div>
                <form id="newsletterForm">
                    <input type="email" placeholder="Your email address" aria-label="Your email address" required>
                    <button class="btn btn-forest">Count me in <i class="bi bi-arrow-right">
                    </i>
                    </button>
                    <small>Just the good stuff. Unsubscribe any time.</small>
                </form>
                <span class="newsletter-art">🌱</span>
            </section>
        </main>
        
        <footer>
            <div class="container footer-inner">
                <a class="brand" href="#">
                <span class="brand-mark">
                <i class="bi bi-basket2-fill">
                </i>
                </span>
                <span>fresh<span>cart</span>
                <small>GOOD FOOD, MADE EASY</small>
                </span>
                </a>
                <p>
                    Good food. Good neighbours. Good days.
                </p>
                <span>© <span id="year"></span> FreshCart</span>
            </div>
        </footer>
        
        <div class="offcanvas offcanvas-end cart-panel" tabindex="-1" id="cartPanel">
            <div class="offcanvas-header">
                <div>
                    <div class="eyebrow">
                        YOUR LITTLE HAUL
                    </div>
                    <h2>
                        My basket <small id="drawerCount">(0)</small>
                    </h2>
                </div>
                <button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="delivery-note">
                <i class="bi bi-truck"></i><span id="deliveryHint">Add fresh picks to get started.</span>
            </div>
            <div id="cartItems" class="cart-items">
            </div>
            <div id="cartEmpty" class="cart-empty">
                <span>🥬</span>
                <h3>
                    Your basket is taking a nap
                </h3>
                <p>
                    Fill it with something lovely.
                </p>
                <button class="btn btn-forest" data-bs-dismiss="offcanvas">Explore the market</button>
            </div>
            <div id="cartFooter" class="cart-footer d-none">
                <div>
                    <span>Subtotal</span><strong id="subtotalValue">৳0</strong>
                </div>
                <div>
                    <span>Delivery</span><strong id="deliveryValue">৳0</strong>
                </div>
                <div class="total">
                    <span>Total</span><strong id="totalValue">৳0</strong>
                </div>
                <button id="checkoutButton" class="btn btn-forest w-100">Continue to checkout <i class="bi bi-arrow-right">
                </i>
                </button>
                <small class="secure-note">
                <i class="bi bi-shield-check">
                </i> SSLCommerz or cash on delivery</small>
            </div>
        </div>
        
        <div class="modal fade" id="checkoutModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content checkout-modal">
                    <div class="modal-header">
                        <div>
                            <div class="eyebrow">
                                ALMOST AT YOUR DOOR
                            </div>
                            <h2>
                                Delivery details
                            </h2>
                        </div>
                        <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="checkoutForm">
                        <div class="modal-body">
                            <div id="checkoutError" class="checkout-error d-none" role="alert">
                            </div>
                            <div class="form-grid">
                                <label>
                                    Your name<input name="name" required maxlength="80" autocomplete="name" placeholder="Samira Rahman">
                                </label>
                                <label>
                                    Phone number<input name="phone" required maxlength="20" autocomplete="tel" placeholder="01XXXXXXXXX">
                                </label>
                                <label class="wide">
                                    Email address<input name="email" type="email" required maxlength="120" autocomplete="email" placeholder="you@example.com">
                                </label>
                                <label class="wide">
                                    Delivery address<textarea name="address" required maxlength="220" rows="2" autocomplete="street-address" placeholder="House, road, area and directions">
                                    </textarea>
                                </label>
                            </div>
                            <div class="payment-title">
                                <strong>How would you like to pay?</strong><small>Choose what works best for you.</small>
                            </div>
                            <div class="payment-options">
                                <label>
                                    <input type="radio" name="payment_method" value="sslcommerz" checked>
                                    <i class="bi bi-shield-lock">
                                    </i>
                                    <span>
                                    <strong>Pay online</strong>
                                    <small>Secure SSLCommerz sandbox</small>
                                    </span>
                                </label>
                                <label>
                                    <input type="radio" name="payment_method" value="cod">
                                    <i class="bi bi-cash-coin">
                                    </i>
                                    <span>
                                    <strong>Cash on delivery</strong>
                                    <small>Pay when your groceries arrive</small>
                                    </span>
                                </label>
                            </div>
                            <div class="checkout-total">
                                <span>Order total</span><strong id="checkoutTotal">৳0</strong>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <span>♥ Packed with care, always</span>
                            <button id="placeOrderButton" class="btn btn-forest" type="submit">Place order <i class="bi bi-arrow-right">
                            </i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="toast-container position-fixed bottom-0 end-0 p-3">
            <div id="appToast" class="toast app-toast" role="status">
                <div class="toast-body">
                    <i class="bi bi-check-circle-fill"></i><span id="toastMessage"></span><button class="btn-close ms-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
        </script>
        <script src="assets/js/app.js">
        </script>
    </body>
</html>
