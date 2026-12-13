// Global date filter for the topbar calendar.
// The server is the source of truth: the selected date is kept in the URL
// (?date=YYYY-MM-DD) and in the session, and every change triggers a real
// navigation so controllers can filter their queries.
(function () {
    const dateTabStorageKey = 'cash-register-date-tab-initialized';

    function appSettings() {
        return window.__APP_SETTINGS__ || {};
    }

    function currentLanguage() {
        return (appSettings().bahasa || 'id') === 'en' ? 'en' : 'id';
    }

    function formatDisplayDate(value) {
        const date = value instanceof Date
            ? value
            : new Date(String(value) + 'T00:00:00');

        if (Number.isNaN(date.getTime())) {
            return '';
        }

        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');

        return `${day}/${month}/${date.getFullYear()}`;
    }

    function clampCalendarToViewport(calendar) {
        if (!calendar) {
            return;
        }

        const margin = 8;
        const rect = calendar.getBoundingClientRect();

        if (!rect.width) {
            return;
        }

        const currentLeft = parseFloat(calendar.style.left) || 0;
        const overflowRight = rect.right - (window.innerWidth - margin);
        const overflowLeft = margin - rect.left;

        if (overflowRight > 0) {
            calendar.style.left = `${currentLeft - overflowRight}px`;
            calendar.style.right = 'auto';
        } else if (overflowLeft > 0) {
            calendar.style.left = `${currentLeft + overflowLeft}px`;
            calendar.style.right = 'auto';
        }
    }

    function isoDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function shouldResetDateOnLoad() {
        const navigationEntries = window.performance?.getEntriesByType('navigation') || [];
        const isReload = navigationEntries[0]?.type === 'reload';
        let isNewTab = false;

        try {
            isNewTab = window.sessionStorage.getItem(dateTabStorageKey) !== 'true';
            window.sessionStorage.setItem(dateTabStorageKey, 'true');
        } catch (_) {
            // Reloads can still be detected when session storage is unavailable.
        }

        return isReload || isNewTab;
    }

    function navigateToDate(value) {
        const url = new URL(window.location.href);

        if (value) {
            if (url.searchParams.get('date') === value) {
                return;
            }

            url.searchParams.set('date', value);
        } else {
            if (!url.searchParams.has('date')) {
                return;
            }

            url.searchParams.delete('date');
        }

        // Full navigation keeps server-side filters and the session in sync.
        if (window.Turbo && typeof window.Turbo.visit === 'function') {
            window.Turbo.visit(url.toString());
        } else {
            window.location.assign(url.toString());
        }
    }

    function resetToToday(instance) {
        const today = new Date();
        const value = isoDate(today);
        const label = document.getElementById('calendarText');

        if (label) {
            label.textContent = formatDisplayDate(today);
        }

        const button = document.getElementById('btnCalendar');
        if (button) {
            button.dataset.selectedDate = value;
        }

        if (instance) {
            instance.setDate(today, false);
            instance.close();
        }

        navigateToDate(value);
    }

    function updateGreeting() {
        const greetingElement = document.getElementById('greetingText');
        if (!greetingElement) {
            return;
        }

        const isEnglish = currentLanguage() === 'en';
        const hour = new Date().getHours();
        const name = greetingElement.dataset.userName || 'Guest';
        let greeting;

        if (isEnglish) {
            if (hour >= 3 && hour < 12) {
                greeting = 'Good Morning';
            } else if (hour >= 12 && hour < 17) {
                greeting = 'Good Afternoon';
            } else if (hour >= 17 && hour < 21) {
                greeting = 'Good Evening';
            } else {
                greeting = 'Good Night';
            }
        } else {
            if (hour >= 3 && hour < 11) {
                greeting = 'Selamat Pagi';
            } else if (hour >= 11 && hour < 15) {
                greeting = 'Selamat Siang';
            } else if (hour >= 15 && hour < 18) {
                greeting = 'Selamat Sore';
            } else {
                greeting = 'Selamat Malam';
            }
        }

        greetingElement.textContent = `${greeting}, ${name}`;
    }

    function initDatePicker() {
        const button = document.getElementById('btnCalendar');
        if (!button) {
            return;
        }

        const language = button.dataset.locale === 'en' ? 'en' : currentLanguage();
        const isEnglish = language === 'en';
        const selected = button.dataset.selectedDate || isoDate(new Date());
        const label = document.getElementById('calendarText');

        if (label) {
            label.textContent = formatDisplayDate(selected);
        }

        if (typeof flatpickr === 'undefined' || typeof flatpickr !== 'function') {
            return;
        }

        if (button._flatpickr) {
            button._flatpickr.setDate(selected, false);
            button.dataset.datePickerInitialized = 'true';
            return;
        }

        if (button.dataset.datePickerInitialized === 'true') {
            return;
        }

        flatpickr(button, {
            locale: language,
            defaultDate: selected,
            dateFormat: 'Y-m-d',
            ariaDateFormat: 'd/m/Y',
            maxDate: 'today',
            allowInput: false,
            onChange: function (selectedDates, dateStr) {
                if (!selectedDates.length) {
                    return;
                }

                if (label) {
                    label.textContent = formatDisplayDate(selectedDates[0]);
                }

                button.dataset.selectedDate = dateStr;
                navigateToDate(dateStr);
            },
            onOpen: function (_, __, instance) {
                requestAnimationFrame(function () {
                    clampCalendarToViewport(instance.calendarContainer);
                });
            },
            onReady: function (_, __, instance) {
                if (instance.calendarContainer.querySelector('.flatpickr-today-footer')) {
                    return;
                }

                const footer = document.createElement('div');
                footer.className = 'flatpickr-today-footer';

                const todayButton = document.createElement('button');
                todayButton.type = 'button';
                todayButton.className = 'flatpickr-today-btn';
                todayButton.textContent = isEnglish ? 'Today' : 'Hari Ini';
                todayButton.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    resetToToday(instance);
                });

                footer.appendChild(todayButton);
                instance.calendarContainer.appendChild(footer);
            },
        });
        button.dataset.datePickerInitialized = 'true';
    }

    function init() {
        const button = document.getElementById('btnCalendar');

        if (button && !window.__globalDatePersistenceChecked) {
            window.__globalDatePersistenceChecked = true;

            if (shouldResetDateOnLoad()) {
                const today = isoDate(new Date());

                if (button.dataset.selectedDate !== today) {
                    navigateToDate(today);
                }
            }
        }

        initDatePicker();
        updateGreeting();
    }

    // Keep repeated navigation events from registering duplicate listeners or picker instances.
    if (window.__dateFilterInitialized) {
        init();
        return;
    }

    window.__dateFilterInitialized = true;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }

    document.addEventListener('livewire:navigated', init);
    document.addEventListener('turbo:load', init);
    document.addEventListener('turbo:before-cache', function () {
        const button = document.getElementById('btnCalendar');
        if (button && button._flatpickr) {
            button._flatpickr.destroy();
            delete button.dataset.datePickerInitialized;
        }
    });
})();
