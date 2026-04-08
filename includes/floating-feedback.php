<?php
/**
 * FLOATING FEEDBACK BUTTON & MODAL
 * Luxury design for customer feedback, complaints, and suggestions
 */
?>

<!-- Floating Feedback Button -->
<div class="floating-action-buttons">
    <!-- Feedback Button (Above WhatsApp) -->
    <button class="floating-feedback-btn" onclick="openFeedbackModal()" aria-label="Kritik & Saran">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            <line x1="9" y1="10" x2="15" y2="10"></line>
            <line x1="12" y1="7" x2="12" y2="13"></line>
        </svg>
        <span class="button-label">Kritik & Saran</span>
    </button>

    <!-- WhatsApp Button -->
    <a href="https://wa.me/6281234567890?text=Halo%20Dorve.id,%20saya%20ingin%20bertanya"
       class="floating-whatsapp-btn"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Chat WhatsApp">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
        <span class="button-label">Chat Kami</span>
    </a>
</div>

<!-- Feedback Modal -->
<div id="feedbackModal" class="feedback-modal" style="display: none;">
    <div class="feedback-modal-overlay" onclick="closeFeedbackModal()"></div>
    <div class="feedback-modal-content">
        <!-- Modal Header -->
        <div class="feedback-modal-header">
            <div class="header-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </div>
            <div class="header-text">
                <h2>Kritik & Saran</h2>
                <p>Bantu kami meningkatkan layanan dengan feedback Anda</p>
            </div>
            <button class="close-modal-btn" onclick="closeFeedbackModal()" aria-label="Close">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="feedback-modal-body">
            <form id="feedbackForm" onsubmit="submitFeedback(event)">
                <!-- Feedback Category -->
                <div class="form-group">
                    <label class="form-label">Kategori <span class="required">*</span></label>
                    <div class="category-buttons">
                        <label class="category-btn">
                            <input type="radio" name="category" value="complaint" required>
                            <span class="category-icon">😔</span>
                            <span class="category-name">Keluhan</span>
                        </label>
                        <label class="category-btn">
                            <input type="radio" name="category" value="suggestion" required>
                            <span class="category-icon">💡</span>
                            <span class="category-name">Saran</span>
                        </label>
                        <label class="category-btn">
                            <input type="radio" name="category" value="praise" required>
                            <span class="category-icon">⭐</span>
                            <span class="category-name">Pujian</span>
                        </label>
                        <label class="category-btn">
                            <input type="radio" name="category" value="question" required>
                            <span class="category-icon">❓</span>
                            <span class="category-name">Pertanyaan</span>
                        </label>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="feedback_name">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="feedback_name" name="name" class="form-input" required
                               placeholder="Masukkan nama Anda"
                               value="<?php echo isLoggedIn() ? htmlspecialchars($_SESSION['name'] ?? '') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="feedback_email">Email <span class="required">*</span></label>
                        <input type="email" id="feedback_email" name="email" class="form-input" required
                               placeholder="email@example.com"
                               value="<?php echo isLoggedIn() ? htmlspecialchars($_SESSION['email'] ?? '') : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="feedback_phone">Nomor WhatsApp (Opsional)</label>
                    <input type="tel" id="feedback_phone" name="phone" class="form-input"
                           placeholder="08xxxxxxxxxx"
                           value="<?php echo isLoggedIn() ? htmlspecialchars($_SESSION['phone'] ?? '') : ''; ?>">
                </div>

                <!-- Subject -->
                <div class="form-group">
                    <label class="form-label" for="feedback_subject">Judul <span class="required">*</span></label>
                    <input type="text" id="feedback_subject" name="subject" class="form-input" required
                           placeholder="Tulis judul singkat feedback Anda" maxlength="200">
                </div>

                <!-- Message -->
                <div class="form-group">
                    <label class="form-label" for="feedback_message">Pesan <span class="required">*</span></label>
                    <textarea id="feedback_message" name="message" class="form-textarea" required
                              placeholder="Ceritakan feedback Anda secara detail..."
                              rows="5" maxlength="2000"></textarea>
                    <div class="char-counter">
                        <span id="charCount">0</span>/2000 karakter
                    </div>
                </div>

                <!-- Rating (Optional) -->
                <div class="form-group">
                    <label class="form-label">Rating Layanan (Opsional)</label>
                    <div class="rating-stars">
                        <input type="radio" name="rating" value="5" id="star5">
                        <label for="star5" title="Sangat Baik">⭐</label>
                        <input type="radio" name="rating" value="4" id="star4">
                        <label for="star4" title="Baik">⭐</label>
                        <input type="radio" name="rating" value="3" id="star3">
                        <label for="star3" title="Cukup">⭐</label>
                        <input type="radio" name="rating" value="2" id="star2">
                        <label for="star2" title="Kurang">⭐</label>
                        <input type="radio" name="rating" value="1" id="star1">
                        <label for="star1" title="Sangat Kurang">⭐</label>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closeFeedbackModal()">Batal</button>
                    <button type="submit" class="btn-primary" id="submitFeedbackBtn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                        </svg>
                        Kirim Feedback
                    </button>
                </div>
            </form>

            <!-- Success Message -->
            <div id="feedbackSuccess" class="feedback-success" style="display: none;">
                <div class="success-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <h3>Terima Kasih!</h3>
                <p>Feedback Anda sangat berharga bagi kami. Tim kami akan segera meninjau dan merespons jika diperlukan.</p>
                <button class="btn-primary" onclick="closeFeedbackModal()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Floating Action Buttons Container */
