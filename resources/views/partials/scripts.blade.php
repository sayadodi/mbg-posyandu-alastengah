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
                // Jika dropdown Select2 sedang terbuka, biarkan Escape menutup dropdown terlebih dahulu
                if (document.querySelector('.select2-container--open')) {
                    return;
                }
                document.querySelectorAll('.mbg-modal-backdrop.is-open').forEach(function (el) {
                    el.classList.remove('is-open');
                });
            }
        });

        // Cegah modal tertutup tidak sengaja saat klik opsi Select2/Flatpickr atau drag teks keluar modal
        document.addEventListener('mousedown', function (event) {
            var target = event.target;
            document.querySelectorAll('.mbg-modal-backdrop.is-open').forEach(function (backdrop) {
                backdrop._mbgBackdropMouseDown = (target === backdrop);
            });
        }, true);

        document.addEventListener('click', function (event) {
            var target = event.target;
            if (target && target.classList && target.classList.contains('mbg-modal-backdrop')) {
                var startedOnBackdrop = !!target._mbgBackdropMouseDown;
                target._mbgBackdropMouseDown = false;
                if (!startedOnBackdrop) {
                    event.stopImmediatePropagation();
                }
            }
        }, true);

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

        /* ---------- Utilitas Tanggal & Auto-Hitung Usia / NIK ---------- */
        function parseIsoDate(isoStr) {
            if (!isoStr || !/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return null;
            var p = isoStr.split('-').map(Number);
            var d = new Date(p[0], p[1] - 1, p[2]);
            if (d.getFullYear() !== p[0] || d.getMonth() !== p[1] - 1 || d.getDate() !== p[2]) return null;
            return d;
        }

        function parseDmyToIso(dmyStr, maxIso, minIso) {
            if (!dmyStr || !/^\d{2}\/\d{2}\/\d{4}$/.test(dmyStr)) return null;
            var p = dmyStr.split('/').map(Number);
            var day = p[0], month = p[1], year = p[2];
            if (year < 1900 || year > 2100 || month < 1 || month > 12 || day < 1 || day > 31) return null;
            var d = new Date(year, month - 1, day);
            if (d.getFullYear() !== year || d.getMonth() !== month - 1 || d.getDate() !== day) return null;
            var iso = String(year).padStart(4, '0') + '-' + String(month).padStart(2, '0') + '-' + String(day).padStart(2, '0');
            if (maxIso && iso > maxIso) return null;
            if (minIso && iso < minIso) return null;
            return iso;
        }

        function subtractMonthsDate(baseDate, months) {
            var targetMonthIndex = baseDate.getMonth() - months;
            var candidate = new Date(baseDate.getFullYear(), targetMonthIndex, 1);
            var maxDay = new Date(candidate.getFullYear(), candidate.getMonth() + 1, 0).getDate();
            candidate.setDate(Math.min(baseDate.getDate(), maxDay));
            return candidate;
        }

        function formatAgeLabel(dob, today, includeMonths) {
            if (!dob || !today || dob > today) return '';
            var totalMonths = (today.getFullYear() - dob.getFullYear()) * 12 + (today.getMonth() - dob.getMonth());
            if (today.getDate() < dob.getDate()) totalMonths--;
            totalMonths = Math.max(0, totalMonths);
            var years = Math.floor(totalMonths / 12);
            var remMonths = totalMonths % 12;
            if (years > 0) {
                var base = years + ' thn' + (remMonths > 0 ? ' ' + remMonths + ' bln' : '');
                return includeMonths ? base + ' (' + totalMonths + ' bln)' : base;
            }
            if (totalMonths > 0) {
                return totalMonths + ' bln';
            }
            var days = Math.max(0, Math.floor((today - dob) / 86400000));
            return days + ' hr';
        }

        function parseDobFromNik(nikVal, mode) {
            if (!nikVal || !/^\d{16}$/.test(nikVal)) return null;
            var ddRaw = parseInt(nikVal.slice(6, 8), 10);
            var mm = parseInt(nikVal.slice(8, 10), 10);
            var yy = parseInt(nikVal.slice(10, 12), 10);

            var jk = null;
            var dd = ddRaw;
            if (ddRaw >= 41 && ddRaw <= 71) {
                jk = 'P';
                dd = ddRaw - 40;
            } else if (ddRaw >= 1 && ddRaw <= 31) {
                jk = 'L';
                dd = ddRaw;
            } else {
                return null;
            }

            if (mode === 'mother' && jk !== 'P') {
                return null;
            }
            if (mm < 1 || mm > 12 || dd < 1 || dd > 31) {
                return null;
            }

            var now = new Date();
            var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            var curYY = today.getFullYear() % 100;
            var year;
            if (mode === 'mother') {
                year = yy <= Math.max(0, curYY - 12) ? (2000 + yy) : (1900 + yy);
            } else {
                year = yy <= curYY ? (2000 + yy) : (1900 + yy);
            }

            var d = new Date(year, mm - 1, dd);
            if (d.getFullYear() !== year || d.getMonth() !== mm - 1 || d.getDate() !== dd) return null;
            if (d > today) return null;

            var iso = String(year).padStart(4, '0') + '-' + String(mm).padStart(2, '0') + '-' + String(dd).padStart(2, '0');
            return { iso: iso, jk: jk };
        }

        function setDateInputValue(inputEl, isoValue) {
            if (!inputEl) return;
            var cleanIso = isoValue || '';
            inputEl.value = cleanIso;
            if (inputEl._flatpickr) {
                var fp = inputEl._flatpickr;
                if (cleanIso) {
                    var parsed = parseIsoDate(cleanIso);
                    fp.setDate(parsed || cleanIso, false, 'Y-m-d');
                } else {
                    fp.clear(false);
                }
                if (typeof fp._mbgSyncYear === 'function') {
                    fp._mbgSyncYear();
                }
            }
        }

        window.mbgDateUtils = {
            parseIsoDate: parseIsoDate,
            parseDmyToIso: parseDmyToIso,
            subtractMonthsDate: subtractMonthsDate,
            formatAgeLabel: formatAgeLabel,
            parseDobFromNik: parseDobFromNik,
            setDateInputValue: setDateInputValue
        };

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
                    var dialogParent = modalParent ? (modalParent.querySelector('.mbg-modal-dialog') || modalParent) : null;
                    var isInlineAuto = select.classList.contains('w-auto');
                    var ajaxUrl = select.getAttribute('data-ajax-url');
                    var allowClear = select.getAttribute('data-allow-clear') === '1';
                    var placeholderAttr = select.getAttribute('data-placeholder')
                        || (select.options.length > 0 && select.options[0].value === '' ? select.options[0].textContent.trim() : '');
                    var $select = window.jQuery(select);

                    var select2Config = {
                        theme: 'bootstrap5',
                        width: isInlineAuto ? 'style' : '100%',
                        closeOnSelect: true,
                        minimumResultsForSearch: ajaxUrl ? 0 : (select.options.length > 6 ? 0 : Infinity),
                        dropdownParent: dialogParent ? window.jQuery(dialogParent) : window.jQuery(document.body),
                        language: {
                            noResults: function () { return 'Tidak ditemukan'; },
                            searching: function () { return 'Mencari...'; }
                        }
                    };

                    if (allowClear) {
                        select2Config.allowClear = true;
                        select2Config.placeholder = placeholderAttr || '-- Pilih --';
                    }

                    if (ajaxUrl) {
                        select2Config.ajax = {
                            url: ajaxUrl,
                            dataType: 'json',
                            delay: 250,
                            data: function (params) {
                                return { q: params.term || '' };
                            },
                            processResults: function (data) {
                                var list = (data && Array.isArray(data.results)) ? data.results : [];
                                return {
                                    results: list.map(function (item) {
                                        if (item && item.id != null) {
                                            item.id = String(item.id);
                                        }
                                        return item;
                                    })
                                };
                            },
                            cache: true
                        };
                    }

                    $select.select2(select2Config);

                    $select.on('select2:select', function (e) {
                        var itemData = e && e.params ? e.params.data : null;
                        var opt = null;
                        if (itemData && itemData.id != null) {
                            var targetVal = String(itemData.id);
                            for (var i = 0; i < this.options.length; i++) {
                                if (String(this.options[i].value) === targetVal) {
                                    opt = this.options[i];
                                    break;
                                }
                            }
                        }
                        if (!opt && this.selectedIndex >= 0) {
                            opt = this.options[this.selectedIndex];
                        }

                        if (itemData && itemData.nama) {
                            if (opt) {
                                opt.dataset.nama = itemData.nama || '';
                                opt.dataset.nik = itemData.nik || '';
                                opt.dataset.tgl = itemData.tanggal_lahir || '';
                                opt.dataset.dusun = itemData.dusun_id != null ? String(itemData.dusun_id) : '';
                                opt.dataset.activeKategori = itemData.active_kategori || '';
                                opt.dataset.activeDusun = itemData.active_dusun || '';
                            }
                            this._mbgSelectedData = {
                                id: String(itemData.id != null ? itemData.id : this.value),
                                nama: itemData.nama || '',
                                nik: itemData.nik || '',
                                tgl: itemData.tanggal_lahir || '',
                                dusun: itemData.dusun_id != null ? String(itemData.dusun_id) : '',
                                activeKategori: itemData.active_kategori || '',
                                activeDusun: itemData.active_dusun || ''
                            };
                        } else if (opt) {
                            this._mbgSelectedData = {
                                id: String(opt.value || ''),
                                nama: opt.dataset.nama || '',
                                nik: opt.dataset.nik || '',
                                tgl: opt.dataset.tgl || '',
                                dusun: opt.dataset.dusun || '',
                                activeKategori: opt.dataset.activeKategori || '',
                                activeDusun: opt.dataset.activeDusun || ''
                            };
                        }

                        this.dispatchEvent(new Event('change', { bubbles: true }));
                    });

                    $select.on('select2:clearing select2:unselecting', function () {
                        var el = this;
                        el._mbgBlockNextOpen = true;
                        setTimeout(function () {
                            el._mbgBlockNextOpen = false;
                        }, 0);
                    });

                    $select.on('select2:opening', function (e) {
                        if (this._mbgBlockNextOpen) {
                            this._mbgBlockNextOpen = false;
                            e.preventDefault();
                        }
                    });

                    $select.on('select2:clear', function () {
                        this._mbgSelectedData = null;
                        if (window.jQuery && window.jQuery(this).data('select2')) {
                            window.jQuery(this).select2('close');
                        }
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
                                if (instance.selectedDates && instance.selectedDates.length > 0) {
                                    var prev = instance.selectedDates[0];
                                    var maxDayInMonth = new Date(val, prev.getMonth() + 1, 0).getDate();
                                    var nextDate = new Date(val, prev.getMonth(), Math.min(prev.getDate(), maxDayInMonth));
                                    var maxLimit = parseIsoDate(maxDate);
                                    if (maxLimit && nextDate > maxLimit) {
                                        nextDate = maxLimit;
                                    }
                                    instance.setDate(nextDate, true);
                                }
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

                    if (fp) {
                        fp._mbgSyncYear = function () {
                            syncYearDropdown(fp);
                        };
                    }

                    if (fp && fp.altInput) {
                        fp.altInput.placeholder = 'tgl/bln/tahun';
                        if (wasRequired) {
                            input.required = false;
                            fp.altInput.required = true;
                        }

                        // Sinkronisasi real-time saat mengetik dd/mm/yyyy langsung agar auto-perhitungan usia langsung terupdate
                        fp.altInput.addEventListener('input', function () {
                            var raw = (this.value || '').trim();
                            if (raw === '') {
                                if (input.value !== '') {
                                    fp.clear(true);
                                }
                                return;
                            }
                            var iso = parseDmyToIso(raw, maxDate, minDate);
                            if (iso && input.value !== iso) {
                                var selStart = this.selectionStart;
                                var selEnd = this.selectionEnd;
                                fp.setDate(iso, false);
                                this.value = raw;
                                try {
                                    if (selStart !== null && selEnd !== null) {
                                        this.setSelectionRange(selStart, selEnd);
                                    }
                                } catch (e) {}
                                input.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        });
                    }
                });
            }
        }

        function refreshSelect2Visual(select) {
            if (!select || !window.jQuery) return;
            var s2 = window.jQuery(select).data('select2');
            if (s2 && s2.dataAdapter && typeof s2.dataAdapter.current === 'function') {
                s2.dataAdapter.current(function (data) {
                    s2.trigger('selection:update', { data: data });
                });
            }
        }

        function syncFormWidgets(root) {
            var scope = root || document;
            initFormWidgets(scope);
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
                scope.querySelectorAll('select.select2-hidden-accessible').forEach(function (select) {
                    // Segarkan tampilan Select2 langsung via selection:update tanpa memicu onchange inline (cegah infinite recursion & overwrite)
                    refreshSelect2Visual(select);
                });
            }
            scope.querySelectorAll('input').forEach(function (input) {
                if (input._flatpickr) {
                    setDateInputValue(input, input.value);
                }
            });
        }

        window.mbgInitFormWidgets = initFormWidgets;
        window.mbgSyncFormWidgets = syncFormWidgets;
        window.mbgRefreshSelect2Visual = refreshSelect2Visual;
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
            var rawCounts = tmpl.getAttribute('data-sidebar-counts');
            if (rawCounts) {
                try {
                    var parsedCounts = JSON.parse(rawCounts);
                    Object.keys(parsedCounts).forEach(function (kode) {
                        var badge = document.querySelector('[data-sidebar-count="' + kode + '"]');
                        if (badge) {
                            badge.textContent = Number(parsedCounts[kode] || 0).toLocaleString('en-US');
                        }
                    });
                } catch (e) {}
            }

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

            if (navigator.onLine === false && window.mbgNetworkGuard) {
                window.mbgNetworkGuard.show({
                    mode: 'offline',
                    retry: function () { navigatePartial(url, pushHistory); }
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
                    var httpErr = new Error('HTTP ' + response.status);
                    httpErr.httpStatus = response.status;
                    throw httpErr;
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
                if (window.mbgNetworkGuard) {
                    if (navigator.onLine === false || !err || !err.httpStatus) {
                        window.mbgNetworkGuard.show({
                            mode: 'offline',
                            retry: function () { navigatePartial(url, pushHistory); }
                        });
                        return;
                    }
                    if ([419, 429, 500, 502, 503, 504].indexOf(err.httpStatus) !== -1) {
                        window.mbgNetworkGuard.show({
                            mode: 'server',
                            statusCode: err.httpStatus,
                            retry: function () { navigatePartial(url, pushHistory); }
                        });
                        return;
                    }
                }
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

        /* ---------- Auto Keep-Alive Sesi & Token CSRF (Anti-HTTP 419) ---------- */
        var KEEP_ALIVE_INTERVAL = 25 * 60 * 1000;
        var lastKeepAliveAt = Date.now();
        function refreshSessionCsrf() {
            if (navigator.onLine === false || !window.fetch) return;
            fetch("{{ route('session.keep-alive') }}", {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (resp) { return resp.ok ? resp.json() : null; })
            .then(function (data) {
                if (!data || !data.csrf_token) return;
                lastKeepAliveAt = Date.now();
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', data.csrf_token);
                document.querySelectorAll('input[name="_token"]').forEach(function (inp) {
                    inp.value = data.csrf_token;
                });
            })
            .catch(function () {});
        }
        setInterval(function () {
            if (!document.hidden) {
                refreshSessionCsrf();
            }
        }, KEEP_ALIVE_INTERVAL);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && (Date.now() - lastKeepAliveAt) >= (20 * 60 * 1000)) {
                refreshSessionCsrf();
            }
        });
    })();
</script>
