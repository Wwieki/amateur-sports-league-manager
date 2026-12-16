document.addEventListener('DOMContentLoaded', () => {
    const savedScrollY = sessionStorage.getItem('preserve_scroll_y');
    if (savedScrollY !== null) {
        const y = parseInt(savedScrollY, 10);
        if (!Number.isNaN(y)) {
            window.scrollTo(0, y);
        }
        sessionStorage.removeItem('preserve_scroll_y');
    }

    const saveScroll = () => {
        sessionStorage.setItem('preserve_scroll_y', String(window.scrollY));
    };

    document.querySelectorAll('a[data-preserve-scroll]').forEach((link) => {
        link.addEventListener('click', saveScroll);
    });

    document.querySelectorAll('form[data-preserve-scroll]').forEach((form) => {
        form.addEventListener('submit', saveScroll);
    });

    const normalizeText = (text) => {
        return text
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/ł/g, 'l');
    };

    // Interactive League Picker Modal
    document.querySelectorAll('[data-league-picker]').forEach((container) => {
        const openBtn = container.querySelector('[data-league-picker-open]');
        const modal = container.querySelector('[data-league-picker-modal]');
        const closeBtn = container.querySelector('[data-league-picker-close]');
        const searchInput = container.querySelector('[data-league-picker-search]');
        const emptyState = container.querySelector('[data-league-picker-empty]');
        const cards = Array.from(container.querySelectorAll('.picker-option-card'));
        const chips = Array.from(container.querySelectorAll('[data-discipline-filter]'));

        if (!openBtn || !modal) {
            return;
        }

        let activeDiscipline = '';
        let highlightedIndex = -1;

        const getVisibleCards = () => cards.filter((c) => !c.hidden);

        const filterCards = () => {
            const query = searchInput ? normalizeText(searchInput.value.trim()) : '';
            let visibleCount = 0;

            cards.forEach((card) => {
                const hay = normalizeText(card.getAttribute('data-search') || '');
                const disc = normalizeText(card.getAttribute('data-discipline') || '');
                const matchesQuery = query === '' || hay.includes(query);
                const matchesDisc = activeDiscipline === '' || disc === normalizeText(activeDiscipline);
                const matches = matchesQuery && matchesDisc;

                card.hidden = !matches;
                card.classList.remove('highlighted');
                if (matches) {
                    visibleCount++;
                }
            });

            if (emptyState) {
                emptyState.hidden = visibleCount > 0;
            }
            highlightedIndex = -1;
        };

        const openModal = () => {
            modal.hidden = false;
            filterCards();
            if (searchInput) {
                searchInput.focus();
            }
        };

        const closeModal = () => {
            modal.hidden = true;
        };

        openBtn.addEventListener('click', openModal);
        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal();
            }
        });

        if (searchInput) {
            searchInput.addEventListener('input', filterCards);
            searchInput.addEventListener('keydown', (event) => {
                const visible = getVisibleCards();
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    if (visible.length > 0) {
                        visible.forEach((c) => c.classList.remove('highlighted'));
                        highlightedIndex = (highlightedIndex + 1) % visible.length;
                        visible[highlightedIndex].classList.add('highlighted');
                    }
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (visible.length > 0) {
                        visible.forEach((c) => c.classList.remove('highlighted'));
                        highlightedIndex = highlightedIndex <= 0 ? visible.length - 1 : highlightedIndex - 1;
                        visible[highlightedIndex].classList.add('highlighted');
                    }
                } else if (event.key === 'Enter' && visible.length > 0) {
                    const target = highlightedIndex >= 0 ? visible[highlightedIndex] : visible[0];
                    if (target) {
                        event.preventDefault();
                        window.location.href = target.href;
                    }
                } else if (event.key === 'Escape') {
                    closeModal();
                }
            });
        }

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                chips.forEach((c) => c.classList.remove('active'));
                chip.classList.add('active');
                activeDiscipline = chip.getAttribute('data-discipline-filter') || '';
                filterCards();
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });
    });

    // Interactive Selection Modals replacing all <select> dropdowns
    const initInteractiveSelects = () => {
        const selects = Array.from(document.querySelectorAll('select'));

        selects.forEach((select) => {
            if (select.dataset.enhanced === '1') {
                return;
            }
            select.dataset.enhanced = '1';

            const isCompact = Boolean(select.closest('.data-table.compact')) || Boolean(select.closest('.inline-form'));

            let title = select.getAttribute('data-picker-title') || '';
            if (!title && select.id) {
                const label = document.querySelector(`label[for="${select.id}"]`);
                if (label) {
                    title = label.textContent.trim();
                }
            }
            if (!title) {
                title = 'Wybierz opcję';
            }

            select.classList.add('sr-only-select');
            select.setAttribute('tabindex', '-1');
            select.setAttribute('aria-hidden', 'true');

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'picker-trigger' + (isCompact ? ' picker-trigger-sm' : '');
            if (select.disabled) {
                trigger.disabled = true;
            }

            const triggerText = document.createElement('span');
            triggerText.className = 'picker-trigger-text';

            const triggerArrow = document.createElement('span');
            triggerArrow.className = 'picker-trigger-arrow';
            triggerArrow.innerHTML = '&#9662;';

            trigger.appendChild(triggerText);
            trigger.appendChild(triggerArrow);

            const updateTriggerLabel = () => {
                const selectedOpt = select.options[select.selectedIndex];
                triggerText.textContent = selectedOpt ? selectedOpt.textContent.trim() : title;
            };
            updateTriggerLabel();

            select.insertAdjacentElement('afterend', trigger);

            const backdrop = document.createElement('div');
            backdrop.className = 'picker-modal-backdrop';
            backdrop.hidden = true;

            const modal = document.createElement('div');
            modal.className = 'picker-modal card';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.setAttribute('aria-label', title);

            const head = document.createElement('div');
            head.className = 'picker-modal-head';
            const heading = document.createElement('h2');
            heading.textContent = title;
            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'btn btn-outline btn-sm';
            closeBtn.setAttribute('aria-label', 'Zamknij');
            closeBtn.innerHTML = '&times;';
            head.appendChild(heading);
            head.appendChild(closeBtn);
            modal.appendChild(head);

            const totalOptions = select.querySelectorAll('option').length;
            let searchInput = null;
            if (totalOptions >= 5) {
                const searchWrap = document.createElement('div');
                searchWrap.className = 'picker-modal-search';
                searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.className = 'picker-search-input';
                searchInput.placeholder = 'Szukaj...';
                searchInput.autocomplete = 'off';
                searchWrap.appendChild(searchInput);
                modal.appendChild(searchWrap);
            }

            const optionsList = document.createElement('div');
            optionsList.className = 'picker-options-list';

            const emptyMsg = document.createElement('div');
            emptyMsg.className = 'picker-empty';
            emptyMsg.textContent = 'Brak pasujących opcji.';
            emptyMsg.hidden = true;

            const optionButtons = [];
            const groupBlocks = [];

            const buildOptionButton = (opt) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'picker-option-card' + (opt.selected ? ' active' : '');
                btn.dataset.value = opt.value;
                btn.dataset.search = normalizeText(opt.textContent.trim());
                if (opt.disabled) {
                    btn.disabled = true;
                }

                const labelSpan = document.createElement('span');
                labelSpan.className = 'picker-option-label';
                labelSpan.textContent = opt.textContent.trim();

                const checkSpan = document.createElement('span');
                checkSpan.className = 'picker-check';
                checkSpan.innerHTML = opt.selected ? '&#10003;' : '';

                btn.appendChild(labelSpan);
                btn.appendChild(checkSpan);

                btn.addEventListener('click', () => {
                    select.value = opt.value;
                    updateTriggerLabel();
                    optionButtons.forEach((b) => {
                        const isMatch = b.dataset.value === opt.value;
                        b.classList.toggle('active', isMatch);
                        const chk = b.querySelector('.picker-check');
                        if (chk) {
                            chk.innerHTML = isMatch ? '&#10003;' : '';
                        }
                    });
                    closeModal();
                    select.dispatchEvent(new Event('change', { bubbles: true }));

                    if (select.hasAttribute('data-auto-submit') && select.form) {
                        if (select.closest('[data-preserve-scroll]')) {
                            saveScroll();
                        }
                        select.form.submit();
                    }
                });

                optionButtons.push(btn);
                return btn;
            };

            Array.from(select.children).forEach((child) => {
                if (child.tagName === 'OPTGROUP') {
                    const groupWrap = document.createElement('div');
                    groupWrap.className = 'picker-optgroup';
                    const groupTitle = document.createElement('div');
                    groupTitle.className = 'picker-optgroup-title';
                    groupTitle.textContent = child.getAttribute('label') || '';
                    groupWrap.appendChild(groupTitle);

                    const childBtns = [];
                    Array.from(child.querySelectorAll('option')).forEach((opt) => {
                        const b = buildOptionButton(opt);
                        childBtns.push(b);
                        groupWrap.appendChild(b);
                    });

                    groupBlocks.push({ wrap: groupWrap, buttons: childBtns });
                    optionsList.appendChild(groupWrap);
                } else if (child.tagName === 'OPTION') {
                    optionsList.appendChild(buildOptionButton(child));
                }
            });

            optionsList.appendChild(emptyMsg);
            modal.appendChild(optionsList);
            backdrop.appendChild(modal);
            document.body.appendChild(backdrop);

            const filterOptions = () => {
                const q = searchInput ? normalizeText(searchInput.value.trim()) : '';
                let visibleCount = 0;

                optionButtons.forEach((btn) => {
                    const matches = q === '' || (btn.dataset.search || '').includes(q);
                    btn.hidden = !matches;
                    if (matches) {
                        visibleCount++;
                    }
                });

                groupBlocks.forEach((g) => {
                    const anyVisible = g.buttons.some((b) => !b.hidden);
                    g.wrap.hidden = !anyVisible;
                });

                emptyMsg.hidden = visibleCount > 0;
            };

            const openModal = () => {
                if (trigger.disabled) {
                    return;
                }
                if (searchInput) {
                    searchInput.value = '';
                }
                filterOptions();
                backdrop.hidden = false;
                if (searchInput) {
                    searchInput.focus();
                }
            };

            const closeModal = () => {
                backdrop.hidden = true;
            };

            trigger.addEventListener('click', openModal);
            closeBtn.addEventListener('click', closeModal);
            backdrop.addEventListener('click', (event) => {
                if (event.target === backdrop) {
                    closeModal();
                }
            });

            if (searchInput) {
                searchInput.addEventListener('input', filterOptions);
                searchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeModal();
                    }
                });
            }

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !backdrop.hidden) {
                    closeModal();
                }
            });
        });
    };

    initInteractiveSelects();

    // Live PNG preview for league icon uploads
    document.querySelectorAll('input[data-icon-preview]').forEach((input) => {
        const previewId = input.getAttribute('data-icon-preview');
        const previewBox = previewId ? document.getElementById(previewId) : null;
        if (!previewBox) {
            return;
        }

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) {
                return;
            }
            if (file.type && file.type !== 'image/png') {
                alert('Wybierz plik w formacie PNG.');
                input.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.createElement('img');
                img.src = String(e.target?.result || '');
                img.alt = 'Podgląd ikony ligi';
                img.className = 'league-icon league-icon-md';
                previewBox.innerHTML = '';
                previewBox.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });

    // Searchable user picker for assigning referees
    document.querySelectorAll('[data-user-picker]').forEach((picker) => {
        const input = picker.querySelector('[data-user-picker-input]');
        const hiddenId = picker.querySelector('[data-user-picker-id]');
        const dropdown = picker.querySelector('[data-user-picker-dropdown]');
        const options = Array.from(picker.querySelectorAll('.user-picker-option'));

        if (!input || !hiddenId || !dropdown) {
            return;
        }

        const filterUsers = () => {
            const query = normalizeText(input.value.trim());
            let anyVisible = false;

            options.forEach((opt) => {
                const hay = normalizeText(opt.getAttribute('data-search') || '');
                const matches = query === '' || hay.includes(query);
                opt.hidden = !matches;
                if (matches) {
                    anyVisible = true;
                }
            });

            dropdown.hidden = !anyVisible;
        };

        input.addEventListener('focus', filterUsers);
        input.addEventListener('input', () => {
            hiddenId.value = '';
            filterUsers();
        });

        options.forEach((opt) => {
            opt.addEventListener('click', () => {
                hiddenId.value = opt.getAttribute('data-user-id') || '';
                input.value = opt.getAttribute('data-user-label') || '';
                dropdown.hidden = true;
            });
        });

        document.addEventListener('click', (event) => {
            if (!picker.contains(event.target)) {
                dropdown.hidden = true;
            }
        });
    });

    // Password strength indicator
    document.querySelectorAll('input[data-password-strength]').forEach((input) => {
        const targetId = input.getAttribute('data-password-strength');
        const meter = targetId ? document.getElementById(targetId) : null;
        const bar = meter ? meter.querySelector('.password-strength-bar span') : null;
        if (!meter || !bar) {
            return;
        }

        const updateMeter = () => {
            const val = input.value;
            let score = 0;
            if (val.length >= 8) score++;
            if (/[a-zA-ZąćęłńóśźżĄĆĘŁŃÓŚŹŻ]/.test(val)) score++;
            if (/\d/.test(val)) score++;
            if (val.length >= 12 || /[^a-zA-Z0-9ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]/.test(val)) score++;

            meter.classList.remove('strength-weak', 'strength-medium', 'strength-strong');
            if (val.length === 0) {
                bar.style.width = '0%';
            } else if (score <= 2) {
                bar.style.width = '35%';
                meter.classList.add('strength-weak');
            } else if (score === 3) {
                bar.style.width = '70%';
                meter.classList.add('strength-medium');
            } else {
                bar.style.width = '100%';
                meter.classList.add('strength-strong');
            }
        };

        input.addEventListener('input', updateMeter);
    });

    // Pricing checkout modal
    const modal = document.getElementById('checkout_modal');
    if (modal) {
        const planIdInput = document.getElementById('checkout_plan_id');
        const planNameEl = document.getElementById('checkout_plan_name');
        const planPriceEl = document.getElementById('checkout_plan_price');

        document.querySelectorAll('[data-open-checkout]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (planIdInput) planIdInput.value = btn.getAttribute('data-plan-id') || '';
                if (planNameEl) planNameEl.textContent = btn.getAttribute('data-plan-name') || '-';
                if (planPriceEl) planPriceEl.textContent = btn.getAttribute('data-plan-price') || '-';
                modal.hidden = false;
            });
        });

        modal.querySelectorAll('[data-close-checkout]').forEach((btn) => {
            btn.addEventListener('click', () => {
                modal.hidden = true;
            });
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                modal.hidden = true;
            }
        });
    }

    // Interactive day filter inside weekly calendar blocks
    document.querySelectorAll('[data-week-calendar]').forEach((weekEl) => {
        const dayButtons = Array.from(weekEl.querySelectorAll('[data-week-day-btn]'));
        const dayGroups = Array.from(weekEl.querySelectorAll('[data-week-day-group]'));

        dayButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetDay = btn.getAttribute('data-week-day-btn');
                const wasSelected = btn.classList.contains('week-day-selected');

                dayButtons.forEach((b) => b.classList.remove('week-day-selected'));

                if (wasSelected) {
                    dayGroups.forEach((g) => {
                        g.hidden = false;
                    });
                } else {
                    btn.classList.add('week-day-selected');
                    dayGroups.forEach((g) => {
                        g.hidden = g.getAttribute('data-week-day-group') !== targetDay;
                    });
                }
            });
        });
    });
});
