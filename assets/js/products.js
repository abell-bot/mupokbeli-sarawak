/* ============================================================================
 * MUPOKBELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 4 (Zechariah Vieri anak Sari - 106772)
 * Integrated By: Member 5 (Mickellen Rengga anak James Jamit - 104966) - Add-to-Cart API hook
 * File         : assets/js/products.js
 * Purpose      : Add AJAX live search,filters and page numbers
 * ============================================================================ */
//Find the elements on the page.
const searchBox   = document.getElementById('search');
const categoryBox = document.getElementById('category');
const minBox      = document.getElementById('min');
const maxBox      = document.getElementById('max');
const sortBox     = document.getElementById('sort');
const message     = document.getElementById('message');
const productList = document.getElementById('product-list');
const pagination  = document.getElementById('pagination');

//Ask the server for products and show them.
async function loadProducts(page) {
    // Check the price range in the browser first (the server checks again).
    if (minBox.value !== '' && maxBox.value !== '' &&
        Number(minBox.value) > Number(maxBox.value)) {
        message.textContent = 'Minimum price cannot be greater than maximum price.';
        return;
    }

    // Call api/products.php in the background without reloading the page (AJAX)
    const url = 'api/products.php'
        + '?search=' + encodeURIComponent(searchBox.value)
        + '&category=' + categoryBox.value
        + '&min=' + encodeURIComponent(minBox.value)
        + '&max=' + encodeURIComponent(maxBox.value)
        + '&sort=' + sortBox.value
        + '&page=' + page;

    message.textContent = 'Loading...';

    try {
        // Send the request and wait for the answer. The page does not reload.
        const response = await fetch(url);
        const data = await response.json();   // turn the JSON text into a JavaScript object

        // If the server said there was a problem (400 or 500), show its message.
        if (!response.ok) {
            message.textContent = data.message;
            return;
        }

        showProducts(data.products);
        showPagination(data.page, data.totalPages);

        if (data.total === 0) {
            message.textContent = 'No crafts found. Try a different search.';
        } else {
            message.textContent = data.total + ' crafts found';
        }
    } catch (error) {
        // Runs when the network fails or the reply is not JSON.
        message.textContent = 'Sorry, something went wrong. Please try again.';
    }
}

// Draw one card for each product. textContent shows text safely (no HTML runs).
function showProducts(products) {
    productList.innerHTML = '';   // remove the old cards

    for (const p of products) {
        const card = document.createElement('div');
        card.className = 'product-card';

        const image = document.createElement('img');
        image.src = 'assets/images/products/' + p.image_file;
        image.alt = p.product_name;
        image.width = 200;

        const name = document.createElement('h3');
        const link = document.createElement('a');
        link.href = 'product.php?id=' + p.product_id;
        // textContent prints plain text safely so HTML/scripts cannot run (prevents XSS)
        link.textContent = p.product_name;
        name.appendChild(link);

        const category = document.createElement('p');
        category.className = 'category';
        category.textContent = p.category_name;

        const price = document.createElement('p');
        price.className = 'price';
        price.textContent = 'RM ' + Number(p.price).toFixed(2);

        card.appendChild(image);
        card.appendChild(name);
        card.appendChild(category);
        card.appendChild(price);

        const addBtn = document.createElement('button');
        addBtn.type = 'button';

        const statusText = document.createElement('span');
        statusText.style.marginLeft = '8px';

        if (Number(p.stock) > 0) {
            addBtn.textContent = 'Add to Cart';
            addBtn.addEventListener('click', async function () {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';

                const res = await fetch('cart_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({
                        action: 'add',
                        product_id: Number(p.product_id),
                        quantity: 1
                    })
                });

                const result = await res.json();
                if (result.success) {
                    statusText.innerHTML = 'Added! <a href="cart.php">View Cart</a>';
                } else {
                    statusText.textContent = result.message || 'Could not add item.';
                }
            });
        } else {
            addBtn.textContent = 'Out of Stock';
            addBtn.disabled = true;
        }

        card.appendChild(addBtn);
        card.appendChild(statusText);
        productList.appendChild(card);
    }
}

// Draw the page number buttons.
function showPagination(currentPage, totalPages) {
    pagination.innerHTML = '';
    if (totalPages <= 1) {
        return;   // only one page, so no buttons needed
    }

    for (let i = 1; i <= totalPages; i++) {
        const button = document.createElement('button');
        button.textContent = i;
        if (i === currentPage) {
            button.disabled = true;   // the page we are on
        }
        button.addEventListener('click', function () {
            loadProducts(i);
        });
        pagination.appendChild(button);
    }
}

// Load again whenever the visitor types or changes a filter. Always start at page 1.
searchBox.addEventListener('input', function () { loadProducts(1); });
categoryBox.addEventListener('change', function () { loadProducts(1); });
minBox.addEventListener('input', function ()  
                        { sortBox.value = 'price_asc'; 
                         loadProducts(1); });
maxBox.addEventListener('input', function () 
                        { sortBox.value = 'price_asc'; loadProducts(1); });
sortBox.addEventListener('change', function () { loadProducts(1); });

//Show the first page when the page opens.
loadProducts(1);
