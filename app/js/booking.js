/**
 * BOOKING MODULE - Appointment Booking JavaScript
 * Handles slot selection, appointment creation, and payment flow
 */

const BookingModule = (function() {
    'use strict';
    
    // State
    let selectedDate = null;
    let selectedSlotId = null;
    let selectedSlotTime = null;
    let isProcessing = false;
    
    // Config (set by page)
    let config = {
        doctorId: null,
        patientId: null,
        bookingFee: 0,
        csrfToken: '',
        availableDates: [],
        apiBaseUrl: '../../public/ajax'
    };
    
    /**
     * Initialize booking module
     */
    function init(options = {}) {
        Object.assign(config, options);
        selectedDate = config.availableDates[0] || null;
        
        setupDateSelection();
        setupConfirmButton();
        
        if (selectedDate) {
            loadSlots();
        }
        
        console.log('[Booking] Module initialized');
    }
    
    /**
     * Setup date item click handlers
     */
    function setupDateSelection() {
        document.querySelectorAll('.date-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.date-item').forEach(d => d.classList.remove('selected'));
                this.classList.add('selected');
                selectedDate = this.dataset.date;
                selectedSlotId = null;
                selectedSlotTime = null;
                updateConfirmButton(false);
                loadSlots();
            });
        });
    }
    
    /**
     * Setup confirm button
     */
    function setupConfirmButton() {
        const confirmBtn = document.getElementById('confirmBtn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', confirmBooking);
        }
    }
    
    /**
     * Update confirm button state
     */
    function updateConfirmButton(enabled) {
        const btn = document.getElementById('confirmBtn');
        if (btn) {
            btn.disabled = !enabled;
        }
    }
    
    /**
     * Load available slots for selected date
     */
    function loadSlots() {
        const container = document.getElementById('slotsContainer');
        if (!container) return;
        
        container.innerHTML = `
            <div class="loading-spinner">
                <div class="spinner"></div>
                <p>Loading slots...</p>
            </div>
        `;
        
        fetch(`${config.apiBaseUrl}/get_available_slots.php?doctor_id=${config.doctorId}&appointment_date=${selectedDate}`)
            .then(r => r.json())
            .then(data => {
                if (data.success && data.slot_groups && data.slot_groups.length > 0) {
                    renderSlots(data.slot_groups);
                } else {
                    container.innerHTML = `
                        <div class="no-slots">
                            <i class="bi bi-calendar-x"></i>
                            <p>No available slots for this date</p>
                        </div>
                    `;
                }
            })
            .catch(err => {
                console.error('[Booking] Load slots error:', err);
                container.innerHTML = `
                    <div class="no-slots">
                        <i class="bi bi-exclamation-triangle"></i>
                        <p>Failed to load slots</p>
                    </div>
                `;
            });
    }
    
    /**
     * Render slot groups
     */
    function renderSlots(groups) {
        const container = document.getElementById('slotsContainer');
        let html = '';
        
        groups.forEach(group => {
            html += `
                <div class="slot-group">
                    <div class="slot-group-title">
                        <i class="bi bi-stethoscope"></i>
                        ${group.type_name} (${group.slots.length} slots)
                    </div>
                    <div class="slots-grid">
            `;
            
            group.slots.forEach(slot => {
                html += `
                    <button type="button" class="slot-btn" 
                            data-slot-id="${slot.id}" 
                            data-slot-time="${slot.slot_time}"
                            onclick="BookingModule.selectSlot(this)">
                        ${slot.slot_time}
                    </button>
                `;
            });
            
            html += '</div></div>';
        });
        
        container.innerHTML = html;
    }
    
    /**
     * Select a time slot
     */
    function selectSlot(el) {
        document.querySelectorAll('.slot-btn').forEach(btn => btn.classList.remove('selected'));
        el.classList.add('selected');
        selectedSlotId = el.dataset.slotId;
        selectedSlotTime = el.dataset.slotTime;
        updateConfirmButton(true);
    }
    
    /**
     * Show processing overlay
     */
    function showProcessing(title = 'Processing', message = 'Please wait...') {
        const overlay = document.createElement('div');
        overlay.className = 'processing-overlay';
        overlay.id = 'processingOverlay';
        overlay.innerHTML = `
            <div class="spinner"></div>
            <h3>${title}</h3>
            <p>${message}</p>
        `;
        document.body.appendChild(overlay);
    }
    
    /**
     * Hide processing overlay
     */
    function hideProcessing() {
        const overlay = document.getElementById('processingOverlay');
        if (overlay) {
            overlay.remove();
        }
    }
    
    /**
     * Confirm booking
     */
    function confirmBooking() {
        if (isProcessing || !selectedSlotId || !selectedSlotTime) return;
        
        isProcessing = true;
        showProcessing('Creating Appointment', 'Please wait...');
        
        fetch(`${config.apiBaseUrl}/create_appointment.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': config.csrfToken
            },
            body: JSON.stringify({
                doctor_id: config.doctorId,
                patient_id: config.patientId,
                appointment_date: selectedDate,
                slot_id: selectedSlotId,
                slot_time: selectedSlotTime,
                booking_fee: config.bookingFee,
                csrf_token: config.csrfToken
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Redirect to payment page
                window.location.href = `booking-payment.php?appointment_id=${data.appointment_id}`;
            } else if (data.redirect_to_payment && data.existing_appointment_id) {
                // Already has pending appointment, redirect to payment
                window.location.href = `booking-payment.php?appointment_id=${data.existing_appointment_id}`;
            } else {
                isProcessing = false;
                hideProcessing();
                
                if (typeof showAlertModal === 'function') {
                    showAlertModal(data.message || 'Failed to create appointment', 'Booking Failed', 'warning');
                } else {
                    alert(data.message || 'Failed to create appointment');
                }
                
                if (data.redirect_to_slots) {
                    loadSlots();
                }
            }
        })
        .catch(err => {
            console.error('[Booking] Confirm error:', err);
            isProcessing = false;
            hideProcessing();
            
            if (typeof showAlertModal === 'function') {
                showAlertModal('An error occurred. Please try again.', 'Error', 'error');
            } else {
                alert('An error occurred. Please try again.');
            }
        });
    }
    
    // Public API
    return {
        init,
        selectSlot,
        loadSlots
    };
})();

/**
 * PAYMENT MODULE - Payment handling
 */
const PaymentModule = (function() {
    'use strict';
    
    let selectedMethodId = null;
    let countdownInterval = null;
    
    // Config
    let config = {
        appointmentId: null,
        bookingFee: 0,
        secondsRemaining: 0,
        reservationTime: 900 // 15 minutes
    };
    
    /**
     * Initialize payment module
     */
    function init(options = {}) {
        Object.assign(config, options);
        
        setupPaymentMethods();
        setupPayButton();
        
        if (config.secondsRemaining > 0) {
            startCountdown();
        }
        
        console.log('[Payment] Module initialized');
    }
    
    /**
     * Setup payment method selection
     */
    function setupPaymentMethods() {
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
                this.classList.add('selected');
                selectedMethodId = this.dataset.id;
                document.getElementById('selectedMethodId').value = selectedMethodId;
                updatePayButton(true);
            });
        });
    }
    
    /**
     * Setup pay button
     */
    function setupPayButton() {
        const payBtn = document.getElementById('payBtn');
        if (payBtn) {
            payBtn.addEventListener('click', submitPayment);
        }
    }
    
    /**
     * Update pay button state
     */
    function updatePayButton(enabled) {
        const btn = document.getElementById('payBtn');
        if (btn) {
            btn.disabled = !enabled;
        }
    }
    
    /**
     * Start countdown timer
     */
    function startCountdown() {
        const countdownEl = document.getElementById('countdown');
        const progressEl = document.getElementById('timerProgress');
        
        if (!countdownEl) return;
        
        countdownInterval = setInterval(() => {
            config.secondsRemaining--;
            
            if (config.secondsRemaining <= 0) {
                clearInterval(countdownInterval);
                // Redirect when timer expires
                window.location.href = 'doctors.php?expired=1';
                return;
            }
            
            // Update display
            const mins = Math.floor(config.secondsRemaining / 60);
            const secs = config.secondsRemaining % 60;
            countdownEl.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
            
            // Update progress bar
            if (progressEl) {
                const percent = (config.secondsRemaining / config.reservationTime) * 100;
                progressEl.style.width = `${percent}%`;
            }
            
            // Warning at 2 minutes
            if (config.secondsRemaining === 120) {
                countdownEl.style.color = '#dc2626';
            }
        }, 1000);
    }
    
    /**
     * Submit payment
     */
    function submitPayment() {
        if (!selectedMethodId) {
            if (typeof showAlertModal === 'function') {
                showAlertModal('Please select a payment method', 'Selection Required', 'warning');
            }
            return;
        }
        
        document.getElementById('paymentForm').submit();
    }
    
    // Public API
    return {
        init,
        submitPayment
    };
})();

// Export for global access
window.BookingModule = BookingModule;
window.PaymentModule = PaymentModule;
