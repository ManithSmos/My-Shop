<?php
// 1. Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "aura_db";
$conn = new mysqli($host, $user, $pass, $db);

// 2. Handle adding new item from Admin (SAVES TO SQL FOREVER)
if (isset($_POST['add_item_action'])) {
    $name = $_POST['name'];
    $brand = $_POST['brand'];
    $price = $_POST['price'];
    $cat = $_POST['cat'];
    $img = $_POST['img'];
    
    // Default sale values for now to match your structure
    $stmt = $conn->prepare("INSERT INTO products (name, brand, price, cat, img, sale, oldPrice) VALUES (?, ?, ?, ?, ?, 0, 0)");
    $stmt->bind_param("ssdss", $name, $brand, $price, $cat, $img);
    $stmt->execute();
    header("Location: " . $_SERVER['PHP_SELF']); 
    exit();
}

// 3. Fetch all products from Database to show on the page
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
$db_products = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['price'] = (float)$row['price'];
        $row['oldPrice'] = (float)$row['oldPrice'];
        $row['sale'] = (bool)$row['sale'];
        $db_products[] = $row;
    }
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AURA | Premium Fashion Retail</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="style.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  </head>
  <body>
    <div class="promo-bar">Worldwide Shipping Available • Seasonal Sale Up to 50% Off</div>

    <nav>
      <div class="nav-main">
        <div style="display: flex; flex-direction: column;">
          <span style="font-size: 0.55rem; font-weight: 700; color: #888; letter-spacing: 1px; text-transform: uppercase; margin-bottom: -5px;">BY MR.Manith BOUTIQUE</span>
          <a class="logo" onclick="renderShop('all')">AURA.</a>
        </div>
        
        <div class="nav-categories">
          <a href="#">Home</a>
          <a href="#shop" onclick="renderShop('men')">Men</a>
          <a href="#shop" onclick="renderShop('women')">Women</a>
          <a href="#shop" class="sale" onclick="renderShop('sale')">Sale</a>
        </div>
        <div class="nav-tools">
          <div class="search-box" style="position: relative;">
            <input type="text" id="searchInput" placeholder="Search products..." oninput="handleSearch()" autocomplete="off" />
            <div id="search-results" class="search-results-dropdown"></div>
          </div>
          <div class="icon-btn" onclick="openModal('loginModal')">Account</div>
          <div class="icon-btn" onclick="toggleCart()">Bag <span class="cart-count" id="cart-count">0</span></div>
        </div>
      </div>
    </nav>

    <header class="hero">
      <div class="hero-card">
        <span style="font-size: 0.7rem; font-weight: 800; color: #ffffff; letter-spacing: 2px;">NEW COLLECTION</span>
        <h1>DEFINING<br />MODERNITY</h1>
        <p style="margin-bottom: 30px; color: #d7dbdb; font-size: 1rem; line-height: 1.6;">Experience the intersection of architectural design and premium fabrics.</p>
        <a href="#shop" class="shop-btn">Explore Now</a>
      </div>
    </header>

    <div class="brand-bar" style="text-align: center; padding: 60px 5% 0">
      <p style="font-size: 0.65rem; font-weight: 800; color: #888; text-transform: uppercase; margin-bottom: 25px;">Partner Brands</p>
      <div style="display: flex; justify-content: center; gap: 40px; flex-wrap: wrap;">
        <a onclick="filterByBrand('Zando')" class="brand-link">Zando</a>
        <a onclick="filterByBrand('Ten Eleventh')" class="brand-link">Ten Eleventh</a>
        <a onclick="filterByBrand('361')" class="brand-link">361</a>
        <a onclick="filterByBrand('Routine')" class="brand-link">Routine</a>
      </div>
    </div>

    <div id="adminPanel" style="display: none; padding: 40px 5%; background: #f0f0f0; border-bottom: 2px solid #000;">
      <h3 style="margin-bottom: 20px">INVENTORY MANAGEMENT</h3>
      <form class="admin-form" method="POST" action="">
        <input type="hidden" name="add_item_action" value="1">
        <div style="display: flex; gap: 10px; flex-wrap: wrap">
          <input type="text" name="name" class="admin-input" style="flex: 1" placeholder="Product Name" required />
          <select name="brand" class="admin-input" style="flex: 1" required>
            <option value="" disabled selected>Select Brand</option>
            <option value="Zando">Zando</option>
            <option value="Ten Eleventh">Ten Eleventh</option>
            <option value="361">361</option>
            <option value="Routine">Routine</option>
          </select>
          <input type="number" name="price" class="admin-input" style="width: 100px" placeholder="Price" step="0.01" required />
          <select name="cat" class="admin-input" style="width: 120px">
            <option value="men">Men</option>
            <option value="women">Women</option>
          </select>
          <input type="text" name="img" class="admin-input" style="flex: 2" placeholder="Image URL" />
          <button type="submit" class="btn-black" style="width: auto; padding: 0 30px">Add Item Forever</button>
        </div>
      </form>
      <button onclick="logout()" style="margin-top: 15px; color: red; border: none; background: none; cursor: pointer; font-weight: 700;">LOGOUT</button>
    </div>

    <main class="container" id="shop">
      <h2 class="section-title" id="view-title">New Arrivals</h2>
      <div class="product-grid" id="product-grid"></div>
    </main>

    <div style="background: #f9f9f9; padding: 60px 10%; text-align: center; border-top: 1px solid #eee;">
      <h2 style="font-weight: 800; text-transform: uppercase; margin-bottom: 20px;">About Me</h2>
      <p style="color: #666; max-width: 800px; margin: 0 auto; line-height: 1.8;">Welcome to AURA, curator vision brought to life by MR.Manith. Our mission is to bridge architectural design with high-quality fabrics.</p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 40px; padding: 60px 10%; border-top: 1px solid #eee; background: white;">
      <div>
        <h4 style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 20px;">Customer Service</h4>
        <ul style="list-style: none;">
          <li><a href="#" style="text-decoration: none; color: #888; font-size: 0.7rem;">Shipping Policy</a></li>
          <li><a href="#" style="text-decoration: none; color: #888; font-size: 0.7rem;">Returns & Exchanges</a></li>
          <li><a href="mailto:phanapheakkdey@gmail.com" style="text-decoration: none; color: #888; font-size: 0.7rem;">Contact Us</a></li>
        </ul>
      </div>
      <div>
        <h4 style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 20px;">Quick Links</h4>
        <ul style="list-style: none;">
          <li><a href="#shop" onclick="renderShop('all')" style="text-decoration: none; color: #888; font-size: 0.7rem; cursor: pointer;">New Arrivals</a></li>
          <li><a href="#shop" onclick="renderShop('sale')" style="text-decoration: none; color: #d32f2f; font-size: 0.7rem; cursor: pointer; font-weight: 700;">Seasonal Sale</a></li>
        </ul>
      </div>
    </div>

    <div id="cartSidebar">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
        <h2 style="font-weight: 800; font-size: 1.2rem">YOUR BAG</h2>
        <button onclick="toggleCart()" style="background: none; border: none; font-size: 2rem; cursor: pointer;">×</button>
      </div>
      <div id="cartItems"></div>
      <div style="margin-top: 30px; border-top: 2px solid #000; padding-top: 30px">
        <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 1.2rem; margin-bottom: 20px;">
          <span>Subtotal</span><span id="cartTotal">$0.00</span>
        </div>
        <button class="btn-black" onclick="checkout()">Checkout</button>
      </div>
    </div>

    <div id="loginModal" class="modal">
      <div class="modal-content">
        <h2>STAFF ACCESS</h2>
        <form onsubmit="handleLogin(event)">
          <input type="text" id="user" placeholder="Admin ID" class="admin-input" />
          <input type="password" id="pass" placeholder="Password" class="admin-input" />
          <button type="submit" class="btn-black">Enter Dashboard</button>
        </form>
        <button onclick="closeModals()" style="margin-top: 15px; border: none; background: none; cursor: pointer;">Close</button>
      </div>
    </div>

    <div id="qrModal" class="modal">
      <div class="modal-content">
        <div id="qrcode" style="display: flex; justify-content: center; margin-bottom: 20px"></div>
        <h3 id="qrPrice" style="font-weight: 800; margin-bottom: 20px"></h3>
        <button class="btn-black" onclick="location.reload()">Done</button>
      </div>
    </div>

    <footer>
      <h2 style="letter-spacing: 5px; margin-bottom: 20px">AURA.</h2>
      <p style="color: #888; font-size: 0.8rem">© 2026 AURA Fashion Group Cambodia. Quality guaranteed.</p>
    </footer>

    <script>
      const products = <?php echo json_encode($db_products); ?>;
      let cart = [];
      let currentFilter = "all";

      function renderShop(filter = "all", searchTerm = "") {
        currentFilter = filter;
        const grid = document.getElementById("product-grid");
        const title = document.getElementById("view-title");
        grid.innerHTML = "";

        if (searchTerm !== "") {
          title.innerText = `RESULTS FOR "${searchTerm.toUpperCase()}"`;
        } else {
          title.innerText = filter === "all" ? "New Arrivals" : (filter === "sale" ? "EXCLUSIVE OFFERS" : filter.toUpperCase() + "'S COLLECTION");
        }

        const filtered = products.filter((p) => {
          let catMatch = filter === "all" || (filter === "sale" ? p.sale : p.cat === filter);
          let searchMatch = p.name.toLowerCase().includes(searchTerm.toLowerCase()) || p.brand.toLowerCase().includes(searchTerm.toLowerCase());
          return catMatch && searchMatch;
        });

        if (filtered.length === 0) {
          grid.innerHTML = `<p style="grid-column: 1/-1; text-align: center; padding: 50px; color: #888;">No items found.</p>`;
          return;
        }

        filtered.forEach((p) => {
          grid.innerHTML += `
            <div class="p-card">
                <div class="p-img-box">
                    <img src="${p.img}" class="p-img" onerror="this.src='https://via.placeholder.com/600x800'">
                    <div class="quick-add"><button class="btn-black" onclick="addToCart(${p.id})">Add to Bag</button></div>
                </div>
                <div class="p-info">
                    <span class="p-brand">${p.brand}</span>
                    <h3 class="p-name">${p.name}</h3>
                    <div class="p-price">
                        ${p.sale ? `<span class="old-price">$${p.oldPrice.toFixed(2)}</span> <span class="sale-price">$${p.price.toFixed(2)}</span>` : `$${p.price.toFixed(2)}`}
                    </div>
                </div>
            </div>`;
        });
      }

      function handleSearch() {
        const term = document.getElementById("searchInput").value.toLowerCase();
        const resultsCont = document.getElementById("search-results");
        resultsCont.innerHTML = "";
        if (term.length > 0) {
          const matches = products.filter(p => p.name.toLowerCase().includes(term));
          if (matches.length > 0) {
            resultsCont.style.display = "block";
            matches.forEach(p => {
              const div = document.createElement("div");
              div.className = "search-item-hint";
              div.innerHTML = `<img src="${p.img}"><span>${p.name}</span>`;
              div.onclick = () => { document.getElementById("searchInput").value = p.name; resultsCont.style.display = "none"; renderShop('all', p.name); };
              resultsCont.appendChild(div);
            });
          }
        } else { resultsCont.style.display = "none"; }
        renderShop(currentFilter, term);
      }

      document.addEventListener("click", (e) => { if (!e.target.closest(".search-box")) document.getElementById("search-results").style.display = "none"; });
      function addToCart(id) { const p = products.find((prod) => prod.id === id); cart.push(p); updateCart(); if (!document.getElementById("cartSidebar").classList.contains("cart-open")) toggleCart(); }
      function updateCart() { document.getElementById("cart-count").innerText = cart.length; const itemsCont = document.getElementById("cartItems"); const totalCont = document.getElementById("cartTotal"); itemsCont.innerHTML = ""; let total = 0; cart.forEach((item, index) => { total += item.price; itemsCont.innerHTML += `<div class="cart-item" style="display:flex; gap:15px; margin-bottom:15px;"><img src="${item.img}" style="width:60px; height:80px; object-fit:cover;"><div style="flex:1;"><h5>${item.name}</h5><p>$${item.price.toFixed(2)}</p></div><button onclick="removeFromCart(${index})" style="background:none; border:none; cursor:pointer;">×</button></div>`; }); totalCont.innerText = "$" + total.toFixed(2); }
      function removeFromCart(index) { cart.splice(index, 1); updateCart(); }
      function toggleCart() { document.getElementById("cartSidebar").classList.toggle("cart-open"); }
      function openModal(id) { document.getElementById(id).style.display = "flex"; }
      function closeModals() { document.querySelectorAll(".modal").forEach((m) => (m.style.display = "none")); }
      function handleLogin(e) { e.preventDefault(); if (document.getElementById("user").value === "admin" && document.getElementById("pass").value === "123") { document.getElementById("adminPanel").style.display = "block"; closeModals(); } else { alert("Denied"); } }
      function logout() { document.getElementById("adminPanel").style.display = "none"; }
      function filterByBrand(brandName) { document.getElementById("searchInput").value = brandName; renderShop("all", brandName); }
      function checkout() { const total = cart.reduce((s, i) => s + i.price, 0); if (total === 0) return; document.getElementById("qrPrice").innerText = "Total: $" + total.toFixed(2); document.getElementById("qrcode").innerHTML = ""; new QRCode(document.getElementById("qrcode"), "AURA-PAY-" + Date.now()); openModal("qrModal"); }

      renderShop();
    </script>
  </body>
</html>