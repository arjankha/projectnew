/**
 * Capacitor Native Bridge for MyMediq PWA
 * This file provides native feature access when running inside Capacitor app
 * Falls back gracefully to web APIs when running in browser
 * 
 * @version 1.0.0
 * @hospital BMCTH - Birat Medical College Teaching Hospital
 */

(function() {
    'use strict';

    // Check if running in Capacitor
    const isNative = typeof Capacitor !== 'undefined' && Capacitor.isNativePlatform();
    const platform = isNative ? Capacitor.getPlatform() : 'web';

    console.log(`[MyMediq] Running on: ${platform} | Native: ${isNative}`);

    // Native Bridge Object
    window.MyMediqNative = {
        isNative: isNative,
        platform: platform,

        // =============================================
        // BIOMETRIC AUTHENTICATION
        // =============================================
        biometric: {
            /**
             * Check if biometric authentication is available
             * @returns {Promise<{available: boolean, biometryType: string}>}
             */
            async isAvailable() {
                if (!isNative) {
                    return { available: false, biometryType: 'none', reason: 'Not in native app' };
                }
                
                try {
                    const { NativeBiometric } = Capacitor.Plugins;
                    if (!NativeBiometric) {
                        return { available: false, biometryType: 'none', reason: 'Plugin not available' };
                    }
                    
                    const result = await NativeBiometric.isAvailable();
                    return {
                        available: result.isAvailable,
                        biometryType: result.biometryType || 'unknown',
                        reason: result.errorCode || ''
                    };
                } catch (e) {
                    console.error('[Biometric] Check failed:', e);
                    return { available: false, biometryType: 'none', reason: e.message };
                }
            },

            /**
             * Authenticate using biometric (fingerprint/face)
             * @param {string} reason - Reason shown to user
             * @returns {Promise<{success: boolean, error?: string}>}
             */
            async authenticate(reason = 'Login to MyMediq') {
                if (!isNative) {
                    return { success: false, error: 'Not in native app' };
                }

                try {
                    const { NativeBiometric } = Capacitor.Plugins;
                    if (!NativeBiometric) {
                        return { success: false, error: 'Plugin not available' };
                    }

                    await NativeBiometric.verifyIdentity({
                        reason: reason,
                        title: 'Biometric Login',
                        subtitle: 'MyMediq',
                        description: 'Use your fingerprint or face to login',
                        useFallback: true,
                        fallbackTitle: 'Use PIN',
                        maxAttempts: 3
                    });
                    
                    return { success: true };
                } catch (e) {
                    console.error('[Biometric] Auth failed:', e);
                    return { success: false, error: e.message || 'Authentication failed' };
                }
            },

            /**
             * Save credentials securely with biometric protection
             * @param {string} username
             * @param {string} password
             * @param {string} server - Server identifier
             */
            async setCredentials(username, password, server = 'mymediq') {
                if (!isNative) return { success: false };

                try {
                    const { NativeBiometric } = Capacitor.Plugins;
                    await NativeBiometric.setCredentials({
                        username,
                        password,
                        server
                    });
                    return { success: true };
                } catch (e) {
                    return { success: false, error: e.message };
                }
            },

            /**
             * Get saved credentials after biometric verification
             * @param {string} server - Server identifier
             */
            async getCredentials(server = 'mymediq') {
                if (!isNative) return { success: false };

                try {
                    const { NativeBiometric } = Capacitor.Plugins;
                    const credentials = await NativeBiometric.getCredentials({ server });
                    return { success: true, ...credentials };
                } catch (e) {
                    return { success: false, error: e.message };
                }
            },

            /**
             * Delete saved credentials
             * @param {string} server
             */
            async deleteCredentials(server = 'mymediq') {
                if (!isNative) return;

                try {
                    const { NativeBiometric } = Capacitor.Plugins;
                    await NativeBiometric.deleteCredentials({ server });
                } catch (e) {}
            }
        },

        // =============================================
        // LOCAL NOTIFICATIONS
        // =============================================
        notifications: {
            /**
             * Request notification permission
             * @returns {Promise<{granted: boolean}>}
             */
            async requestPermission() {
                if (!isNative) {
                    // Try web notification API
                    if ('Notification' in window) {
                        const result = await Notification.requestPermission();
                        return { granted: result === 'granted' };
                    }
                    return { granted: false };
                }

                try {
                    const { LocalNotifications } = Capacitor.Plugins;
                    const result = await LocalNotifications.requestPermissions();
                    return { granted: result.display === 'granted' };
                } catch (e) {
                    console.error('[Notifications] Permission request failed:', e);
                    return { granted: false };
                }
            },

            /**
             * Show a local notification
             * @param {Object} options - {title, body, id?, schedule?}
             */
            async show(options) {
                const { title, body, id = Date.now(), schedule = null } = options;

                if (!isNative) {
                    // Use web notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification(title, { body, icon: '/app/img/icon-192x192.png' });
                    }
                    return;
                }

                try {
                    const { LocalNotifications } = Capacitor.Plugins;
                    
                    const notification = {
                        id: id,
                        title: title,
                        body: body,
                        largeBody: body,
                        summaryText: 'MyMediq',
                        smallIcon: 'ic_stat_icon_config_sample',
                        largeIcon: 'ic_launcher'
                    };

                    if (schedule) {
                        notification.schedule = { at: new Date(schedule) };
                    }

                    await LocalNotifications.schedule({ notifications: [notification] });
                } catch (e) {
                    console.error('[Notifications] Show failed:', e);
                }
            },

            /**
             * Cancel a notification
             * @param {number} id - Notification ID
             */
            async cancel(id) {
                if (!isNative) return;

                try {
                    const { LocalNotifications } = Capacitor.Plugins;
                    await LocalNotifications.cancel({ notifications: [{ id }] });
                } catch (e) {
                    console.error('[Notifications] Cancel failed:', e);
                }
            }
        },

        // =============================================
        // NATIVE DIALOGS
        // =============================================
        dialog: {
            /**
             * Show alert dialog
             * @param {Object} options - {title, message, buttonTitle?}
             */
            async alert(options) {
                const { title, message, buttonTitle = 'OK' } = options;

                if (!isNative) {
                    window.alert(message);
                    return;
                }

                try {
                    const { Dialog } = Capacitor.Plugins;
                    await Dialog.alert({ title, message, buttonTitle });
                } catch (e) {
                    window.alert(message);
                }
            },

            /**
             * Show confirm dialog
             * @param {Object} options - {title, message, okButtonTitle?, cancelButtonTitle?}
             * @returns {Promise<{value: boolean}>}
             */
            async confirm(options) {
                const { title, message, okButtonTitle = 'OK', cancelButtonTitle = 'Cancel' } = options;

                if (!isNative) {
                    return { value: window.confirm(message) };
                }

                try {
                    const { Dialog } = Capacitor.Plugins;
                    return await Dialog.confirm({ title, message, okButtonTitle, cancelButtonTitle });
                } catch (e) {
                    return { value: window.confirm(message) };
                }
            },

            /**
             * Show prompt dialog
             * @param {Object} options - {title, message, okButtonTitle?, cancelButtonTitle?, inputPlaceholder?, inputText?}
             * @returns {Promise<{value: string, cancelled: boolean}>}
             */
            async prompt(options) {
                const { title, message, inputPlaceholder = '', inputText = '' } = options;

                if (!isNative) {
                    const result = window.prompt(message, inputText);
                    return { value: result || '', cancelled: result === null };
                }

                try {
                    const { Dialog } = Capacitor.Plugins;
                    return await Dialog.prompt({ ...options, inputPlaceholder, inputText });
                } catch (e) {
                    const result = window.prompt(message, inputText);
                    return { value: result || '', cancelled: result === null };
                }
            }
        },

        // =============================================
        // FILE SYSTEM
        // =============================================
        filesystem: {
            /**
             * Download and save a file
             * @param {Object} options - {url, filename, directory?}
             * @returns {Promise<{success: boolean, uri?: string}>}
             */
            async downloadFile(options) {
                const { url, filename, directory = 'DOCUMENTS' } = options;

                if (!isNative) {
                    // Web fallback - trigger download
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    a.click();
                    return { success: true };
                }

                try {
                    const { Filesystem } = Capacitor.Plugins;
                    
                    // Fetch the file
                    const response = await fetch(url);
                    const blob = await response.blob();
                    
                    // Convert to base64
                    const reader = new FileReader();
                    const base64 = await new Promise((resolve) => {
                        reader.onload = () => resolve(reader.result.split(',')[1]);
                        reader.readAsDataURL(blob);
                    });
                    
                    // Save file
                    const result = await Filesystem.writeFile({
                        path: filename,
                        data: base64,
                        directory: directory === 'DOCUMENTS' ? 'DOCUMENTS' : 'EXTERNAL_STORAGE',
                        recursive: true
                    });
                    
                    return { success: true, uri: result.uri };
                } catch (e) {
                    console.error('[Filesystem] Download failed:', e);
                    return { success: false, error: e.message };
                }
            },

            /**
             * Read a file
             * @param {Object} options - {path, directory?}
             * @returns {Promise<{success: boolean, data?: string}>}
             */
            async readFile(options) {
                if (!isNative) {
                    return { success: false, error: 'Not in native app' };
                }

                try {
                    const { Filesystem } = Capacitor.Plugins;
                    const result = await Filesystem.readFile(options);
                    return { success: true, data: result.data };
                } catch (e) {
                    return { success: false, error: e.message };
                }
            }
        },

        // =============================================
        // SHARE
        // =============================================
        share: {
            /**
             * Share content using native share dialog
             * @param {Object} options - {title?, text?, url?, files?}
             * @returns {Promise<{shared: boolean}>}
             */
            async share(options) {
                if (!isNative) {
                    // Try Web Share API
                    if (navigator.share) {
                        try {
                            await navigator.share(options);
                            return { shared: true };
                        } catch (e) {
                            return { shared: false };
                        }
                    }
                    return { shared: false, error: 'Share not supported' };
                }

                try {
                    const { Share } = Capacitor.Plugins;
                    await Share.share(options);
                    return { shared: true };
                } catch (e) {
                    console.error('[Share] Failed:', e);
                    return { shared: false, error: e.message };
                }
            }
        },

        // =============================================
        // CLIPBOARD
        // =============================================
        clipboard: {
            /**
             * Copy text to clipboard
             * @param {string} text
             */
            async write(text) {
                if (!isNative) {
                    try {
                        await navigator.clipboard.writeText(text);
                        return { success: true };
                    } catch (e) {
                        return { success: false };
                    }
                }

                try {
                    const { Clipboard } = Capacitor.Plugins;
                    await Clipboard.write({ string: text });
                    return { success: true };
                } catch (e) {
                    return { success: false, error: e.message };
                }
            },

            /**
             * Read text from clipboard
             * @returns {Promise<{value: string}>}
             */
            async read() {
                if (!isNative) {
                    try {
                        const text = await navigator.clipboard.readText();
                        return { value: text };
                    } catch (e) {
                        return { value: '' };
                    }
                }

                try {
                    const { Clipboard } = Capacitor.Plugins;
                    return await Clipboard.read();
                } catch (e) {
                    return { value: '' };
                }
            }
        },

        // =============================================
        // PREFERENCES (Local Storage)
        // =============================================
        preferences: {
            /**
             * Store a value
             * @param {string} key
             * @param {any} value
             */
            async set(key, value) {
                const stringValue = typeof value === 'string' ? value : JSON.stringify(value);

                if (!isNative) {
                    localStorage.setItem(key, stringValue);
                    return;
                }

                try {
                    const { Preferences } = Capacitor.Plugins;
                    await Preferences.set({ key, value: stringValue });
                } catch (e) {
                    localStorage.setItem(key, stringValue);
                }
            },

            /**
             * Get a value
             * @param {string} key
             * @returns {Promise<any>}
             */
            async get(key) {
                if (!isNative) {
                    return localStorage.getItem(key);
                }

                try {
                    const { Preferences } = Capacitor.Plugins;
                    const result = await Preferences.get({ key });
                    return result.value;
                } catch (e) {
                    return localStorage.getItem(key);
                }
            },

            /**
             * Remove a value
             * @param {string} key
             */
            async remove(key) {
                if (!isNative) {
                    localStorage.removeItem(key);
                    return;
                }

                try {
                    const { Preferences } = Capacitor.Plugins;
                    await Preferences.remove({ key });
                } catch (e) {
                    localStorage.removeItem(key);
                }
            }
        },

        // =============================================
        // APP LIFECYCLE
        // =============================================
        app: {
            /**
             * Get app info
             * @returns {Promise<{version: string, build: string, id: string}>}
             */
            async getInfo() {
                if (!isNative) {
                    return { version: '1.0.0', build: '1', id: 'web' };
                }

                try {
                    const { App } = Capacitor.Plugins;
                    return await App.getInfo();
                } catch (e) {
                    return { version: '1.0.0', build: '1', id: 'unknown' };
                }
            },

            /**
             * Exit the app (Android only)
             */
            async exitApp() {
                if (!isNative) return;

                try {
                    const { App } = Capacitor.Plugins;
                    await App.exitApp();
                } catch (e) {
                    console.error('[App] Exit failed:', e);
                }
            },

            /**
             * Add back button listener (Android)
             * @param {Function} callback
             */
            onBackButton(callback) {
                if (!isNative) return;

                try {
                    const { App } = Capacitor.Plugins;
                    App.addListener('backButton', callback);
                } catch (e) {
                    console.error('[App] Back button listener failed:', e);
                }
            },

            /**
             * Add app state change listener
             * @param {Function} callback - receives {isActive: boolean}
             */
            onStateChange(callback) {
                if (!isNative) {
                    document.addEventListener('visibilitychange', () => {
                        callback({ isActive: !document.hidden });
                    });
                    return;
                }

                try {
                    const { App } = Capacitor.Plugins;
                    App.addListener('appStateChange', callback);
                } catch (e) {
                    console.error('[App] State change listener failed:', e);
                }
            }
        },

        // =============================================
        // BROWSER (In-App Browser)
        // =============================================
        browser: {
            /**
             * Open URL in in-app browser
             * @param {string} url
             */
            async open(url) {
                if (!isNative) {
                    window.open(url, '_blank');
                    return;
                }

                try {
                    const { Browser } = Capacitor.Plugins;
                    await Browser.open({ url });
                } catch (e) {
                    window.open(url, '_blank');
                }
            },

            /**
             * Close in-app browser
             */
            async close() {
                if (!isNative) return;

                try {
                    const { Browser } = Capacitor.Plugins;
                    await Browser.close();
                } catch (e) {
                    console.error('[Browser] Close failed:', e);
                }
            }
        },

        // =============================================
        // HAPTICS (Vibration)
        // =============================================
        haptics: {
            /**
             * Vibrate device
             * @param {string} style - 'light', 'medium', 'heavy'
             */
            async vibrate(style = 'medium') {
                if (!isNative) {
                    if (navigator.vibrate) {
                        const duration = style === 'light' ? 50 : style === 'heavy' ? 200 : 100;
                        navigator.vibrate(duration);
                    }
                    return;
                }

                try {
                    const { Haptics } = Capacitor.Plugins;
                    if (Haptics) {
                        await Haptics.impact({ style });
                    }
                } catch (e) {
                    // Haptics might not be installed
                }
            },

            /**
             * Notification vibration pattern
             */
            async notification(type = 'success') {
                if (!isNative) {
                    if (navigator.vibrate) {
                        navigator.vibrate(type === 'error' ? [100, 50, 100] : 100);
                    }
                    return;
                }

                try {
                    const { Haptics } = Capacitor.Plugins;
                    await Haptics.notification({ type });
                } catch (e) {}
            }
        },

        // =============================================
        // CAMERA
        // =============================================
        camera: {
            /**
             * Take photo or pick from gallery
             * @param {Object} options - {source: 'camera'|'gallery', quality?: 0-100, width?, height?}
             * @returns {Promise<{success: boolean, dataUrl?: string, path?: string}>}
             */
            async getPhoto(options = {}) {
                const { 
                    source = 'camera', 
                    quality = 80, 
                    width = 800, 
                    height = 800,
                    allowEditing = true
                } = options;

                if (!isNative) {
                    // Web fallback - file input
                    return new Promise((resolve) => {
                        const input = document.createElement('input');
                        input.type = 'file';
                        input.accept = 'image/*';
                        if (source === 'camera') {
                            input.capture = 'environment';
                        }
                        input.onchange = (e) => {
                            const file = e.target.files[0];
                            if (file) {
                                const reader = new FileReader();
                                reader.onload = () => resolve({ success: true, dataUrl: reader.result });
                                reader.readAsDataURL(file);
                            } else {
                                resolve({ success: false });
                            }
                        };
                        input.click();
                    });
                }

                try {
                    const { Camera } = Capacitor.Plugins;
                    const image = await Camera.getPhoto({
                        quality,
                        allowEditing,
                        resultType: 'dataUrl',
                        source: source === 'camera' ? 'CAMERA' : 'PHOTOS',
                        width,
                        height,
                        correctOrientation: true
                    });
                    return { success: true, dataUrl: image.dataUrl, path: image.path };
                } catch (e) {
                    console.error('[Camera] Failed:', e);
                    return { success: false, error: e.message };
                }
            },

            /**
             * Pick multiple photos from gallery
             * @param {number} limit - Max images to pick
             * @returns {Promise<{success: boolean, photos?: Array}>}
             */
            async pickImages(limit = 5) {
                if (!isNative) {
                    return new Promise((resolve) => {
                        const input = document.createElement('input');
                        input.type = 'file';
                        input.accept = 'image/*';
                        input.multiple = true;
                        input.onchange = async (e) => {
                            const files = Array.from(e.target.files).slice(0, limit);
                            const photos = await Promise.all(files.map(file => {
                                return new Promise(res => {
                                    const reader = new FileReader();
                                    reader.onload = () => res({ dataUrl: reader.result });
                                    reader.readAsDataURL(file);
                                });
                            }));
                            resolve({ success: true, photos });
                        };
                        input.click();
                    });
                }

                try {
                    const { Camera } = Capacitor.Plugins;
                    const result = await Camera.pickImages({ quality: 80, limit });
                    return { success: true, photos: result.photos };
                } catch (e) {
                    return { success: false, error: e.message };
                }
            }
        },

        // =============================================
        // GEOLOCATION
        // =============================================
        geolocation: {
            /**
             * Get current position
             * @param {Object} options - {enableHighAccuracy?: boolean, timeout?: number}
             * @returns {Promise<{success: boolean, coords?: {latitude, longitude, accuracy}}>}
             */
            async getCurrentPosition(options = {}) {
                const { enableHighAccuracy = true, timeout = 10000 } = options;

                if (!isNative) {
                    // Use browser geolocation
                    return new Promise((resolve) => {
                        if (!navigator.geolocation) {
                            resolve({ success: false, error: 'Geolocation not supported' });
                            return;
                        }
                        navigator.geolocation.getCurrentPosition(
                            (pos) => resolve({
                                success: true,
                                coords: {
                                    latitude: pos.coords.latitude,
                                    longitude: pos.coords.longitude,
                                    accuracy: pos.coords.accuracy
                                }
                            }),
                            (err) => resolve({ success: false, error: err.message }),
                            { enableHighAccuracy, timeout }
                        );
                    });
                }

                try {
                    const { Geolocation } = Capacitor.Plugins;
                    const pos = await Geolocation.getCurrentPosition({ enableHighAccuracy, timeout });
                    return {
                        success: true,
                        coords: {
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude,
                            accuracy: pos.coords.accuracy,
                            altitude: pos.coords.altitude,
                            speed: pos.coords.speed
                        }
                    };
                } catch (e) {
                    console.error('[Geolocation] Failed:', e);
                    return { success: false, error: e.message };
                }
            },

            /**
             * Watch position changes
             * @param {Function} callback - Called with position updates
             * @param {Object} options
             * @returns {string} watchId - Use to clear watch
             */
            watchPosition(callback, options = {}) {
                if (!isNative) {
                    if (!navigator.geolocation) return null;
                    return navigator.geolocation.watchPosition(
                        (pos) => callback({ coords: pos.coords }),
                        (err) => callback({ error: err.message }),
                        options
                    );
                }

                try {
                    const { Geolocation } = Capacitor.Plugins;
                    return Geolocation.watchPosition(options, callback);
                } catch (e) {
                    return null;
                }
            },

            /**
             * Clear position watch
             * @param {string} watchId
             */
            async clearWatch(watchId) {
                if (!isNative) {
                    navigator.geolocation.clearWatch(watchId);
                    return;
                }

                try {
                    const { Geolocation } = Capacitor.Plugins;
                    await Geolocation.clearWatch({ id: watchId });
                } catch (e) {}
            },

            /**
             * Open location in maps app
             * @param {number} lat
             * @param {number} lng
             * @param {string} label
             */
            openInMaps(lat, lng, label = '') {
                const url = `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
                if (isNative) {
                    this.browser.open(url);
                } else {
                    window.open(url, '_blank');
                }
            }
        },

        // =============================================
        // NETWORK
        // =============================================
        network: {
            /**
             * Get current network status
             * @returns {Promise<{connected: boolean, connectionType: string}>}
             */
            async getStatus() {
                if (!isNative) {
                    return {
                        connected: navigator.onLine,
                        connectionType: navigator.onLine ? 'wifi' : 'none'
                    };
                }

                try {
                    const { Network } = Capacitor.Plugins;
                    const status = await Network.getStatus();
                    return {
                        connected: status.connected,
                        connectionType: status.connectionType
                    };
                } catch (e) {
                    return { connected: navigator.onLine, connectionType: 'unknown' };
                }
            },

            /**
             * Listen for network changes
             * @param {Function} callback - Receives {connected, connectionType}
             */
            onChange(callback) {
                if (!isNative) {
                    window.addEventListener('online', () => callback({ connected: true, connectionType: 'wifi' }));
                    window.addEventListener('offline', () => callback({ connected: false, connectionType: 'none' }));
                    return;
                }

                try {
                    const { Network } = Capacitor.Plugins;
                    Network.addListener('networkStatusChange', callback);
                } catch (e) {}
            }
        },

        // =============================================
        // DEVICE INFO
        // =============================================
        device: {
            /**
             * Get device information
             * @returns {Promise<Object>}
             */
            async getInfo() {
                if (!isNative) {
                    return {
                        platform: 'web',
                        operatingSystem: navigator.platform,
                        osVersion: navigator.appVersion,
                        model: 'Browser',
                        manufacturer: navigator.vendor,
                        isVirtual: false,
                        webViewVersion: navigator.userAgent
                    };
                }

                try {
                    const { Device } = Capacitor.Plugins;
                    return await Device.getInfo();
                } catch (e) {
                    return { platform: 'unknown' };
                }
            },

            /**
             * Get unique device ID
             * @returns {Promise<{identifier: string}>}
             */
            async getId() {
                if (!isNative) {
                    // Generate/retrieve a pseudo device ID for web
                    let id = localStorage.getItem('_device_id');
                    if (!id) {
                        id = 'web_' + Math.random().toString(36).substr(2, 9);
                        localStorage.setItem('_device_id', id);
                    }
                    return { identifier: id };
                }

                try {
                    const { Device } = Capacitor.Plugins;
                    return await Device.getId();
                } catch (e) {
                    return { identifier: 'unknown' };
                }
            },

            /**
             * Get battery info
             * @returns {Promise<{batteryLevel: number, isCharging: boolean}>}
             */
            async getBatteryInfo() {
                if (!isNative) {
                    if (navigator.getBattery) {
                        const battery = await navigator.getBattery();
                        return { batteryLevel: battery.level, isCharging: battery.charging };
                    }
                    return { batteryLevel: 1, isCharging: false };
                }

                try {
                    const { Device } = Capacitor.Plugins;
                    return await Device.getBatteryInfo();
                } catch (e) {
                    return { batteryLevel: 1, isCharging: false };
                }
            }
        },

        // =============================================
        // STATUS BAR
        // =============================================
        statusBar: {
            /**
             * Set status bar style
             * @param {string} style - 'dark' or 'light'
             */
            async setStyle(style = 'dark') {
                if (!isNative) return;

                try {
                    const { StatusBar } = Capacitor.Plugins;
                    await StatusBar.setStyle({ style: style === 'dark' ? 'DARK' : 'LIGHT' });
                } catch (e) {}
            },

            /**
             * Set status bar background color
             * @param {string} color - Hex color
             */
            async setBackgroundColor(color) {
                if (!isNative) return;

                try {
                    const { StatusBar } = Capacitor.Plugins;
                    await StatusBar.setBackgroundColor({ color });
                } catch (e) {}
            },

            /**
             * Hide status bar
             */
            async hide() {
                if (!isNative) return;

                try {
                    const { StatusBar } = Capacitor.Plugins;
                    await StatusBar.hide();
                } catch (e) {}
            },

            /**
             * Show status bar
             */
            async show() {
                if (!isNative) return;

                try {
                    const { StatusBar } = Capacitor.Plugins;
                    await StatusBar.show();
                } catch (e) {}
            }
        },

        // =============================================
        // TOAST (Native Toasts)
        // =============================================
        toast: {
            /**
             * Show a toast message
             * @param {string} text
             * @param {string} duration - 'short' or 'long'
             * @param {string} position - 'top', 'center', 'bottom'
             */
            async show(text, duration = 'short', position = 'bottom') {
                if (!isNative) {
                    // Web fallback - create simple toast
                    const toast = document.createElement('div');
                    toast.className = 'native-toast';
                    toast.textContent = text;
                    toast.style.cssText = `
                        position: fixed;
                        ${position === 'top' ? 'top: 80px' : position === 'center' ? 'top: 50%' : 'bottom: 100px'};
                        left: 50%;
                        transform: translateX(-50%);
                        background: rgba(0,0,0,0.8);
                        color: white;
                        padding: 12px 24px;
                        border-radius: 25px;
                        font-size: 14px;
                        z-index: 99999;
                        animation: fadeIn 0.3s ease;
                    `;
                    document.body.appendChild(toast);
                    setTimeout(() => toast.remove(), duration === 'long' ? 3500 : 2000);
                    return;
                }

                try {
                    const { Toast } = Capacitor.Plugins;
                    await Toast.show({ text, duration, position });
                } catch (e) {
                    // Fallback to alert
                    console.log('[Toast]', text);
                }
            }
        },

        // =============================================
        // KEYBOARD
        // =============================================
        keyboard: {
            /**
             * Hide the keyboard
             */
            async hide() {
                if (!isNative) {
                    document.activeElement?.blur();
                    return;
                }

                try {
                    const { Keyboard } = Capacitor.Plugins;
                    await Keyboard.hide();
                } catch (e) {}
            },

            /**
             * Show the keyboard
             */
            async show() {
                if (!isNative) return;

                try {
                    const { Keyboard } = Capacitor.Plugins;
                    await Keyboard.show();
                } catch (e) {}
            },

            /**
             * Listen for keyboard events
             * @param {string} event - 'show' or 'hide'
             * @param {Function} callback
             */
            on(event, callback) {
                if (!isNative) return;

                try {
                    const { Keyboard } = Capacitor.Plugins;
                    if (event === 'show') {
                        Keyboard.addListener('keyboardWillShow', callback);
                    } else if (event === 'hide') {
                        Keyboard.addListener('keyboardWillHide', callback);
                    }
                } catch (e) {}
            }
        },

        // =============================================
        // SCREEN ORIENTATION
        // =============================================
        screen: {
            /**
             * Lock screen orientation
             * @param {string} orientation - 'portrait', 'landscape', 'portrait-primary', etc.
             */
            async lockOrientation(orientation = 'portrait') {
                if (!isNative) {
                    try {
                        await screen.orientation.lock(orientation);
                    } catch (e) {}
                    return;
                }

                try {
                    const { ScreenOrientation } = Capacitor.Plugins;
                    await ScreenOrientation.lock({ orientation });
                } catch (e) {}
            },

            /**
             * Unlock screen orientation
             */
            async unlockOrientation() {
                if (!isNative) {
                    try {
                        screen.orientation.unlock();
                    } catch (e) {}
                    return;
                }

                try {
                    const { ScreenOrientation } = Capacitor.Plugins;
                    await ScreenOrientation.unlock();
                } catch (e) {}
            },

            /**
             * Get current orientation
             * @returns {Promise<{type: string}>}
             */
            async getOrientation() {
                if (!isNative) {
                    return { type: screen.orientation?.type || 'portrait-primary' };
                }

                try {
                    const { ScreenOrientation } = Capacitor.Plugins;
                    return await ScreenOrientation.orientation();
                } catch (e) {
                    return { type: 'portrait-primary' };
                }
            }
        },

        // =============================================
        // ACTION SHEET
        // =============================================
        actionSheet: {
            /**
             * Show action sheet
             * @param {Object} options - {title?, message?, options: [{title, style?}]}
             * @returns {Promise<{index: number}>}
             */
            async show(options) {
                const { title, message, actions } = options;

                if (!isNative) {
                    // Web fallback - simple buttons
                    return new Promise((resolve) => {
                        const overlay = document.createElement('div');
                        overlay.style.cssText = `
                            position: fixed; inset: 0; background: rgba(0,0,0,0.5);
                            z-index: 99999; display: flex; align-items: flex-end; justify-content: center;
                        `;
                        const sheet = document.createElement('div');
                        sheet.style.cssText = `
                            background: white; width: 100%; max-width: 400px; border-radius: 12px 12px 0 0;
                            padding: 16px; padding-bottom: calc(16px + env(safe-area-inset-bottom));
                        `;
                        if (title) {
                            const h = document.createElement('div');
                            h.textContent = title;
                            h.style.cssText = 'font-weight: 600; text-align: center; margin-bottom: 8px;';
                            sheet.appendChild(h);
                        }
                        actions.forEach((action, i) => {
                            const btn = document.createElement('button');
                            btn.textContent = action.title;
                            btn.style.cssText = `
                                display: block; width: 100%; padding: 14px; margin: 4px 0;
                                border: none; background: #f5f5f5; border-radius: 8px; font-size: 16px;
                                color: ${action.style === 'destructive' ? '#dc3545' : '#333'};
                            `;
                            btn.onclick = () => { overlay.remove(); resolve({ index: i }); };
                            sheet.appendChild(btn);
                        });
                        overlay.appendChild(sheet);
                        overlay.onclick = (e) => { if (e.target === overlay) { overlay.remove(); resolve({ index: -1 }); } };
                        document.body.appendChild(overlay);
                    });
                }

                try {
                    const { ActionSheet } = Capacitor.Plugins;
                    return await ActionSheet.showActions({
                        title,
                        message,
                        options: actions.map(a => ({ title: a.title, style: a.style?.toUpperCase() }))
                    });
                } catch (e) {
                    return { index: -1 };
                }
            }
        },

        // =============================================
        // APP LAUNCHER
        // =============================================
        appLauncher: {
            /**
             * Check if an app is installed
             * @param {string} url - App URL scheme
             * @returns {Promise<{value: boolean}>}
             */
            async canOpenUrl(url) {
                if (!isNative) return { value: false };

                try {
                    const { AppLauncher } = Capacitor.Plugins;
                    return await AppLauncher.canOpenUrl({ url });
                } catch (e) {
                    return { value: false };
                }
            },

            /**
             * Open an app by URL scheme
             * @param {string} url
             */
            async openUrl(url) {
                if (!isNative) {
                    window.open(url, '_blank');
                    return;
                }

                try {
                    const { AppLauncher } = Capacitor.Plugins;
                    await AppLauncher.openUrl({ url });
                } catch (e) {
                    console.error('[AppLauncher] Failed:', e);
                }
            }
        },

        // =============================================
        // PUSH NOTIFICATIONS
        // =============================================
        push: {
            /**
             * Register for push notifications
             * @returns {Promise<{token?: string, error?: string}>}
             */
            async register() {
                if (!isNative) {
                    return { error: 'Push only available in native app' };
                }

                try {
                    const { PushNotifications } = Capacitor.Plugins;
                    
                    // Request permission
                    const permission = await PushNotifications.requestPermissions();
                    if (permission.receive !== 'granted') {
                        return { error: 'Permission denied' };
                    }

                    // Register
                    await PushNotifications.register();

                    // Get token
                    return new Promise((resolve) => {
                        PushNotifications.addListener('registration', (token) => {
                            resolve({ token: token.value });
                        });
                        PushNotifications.addListener('registrationError', (err) => {
                            resolve({ error: err.error });
                        });
                    });
                } catch (e) {
                    return { error: e.message };
                }
            },

            /**
             * Listen for push notifications
             * @param {Function} callback
             */
            onReceive(callback) {
                if (!isNative) return;

                try {
                    const { PushNotifications } = Capacitor.Plugins;
                    PushNotifications.addListener('pushNotificationReceived', callback);
                } catch (e) {}
            },

            /**
             * Listen for notification tap
             * @param {Function} callback
             */
            onTap(callback) {
                if (!isNative) return;

                try {
                    const { PushNotifications } = Capacitor.Plugins;
                    PushNotifications.addListener('pushNotificationActionPerformed', callback);
                } catch (e) {}
            }
        },

        // =============================================
        // SPLASH SCREEN
        // =============================================
        splash: {
            /**
             * Hide splash screen
             */
            async hide() {
                if (!isNative) return;

                try {
                    const { SplashScreen } = Capacitor.Plugins;
                    await SplashScreen.hide();
                } catch (e) {}
            },

            /**
             * Show splash screen
             */
            async show() {
                if (!isNative) return;

                try {
                    const { SplashScreen } = Capacitor.Plugins;
                    await SplashScreen.show({ autoHide: false });
                } catch (e) {}
            }
        },

        // =============================================
        // SCREEN READER (Accessibility)
        // =============================================
        screenReader: {
            /**
             * Check if screen reader is enabled
             * @returns {Promise<{value: boolean}>}
             */
            async isEnabled() {
                if (!isNative) {
                    return { value: false };
                }

                try {
                    const { ScreenReader } = Capacitor.Plugins;
                    return await ScreenReader.isEnabled();
                } catch (e) {
                    return { value: false };
                }
            },

            /**
             * Speak text using screen reader
             * @param {string} text - Text to speak
             * @param {string} language - Language code (e.g., 'en-US', 'ne-NP')
             */
            async speak(text, language = 'en-US') {
                if (!isNative) {
                    // Web Speech API fallback
                    if ('speechSynthesis' in window) {
                        const utterance = new SpeechSynthesisUtterance(text);
                        utterance.lang = language;
                        speechSynthesis.speak(utterance);
                    }
                    return;
                }

                try {
                    const { ScreenReader } = Capacitor.Plugins;
                    await ScreenReader.speak({ value: text, language });
                } catch (e) {
                    // Fallback to web
                    if ('speechSynthesis' in window) {
                        const utterance = new SpeechSynthesisUtterance(text);
                        utterance.lang = language;
                        speechSynthesis.speak(utterance);
                    }
                }
            },

            /**
             * Listen for screen reader state changes
             * @param {Function} callback
             */
            onChange(callback) {
                if (!isNative) return;

                try {
                    const { ScreenReader } = Capacitor.Plugins;
                    ScreenReader.addListener('stateChange', callback);
                } catch (e) {}
            }
        },

        // =============================================
        // BLUETOOTH LOW ENERGY
        // =============================================
        bluetooth: {
            _connectedDevices: new Map(),

            /**
             * Check if Bluetooth is available and enabled
             * @returns {Promise<{available: boolean, enabled: boolean}>}
             */
            async isAvailable() {
                if (!isNative) {
                    // Check Web Bluetooth API
                    const available = 'bluetooth' in navigator;
                    return { available, enabled: available };
                }

                try {
                    const { BleClient } = Capacitor.Plugins;
                    const enabled = await BleClient.isEnabled();
                    return { available: true, enabled };
                } catch (e) {
                    return { available: false, enabled: false, error: e.message };
                }
            },

            /**
             * Request Bluetooth permissions and initialize
             * @returns {Promise<{success: boolean}>}
             */
            async initialize() {
                if (!isNative) {
                    return { success: 'bluetooth' in navigator };
                }

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.initialize();
                    return { success: true };
                } catch (e) {
                    console.error('[Bluetooth] Init failed:', e);
                    return { success: false, error: e.message };
                }
            },

            /**
             * Scan for nearby Bluetooth devices
             * @param {Object} options - {services?: string[], timeout?: number, namePrefix?: string}
             * @param {Function} callback - Called for each device found
             * @returns {Promise<void>}
             */
            async scan(options = {}, callback) {
                const { services = [], timeout = 10000, namePrefix = '' } = options;

                if (!isNative) {
                    // Web Bluetooth - limited support
                    try {
                        const device = await navigator.bluetooth.requestDevice({
                            filters: namePrefix ? [{ namePrefix }] : [{ acceptAllDevices: true }],
                            optionalServices: services
                        });
                        callback({ device: { deviceId: device.id, name: device.name } });
                    } catch (e) {
                        console.error('[Bluetooth] Web scan failed:', e);
                    }
                    return;
                }

                try {
                    const { BleClient } = Capacitor.Plugins;
                    
                    await BleClient.requestLEScan(
                        { services, namePrefix, allowDuplicates: false },
                        (result) => {
                            callback({
                                device: {
                                    deviceId: result.device.deviceId,
                                    name: result.device.name || 'Unknown Device',
                                    rssi: result.rssi
                                },
                                localName: result.localName,
                                manufacturerData: result.manufacturerData
                            });
                        }
                    );

                    // Stop scan after timeout
                    setTimeout(() => this.stopScan(), timeout);
                } catch (e) {
                    console.error('[Bluetooth] Scan failed:', e);
                }
            },

            /**
             * Stop scanning for devices
             */
            async stopScan() {
                if (!isNative) return;

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.stopLEScan();
                } catch (e) {}
            },

            /**
             * Connect to a Bluetooth device
             * @param {string} deviceId
             * @returns {Promise<{success: boolean}>}
             */
            async connect(deviceId) {
                if (!isNative) {
                    return { success: false, error: 'Native only' };
                }

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.connect(deviceId, (deviceId) => {
                        console.log('[Bluetooth] Disconnected:', deviceId);
                        this._connectedDevices.delete(deviceId);
                        window.dispatchEvent(new CustomEvent('bluetoothDisconnect', { detail: { deviceId } }));
                    });
                    this._connectedDevices.set(deviceId, true);
                    return { success: true };
                } catch (e) {
                    console.error('[Bluetooth] Connect failed:', e);
                    return { success: false, error: e.message };
                }
            },

            /**
             * Disconnect from a device
             * @param {string} deviceId
             */
            async disconnect(deviceId) {
                if (!isNative) return;

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.disconnect(deviceId);
                    this._connectedDevices.delete(deviceId);
                } catch (e) {}
            },

            /**
             * Read characteristic value from device
             * @param {string} deviceId
             * @param {string} service - Service UUID
             * @param {string} characteristic - Characteristic UUID
             * @returns {Promise<{value?: DataView}>}
             */
            async read(deviceId, service, characteristic) {
                if (!isNative) {
                    return { error: 'Native only' };
                }

                try {
                    const { BleClient } = Capacitor.Plugins;
                    const result = await BleClient.read(deviceId, service, characteristic);
                    return { value: result };
                } catch (e) {
                    return { error: e.message };
                }
            },

            /**
             * Write value to characteristic
             * @param {string} deviceId
             * @param {string} service
             * @param {string} characteristic
             * @param {DataView} value
             */
            async write(deviceId, service, characteristic, value) {
                if (!isNative) return { error: 'Native only' };

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.write(deviceId, service, characteristic, value);
                    return { success: true };
                } catch (e) {
                    return { success: false, error: e.message };
                }
            },

            /**
             * Subscribe to characteristic notifications
             * @param {string} deviceId
             * @param {string} service
             * @param {string} characteristic
             * @param {Function} callback - Called when value changes
             */
            async subscribe(deviceId, service, characteristic, callback) {
                if (!isNative) return;

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.startNotifications(
                        deviceId, service, characteristic,
                        (value) => callback(value)
                    );
                } catch (e) {
                    console.error('[Bluetooth] Subscribe failed:', e);
                }
            },

            /**
             * Unsubscribe from notifications
             */
            async unsubscribe(deviceId, service, characteristic) {
                if (!isNative) return;

                try {
                    const { BleClient } = Capacitor.Plugins;
                    await BleClient.stopNotifications(deviceId, service, characteristic);
                } catch (e) {}
            },

            /**
             * Get list of connected devices
             * @returns {string[]} Array of device IDs
             */
            getConnectedDevices() {
                return Array.from(this._connectedDevices.keys());
            },

            // Common medical device service UUIDs
            SERVICES: {
                HEART_RATE: '0000180d-0000-1000-8000-00805f9b34fb',
                BLOOD_PRESSURE: '00001810-0000-1000-8000-00805f9b34fb',
                GLUCOSE: '00001808-0000-1000-8000-00805f9b34fb',
                PULSE_OXIMETER: '00001822-0000-1000-8000-00805f9b34fb',
                HEALTH_THERMOMETER: '00001809-0000-1000-8000-00805f9b34fb',
                WEIGHT_SCALE: '0000181d-0000-1000-8000-00805f9b34fb',
                BODY_COMPOSITION: '0000181b-0000-1000-8000-00805f9b34fb',
                BATTERY: '0000180f-0000-1000-8000-00805f9b34fb'
            }
        },

        // =============================================
        // TEXT ZOOM (Accessibility)
        // =============================================
        textZoom: {
            /**
             * Get current text zoom level
             * @returns {Promise<{value: number}>} Zoom level (1.0 = 100%)
             */
            async get() {
                if (!isNative) {
                    const fontSize = parseFloat(getComputedStyle(document.documentElement).fontSize);
                    return { value: fontSize / 16 }; // Assuming 16px base
                }

                try {
                    const { TextZoom } = Capacitor.Plugins;
                    return await TextZoom.get();
                } catch (e) {
                    return { value: 1.0 };
                }
            },

            /**
             * Get preferred text zoom (system setting)
             * @returns {Promise<{value: number}>}
             */
            async getPreferred() {
                if (!isNative) {
                    return { value: 1.0 };
                }

                try {
                    const { TextZoom } = Capacitor.Plugins;
                    return await TextZoom.getPreferred();
                } catch (e) {
                    return { value: 1.0 };
                }
            },

            /**
             * Set text zoom level
             * @param {number} value - Zoom level (1.0 = 100%, 1.5 = 150%)
             */
            async set(value) {
                if (!isNative) {
                    document.documentElement.style.fontSize = `${value * 100}%`;
                    return;
                }

                try {
                    const { TextZoom } = Capacitor.Plugins;
                    await TextZoom.set({ value });
                } catch (e) {}
            }
        },

        // =============================================
        // MEDICAL APP UTILITIES
        // =============================================
        medical: {
            /**
             * Schedule appointment reminder notification
             * @param {Object} appointment - {id, doctorName, date, time, department}
             */
            async scheduleAppointmentReminder(appointment) {
                const { id, doctorName, date, time, department } = appointment;
                const appointmentDate = new Date(`${date} ${time}`);
                
                // Reminder 1 day before
                const dayBefore = new Date(appointmentDate);
                dayBefore.setDate(dayBefore.getDate() - 1);
                dayBefore.setHours(9, 0, 0, 0);
                
                // Reminder 1 hour before
                const hourBefore = new Date(appointmentDate);
                hourBefore.setHours(hourBefore.getHours() - 1);

                const notifications = [];
                
                if (dayBefore > new Date()) {
                    notifications.push({
                        title: '📅 Appointment Tomorrow',
                        body: `Dr. ${doctorName} - ${department} at ${time}`,
                        id: parseInt(id) * 10 + 1,
                        schedule: dayBefore.toISOString()
                    });
                }
                
                if (hourBefore > new Date()) {
                    notifications.push({
                        title: '⏰ Appointment in 1 Hour',
                        body: `Dr. ${doctorName} - ${department}. Please arrive 15 mins early.`,
                        id: parseInt(id) * 10 + 2,
                        schedule: hourBefore.toISOString()
                    });
                }

                for (const notif of notifications) {
                    await window.MyMediqNative.notifications.show(notif);
                }

                return { scheduled: notifications.length };
            },

            /**
             * Cancel appointment reminders
             * @param {number} appointmentId
             */
            async cancelAppointmentReminders(appointmentId) {
                await window.MyMediqNative.notifications.cancel(parseInt(appointmentId) * 10 + 1);
                await window.MyMediqNative.notifications.cancel(parseInt(appointmentId) * 10 + 2);
            },

            /**
             * Call hospital emergency
             */
            async callEmergency(phoneNumber = '+977-21-525150') {
                if (!isNative) {
                    window.location.href = `tel:${phoneNumber}`;
                    return;
                }

                try {
                    const { AppLauncher } = Capacitor.Plugins;
                    await AppLauncher.openUrl({ url: `tel:${phoneNumber}` });
                } catch (e) {
                    window.location.href = `tel:${phoneNumber}`;
                }
            },

            /**
             * Share medical report/document
             * @param {Object} options - {title, text, url, files}
             */
            async shareReport(options) {
                return await window.MyMediqNative.share.share({
                    title: options.title || 'Medical Report',
                    text: options.text || 'Shared from MyMediq App',
                    url: options.url,
                    files: options.files
                });
            },

            /**
             * Download and save medical report
             * @param {string} url - Report URL
             * @param {string} filename - Filename to save as
             */
            async downloadReport(url, filename) {
                return await window.MyMediqNative.filesystem.downloadFile({
                    url,
                    filename,
                    directory: 'DOCUMENTS'
                });
            },

            /**
             * Get directions to hospital
             * @param {number} lat - Latitude
             * @param {number} lng - Longitude
             * @param {string} name - Hospital name
             */
            async getDirections(lat = 26.4525, lng = 87.2718, name = 'BMCTH') {
                const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}&destination_place_id=${encodeURIComponent(name)}`;
                await window.MyMediqNative.browser.open(url);
            },

            /**
             * Take photo of prescription/document
             * @returns {Promise<{success: boolean, dataUrl?: string}>}
             */
            async scanDocument() {
                return await window.MyMediqNative.camera.getPhoto({
                    source: 'camera',
                    quality: 90,
                    width: 1200,
                    height: 1600,
                    allowEditing: true
                });
            },

            /**
             * Copy patient ID to clipboard with haptic feedback
             * @param {string} patientId
             */
            async copyPatientId(patientId) {
                await window.MyMediqNative.clipboard.write(patientId);
                await window.MyMediqNative.haptics.notification('success');
                window.MyMediqNative.toast.show('Patient ID copied!', 'short', 'bottom');
            },

            /**
             * Connect to a health monitoring device
             * @param {string} deviceType - 'heartRate', 'bloodPressure', 'glucose', 'pulseOx', 'thermometer', 'scale'
             * @param {Function} onData - Callback for data readings
             * @returns {Promise<{success: boolean, deviceId?: string}>}
             */
            async connectHealthDevice(deviceType, onData) {
                const serviceMap = {
                    heartRate: window.MyMediqNative.bluetooth.SERVICES.HEART_RATE,
                    bloodPressure: window.MyMediqNative.bluetooth.SERVICES.BLOOD_PRESSURE,
                    glucose: window.MyMediqNative.bluetooth.SERVICES.GLUCOSE,
                    pulseOx: window.MyMediqNative.bluetooth.SERVICES.PULSE_OXIMETER,
                    thermometer: window.MyMediqNative.bluetooth.SERVICES.HEALTH_THERMOMETER,
                    scale: window.MyMediqNative.bluetooth.SERVICES.WEIGHT_SCALE
                };

                const service = serviceMap[deviceType];
                if (!service) {
                    return { success: false, error: 'Unknown device type' };
                }

                // Initialize Bluetooth
                const init = await window.MyMediqNative.bluetooth.initialize();
                if (!init.success) {
                    return { success: false, error: 'Bluetooth not available' };
                }

                return new Promise((resolve) => {
                    let foundDevice = null;

                    // Scan for devices with the health service
                    window.MyMediqNative.bluetooth.scan(
                        { services: [service], timeout: 15000 },
                        async (result) => {
                            if (!foundDevice) {
                                foundDevice = result.device;
                                await window.MyMediqNative.bluetooth.stopScan();

                                // Connect to device
                                const connected = await window.MyMediqNative.bluetooth.connect(foundDevice.deviceId);
                                if (connected.success) {
                                    window.MyMediqNative.toast.show(`Connected to ${foundDevice.name}`, 'short');
                                    resolve({ success: true, deviceId: foundDevice.deviceId, name: foundDevice.name });
                                } else {
                                    resolve({ success: false, error: 'Connection failed' });
                                }
                            }
                        }
                    );

                    // Timeout if no device found
                    setTimeout(() => {
                        if (!foundDevice) {
                            window.MyMediqNative.bluetooth.stopScan();
                            resolve({ success: false, error: 'No device found' });
                        }
                    }, 16000);
                });
            },

            /**
             * Parse heart rate data from BLE
             * @param {DataView} value
             * @returns {{heartRate: number, sensorContact?: boolean}}
             */
            parseHeartRate(value) {
                const flags = value.getUint8(0);
                const rate16bit = flags & 0x1;
                const heartRate = rate16bit ? value.getUint16(1, true) : value.getUint8(1);
                return { heartRate };
            },

            /**
             * Parse blood pressure data from BLE
             * @param {DataView} value
             * @returns {{systolic: number, diastolic: number, meanArterial?: number}}
             */
            parseBloodPressure(value) {
                const flags = value.getUint8(0);
                // Simplified parsing - actual implementation depends on device
                return {
                    systolic: value.getUint16(1, true) / 10,
                    diastolic: value.getUint16(3, true) / 10,
                    meanArterial: value.getUint16(5, true) / 10
                };
            }
        },

        // =============================================
        // UTILITY FUNCTIONS
        // =============================================
        
        /**
         * Initialize and setup all listeners
         */
        init() {
            if (!isNative) {
                console.log('[MyMediq] Running in web browser mode');
                return;
            }

            console.log('[MyMediq] Initializing native features...');

            // Set status bar style
            this.statusBar.setStyle('dark');
            this.statusBar.setBackgroundColor('#0f477c');

            // Hide splash after init
            setTimeout(() => this.splash.hide(), 500);

            // Handle back button
            this.app.onBackButton(({ canGoBack }) => {
                if (canGoBack) {
                    window.history.back();
                } else {
                    this.dialog.confirm({
                        title: 'Exit App',
                        message: 'Are you sure you want to exit?'
                    }).then(result => {
                        if (result.value) {
                            this.app.exitApp();
                        }
                    });
                }
            });

            // Log app state changes
            this.app.onStateChange(state => {
                console.log('[MyMediq] App active:', state.isActive);
                // Trigger custom event for the app to handle
                window.dispatchEvent(new CustomEvent('appStateChange', { detail: state }));
            });

            // Monitor network status
            this.network.onChange(status => {
                console.log('[MyMediq] Network:', status.connected ? 'Online' : 'Offline');
                window.dispatchEvent(new CustomEvent('networkChange', { detail: status }));
                
                if (!status.connected) {
                    this.toast.show('No internet connection', 'long', 'bottom');
                }
            });

            // Lock to portrait for better medical app UX
            this.screen.lockOrientation('portrait');

            // Request notification permission on first launch
            this.preferences.get('notif_permission_asked').then(asked => {
                if (!asked) {
                    this.notifications.requestPermission().then(result => {
                        this.preferences.set('notif_permission_asked', 'true');
                        console.log('[MyMediq] Notification permission:', result.granted);
                    });
                }
            });

            console.log('[MyMediq] Native features initialized ✓');
        },

        /**
         * Get all plugin status for debugging
         * @returns {Object} Status of all plugins
         */
        async getPluginStatus() {
            const status = {
                platform: platform,
                isNative: isNative,
                plugins: {}
            };

            if (!isNative) return status;

            const pluginChecks = [
                'App', 'Device', 'Camera', 'Geolocation', 'Network',
                'LocalNotifications', 'PushNotifications', 'NativeBiometric',
                'Browser', 'Clipboard', 'Dialog', 'Filesystem', 'Haptics',
                'Keyboard', 'Preferences', 'ScreenOrientation', 'ScreenReader',
                'Share', 'SplashScreen', 'StatusBar', 'Toast', 'ActionSheet',
                'AppLauncher', 'BleClient', 'TextZoom'
            ];

            for (const plugin of pluginChecks) {
                status.plugins[plugin] = !!Capacitor.Plugins[plugin];
            }

            return status;
        }
    };

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => MyMediqNative.init());
    } else {
        MyMediqNative.init();
    }

})();
