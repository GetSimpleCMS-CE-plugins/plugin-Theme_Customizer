/**
 * Theme Customizer Live Preview
 */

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

    document.addEventListener('DOMContentLoaded', function() {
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
        initMediaBrowser();
    });

    // ================================================================
    //  CUSTOMIZER
    // ================================================================
    function initCustomizer() {
        const customizer = {
            settings:       tcCustomizer.settings || {},
            hasChanges:     false,
            iframe:         null,
            previewWindow:  null,
            debouncedReload: null,
            quillTimeout:   null,
            quillEditors:   {},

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
                this.initQuillEditors();

                console.log('Theme Customizer initialized');
            },

            cacheElements: function() {
                this.elements = {
                    sectionBtns:    document.querySelectorAll('.tc-section-btn'),
                    sectionPanels:  document.querySelectorAll('.tc-section-panel'),
                    backBtns:       document.querySelectorAll('.tc-back-btn'),
                    publishBtn:     document.getElementById('tc-publish-btn'),
                    resetAllBtn:    document.getElementById('tc-reset-all-btn'),
                    unsavedNotice:  document.getElementById('tc-unsaved-notice'),
                    iframe:         document.getElementById('tc-preview-iframe'),
                    previewWrapper: document.getElementById('tc-preview-wrapper'),
                    deviceBtns:     document.querySelectorAll('.tc-device-btn'),
                    inputs:         document.querySelectorAll('.tc-input')
                };
            },

            bindEvents: function() {
                const self = this;

                this.elements.inputs.forEach(function(input) {
                    // Skip Quill hidden textareas
                    if (input.classList.contains('tc-quill-textarea')) return;

                    if (input.type === 'text' || input.type === 'textarea' || input.tagName.toLowerCase() === 'textarea') {
                        input.addEventListener('input', function() { self.handleInputChange(this); });
                    } else if (input.type === 'range' || input.type === 'color') {
                        input.addEventListener('input', function() { self.handleInputChange(this); });
                    } else {
                        input.addEventListener('change', function() { self.handleInputChange(this); });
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
                        self.resetSetting(btn.getAttribute('data-setting-id'));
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
                        if (self.hasChanges) self.publishChanges();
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

            // ── Quill ──────────────────────────────────────────────────
            initQuillEditors: function() {
                const self = this;

                if (typeof Quill === 'undefined') {
                    setTimeout(function() { self.initQuillEditors(); }, 500);
                    return;
                }

                document.querySelectorAll('.tc-quill-editor').forEach(function(editorDiv) {
                    const settingId = editorDiv.getAttribute('data-setting-id');
                    const textarea  = document.getElementById('textarea_' + settingId);

                    if (!textarea) {
                        console.error('Quill: textarea not found for', settingId);
                        return;
                    }

                    const quill = new Quill('#' + editorDiv.id, {
                        theme: 'snow',
                        placeholder: 'Enter content...',
                        modules: {
                            toolbar: [
                                [{ header: [2, 3, false] }],
                                ['bold', 'italic', 'underline'],
                                [{ list: 'ordered' }, { list: 'bullet' }],
                                [{ align: [] }],
                                ['link'],
                                ['clean']
                            ]
                        }
                    });

                    if (textarea.value) {
                        quill.root.innerHTML = textarea.value;
                    }

                    self.quillEditors[settingId] = quill;

                    quill.on('text-change', function() {
                        const html = quill.root.innerHTML;
                        textarea.value = html;
                        self.settings[settingId] = html;
                        self.markAsChanged();
                        self.updateResetButton(settingId, html);

                        clearTimeout(self.quillTimeout);
                        self.quillTimeout = setTimeout(function() {
                            self.applySettingToPreview(settingId, html);
                        }, 1000);
                    });

                    console.log('✅ Quill initialized:', settingId);
                });
            },

            // ── Section navigation ─────────────────────────────────────
            initSectionNavigation: function() {
                const self = this;

                this.elements.sectionBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        self.openSection(this.getAttribute('data-section'));
                    });
                });

                this.elements.backBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() { self.closeSection(); });
                });
            },

            openSection: function(sectionId) {
                const nav = document.querySelector('.tc-sections-nav');
                if (nav) nav.style.display = 'none';

                const panel = document.getElementById('section-panel-' + sectionId);
                if (panel) panel.classList.add('active');
            },

            closeSection: function() {
                this.elements.sectionPanels.forEach(p => p.classList.remove('active'));

                const nav = document.querySelector('.tc-sections-nav');
                if (nav) {
                    nav.style.display = '';
                    nav.scrollTo({ top: 0, behavior: 'smooth' });
                }
            },

            // ── Device switcher ────────────────────────────────────────
            initDeviceSwitcher: function() {
                const self = this;
                if (!this.elements.deviceBtns || !this.elements.deviceBtns.length) return;

                this.elements.deviceBtns.forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        self.switchDevice(this.getAttribute('data-device'));
                    });
                });
            },

            switchDevice: function(device) {
                if (!this.elements.previewWrapper) return;

                this.elements.deviceBtns.forEach(b => b.classList.remove('active'));

                const activeBtn = document.querySelector('.tc-device-btn[data-device="' + device + '"]');
                if (activeBtn) activeBtn.classList.add('active');

                this.elements.previewWrapper.className = 'tc-preview-wrapper';
                if (device !== 'desktop') {
                    this.elements.previewWrapper.classList.add('device-' + device);
                }
            },

            // ── iFrame ─────────────────────────────────────────────────
            initIframe: function() {
                const self = this;
                if (!this.elements.iframe) return;

                this.elements.iframe.addEventListener('load', function() {
                    self.iframe = this;

                    try {
                        self.previewWindow = this.contentWindow;
                        const doc = self.previewWindow.document;

                        if (doc.readyState === 'complete' || doc.readyState === 'interactive') {
                            self.restoreIframeScroll();
                        } else {
                            doc.addEventListener('DOMContentLoaded', function() {
                                self.restoreIframeScroll();
                            });
                        }

                        let scrollTimeout;
                        self.previewWindow.addEventListener('scroll', function() {
                            clearTimeout(scrollTimeout);
                            scrollTimeout = setTimeout(function() { self.saveIframeScroll(); }, 100);
                        });

                    } catch (e) {
                        console.error('Cannot access iframe content:', e);
                    }
                });
            },

            saveIframeScroll: function() {
                try {
                    if (this.previewWindow) {
                        const scrollPos = this.previewWindow.scrollY || this.previewWindow.pageYOffset || 0;
                        if (scrollPos >= 0) localStorage.setItem('tc_preview_scroll', scrollPos);
                    }
                } catch (e) {}
            },

            restoreIframeScroll: function() {
                const self = this;
                try {
                    const savedScroll = localStorage.getItem('tc_preview_scroll');
                    if (savedScroll && parseInt(savedScroll) > 0 && this.previewWindow) {
                        const scrollValue = parseInt(savedScroll);
                        setTimeout(() => {
                            self.previewWindow.scrollTo({ top: scrollValue, left: 0, behavior: 'instant' });
                            if (self.previewWindow.document) {
                                self.previewWindow.document.documentElement.scrollTop = scrollValue;
                                self.previewWindow.document.body.scrollTop = scrollValue;
                            }
                        }, 250);
                    }
                } catch (e) {}
            },

            // ── Input handling ─────────────────────────────────────────
            handleInputChange: function(input) {
                const settingId = input.getAttribute('data-setting-id');
                let value = input.value;

                if (input.type === 'checkbox') value = input.checked ? '1' : '0';

                this.settings[settingId] = value;
                this.markAsChanged();
                this.updateResetButton(settingId, value);

                if (input.type === 'range') {
                    const display = input.parentElement.querySelector('.tc-range-value');
                    if (display) display.textContent = value;
                }

                if (input.type === 'color') {
                    const colorInput = input.parentElement.querySelector('.tc-color-input');
                    if (colorInput) colorInput.value = value;
                }

                this.applySettingToPreview(settingId, value);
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
                    if (resetBtn) resetBtn.style.display = 'none';
                }
            },

            resetSetting: function(settingId) {
                const controlItem = document.querySelector('.tc-control-item[data-control-id="' + settingId + '"]');
                if (!controlItem) return;

                const defaultValue = controlItem.getAttribute('data-default-value') || '';
                const input = controlItem.querySelector('.tc-input');
                if (!input) return;

                // Quill editor
                if (this.quillEditors && this.quillEditors[settingId]) {
                    this.quillEditors[settingId].root.innerHTML = defaultValue;
                    const textarea = document.getElementById('textarea_' + settingId);
                    if (textarea) textarea.value = defaultValue;
                } else if (input.type === 'checkbox') {
                    input.checked = defaultValue === '1';
                } else if (input.type === 'radio') {
                    controlItem.querySelectorAll('input[type="radio"]').forEach(r => {
                        r.checked = r.value === defaultValue;
                    });
                } else {
                    input.value = defaultValue;
                }

                this.settings[settingId] = defaultValue;
                this.markAsChanged();
                this.applySettingToPreview(settingId, defaultValue);

                const resetBtn = controlItem.querySelector('.tc-reset-btn');
                if (resetBtn) resetBtn.style.display = 'none';

                if (input.type === 'range') {
                    const display = input.parentElement.querySelector('.tc-range-value');
                    if (display) display.textContent = defaultValue;
                }

                if (input.type === 'color') {
                    const colorInput = input.parentElement.querySelector('.tc-color-input');
                    if (colorInput) colorInput.value = defaultValue;
                }

                // Image thumbnail reset
                const imageControl = controlItem.querySelector('.tc-image-control');
                if (imageControl) {
                    const thumb = imageControl.querySelector('.tc-image-thumb');
                    if (defaultValue && defaultValue !== '') {
                        showImageThumbnail(imageControl, defaultValue);
                    } else if (thumb) {
                        thumb.remove();
                    }
                }

                this.showNotification('Setting reset to default', 'success');
            },

            resetAllSettings: function() {
                if (!confirm('Reset ALL settings to their default values?\n\nThis will reload all controls with their original values.')) return;

                let resetCount = 0;
                const self = this;

                document.querySelectorAll('.tc-control-item').forEach(controlItem => {
                    const settingId    = controlItem.getAttribute('data-control-id');
                    const defaultValue = controlItem.getAttribute('data-default-value') || '';
                    if (!settingId) return;

                    const input = controlItem.querySelector('.tc-input');
                    if (!input) return;

                    if (self.quillEditors && self.quillEditors[settingId]) {
                        self.quillEditors[settingId].root.innerHTML = defaultValue;
                        const textarea = document.getElementById('textarea_' + settingId);
                        if (textarea) textarea.value = defaultValue;
                    } else if (input.type === 'checkbox') {
                        input.checked = defaultValue === '1';
                    } else if (input.type === 'radio') {
                        controlItem.querySelectorAll('input[type="radio"]').forEach(r => {
                            r.checked = r.value === defaultValue;
                        });
                    } else {
                        input.value = defaultValue;
                    }

                    self.settings[settingId] = defaultValue;

                    const resetBtn = controlItem.querySelector('.tc-reset-btn');
                    if (resetBtn) resetBtn.style.display = 'none';

                    resetCount++;
                });

                this.markAsChanged();
                this.debouncedReload();
                this.showNotification('Reset ' + resetCount + ' settings to defaults', 'success');
            },

            applySettingToPreview: function(settingId, value) {
                if (!this.previewWindow) return;
                try {
                    this.debouncedReload();
                } catch (e) {
                    console.error('Error applying setting to preview:', e);
                }
            },

            reloadPreviewWithSettings: function() {
                if (!this.elements.iframe) return;

                this.saveIframeScroll();

                const baseUrl = this.elements.iframe.src.split('?')[0].split('#')[0];
                const params  = new URLSearchParams();

                params.append('tc_preview', '1');

                const savedScroll = localStorage.getItem('tc_preview_scroll');
                if (savedScroll && parseInt(savedScroll) >= 0) {
                    params.append('tc_scroll', savedScroll);
                }

                for (const [key, value] of Object.entries(this.settings)) {
                    if (value !== null && value !== undefined && value !== '') {
                        params.append('tc_' + key, value);
                    }
                }

                this.elements.iframe.src = baseUrl + '?' + params.toString();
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

                // Sync Quill editors before save
                Object.keys(this.quillEditors).forEach(function(settingId) {
                    const editor = self.quillEditors[settingId];
                    if (editor) {
                        self.settings[settingId] = editor.root.innerHTML;
                    }
                });

                this.elements.publishBtn.disabled = true;
                this.elements.publishBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

                const formData = new FormData();
                formData.append('tc_ajax_action', 'save_final');
                formData.append('nonce', tcCustomizer.nonce);

                for (const [key, value] of Object.entries(this.settings)) {
                    formData.append('settings[' + key + ']', value);
                }

                fetch(tcCustomizer.ajaxUrl, { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(data => {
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
                const colors = {
                    success: { bg: '#d4edda', color: '#155724', border: '#c3e6cb' },
                    error:   { bg: '#f8d7da', color: '#721c24', border: '#f5c6cb' },
                    info:    { bg: '#d1ecf1', color: '#0c5460', border: '#bee5eb' }
                };
                const c = colors[type] || colors.info;

                const n = document.createElement('div');
                n.innerHTML = '<i class="fa fa-' + this.getIconForType(type) + '"></i> ' + message;
                n.style.cssText = `
                    position:fixed; top:20px; right:20px; padding:16px 20px;
                    background:${c.bg}; color:${c.color}; border:1px solid ${c.border};
                    border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.15);
                    z-index:999999; animation:slideInRight 0.3s ease-out; font-size:14px;
                `;
                document.body.appendChild(n);
                setTimeout(() => {
                    n.style.animation = 'slideOutRight 0.3s ease-out';
                    setTimeout(() => n.remove(), 300);
                }, 3000);
            },

            getIconForType: function(type) {
                return { success: 'check-circle', error: 'exclamation-circle', info: 'info-circle' }[type] || 'info-circle';
            }
        };

        customizer.init();
        window.tcCustomizerInstance = customizer;
    }

    // ================================================================
    //  IMAGE UPLOADER
    // ================================================================
    function initImageUploaders() {
        // Upload button
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.tc-image-btn')) return;
            e.preventDefault();

            const btn     = e.target.closest('.tc-image-btn');
            const wrapper = btn.closest('.tc-image-control');
            const input   = wrapper.querySelector('input[type="text"].tc-input');

            const fileInput = document.createElement('input');
            fileInput.type   = 'file';
            fileInput.accept = 'image/*';

            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    uploadImage(this.files[0], input, wrapper);
                }
            });

            fileInput.click();
        });

        // Remove button
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.tc-remove-image')) return;
            e.preventDefault();

            const wrapper = e.target.closest('.tc-image-control');
            const input   = wrapper.querySelector('input[type="text"].tc-input');
            const thumb   = wrapper.querySelector('.tc-image-thumb');

            if (input) {
                input.value = '';
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (thumb) thumb.remove();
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

        fetch('load.php?id=theme-customizer&upload=1', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(r => {
            const ct = r.headers.get('content-type');
            if (!ct || !ct.includes('application/json')) {
                return r.text().then(t => { throw new Error('Server returned non-JSON: ' + t.substring(0, 100)); });
            }
            return r.json();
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

                textInput.dispatchEvent(new Event('input', { bubbles: true }));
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

    // ================================================================
    //  MEDIA BROWSER
    // ================================================================
function initMediaBrowser() {
    let currentTarget = null;
    let selectedUrl   = null;
    let allFiles      = [];

    function closeModal() {
        const modal = document.getElementById('tc-media-modal');
        if (modal) modal.style.display = 'none';
        currentTarget = null;
        selectedUrl   = null;
    }

    // ── Browse click — capture phase omija stopPropagation GS ──
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.tc-media-browse-btn');
        if (!btn) return;

        e.preventDefault();

        const modal     = document.getElementById('tc-media-modal');
        const body      = document.getElementById('tc-media-modal-body');
        const search    = document.getElementById('tc-media-search');
        const selName   = document.getElementById('tc-media-selected-name');
        const selectBtn = document.getElementById('tc-media-select-btn');

        if (!modal) { console.error('TC: modal not found'); return; }

        currentTarget       = btn.getAttribute('data-target');
        selectedUrl         = null;
        allFiles            = [];
        selectBtn.disabled  = true;
        selName.textContent = 'No file selected';
        search.value        = '';
        modal.style.display = 'block';
        body.innerHTML      = '<div class="tc-media-loading"><i class="fa fa-spinner fa-spin"></i> Loading...</div>';

        fetch(tcCustomizer.ajaxUrl + '&tc_media_browser=1', { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    allFiles = data.files;
                    renderFiles(body, selName, selectBtn);
                } else {
                    body.innerHTML = '<div class="tc-media-empty"><i class="fa fa-exclamation-circle"></i><p>' + (data.message || 'Error') + '</p></div>';
                }
            })
            .catch(function(err) {
                body.innerHTML = '<div class="tc-media-empty"><i class="fa fa-exclamation-circle"></i><p>Error: ' + err.message + '</p></div>';
            });

    }, true); // ← capture phase

    // ── Select button ──────────────────────────────────────────
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#tc-media-select-btn')) return;
        if (!selectedUrl || !currentTarget) return;

        const input = document.getElementById(currentTarget);
        if (input) {
            input.value = selectedUrl;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            const wrapper = input.closest('.tc-image-control');
            if (wrapper) showImageThumbnail(wrapper, selectedUrl);
        }

        if (window.tcCustomizerInstance) {
            window.tcCustomizerInstance.settings[currentTarget] = selectedUrl;
            window.tcCustomizerInstance.markAsChanged();
            window.tcCustomizerInstance.applySettingToPreview(currentTarget, selectedUrl);
        }

        closeModal();
    }, true);

    // ── Search ─────────────────────────────────────────────────
    document.addEventListener('input', function(e) {
        if (e.target.id !== 'tc-media-search') return;
        const q    = e.target.value.toLowerCase();
        const body = document.getElementById('tc-media-modal-body');
        const selN = document.getElementById('tc-media-selected-name');
        const selB = document.getElementById('tc-media-select-btn');
        renderFiles(body, selN, selB, allFiles.filter(function(f) {
            return f.name.toLowerCase().indexOf(q) !== -1;
        }));
    }, true);

    // ── Close buttons + overlay ────────────────────────────────
    document.addEventListener('click', function(e) {
        if (e.target.closest('#tc-media-modal-close') ||
            e.target.closest('#tc-media-cancel-btn')  ||
            e.target.classList.contains('tc-media-modal-overlay')) {
            closeModal();
        }
    }, true);

    // ── ESC ────────────────────────────────────────────────────
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('tc-media-modal');
            if (modal && modal.style.display !== 'none') closeModal();
        }
    });

    // ── Render grid ────────────────────────────────────────────
    function renderFiles(body, selName, selectBtn, files) {
        files = files || allFiles;

        if (!files.length) {
            body.innerHTML = '<div class="tc-media-empty"><i class="fa fa-images"></i><p>No images found in data/uploads/</p></div>';
            return;
        }

        body.innerHTML = '';

        files.forEach(function(file) {
            const item       = document.createElement('div');
            item.className   = 'tc-media-item';
            item.dataset.url = file.url;
            item.innerHTML   =
                '<img src="' + file.url + '" alt="' + file.name + '" loading="lazy">' +
                '<div class="tc-media-item-name">' + file.name + '</div>';

            item.addEventListener('click', function() {
                body.querySelectorAll('.tc-media-item').forEach(function(i) {
                    i.classList.remove('selected');
                });
                item.classList.add('selected');
                selectedUrl         = file.url;
                selName.textContent = file.name;
                selectBtn.disabled  = false;
            });

            item.addEventListener('dblclick', function() {
                document.getElementById('tc-media-select-btn').click();
            });

            body.appendChild(item);
        });
    }
}

    // ================================================================
    //  SHARED HELPERS
    // ================================================================
    function showImageThumbnail(wrapper, imageUrl) {
        const old = wrapper.querySelector('.tc-image-thumb');
        if (old) old.remove();

        const thumb = document.createElement('div');
        thumb.className = 'tc-image-thumb';
        thumb.innerHTML =
            '<img src="' + imageUrl + '" alt="Preview">' +
            '<button type="button" class="tc-remove-image" title="Remove image">' +
            '<i class="fa fa-times"></i></button>';

        wrapper.appendChild(thumb);
    }

})();

// ── CSS Animations ────────────────────────────────────────────────────
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to   { transform: translateX(0);    opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0);    opacity: 1; }
        to   { transform: translateX(100%); opacity: 0; }
    }
    @keyframes pulse {
        0%, 100% { transform: scale(1);    }
        50%       { transform: scale(1.05); }
    }
`;
document.head.appendChild(style);
