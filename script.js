// Fungsi untuk menampilkan pesan
function showMessage(message, type = 'success') {
    // Hapus pesan sebelumnya jika ada
    const existingAlert = document.querySelector('.alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    // Buat elemen pesan baru
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    // Tambahkan pesan di atas konten utama
    const container = document.querySelector('.container') || document.querySelector('.form-container');
    if (container) {
        container.prepend(alertDiv);
        
        // Hapus pesan setelah 5 detik
        setTimeout(() => {
            alertDiv.remove();
        }, 5000);
    }
}

// Fungsi untuk validasi form
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.style.borderColor = '#e74c3c';
            isValid = false;
        } else {
            field.style.borderColor = '#ddd';
        }
    });
    
    return isValid;
}

// Fungsi untuk mengelola keranjang
function updateCartItem(productId, action) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('action', action);
    
    fetch('cart_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Refresh halaman untuk update tampilan
            location.reload();
        } else {
            showMessage(data.message || 'Terjadi kesalahan', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Terjadi kesalahan saat memproses permintaan', 'error');
    });
}

// Fungsi untuk menghapus item dari keranjang
function removeFromCart(cartId) {
    if (confirm('Apakah Anda yakin ingin menghapus item ini dari keranjang?')) {
        const formData = new FormData();
        formData.append('cart_id', cartId);
        formData.append('action', 'remove');
        
        fetch('cart_actions.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                showMessage(data.message || 'Terjadi kesalahan', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Terjadi kesalahan', 'error');
        });
    }
}

// Fungsi untuk update quantity
function updateQuantity(cartId, newQuantity) {
    if (newQuantity < 1) {
        removeFromCart(cartId);
        return;
    }
    
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('quantity', newQuantity);
    formData.append('action', 'update_quantity');
    
    fetch('cart_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showMessage(data.message || 'Terjadi kesalahan', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Terjadi kesalahan', 'error');
    });
}

// Event listener untuk DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    // Validasi form login dan register
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            if (!validateForm('loginForm')) {
                e.preventDefault();
                showMessage('Harap isi semua field yang wajib diisi', 'error');
            }
        });
    }
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            if (!validateForm('registerForm')) {
                e.preventDefault();
                showMessage('Harap isi semua field yang wajib diisi', 'error');
            }
        });
    }
    
    // Event listener untuk tombol tambah ke keranjang
    const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            updateCartItem(productId, 'add');
        });
    });
    
    // Event listener untuk tombol hapus dari keranjang
    const removeButtons = document.querySelectorAll('.remove-from-cart');
    removeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.getAttribute('data-id');
            removeFromCart(cartId);
        });
    });
    
    // Event listener untuk tombol update quantity
    const quantityInputs = document.querySelectorAll('.quantity-input');
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            const cartId = this.getAttribute('data-id');
            const newQuantity = parseInt(this.value);
            updateQuantity(cartId, newQuantity);
        });
    });
    
    // Event listener untuk tombol increment/decrement quantity
    const decrementButtons = document.querySelectorAll('.decrement-btn');
    const incrementButtons = document.querySelectorAll('.increment-btn');
    
    decrementButtons.forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.getAttribute('data-id');
            const input = document.querySelector(`.quantity-input[data-id="${cartId}"]`);
            let currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
                updateQuantity(cartId, currentValue - 1);
            }
        });
    });
    
    incrementButtons.forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.getAttribute('data-id');
            const input = document.querySelector(`.quantity-input[data-id="${cartId}"]`);
            let currentValue = parseInt(input.value);
            input.value = currentValue + 1;
            updateQuantity(cartId, currentValue + 1);
        });
    });

        // Tambahkan di akhir file script.js

// Fungsi untuk modal admin
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Fungsi untuk mengelola tab
function openTab(tabName, element) {
    // Sembunyikan semua tab content
    const tabContents = document.querySelectorAll('.tab-content');
    tabContents.forEach(content => {
        content.classList.remove('active');
    });
    
    // Hapus active class dari semua tab
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Tampilkan tab content yang dipilih dan aktifkan tab
    document.getElementById(tabName).classList.add('active');
    element.classList.add('active');
}