.floating-action-buttons {
    position: fixed;
    bottom: 24px;
    right: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    z-index: 9998;
}

/* Common Button Styles */
.floating-feedback-btn,
.floating-whatsapp-btn {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    border-radius: 50px;
    font-size: 15px;
    font-weight: 600;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
    border: none;
    animation: fadeInUp 0.5s ease-out;
}

/* Feedback Button - Professional Black */
.floating-feedback-btn {
    background: linear-gradient(135deg, #1F2937 0%, #111827 100%);
    color: white;
}

.floating-feedback-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.3);
}

/* WhatsApp Button - Classic Green */
.floating-whatsapp-btn {
    background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
    color: white;
}

.floating-whatsapp-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(37, 211, 102, 0.3);
}

.button-label {
    white-space: nowrap;
}

/* Modal Styles */
.feedback-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease-out;
}

.feedback-modal-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(8px);
}

.feedback-modal-content {
    position: relative;
    background: white;
    border-radius: 24px;
    max-width: 600px;
    width: calc(100% - 40px);
    max-height: calc(100vh - 40px);
    overflow: hidden;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.2);
    animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Modal Header */
.feedback-modal-header {
    background: linear-gradient(135deg, #1F2937 0%, #111827 100%);
    color: white;
    padding: 32px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    position: relative;
}

.header-icon {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 16px;
    padding: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.header-text h2 {
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 4px 0;
}

.header-text p {
    font-size: 14px;
    opacity: 0.9;
    margin: 0;
}

.close-modal-btn {
    position: absolute;
    top: 24px;
    right: 24px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    color: white;
}

.close-modal-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

/* Modal Body */
.feedback-modal-body {
    padding: 32px;
    max-height: calc(100vh - 200px);
    overflow-y: auto;
}

/* Form Styles */
.form-group {
    margin-bottom: 24px;
}

.form-label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #1F2937;
    margin-bottom: 8px;
}

.required {
    color: #EF4444;
}

.form-input,
.form-textarea {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #E5E7EB;
    border-radius: 12px;
    font-size: 15px;
    font-family: inherit;
    transition: all 0.2s;
    background: #F9FAFB;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: #1F2937;
    background: white;
    box-shadow: 0 0 0 4px rgba(31, 41, 55, 0.1);
}

.form-textarea {
    resize: vertical;
    min-height: 120px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

/* Category Buttons */
.category-buttons {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.category-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 16px 8px;
    border: 2px solid #E5E7EB;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.2s;
    background: #F9FAFB;
}

.category-btn input {
    display: none;
}

.category-btn:hover {
    border-color: #1F2937;
    background: rgba(31, 41, 55, 0.05);
}

.category-btn input:checked + .category-icon,
.category-btn input:checked ~ .category-name {
    transform: scale(1.1);
}

.category-btn:has(input:checked) {
    border-color: #1F2937;
    background: rgba(31, 41, 55, 0.1);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.category-icon {
    font-size: 32px;
    transition: transform 0.2s;
}

.category-name {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    transition: transform 0.2s;
}

/* Rating Stars */
.rating-stars {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 8px;
}

.rating-stars input {
    display: none;
}

.rating-stars label {
    font-size: 32px;
    cursor: pointer;
    transition: all 0.2s;
    filter: grayscale(100%);
    opacity: 0.3;
}

.rating-stars label:hover,
.rating-stars label:hover ~ label,
.rating-stars input:checked ~ label {
    filter: grayscale(0%);
    opacity: 1;
    transform: scale(1.1);
}

/* Character Counter */
.char-counter {
    font-size: 12px;
    color: #6B7280;
    text-align: right;
    margin-top: 4px;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 32px;
}

.btn-primary,
.btn-secondary {
    flex: 1;
    padding: 14px 24px;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #1F2937 0%, #111827 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
}

.btn-primary:active {
    transform: translateY(0);
}

.btn-secondary {
    background: #F3F4F6;
    color: #374151;
}

.btn-secondary:hover {
    background: #E5E7EB;
}

/* Success Message */
.feedback-success {
    text-align: center;
    padding: 40px 20px;
}

.success-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 96px;
    height: 96px;
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    border-radius: 50%;
    color: white;
    margin-bottom: 24px;
    animation: scaleIn 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.feedback-success h3 {
    font-size: 24px;
    font-weight: 700;
    color: #1F2937;
    margin: 0 0 12px 0;
}

.feedback-success p {
    font-size: 15px;
    color: #6B7280;
    line-height: 1.6;
    margin: 0 0 24px 0;
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(40px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.5);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .floating-action-buttons {
        bottom: 16px;
        right: 16px;
    }

    .floating-feedback-btn,
    .floating-whatsapp-btn {
        padding: 12px 16px;
        font-size: 14px;
    }

    .button-label {
        display: none;
    }

    .floating-feedback-btn,
    .floating-whatsapp-btn {
        width: 56px;
        height: 56px;
        justify-content: center;
        padding: 0;
    }

    .feedback-modal-content {
        border-radius: 24px 24px 0 0;
        max-height: 90vh;
    }

    .feedback-modal-header {
        padding: 24px;
    }

    .header-text h2 {
        font-size: 20px;
    }

    .feedback-modal-body {
        padding: 24px;
    }

    .category-buttons {
        grid-template-columns: repeat(2, 1fr);
    }

    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Open Feedback Modal
function openFeedbackModal() {
    document.getElementById('feedbackModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

// Close Feedback Modal
function closeFeedbackModal() {
    const modal = document.getElementById('feedbackModal');
    modal.style.animation = 'fadeOut 0.3s ease-out';
    setTimeout(() => {
        modal.style.display = 'none';
        modal.style.animation = '';
        document.body.style.overflow = '';

        // Reset form
        document.getElementById('feedbackForm').reset();
        document.getElementById('feedbackForm').style.display = 'block';
        document.getElementById('feedbackSuccess').style.display = 'none';
    }, 300);
}

// Character counter
const messageTextarea = document.getElementById('feedback_message');
const charCount = document.getElementById('charCount');

if (messageTextarea && charCount) {
    messageTextarea.addEventListener('input', function() {
        charCount.textContent = this.value.length;
    });
}

// Submit Feedback
async function submitFeedback(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitFeedbackBtn');
    const originalText = submitBtn.innerHTML;

    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg> Mengirim...';

    try {
        const formData = new FormData(e.target);

        const response = await fetch('/api/feedback/submit.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            // Show success message
            document.getElementById('feedbackForm').style.display = 'none';
            document.getElementById('feedbackSuccess').style.display = 'block';
        } else {
            throw new Error(result.message || 'Gagal mengirim feedback');
        }
    } catch (error) {
        alert('Error: ' + error.message);
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
}

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('feedbackModal');
        if (modal.style.display === 'flex') {
            closeFeedbackModal();
        }
    }
});

// Add spin animation for loading state
const spinStyle = document.createElement('style');
spinStyle.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; }
    }
`;
document.head.appendChild(spinStyle);
</script>
