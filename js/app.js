// FINDIT - Global Client-Side Interactions

document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Menu Toggle
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', function() {
            if (navLinks.style.display === 'flex') {
                navLinks.style.display = 'none';
            } else {
                navLinks.style.display = 'flex';
                navLinks.style.flexDirection = 'column';
                navLinks.style.position = 'absolute';
                navLinks.style.top = '70px';
                navLinks.style.left = '0';
                navLinks.style.width = '100%';
                navLinks.style.backgroundColor = '#ffffff';
                navLinks.style.padding = '1.5rem';
                navLinks.style.boxShadow = '0 10px 15px -3px rgba(0,0,0,0.1)';
                navLinks.style.borderTop = '1px solid #e2e8f0';
            }
        });
    }

    // 2. Image Upload Preview
    const imageInput = document.getElementById('image_upload');
    const previewBox = document.getElementById('image_preview_box');
    const previewImg = document.getElementById('image_preview');
    
    if (imageInput && previewBox && previewImg) {
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                // Validate type
                const fileType = file.type;
                const match = ['image/jpeg', 'image/png', 'image/jpg'];
                if (!match.includes(fileType)) {
                    alert('Please select a valid image file (JPEG/JPG/PNG).');
                    this.value = '';
                    previewBox.style.display = 'none';
                    return;
                }
                
                // Read and set src
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewBox.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                previewBox.style.display = 'none';
            }
        });
    }

    // 3. Confirm Delete Actions
    const deleteButtons = document.querySelectorAll('.btn-confirm-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm-message') || 'Are you sure you want to delete this item?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 4. Confirm Return/Resolved Status Action
    const returnButtons = document.querySelectorAll('.btn-confirm-return');
    returnButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to mark this item as Returned? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // 5. Scroll Chat Window to Bottom
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});
