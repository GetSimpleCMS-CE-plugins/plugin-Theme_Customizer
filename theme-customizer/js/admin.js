/**
 * Theme Customizer Live Preview
 * Advanced live customizer with real-time preview
 */

// Debounce function - delays execution until user stops typing
function debounce(callback, wait) {
    let timeoutId = null;
    return function(...args) {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => {
            callback.apply(this, args);
        }, wait);
    };
}

(function() {
    'use strict';
    
    // Wait for DOM and customizer config
    document.addEventListener('DOMContentLoaded', function() {
        // Check if we're on the customizer page (not help page)
        if (!document.querySelector('.tc-live-customizer')) {
            console.log('Not on customizer page, skipping initialization');
            return;
        }
        
        if (typeof tcCustomizer === 'undefined') {
            console.error('Theme Customizer: Configuration not found');
            return;
        }
        
        initCustomizer();
        initImageUploaders();
    });
    
    function initCustomizer() {
        const customizer = {
            settings: tcCustomizer.settings || {},
            hasChanges: false,
            iframe: null,
            previewWindow: null,
            debouncedReload: null,
            
            init: function() {
                this.cacheElements();
                
                if (!this.elements.iframe || !this.elements.publishBtn) {
                    console.error('Theme Customizer: Required elements not found');
                    return;
                }
                
                this.debouncedReload = debounce(() => {
                    this.reloadPreviewWithSettings();
                }, 800);
                
                this.bindEvents();
                this.initIframe();
                this.initSectionNavigation();
                this.initDeviceSwitcher();
                
                console.log('Theme Customizer initialized');
            },
            
            cacheElements: function() {
                this.elements = {
                    sectionBtns: document.querySelectorAll('.tc-section-btn'),
                    sectionPanels: document.querySelectorAll('.tc-section-panel'),
                    backBtns: document.querySelectorAll('.tc-back-btn'),
                    publishBtn: document.getElementById('tc-publish-btn'),
                    resetAllBtn: document.getElementById('tc-reset-all-btn'),
                    unsavedNotice: document.getElementById('tc-unsaved-notice'),
                    iframe: document.getElementById('tc-preview-iframe'),
                    previewWrapper: document.getElementById('tc-preview-wrapper'),
                    deviceBtns: document.querySelectorAll('.tc-device-btn'),
                    inputs: document.querySelectorAll('.tc-input')
                };
            },
            
            bindEvents: function() {
                const self = this;
                
                // Input change events
                this.elements.inputs.forEach(function(input) {
                    if (input.type === 'text' || input.type === 'textarea' || input.tagName.toLowerCase() === 'textarea') {
                        input.addEventListener('input', function() {
                            self.handleInputChange(this);
                        });
                    } else if (input.type === 'range' || input.type === 'color') {
                        input.addEventListener('input', function() {
                            self.handleInputChange(this);
                        });
                    } else {
                        input.addEventListener('change', function() {
                            self.handleInputChange(this);
                        });
                    }
                });
                
                if (this.elements.publishBtn) {
                    this.elements.publishBtn.addEventListener('click', function() {
                        self.publishChanges();
                    });
                }
                
                document.addEventListener('click', function(e) {
                    if (e.target.closest('.tc-reset-btn')) {
                        e.preventDefault();
                        const btn = e.target.closest('.tc-reset-btn');
                        const settingId = btn.getAttribute('data-setting-id');
                        self.resetSetting(settingId);
                    }
                });
                
                if (this.elements.resetAllBtn) {
                    this.elements.resetAllBtn.addEventListener('click', function() {
                        self.resetAllSettings();
                    });
                }
                
                document.addEventListener('keydown', function(e) {
                    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                        e.preventDefault();
                        if (self.hasChanges) {
                            self.publishChanges();
                        }
                    }
                });
                
                window.addEventListener('beforeunload', function(e) {
                    if (self.hasChanges) {
                        e.preventDefault();
                        e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
                        return e.returnValue;
                    }
                });
            },
            
            initSectionNavigation: function() {
                const self = this;
                
                this.elements.sectionBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const sectionId = this.getAttribute('data-section');
                        self.openSection(sectionId);
                    });
                });
                
                this.elements.backBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        self.closeSection();
                    });
                });
            },
            
            openSection: function(sectionId) {
                const nav = document.querySelector('.tc-sections-nav');
                if (nav) nav.style.display = 'none';
                
                const panel = document.getElementById('section-panel-' + sectionId);
                if (panel) {
                    panel.classList.add('active');
                }
            },
            
            closeSection: function() {
                // Hide all section panels
                this.elements.sectionPanels.forEach(panel => {
                    panel.classList.remove('active');
                });
                
                // Show navigation
                const nav = document.querySelector('.tc-sections-nav');
                if (nav) {
                    nav.style.display = '';
                    
                    // Scroll to top smoothly
                    nav.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }
            },
            
            initDeviceSwitcher: function() {
                const self = this;
                
                if (!this.elements.deviceBtns || this.elements.deviceBtns.length === 0) {
                    return;
                }
                
                this.elements.deviceBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const device = this.getAttribute('data-device');
                        self.switchDevice(device);
                    });
                });
            },
            
            switchDevice: function(device) {
                if (!this.elements.previewWrapper) return;
                
                this.elements.deviceBtns.forEach(function(btn) {
                    btn.classList.remove('active');
                });
                
                const activeBtn = document.querySelector('.tc-device-btn[data-device="' + device + '"]');
                if (activeBtn) {
                    activeBtn.classList.add('active');
                }
                
                this.elements.previewWrapper.className = 'tc-preview-wrapper';
                if (device !== 'desktop') {
                    this.elements.previewWrapper.classList.add('device-' + device);
                }
            },
            
            initIframe: function() {
                const self = this;
                
                if (!this.elements.iframe) return;
                
                this.elements.iframe.addEventListener('load', function() {
                    self.iframe = this;
                    
                    try {
                        self.previewWindow = this.contentWindow;
                        const doc = self.previewWindow.document;
                        
                        console.log('Preview iframe loaded');
                        
                        // Restore scroll after DOM is ready
                        if (doc.readyState === 'complete' || doc.readyState === 'interactive') {
                            self.restoreIframeScroll();
                        } else {
                            doc.addEventListener('DOMContentLoaded', function() {
                                self.restoreIframeScroll();
                            });
                        }
                        
                        // Track scroll changes
                        let scrollTimeout;
                        self.previewWindow.addEventListener('scroll', function() {
                            clearTimeout(scrollTimeout);
                            scrollTimeout = setTimeout(function() {
                                self.saveIframeScroll();
                            }, 100);
                        });
                        
                    } catch (e) {
                        console.error('Cannot access iframe content:', e);
                    }
                });
            },
            
            saveIframeScroll: function() {
                try {
                    if (this.previewWindow) {
                        const scrollPos = this.previewWindow.scrollY || 
                                         this.previewWindow.pageYOffset || 0;
                        
                        if (scrollPos >= 0) {
                            localStorage.setItem('tc_preview_scroll', scrollPos);
                            console.log('Scroll saved:', scrollPos);
                        }
                    }
                } catch (e) {
                    console.log('Cannot save scroll:', e);
                }
            },
            
            restoreIframeScroll: function() {
                const self = this;
                try {
                    const savedScroll = localStorage.getItem('tc_preview_scroll');
                    
                    if (savedScroll && parseInt(savedScroll) > 0 && this.previewWindow) {
                        const scrollValue = parseInt(savedScroll);
                        
                        // Wait for content to render
                        setTimeout(() => {
                            self.previewWindow.scrollTo({
                                top: scrollValue,
                                left: 0,
                                behavior: 'instant'
                            });
                            
                            // Fallback methods
                            if (self.previewWindow.document) {
                                self.previewWindow.document.documentElement.scrollTop = scrollValue;
                                self.previewWindow.document.body.scrollTop = scrollValue;
                            }
                            
                            console.log('Scroll restored to:', scrollValue);
                        }, 250);
                    }
                } catch (e) {
                    console.log('Cannot restore scroll:', e);
                }
            },
            
            handleInputChange: function(input) {
                const settingId = input.getAttribute('data-setting-id');
                let value = input.value;
                
                if (input.type === 'checkbox') {
                    value = input.checked ? '1' : '0';
                }
                
                this.settings[settingId] = value;
                this.markAsChanged();
                this.updateResetButton(settingId, value);
                
                if (input.type === 'range') {
                    const valueDisplay = input.parentElement.querySelector('.tc-range-value');
                    if (valueDisplay) {
                        valueDisplay.textContent = value;
                    }
                }
                
                if (input.type === 'color') {
                    const colorInput = input.parentElement.querySelector('.tc-color-input');
                    if (colorInput) {
                        colorInput.value = value;
                    }
                }
                
                this.applySettingToPreview(settingId, value);
                
                console.log('Setting changed:', settingId, '=', value);
            },
            
            updateResetButton: function(settingId, currentValue) {
                const controlItem = document.querySelector('.tc-control-item[data-control-id="' + settingId + '"]');
                if (!controlItem) return;
                
                const defaultValue = controlItem.getAttribute('data-default-value') || '';
                let resetBtn = controlItem.querySelector('.tc-reset-btn');
                
                if (currentValue !== defaultValue && defaultValue !== '') {
                    if (!resetBtn) {
                        const header = controlItem.querySelector('.tc-control-header');
                        if (header) {
                            resetBtn = document.createElement('button');
                            resetBtn.type = 'button';
                            resetBtn.className = 'tc-reset-btn';
                            resetBtn.setAttribute('data-setting-id', settingId);
                            resetBtn.title = 'Reset to default';
                            resetBtn.innerHTML = '<i class="fa fa-undo"></i>';
                            header.appendChild(resetBtn);
                        }
                    } else {
                        resetBtn.style.display = '';
                    }
                } else {
                    if (resetBtn) {
                        resetBtn.style.display = 'none';
                    }
                }
            },
            
            resetSetting: function(settingId) {
                const controlItem = document.querySelector('.tc-control-item[data-control-id="' + settingId + '"]');
                if (!controlItem) return;
                
                const defaultValue = controlItem.getAttribute('data-default-value') || '';
                const input = controlItem.querySelector('.tc-input');
                if (!input) return;
                
                if (input.type === 'checkbox') {
                    input.checked = defaultValue === '1';
                } else if (input.type === 'radio') {
                    const radios = controlItem.querySelectorAll('input[type="radio"]');
                    radios.forEach(radio => {
                        radio.checked = radio.value === defaultValue;
                    });
                } else {
                    input.value = defaultValue;
                }
                
                this.settings[settingId] = defaultValue;
                this.markAsChanged();
                this.applySettingToPreview(settingId, defaultValue);
                
                const resetBtn = controlItem.querySelector('.tc-reset-btn');
                if (resetBtn) {
                    resetBtn.style.display = 'none';
                }
                
                if (input.type === 'range') {
                    const valueDisplay = input.parentElement.querySelector('.tc-range-value');
                    if (valueDisplay) {
                        valueDisplay.textContent = defaultValue;
                    }
                }
                
                if (input.type === 'color') {
                    const colorInput = input.parentElement.querySelector('.tc-color-input');
                    if (colorInput) {
                        colorInput.value = defaultValue;
                    }
                }
                
                if (input.type === 'text' && controlItem.querySelector('.tc-image-control')) {
                    const wrapper = controlItem.querySelector('.tc-image-control');
                    const thumb = wrapper.querySelector('.tc-image-thumb');
                    
                    if (defaultValue && defaultValue !== '') {
                        showImageThumbnail(wrapper, defaultValue);
                    } else if (thumb) {
                        thumb.remove();
                    }
                }
                
                this.showNotification('Setting reset to default', 'success');
            },
            
            resetAllSettings: function() {
                if (!confirm('Reset ALL settings to their default values?\n\nThis will reload all controls with their original values.')) {
                    return;
                }
                
                let resetCount = 0;
                const controlItems = document.querySelectorAll('.tc-control-item');
                
                controlItems.forEach(controlItem => {
                    const settingId = controlItem.getAttribute('data-control-id');
                    const defaultValue = controlItem.getAttribute('data-default-value') || '';
                    
                    if (!settingId) return;
                    
                    const input = controlItem.querySelector('.tc-input');
                    if (!input) return;
                    
                    if (input.type === 'checkbox') {
                        input.checked = defaultValue === '1';
                    } else if (input.type === 'radio') {
                        const radios = controlItem.querySelectorAll('input[type="radio"]');
                        radios.forEach(radio => {
                            radio.checked = radio.value === defaultValue;
                        });
                    } else {
                        input.value = defaultValue;
                    }
                    
                    this.settings[settingId] = defaultValue;
                    
                    const resetBtn = controlItem.querySelector('.tc-reset-btn');
                    if (resetBtn) {
                        resetBtn.style.display = 'none';
                    }
                    
                    resetCount++;
                });
                
                this.markAsChanged();
                this.debouncedReload();
                this.showNotification('Reset ' + resetCount + ' settings to defaults', 'success');
            },
            
            applySettingToPreview: function(settingId, value) {
                console.log('Setting changed:', settingId, '=', value);
                
                if (!this.previewWindow) {
                    console.log('Preview window not ready');
                    return;
                }
                
                try {
                    this.debouncedReload();
                } catch (e) {
                    console.error('Error applying setting to preview:', e);
                }
            },
            
            reloadPreviewWithSettings: function() {
                if (!this.elements.iframe) return;
                
                // IMPORTANT: Save scroll BEFORE changing URL
                this.saveIframeScroll();
                
                const baseUrl = this.elements.iframe.src.split('?')[0].split('#')[0];
                const params = new URLSearchParams();
                
                params.append('tc_preview', '1');
                
                const savedScroll = localStorage.getItem('tc_preview_scroll');
                if (savedScroll && parseInt(savedScroll) >= 0) {
                    params.append('tc_scroll', savedScroll);
                }
                
                for (const [key, value] of Object.entries(this.settings)) {
                    if (value && value !== '') {
                        params.append('tc_' + key, value);
                    }
                }
                
                const newUrl = baseUrl + '?' + params.toString();
                console.log('=== RELOAD PREVIEW ===');
                console.log('Saved scroll:', savedScroll);
                
                this.elements.iframe.src = newUrl;
            },
            
            markAsChanged: function() {
                this.hasChanges = true;
                
                if (this.elements.unsavedNotice) {
                    this.elements.unsavedNotice.classList.add('show');
                }
                
                if (this.elements.publishBtn) {
                    this.elements.publishBtn.style.animation = 'pulse 1s ease-in-out';
                }
            },
            
            publishChanges: function() {
                const self = this;
                
                if (!this.hasChanges) {
                    this.showNotification('No changes to save', 'info');
                    return;
                }
                
                if (!this.elements.publishBtn) return;
                
                this.elements.publishBtn.disabled = true;
                this.elements.publishBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
                
                const formData = new FormData();
                formData.append('tc_ajax_action', 'save_final');
                formData.append('nonce', tcCustomizer.nonce);
                
                for (const [key, value] of Object.entries(this.settings)) {
                    formData.append('settings[' + key + ']', value);
                }
                
                console.log('Sending AJAX request...');
                
                fetch(tcCustomizer.ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Save response:', data);
                    
                    if (data.success) {
                        self.hasChanges = false;
                        if (self.elements.unsavedNotice) {
                            self.elements.unsavedNotice.classList.remove('show');
                        }
                        self.showNotification('Settings saved successfully!', 'success');
                        
                        setTimeout(function() {
                            const baseUrl = self.elements.iframe.src.split('?')[0];
                            self.elements.iframe.src = baseUrl;
                        }, 500);
                    } else {
                        self.showNotification(data.message || 'Error saving settings', 'error');
                    }
                })
                .catch(error => {
                    console.error('Save error:', error);
                    self.showNotification('Error: ' + error.message, 'error');
                })
                .finally(() => {
                    if (self.elements.publishBtn) {
                        self.elements.publishBtn.disabled = false;
                        self.elements.publishBtn.innerHTML = '<i class="fa fa-check"></i> Publish Changes';
                    }
                });
            },
            
            showNotification: function(message, type) {
                const notification = document.createElement('div');
                notification.className = 'tc-notification tc-notification-' + type;
                notification.innerHTML = '<i class="fa fa-' + this.getIconForType(type) + '"></i> ' + message;
                
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 16px 20px;
                    background: ${type === 'success' ? '#d4edda' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
                    color: ${type === 'success' ? '#155724' : type === 'error' ? '#721c24' : '#0c5460'};
                    border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'error' ? '#f5c6cb' : '#bee5eb'};
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    z-index: 999999;
                    animation: slideInRight 0.3s ease-out;
                    font-size: 14px;
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease-out';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
            },
            
            getIconForType: function(type) {
                switch(type) {
                    case 'success': return 'check-circle';
                    case 'error': return 'exclamation-circle';
                    case 'info': return 'info-circle';
                    default: return 'info-circle';
                }
            }
        };
        
        customizer.init();
        window.tcCustomizerInstance = customizer;
    }
    
    function initImageUploaders() {
        document.addEventListener('click', function(e) {
            if (e.target.closest('.tc-image-btn')) {
                e.preventDefault();
                const btn = e.target.closest('.tc-image-btn');
                const wrapper = btn.closest('.tc-image-control');
                const textInput = wrapper.querySelector('input[type="text"].tc-input');
                
                const fileInput = document.createElement('input');
                fileInput.type = 'file';
                fileInput.accept = 'image/*';
                
                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        uploadImage(this.files[0], textInput, wrapper);
                    }
                });
                
                fileInput.click();
            }
        });
        
        document.addEventListener('click', function(e) {
            if (e.target.closest('.tc-remove-image')) {
                e.preventDefault();
                const btn = e.target.closest('.tc-remove-image');
                const wrapper = btn.closest('.tc-image-control');
                const textInput = wrapper.querySelector('input[type="text"].tc-input');
                const thumb = wrapper.querySelector('.tc-image-thumb');
                
                if (textInput) {
                    textInput.value = '';
                    const changeEvent = new Event('input', { bubbles: true });
                    textInput.dispatchEvent(changeEvent);
                }
                
                if (thumb) {
                    thumb.remove();
                }
            }
        });
    }
    
    function uploadImage(file, textInput, wrapper) {
        if (!file.type.startsWith('image/')) {
            alert('Please select an image file');
            return;
        }
        
        if (file.size > 5 * 1024 * 1024) {
            alert('Image too large. Maximum size is 5MB');
            return;
        }
        
        const btn = wrapper.querySelector('.tc-image-btn');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Uploading...';
        btn.disabled = true;
        
        const formData = new FormData();
        formData.append('tc_image', file);
        
        const uploaderUrl = 'load.php?id=theme-customizer&upload=1';
        
        fetch(uploaderUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => {
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                return response.text().then(text => {
                    console.error('Non-JSON response:', text);
                    throw new Error('Server returned non-JSON response');
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                textInput.value = data.url;
                
                const settingId = textInput.getAttribute('data-setting-id');
                
                if (window.tcCustomizerInstance && settingId) {
                    window.tcCustomizerInstance.settings[settingId] = data.url;
                    window.tcCustomizerInstance.markAsChanged();
                    window.tcCustomizerInstance.applySettingToPreview(settingId, data.url);
                }
                
                const changeEvent = new Event('input', { bubbles: true });
                textInput.dispatchEvent(changeEvent);
                
                showImageThumbnail(wrapper, data.url);
                
                if (window.tcCustomizerInstance) {
                    window.tcCustomizerInstance.showNotification('Image uploaded successfully!', 'success');
                }
            } else {
                alert('Upload failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Upload error:', error);
            alert('Error uploading image: ' + error.message);
        })
        .finally(() => {
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        });
    }
    
    function showImageThumbnail(wrapper, imageUrl) {
        const oldThumb = wrapper.querySelector('.tc-image-thumb');
        if (oldThumb) {
            oldThumb.remove();
        }
        
        const thumb = document.createElement('div');
        thumb.className = 'tc-image-thumb';
        thumb.innerHTML = `
            <img src="${imageUrl}" alt="Preview">
            <button type="button" class="tc-remove-image" title="Remove image">
                <i class="fa fa-times"></i>
            </button>
        `;
        
        wrapper.appendChild(thumb);
    }
})();

// Add animation keyframes
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.05);
        }
    }
`;
document.head.appendChild(style);