// Fungsi untuk menghapus produk (admin)
function deleteProduct(productId, productName) {
    if (confirm(`Apakah Anda yakin ingin menghapus produk "${productName}"?`)) {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('action', 'delete_product');
        
        fetch('products.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(data.message || 'Terjadi kesalahan', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Terjadi kesalahan', 'error');
        });
    }
}

// Fungsi untuk mengedit produk
function editProduct(productId) {
    // Ambil data produk via AJAX
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('action', 'get_product');
    
    fetch('products.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Isi form dengan data produk
            document.getElementById('edit_product_id').value = data.product.id;
            document.getElementById('edit_nama_produk').value = data.product.nama_produk;
            document.getElementById('edit_deskripsi').value = data.product.deskripsi;
            document.getElementById('edit_harga').value = data.product.harga;
            document.getElementById('edit_stok').value = data.product.stok;
            document.getElementById('edit_kategori').value = data.product.kategori;
            
            // Buka modal edit
            openModal('editProductModal');
        } else {
            showMessage(data.message || 'Terjadi kesalahan', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('Terjadi kesalahan', 'error');
    });
}

// Fungsi untuk menghapus user (admin)
function deleteUser(userId, userName) {
    if (confirm(`Apakah Anda yakin ingin menghapus user "${userName}"?`)) {
        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('action', 'delete_user');
        
        fetch('dashboard.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(data.message || 'Terjadi kesalahan', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Terjadi kesalahan', 'error');
        });
    }
}

// Fungsi untuk mengupdate status pesanan
function updateOrderStatus(orderId, currentStatus) {
    const newStatus = prompt(`Update status pesanan ${orderId} (pending/diproses/dikirim/selesai):`, currentStatus);
    
    if (newStatus && ['pending', 'diproses', 'dikirim', 'selesai'].includes(newStatus.toLowerCase())) {
        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('new_status', newStatus.toLowerCase());
        formData.append('action', 'update_order_status');
        
        fetch('dashboard.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showMessage(data.message || 'Terjadi kesalahan', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Terjadi kesalahan', 'error');
        });
    } else if (newStatus) {
        showMessage('Status tidak valid. Pilihan: pending, diproses, dikirim, selesai', 'error');
    }
}

// Event listener untuk DOMContentLoaded - tambahkan fungsi admin
document.addEventListener('DOMContentLoaded', function() {
    // Event listener untuk modal
    const closeButtons = document.querySelectorAll('.close-modal');
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Tutup modal ketika klik di luar
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Event listener untuk tab
    const tabs = document.querySelectorAll('.tab');
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            openTab(tabName, this);
        });
    });
    
    // Event listener untuk tombol admin
    const editProductButtons = document.querySelectorAll('.edit-product-btn');
    editProductButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            editProduct(productId);
        });
    });
    
    const deleteProductButtons = document.querySelectorAll('.delete-product-btn');
    deleteProductButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const productName = this.getAttribute('data-name');
            deleteProduct(productId, productName);
        });
    });
    
    const deleteUserButtons = document.querySelectorAll('.delete-user-btn');
    deleteUserButtons.forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.getAttribute('data-id');
            const userName = this.getAttribute('data-name');
            deleteUser(userId, userName);
        });
    });
    
    const updateStatusButtons = document.querySelectorAll('.update-status-btn');
    updateStatusButtons.forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.getAttribute('data-id');
            const currentStatus = this.getAttribute('data-status');
            updateOrderStatus(orderId, currentStatus);
        });
    });
    
    // Event listener untuk form tambah produk
    const addProductForm = document.getElementById('addProductForm');
    if (addProductForm) {
        addProductForm.addEventListener('submit', function(e) {
            if (!validateForm('addProductForm')) {
                e.preventDefault();
                showMessage('Harap isi semua field yang wajib diisi', 'error');
            }
        });
    }
    
    // Event listener untuk form edit produk
    const editProductForm = document.getElementById('editProductForm');
    if (editProductForm) {
        editProductForm.addEventListener('submit', function(e) {
            if (!validateForm('editProductForm')) {
                e.preventDefault();
                showMessage('Harap isi semua field yang wajib diisi', 'error');
            }
        });
    }
        
    });
});