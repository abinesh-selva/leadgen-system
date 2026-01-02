// Modal Functions
function showModal(title, message, isSuccess = true) {
    const modal = document.getElementById('statusModal');
    const modalContent = document.getElementById('modalContent');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalIcon = document.getElementById('modalIcon');
    const iconSpan = modalIcon.querySelector('span');

    // Set Content
    modalTitle.innerText = title;
    modalMessage.innerText = message;

    // Styling based on state
    if (isSuccess) {
        modalIcon.className = "mx-auto mb-4 flex items-center justify-center w-16 h-16 rounded-full bg-green-100 text-green-500 dark:bg-green-900/30";
        iconSpan.innerText = "check_circle";
    } else {
        modalIcon.className = "mx-auto mb-4 flex items-center justify-center w-16 h-16 rounded-full bg-red-100 text-red-500 dark:bg-red-900/30";
        iconSpan.innerText = "error";
    }

    // Show Modal
    modal.classList.remove('opacity-0', 'pointer-events-none');
    modalContent.classList.remove('scale-95');
    modalContent.classList.add('scale-100');
}

function closeModal() {
    const modal = document.getElementById('statusModal');
    const modalContent = document.getElementById('modalContent');

    // Hide Modal
    modal.classList.add('opacity-0', 'pointer-events-none');
    modalContent.classList.remove('scale-100');
    modalContent.classList.add('scale-95');
}

// Close on outside click
const statusModal = document.getElementById('statusModal');
if (statusModal) {
    statusModal.addEventListener('click', function (e) {
        if (e.target === this) closeModal();
    });
}

const contactForm = document.getElementById('contactForm');
if (contactForm) {
    contactForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        // 1. Gather Data
        const formData = {
            full_name: document.getElementById('full_name').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value,
            company: document.getElementById('company').value,
            service: document.getElementById('service').value,
            budget: document.getElementById('budget').value,
            message: document.getElementById('message').value
        };

        // 2. Simple Client-side Validation
        if (!formData.email || !formData.full_name || !formData.phone) {
            showModal("Missing Information", "Please fill in your Name, Email and Phone.", false);
            return;
        }

        // Check valid phone (at least 10 digits)
        const digits = formData.phone.replace(/\D/g, '');
        if (digits.length < 10) {
            showModal("Invalid Phone", "Please enter a valid phone number with at least 10 digits.", false);
            return;
        }

        // 3. Send to Backend
        const btn = document.getElementById('submitBtn');
        const originalText = btn.innerText;
        btn.innerText = "Sending...";
        btn.disabled = true;

        try {
            const response = await fetch('api/contact.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            const result = await response.json();

            if (response.ok && result.status === 'success') {
                // Success: Reset form and notify user
                showModal("Success!", result.message, true);
                e.target.reset();
            } else {
                // Server Error
                showModal("Error", result.message || "Something went wrong", false);
                if (result.errors) console.error(result.errors);
            }

        } catch (error) {
            console.error('Network Error:', error);
            showModal("Connection Error", "Unable to connect to the server. Please check your internet connection and try again.", false);
        } finally {
            // 4. Cleanup
            btn.innerText = originalText;
            btn.disabled = false;
        }
    });
}

// Mobile Menu Toggle
const mobileBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');

if (mobileBtn && mobileMenu) {
    mobileBtn.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
    });

    // Close mobile menu on link click
    document.querySelectorAll('#mobile-menu a').forEach(link => {
        link.addEventListener('click', () => {
            mobileMenu.classList.add('hidden');
        });
    });
}

// FAQ Toggle Logic
// FAQ Toggle Logic
function toggleFaq(button) {
    const item = button.closest('.faq-item');
    const isActive = item.classList.contains('active');

    // Close all other items (Accordion behavior)
    if (!isActive) {
        document.querySelectorAll('.faq-item').forEach(i => {
            if (i !== item) {
                i.classList.remove('active');
                i.classList.remove('shadow-md');
            }
        });
    }

    if (!isActive) {
        item.classList.add('active');
        item.classList.add('shadow-md');
    } else {
        item.classList.remove('active');
        item.classList.remove('shadow-md');
    }
}

// Open first FAQ by default
document.addEventListener('DOMContentLoaded', () => {
    const firstFaqBtn = document.querySelector('.faq-item button');
    if (firstFaqBtn) {
        toggleFaq(firstFaqBtn);
    }
});
