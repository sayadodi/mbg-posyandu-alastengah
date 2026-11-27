<script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
<script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
<script>
    (function () {
        var themeToggle = document.getElementById('mbg-theme-toggle');

        if (themeToggle) {
            themeToggle.addEventListener('click', function () {
                var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
                var next = current === 'dark' ? 'light' : 'dark';

                if (window.KTThemeMode && typeof window.KTThemeMode.setMode === 'function') {
                    window.KTThemeMode.setMode(next);
                } else {
                    document.documentElement.setAttribute('data-bs-theme', next);
                    localStorage.setItem('data-bs-theme', next);
                }

                if (window.bootstrap && window.bootstrap.Tooltip) {
                    var tip = window.bootstrap.Tooltip.getInstance(themeToggle);
                    if (tip) tip.hide();
                }
                themeToggle.blur();
            });
        }

        document.addEventListener('click', function (event) {
            var tipTarget = event.target && event.target.closest ? event.target.closest('[data-bs-toggle="tooltip"]') : null;
            if (!tipTarget) return;
            if (window.bootstrap && window.bootstrap.Tooltip) {
                var tip = window.bootstrap.Tooltip.getInstance(tipTarget);
                if (tip) tip.hide();
            }
            if (typeof tipTarget.blur === 'function') tipTarget.blur();
        }, true);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.mbg-modal-backdrop.is-open').forEach(function (el) {
                    el.classList.remove('is-open');
                });
            }
        });

        function initAutoDismissAlerts() {
            document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function (alertEl) {
                var delay = parseInt(alertEl.getAttribute('data-auto-dismiss'), 10) || 4000;
                setTimeout(function () {
                    if (!alertEl.parentNode) return;
                    alertEl.style.transition = 'opacity 0.25s ease';
                    alertEl.style.opacity = '0';
                    setTimeout(function () {
                        if (alertEl.parentNode) {
                            alertEl.parentNode.removeChild(alertEl);
                        }
                    }, 260);
                }, delay);
            });
        }

        initAutoDismissAlerts();

        /* ---------- Select2 & Flatpickr (Datepicker) ---------- */
        function destroyFormWidgets(root) {
            if (!root) return;
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                root.querySelectorAll('select.select2-hidden-accessible').forEach(function (sel) {
                    try {
                        window.jQuery(sel).select2('destroy');
                    } catch (e) {}
                });
            }
            root.querySelectorAll('input').forEach(function (inp) {
                if (inp._flatpickr && typeof inp._flatpickr.destroy === 'function') {
                    try {
                        inp._flatpickr.destroy();
                    } catch (e) {}
                }
            });
        }

        function initFormWidgets(root) {
            var scope = root || document;
            var isModalScope = scope !== document && scope.classList && scope.classList.contains('mbg-modal-backdrop');

            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                scope.querySelectorAll('select.form-select').forEach(function (select) {
                    if (select.classList.contains('select2-hidden-accessible') || select.hasAttribute('data-no-select2')) {
                        return;
                    }
                    // Lazy init: jangan inisialisasi widget di dalam modal yang masih tertutup saat page load
                    var hiddenModal = select.closest('.mbg-modal-backdrop');
                    if (!isModalScope && hiddenModal && !hiddenModal.classList.contains('is-open')) {
                        return;
                    }

                    var modalParent = select.closest('.mbg-modal-backdrop');
                    var isInlineAuto = select.classList.contains('w-auto');
                    var ajaxUrl = select.getAttribute('data-ajax-url');
                    var $select = window.jQuery(select);

                    var select2Config = {
                        theme: 'bootstrap5',
                        width: isInlineAuto ? 'style' : '100%',
                        minimumResultsForSearch: ajaxUrl ? 0 : (select.options.length > 6 ? 0 : Infinity),
                        dropdownParent: modalParent ? window.jQuery(modalParent) : window.jQuery(document.body),
                        language: {
                            noResults: function () { return 'Tidak ditemukan'; },
                            searching: function () { return 'Mencari...'; }
                        }
                    };

                    if (ajaxUrl) {
                        select2Config.ajax = {
                            url: ajaxUrl,
                            dataType: 'json',
                            delay: 250,
                            data: function (params) {
                                return { q: params.term || '' };
                            },
                            processResults: function (data) {
                                return { results: (data && data.results) ? data.results : [] };
                            },
                            cache: true
                        };
                    }

                    $select.select2(select2Config);

                    $select.on('select2:select', function (e) {
                        var itemData = e && e.params ? e.params.data : null;
                        if (itemData && itemData.nama) {
                            var opt = this.options[this.selectedIndex];
                            if (opt) {
                                opt.dataset.nama = itemData.nama || '';
                                opt.dataset.nik = itemData.nik || '';
                                opt.dataset.tgl = itemData.tanggal_lahir || '';
                                opt.dataset.dusun = itemData.dusun_id != null ? String(itemData.dusun_id) : '';
                            }
                        }
                        this.dispatchEvent(new Event('change', { bubbles: true }));
                    });

                    $select.on('select2:clear', function () {
                        this.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });
            }

            if (typeof window.flatpickr === 'function') {
                var idLocale = {
                    weekdays: {
                        shorthand: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                        longhand: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
                    },
                    months: {
                        shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                        longhand: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
                    },
                    firstDayOfWeek: 0,
                    rangeSeparator: ' s/d ',
                    weekAbbreviation: 'Mgg',
                    scrollTitle: 'Gulir untuk ubah',
                    toggleTitle: 'Klik untuk ubah'
                };

                scope.querySelectorAll('input[type="date"]').forEach(function (input) {
                    if (input._flatpickr || input.hasAttribute('data-no-datepicker')) {
                        return;
                    }
                    var hiddenModal = input.closest('.mbg-modal-backdrop');
                    if (!isModalScope && hiddenModal && !hiddenModal.classList.contains('is-open')) {
                        return;
                    }

                    var wasRequired = input.required;
                    var maxDate = input.getAttribute('max') || undefined;
                    var minDate = input.getAttribute('min') || undefined;

                    function attachYearDropdown(instance) {
                        if (!instance || !instance.calendarContainer || !instance.currentYearElement) return;
                        var wrapper = instance.currentYearElement.closest('.numInputWrapper');
                        if (!wrapper || wrapper.parentNode.querySelector('.flatpickr-year-select')) return;

                        var maxY = maxDate && /^\d{4}/.test(maxDate)
                            ? parseInt(maxDate.slice(0, 4), 10)
                            : new Date().getFullYear();
                        var minY = minDate && /^\d{4}/.test(minDate)
                            ? parseInt(minDate.slice(0, 4), 10)
                            : 1945;

                        var yearSelect = document.createElement('select');
                        yearSelect.className = 'flatpickr-year-select';
                        yearSelect.setAttribute('aria-label', 'Pilih tahun');
                        for (var y = maxY; y >= minY; y--) {
                            var opt = document.createElement('option');
                            opt.value = String(y);
                            opt.textContent = String(y);
                            yearSelect.appendChild(opt);
                        }
                        yearSelect.value = String(instance.currentYear);

                        yearSelect.addEventListener('change', function () {
                            var val = parseInt(yearSelect.value, 10);
                            if (!isNaN(val)) {
                                instance.changeYear(val);
                            }
                        });

                        wrapper.style.display = 'none';
                        wrapper.parentNode.insertBefore(yearSelect, wrapper.nextSibling);
                        instance._mbgYearSelect = yearSelect;
                    }

                    function syncYearDropdown(instance) {
                        if (!instance || !instance._mbgYearSelect) return;
                        var cur = String(instance.currentYear);
                        if (!instance._mbgYearSelect.querySelector('option[value="' + cur + '"]')) {
                            var opt = document.createElement('option');
                            opt.value = cur;
                            opt.textContent = cur;
                            instance._mbgYearSelect.appendChild(opt);
                        }
                        instance._mbgYearSelect.value = cur;
                    }

                    var fp = window.flatpickr(input, {
                        locale: idLocale,
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd/m/Y',
                        altInputClass: input.className,
                        allowInput: true,
                        disableMobile: true,
                        maxDate: maxDate,
                        minDate: minDate,
                        onReady: function (selectedDates, dateStr, instance) {
                            attachYearDropdown(instance);
                        },
                        onOpen: function (selectedDates, dateStr, instance) {
                            attachYearDropdown(instance);
                            syncYearDropdown(instance);
                        },
                        onYearChange: function (selectedDates, dateStr, instance) {
                            syncYearDropdown(instance);
                        },
                        onMonthChange: function (selectedDates, dateStr, instance) {
                            syncYearDropdown(instance);
                        }
                    });

                    if (fp && fp.altInput) {
                        fp.altInput.placeholder = 'tgl/bln/tahun';
                        if (wasRequired) {
                            input.required = false;
                            fp.altInput.required = true;
                        }
                    }
                });
            }
        }

        function syncFormWidgets(root) {
            var scope = root || document;
            initFormWidgets(scope);
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                scope.querySelectorAll('select.select2-hidden-accessible').forEach(function (select) {
                    window.jQuery(select).trigger('change.select2');
                });
            }
            scope.querySelectorAll('input').forEach(function (input) {
                if (input._flatpickr) {
                    input._flatpickr.setDate(input.value || null, false);
                }
            });
        }

        window.mbgInitFormWidgets = initFormWidgets;
        window.mbgSyncFormWidgets = syncFormWidgets;
        initFormWidgets(document);

        /* ---------- Navigasi Parsial Blade (PJAX) ---------- */
        var container = document.getElementById('kt_app_content_container');
        if (!container || !window.fetch || !window.history || !window.history.pushState) {
            return;
        }

        var progress = document.createElement('div');
        progress.id = 'mbg-nav-progress';
        document.body.appendChild(progress);

        var activeController = null;

        function setLoading(on) {
            if (on) {
                container.classList.add('mbg-is-loading');
                progress.style.width = '70%';
                progress.classList.add('is-active');
            } else {
                progress.style.width = '100%';
                container.classList.remove('mbg-is-loading');
                setTimeout(function () {
                    progress.classList.remove('is-active');
                    progress.style.width = '0';
                }, 180);
            }
        }

        function updateSidebarActive(targetUrl) {
            var targetPath;
            try {
                targetPath = new URL(targetUrl, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            } catch (e) {
                return;
            }

            document.querySelectorAll('#kt_app_sidebar_menu .menu-link').forEach(function (link) {
                if (!link.href || link.hasAttribute('data-no-partial')) return;
                var linkPath = new URL(link.href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                var isActive = linkPath === '/dashboard'
                    ? targetPath === '/dashboard'
                    : (targetPath === linkPath || targetPath.indexOf(linkPath + '/') === 0);
                link.classList.toggle('active', isActive);
            });
        }

        function closeMobileSidebar() {
            var sidebar = document.getElementById('kt_app_sidebar');
            if (!sidebar || !window.KTDrawer) return;
            var drawer = window.KTDrawer.getInstance(sidebar);
            if (drawer && typeof drawer.isShown === 'function' && drawer.isShown()) {
                drawer.hide();
            }
        }

        function runPageScripts(sourceEl) {
            var host = document.getElementById('mbg-page-scripts');
            if (!host) return;
            host.innerHTML = '';
            if (!sourceEl) return;

            sourceEl.querySelectorAll('script').forEach(function (oldScript) {
                var script = document.createElement('script');
                Array.from(oldScript.attributes).forEach(function (attr) {
                    script.setAttribute(attr.name, attr.value);
                });
                if (oldScript.textContent) {
                    script.textContent = oldScript.textContent;
                }
                host.appendChild(script);
            });
        }

        function shouldIgnoreLink(link, event) {
            if (!link || !link.href) return true;
            if (event && (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
                return true;
            }
            if (link.hasAttribute('download') || link.hasAttribute('data-no-partial')) return true;
            if (link.target && link.target !== '_self') return true;

            var rawHref = link.getAttribute('href') || '';
            if (!rawHref || rawHref.charAt(0) === '#' || rawHref.indexOf('javascript:') === 0) return true;

            var parsed;
            try {
                parsed = new URL(link.href, window.location.origin);
            } catch (e) {
                return true;
            }

            if (parsed.origin !== window.location.origin) return true;
            if (parsed.pathname.indexOf('/export/excel') === 0 || parsed.pathname.indexOf('/export/pdf') === 0) {
                return true;
            }

            return false;
        }

        var prefetchCache = new Map();
        var PREFETCH_TTL = 15000;

        function clearPrefetchCache() {
            prefetchCache.clear();
        }

        function prefetchPartial(url) {
            var now = Date.now();
            var existing = prefetchCache.get(url);
            if (existing && (now - existing.time) < PREFETCH_TTL) return;

            var promise = fetch(url, {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {
                    'X-MBG-Partial': '1',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.text().then(function (html) {
                    return { html: html, finalUrl: response.url || url };
                });
            }).catch(function () {
                prefetchCache.delete(url);
                return null;
            });

            prefetchCache.set(url, { time: now, promise: promise });
            if (prefetchCache.size > 12) {
                var oldestKey = prefetchCache.keys().next().value;
                if (oldestKey) prefetchCache.delete(oldestKey);
            }
        }

        function applyPartialResponse(res, pushHistory) {
            var doc = new DOMParser().parseFromString(res.html, 'text/html');
            var tmpl = doc.getElementById('mbg-partial-response');
            if (!tmpl) {
                window.location.href = res.finalUrl;
                return;
            }

            var title = tmpl.getAttribute('data-title') || 'Dashboard';
            var resolvedUrl = tmpl.getAttribute('data-url') || res.finalUrl;

            destroyFormWidgets(container);
            container.innerHTML = '';
            container.appendChild(document.importNode(tmpl.content, true));

            document.title = title + ' · Posyandu Desa Alastengah';
            var headerTitle = document.getElementById('mbg-header-title');
            if (headerTitle) {
                headerTitle.textContent = title;
            }

            updateSidebarActive(resolvedUrl);
            closeMobileSidebar();
            initAutoDismissAlerts();
            initFormWidgets(container);
            runPageScripts(doc.getElementById('mbg-partial-scripts'));

            if (pushHistory) {
                window.history.pushState({ mbgPartial: true, url: resolvedUrl }, '', resolvedUrl);
            }

            window.scrollTo({ top: 0, behavior: 'instant' });
            setLoading(false);
        }

        function navigatePartial(url, pushHistory) {
            if (activeController) {
                activeController.abort();
            }

            var cached = prefetchCache.get(url);
            if (cached && (Date.now() - cached.time) < PREFETCH_TTL) {
                prefetchCache.delete(url);
                setLoading(true);
                cached.promise.then(function (res) {
                    if (res) {
                        applyPartialResponse(res, pushHistory);
                    } else {
                        navigatePartial(url, pushHistory);
                    }
                });
                return;
            }

            activeController = new AbortController();
            setLoading(true);

            fetch(url, {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                signal: activeController.signal,
                headers: {
                    'X-MBG-Partial': '1',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function (response) {
                if (!response.ok && response.status !== 422) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text().then(function (html) {
                    return { html: html, finalUrl: response.url || url };
                });
            })
            .then(function (res) {
                applyPartialResponse(res, pushHistory);
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                setLoading(false);
                window.location.href = url;
            });
        }

        // Prefetch otomatis saat kursor hover / sentuh link sidebar agar perpindahan terasa instan (< 15ms)
        var prefetchTimer = null;
        function scheduleLinkPrefetch(event) {
            var link = event.target && event.target.closest ? event.target.closest('#kt_app_sidebar_menu a') : null;
            if (!link || shouldIgnoreLink(link, null)) return;
            if (link.href === window.location.href) return;
            clearTimeout(prefetchTimer);
            prefetchTimer = setTimeout(function () {
                prefetchPartial(link.href);
            }, 65);
        }
        document.addEventListener('mouseover', scheduleLinkPrefetch, { passive: true });
        document.addEventListener('touchstart', scheduleLinkPrefetch, { passive: true });

        document.addEventListener('click', function (event) {
            var link = event.target.closest('a');
            if (shouldIgnoreLink(link, event)) return;

            event.preventDefault();
            navigatePartial(link.href, true);
        });

        document.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            var form = event.target;
            if (!form) return;
            var method = (form.method || 'GET').toUpperCase();

            // Cegah double-submit pada form POST/PUT/PATCH/DELETE + bersihkan prefetch cache agar data selalu segar
            if (method !== 'GET') {
                clearPrefetchCache();
                if (form.dataset.mbgSubmitting === '1') {
                    event.preventDefault();
                    return;
                }
                form.dataset.mbgSubmitting = '1';
                var submitter = event.submitter || form.querySelector('button[type="submit"]');
                if (submitter && !submitter.disabled) {
                    setTimeout(function () {
                        submitter.disabled = true;
                        submitter.dataset.originalText = submitter.innerHTML;
                        submitter.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
                    }, 0);
                }
                return;
            }

            if (!container.contains(form)) return;
            if (form.hasAttribute('data-no-partial')) return;

            event.preventDefault();
            var action = form.getAttribute('action') || window.location.pathname;
            var url = new URL(action, window.location.origin);
            var params = new URLSearchParams(new FormData(form));
            url.search = params.toString();
            navigatePartial(url.toString(), true);
        });

        window.addEventListener('popstate', function () {
            navigatePartial(window.location.href, false);
        });
    })();
</script>
