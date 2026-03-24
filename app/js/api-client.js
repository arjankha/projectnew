/**
 * MyMediq API Client
 * Shared across Web and Mobile PWA
 * 
 * Usage:
 *   const api = new MyMediqAPI('/mymediq/app/api/v1');
 *   const appointments = await api.get('appointments');
 *   await api.post('appointments', { doctor_id: 1, date: '2026-01-25' });
 */

class MyMediqAPI {
    constructor(baseURL = '') {
        this.baseURL = baseURL || this.detectBaseURL();
        this.token = localStorage.getItem('auth_token');
    }
    
    detectBaseURL() {
        // Auto-detect API URL based on current location
        const path = window.location.pathname;
        const base = path.split('/')[1]; // e.g., 'mymediq'
        return `/${base}/app/api/v1`;
    }
    
    async request(endpoint, options = {}) {
        const url = `${this.baseURL}/${endpoint}`;
        
        const config = {
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            credentials: 'include', // Send session cookies
            ...options
        };
        
        if (this.token) {
            config.headers['Authorization'] = `Bearer ${this.token}`;
        }
        
        try {
            const response = await fetch(url, config);
            const data = await response.json();
            
            if (!response.ok) {
                throw new APIError(data.message || 'Request failed', response.status, data);
            }
            
            return data;
        } catch (error) {
            if (error instanceof APIError) throw error;
            
            // Network error - try offline cache
            if (!navigator.onLine && 'caches' in window) {
                return this.getFromCache(endpoint);
            }
            
            throw new APIError(error.message || 'Network error', 0);
        }
    }
    
    async get(endpoint, params = {}) {
        const query = new URLSearchParams(params).toString();
        const url = query ? `${endpoint}?${query}` : endpoint;
        return this.request(url, { method: 'GET' });
    }
    
    async post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }
    
    async put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }
    
    async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
    
    // Cache for offline support
    async getFromCache(endpoint) {
        try {
            const cache = await caches.open('api-cache');
            const response = await cache.match(`${this.baseURL}/${endpoint}`);
            if (response) {
                const data = await response.json();
                data._cached = true;
                return data;
            }
        } catch (e) {
            console.log('Cache miss:', endpoint);
        }
        throw new APIError('Offline - data not cached', 0);
    }
    
    // ===========================================
    // AUTH METHODS
    // ===========================================
    
    async login(phone, password, type = 'patient') {
        const result = await this.post('auth?action=login', { phone, password, type });
        if (result.success && result.user) {
            localStorage.setItem('user', JSON.stringify(result.user));
            localStorage.setItem('user_type', type);
        }
        return result;
    }
    
    async logout() {
        localStorage.removeItem('user');
        localStorage.removeItem('user_type');
        localStorage.removeItem('auth_token');
        return this.post('auth?action=logout');
    }
    
    async getCurrentUser() {
        return this.get('auth?action=me');
    }
    
    isLoggedIn() {
        return !!localStorage.getItem('user');
    }
    
    getUser() {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    }
    
    getUserType() {
        return localStorage.getItem('user_type') || 'patient';
    }
    
    // ===========================================
    // APPOINTMENTS
    // ===========================================
    
    async getAppointments(params = {}) {
        return this.get('appointments', params);
    }
    
    async getUpcomingAppointments() {
        return this.get('appointments', { upcoming: 1 });
    }
    
    async createAppointment(data) {
        return this.post('appointments', data);
    }
    
    async cancelAppointment(id) {
        return this.put(`appointments/${id}`, { status: 'cancelled' });
    }
    
    // ===========================================
    // PATIENTS
    // ===========================================
    
    async getPatients(search = '') {
        return this.get('patients', search ? { search } : {});
    }
    
    async getPatient(id) {
        return this.get(`patients/${id}`);
    }
    
    // ===========================================
    // DOCTORS
    // ===========================================
    
    async getDoctors(departmentId = null) {
        return this.get('doctors', departmentId ? { department_id: departmentId } : {});
    }
    
    // ===========================================
    // DEPARTMENTS
    // ===========================================
    
    async getDepartments() {
        return this.get('departments');
    }
    
    // ===========================================
    // ASSETS
    // ===========================================
    
    async getAssets(params = {}) {
        return this.get('assets', params);
    }
    
    async createAsset(data) {
        return this.post('assets', data);
    }
    
    // ===========================================
    // QUEUE
    // ===========================================
    
    async getQueue(date = null) {
        return this.get('queue', date ? { date } : {});
    }
    
    // ===========================================
    // SETTINGS
    // ===========================================
    
    async getSettings() {
        return this.get('settings');
    }
    
    // ===========================================
    // NOTIFICATIONS
    // ===========================================
    
    async getNotifications() {
        return this.get('notifications');
    }
}

// Custom error class
class APIError extends Error {
    constructor(message, status, data = null) {
        super(message);
        this.name = 'APIError';
        this.status = status;
        this.data = data;
    }
    
    isUnauthorized() {
        return this.status === 401;
    }
    
    isForbidden() {
        return this.status === 403;
    }
    
    isNotFound() {
        return this.status === 404;
    }
}

// Global instance
window.api = new MyMediqAPI();
window.APIError = APIError;

// Export for modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { MyMediqAPI, APIError };
}
