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
            const isTwoColumns = select.getAttribute('data-picker-layout') === 'two-columns';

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
            select.style.minWidth = '';
            select.style.width = '';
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
                if (selectedOpt) {
                    const optTeam = selectedOpt.getAttribute('data-team-name') || '';
                    triggerText.textContent = isTwoColumns && optTeam
                        ? `${selectedOpt.textContent.trim()} (${optTeam})`
                        : selectedOpt.textContent.trim();
                } else {
                    triggerText.textContent = title;
                }
            };
            updateTriggerLabel();

            select.insertAdjacentElement('afterend', trigger);

            const backdrop = document.createElement('div');
            backdrop.className = 'picker-modal-backdrop';
            backdrop.hidden = true;

            const modal = document.createElement('div');
            modal.className = 'picker-modal card' + (isTwoColumns ? ' picker-modal-wide' : '');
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
            if (totalOptions >= 5 || isTwoColumns) {
                const searchWrap = document.createElement('div');
                searchWrap.className = 'picker-modal-search';
                searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.className = 'picker-search-input';
                searchInput.placeholder = isTwoColumns
                    ? 'Szukaj po numerze, nazwisku lub pozycji...'
                    : 'Szukaj...';
                searchInput.autocomplete = 'off';
                searchWrap.appendChild(searchInput);
                modal.appendChild(searchWrap);
            }

            const optgroupEls = Array.from(select.children).filter((child) => child.tagName === 'OPTGROUP');
            let activeGroupIndex = -1;
            const teamFilterChips = [];

            if (isTwoColumns && optgroupEls.length > 1) {
                const chipsWrap = document.createElement('div');
                chipsWrap.className = 'picker-chips';

                const allChip = document.createElement('button');
                allChip.type = 'button';
                allChip.className = 'picker-chip active';
                allChip.textContent = 'Obie drużyny';
                allChip.dataset.groupIdx = '-1';
                chipsWrap.appendChild(allChip);
                teamFilterChips.push(allChip);

                optgroupEls.forEach((grp, idx) => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'picker-chip';
                    const grpLabel = grp.getAttribute('label') || `Drużyna ${idx + 1}`;
                    const grpCount = grp.querySelectorAll('option').length;
                    chip.textContent = `${grpLabel} (${grpCount})`;
                    chip.dataset.groupIdx = String(idx);
                    chipsWrap.appendChild(chip);
                    teamFilterChips.push(chip);
                });

                modal.appendChild(chipsWrap);
            }

            const optionsList = document.createElement('div');
            optionsList.className = 'picker-options-list' + (isTwoColumns ? ' picker-options-split' : '');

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
                btn.dataset.search = normalizeText(opt.getAttribute('data-search') || opt.textContent.trim());
                if (opt.disabled) {
                    btn.disabled = true;
                }

                const metaText = (opt.getAttribute('data-meta') || '').trim();
                if (metaText !== '') {
                    const textStack = document.createElement('div');
                    textStack.className = 'picker-option-text-stack';
                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'picker-option-label';
                    labelSpan.textContent = opt.textContent.trim();
                    const metaSpan = document.createElement('small');
                    metaSpan.className = 'picker-option-meta';
                    metaSpan.textContent = metaText;
                    textStack.appendChild(labelSpan);
                    textStack.appendChild(metaSpan);
                    btn.appendChild(textStack);
                } else {
                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'picker-option-label';
                    labelSpan.textContent = opt.textContent.trim();
                    btn.appendChild(labelSpan);
                }

                const checkSpan = document.createElement('span');
                checkSpan.className = 'picker-check';
                checkSpan.innerHTML = opt.selected ? '&#10003;' : '';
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

            let groupIdxCounter = 0;
            Array.from(select.children).forEach((child) => {
                if (child.tagName === 'OPTGROUP') {
                    const groupIndex = groupIdxCounter++;
                    const groupWrap = document.createElement('div');
                    groupWrap.className = isTwoColumns ? 'picker-team-column' : 'picker-optgroup';

                    const childOpts = Array.from(child.querySelectorAll('option'));
                    let listTarget = groupWrap;
                    let colEmptyEl = null;

                    if (isTwoColumns) {
                        const colHead = document.createElement('div');
                        colHead.className = 'picker-team-column-head';

                        const titleWrap = document.createElement('div');
                        titleWrap.className = 'picker-team-title-wrap';
                        const teamRole = child.getAttribute('data-team-role') || '';
                        if (teamRole !== '') {
                            const roleSpan = document.createElement('span');
                            roleSpan.className = 'picker-team-role' + (groupIndex === 1 ? ' picker-team-role-away' : '');
                            roleSpan.textContent = teamRole;
                            titleWrap.appendChild(roleSpan);
                        }
                        const nameEl = document.createElement('strong');
                        nameEl.className = 'picker-team-name';
                        nameEl.textContent = child.getAttribute('label') || '';
                        titleWrap.appendChild(nameEl);

                        const countBadge = document.createElement('span');
                        countBadge.className = 'badge';
                        countBadge.textContent = String(childOpts.length);

                        colHead.appendChild(titleWrap);
                        colHead.appendChild(countBadge);
                        groupWrap.appendChild(colHead);

                        const colList = document.createElement('div');
                        colList.className = 'picker-team-column-list';
                        groupWrap.appendChild(colList);
                        listTarget = colList;

                        colEmptyEl = document.createElement('div');
                        colEmptyEl.className = 'picker-column-empty';
                        colEmptyEl.textContent = childOpts.length === 0
                            ? 'Brak zawodników w kadrze tej drużyny.'
                            : 'Brak pasujących zawodników.';
                        colEmptyEl.hidden = childOpts.length > 0;
                    } else {
                        const groupTitle = document.createElement('div');
                        groupTitle.className = 'picker-optgroup-title';
                        groupTitle.textContent = child.getAttribute('label') || '';
                        groupWrap.appendChild(groupTitle);
                    }

                    const childBtns = [];
                    childOpts.forEach((opt) => {
                        const b = buildOptionButton(opt);
                        childBtns.push(b);
                        listTarget.appendChild(b);
                    });

                    if (colEmptyEl) {
                        listTarget.appendChild(colEmptyEl);
                    }

                    groupBlocks.push({
                        index: groupIndex,
                        wrap: groupWrap,
                        buttons: childBtns,
                        emptyEl: colEmptyEl,
                        total: childOpts.length,
                    });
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

                if (isTwoColumns) {
                    optionsList.classList.toggle('picker-options-split-single', activeGroupIndex !== -1);
                    groupBlocks.forEach((g) => {
                        const matchesGroupChip = activeGroupIndex === -1 || activeGroupIndex === g.index;
                        g.wrap.hidden = !matchesGroupChip;
                        if (g.emptyEl) {
                            const anyVisible = g.buttons.some((b) => !b.hidden);
                            g.emptyEl.textContent = g.total === 0
                                ? 'Brak zawodników w kadrze tej drużyny.'
                                : 'Brak pasujących zawodników.';
                            g.emptyEl.hidden = anyVisible;
                        }
                    });
                    emptyMsg.hidden = true;
                } else {
                    groupBlocks.forEach((g) => {
                        const anyVisible = g.buttons.some((b) => !b.hidden);
                        g.wrap.hidden = !anyVisible;
                    });
                    emptyMsg.hidden = visibleCount > 0;
                }
            };

            teamFilterChips.forEach((chip) => {
                chip.addEventListener('click', () => {
                    teamFilterChips.forEach((c) => c.classList.remove('active'));
                    chip.classList.add('active');
                    activeGroupIndex = parseInt(chip.dataset.groupIdx || '-1', 10);
                    filterOptions();
                });
            });

            const openModal = () => {
                if (trigger.disabled) {
                    return;
                }
                if (searchInput) {
                    searchInput.value = '';
                }
                activeGroupIndex = -1;
                teamFilterChips.forEach((c) => {
                    c.classList.toggle('active', c.dataset.groupIdx === '-1');
                });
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

    // Match protocol score vs goal events validation
    document.querySelectorAll('form[data-score-form]').forEach((form) => {
        const homeInput = form.querySelector('input[name="home_score"]');
        const awayInput = form.querySelector('input[name="away_score"]');
        const errorBox = form.querySelector('#score_validation_error');
        if (!homeInput || !awayInput || !errorBox) {
            return;
        }

        const homeTeam = form.getAttribute('data-home-team') || 'Gospodarz';
        const awayTeam = form.getAttribute('data-away-team') || 'Gość';
        const expectedHome = parseInt(form.getAttribute('data-home-goals') || '0', 10);
        const expectedAway = parseInt(form.getAttribute('data-away-goals') || '0', 10);

        const getValidationError = () => {
            const homeRaw = homeInput.value.trim();
            const awayRaw = awayInput.value.trim();
            if (!/^-?\d+$/.test(homeRaw) || !/^-?\d+$/.test(awayRaw)) {
                return 'Wynik meczu musi być liczbą całkowitą nieujemną.';
            }

            const homeVal = parseInt(homeRaw, 10);
            const awayVal = parseInt(awayRaw, 10);
            if (homeVal < 0 || awayVal < 0) {
                return 'Wynik meczu nie może być ujemny.';
            }

            const mismatches = [];
            if (homeVal !== expectedHome) {
                mismatches.push(`${homeTeam} (wpisany wynik: ${homeVal}, bramki w protokole: ${expectedHome})`);
            }
            if (awayVal !== expectedAway) {
                mismatches.push(`${awayTeam} (wpisany wynik: ${awayVal}, bramki w protokole: ${expectedAway})`);
            }

            if (mismatches.length > 0) {
                return `Nie można zaakceptować wyniku - liczba bramek nie zgadza się ze zdarzeniami "Bramka" w protokole dla: ${mismatches.join('; ')}. Dodaj lub usuń zdarzenia "Bramka" albo popraw wynik.`;
            }

            return '';
        };

        const syncValidationState = () => {
            const msg = getValidationError();
            if (msg !== '') {
                errorBox.textContent = msg;
                errorBox.hidden = false;
            } else {
                errorBox.textContent = '';
                errorBox.hidden = true;
            }
            return msg;
        };

        homeInput.addEventListener('input', syncValidationState);
        awayInput.addEventListener('input', syncValidationState);

        form.addEventListener('submit', (event) => {
            const msg = syncValidationState();
            if (msg !== '') {
                event.preventDefault();
                errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });

    // Single-week schedule carousel
    document.querySelectorAll('[data-week-carousel]').forEach((carousel) => {
        const panes = Array.from(carousel.querySelectorAll('[data-week-pane]'));
        const prevBtn = carousel.querySelector('[data-week-prev]');
        const nextBtn = carousel.querySelector('[data-week-next]');
        const jumpButtons = Array.from(carousel.querySelectorAll('[data-week-jump-current]'));
        const total = panes.length;
        if (total === 0) {
            return;
        }

        let activeIndex = parseInt(carousel.getAttribute('data-initial-index') || '0', 10);
        if (Number.isNaN(activeIndex) || activeIndex < 0 || activeIndex >= total) {
            activeIndex = 0;
        }
        const currentWeekIdx = parseInt(carousel.getAttribute('data-current-week-index') || '-1', 10);

        const renderCarousel = () => {
            panes.forEach((pane, idx) => {
                pane.hidden = idx !== activeIndex;
            });
            if (prevBtn) {
                prevBtn.disabled = activeIndex <= 0;
            }
            if (nextBtn) {
                nextBtn.disabled = activeIndex >= total - 1;
            }
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (activeIndex > 0) {
                    activeIndex--;
                    renderCarousel();
                }
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                if (activeIndex < total - 1) {
                    activeIndex++;
                    renderCarousel();
                }
            });
        }

        jumpButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (currentWeekIdx >= 0 && currentWeekIdx < total) {
                    activeIndex = currentWeekIdx;
                    renderCarousel();
                }
            });
        });

        renderCarousel();
    });

    // Protocol category tabs (single visible category at a time)
    document.querySelectorAll('[data-protocol-tabs]').forEach((container) => {
        const tabButtons = Array.from(container.querySelectorAll('[data-protocol-tab]'));
        const panels = Array.from(container.querySelectorAll('[data-protocol-panel]'));

        tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-protocol-tab');
                tabButtons.forEach((b) => {
                    const isMatch = b === btn;
                    b.classList.toggle('active', isMatch);
                    b.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                });
                panels.forEach((panel) => {
                    panel.hidden = panel.getAttribute('data-protocol-panel') !== target;
                });
            });
        });
    });

    // Verified protocol referee confirmation gate
    document.querySelectorAll('[data-unlock-verified-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.protocol-detail-card');
            if (!card) {
                return;
            }
            const gate = card.querySelector('[data-verified-edit-gate]');
            if (gate) {
                gate.hidden = true;
            }
            card.querySelectorAll('[data-verified-readonly-score], [data-verified-readonly-events]').forEach((el) => {
                el.hidden = true;
            });
            card.querySelectorAll('[data-verified-edit-panel]').forEach((panel) => {
                panel.hidden = false;
            });
        });
    });

    // Create new league modal (from league picker or organizer bar)
    const createLeagueModal = document.getElementById('create_league_modal');
    if (createLeagueModal) {
        const openCreateLeague = () => {
            document.querySelectorAll('[data-league-picker-modal]').forEach((m) => {
                m.hidden = true;
            });
            createLeagueModal.hidden = false;
            const nameInput = document.getElementById('create_name');
            if (nameInput) {
                nameInput.focus();
            }
        };

        const closeCreateLeague = () => {
            createLeagueModal.hidden = true;
        };

        document.querySelectorAll('[data-open-create-league]').forEach((btn) => {
            btn.addEventListener('click', openCreateLeague);
        });

        createLeagueModal.querySelectorAll('[data-close-create-league]').forEach((btn) => {
            btn.addEventListener('click', closeCreateLeague);
        });

        createLeagueModal.addEventListener('click', (event) => {
            if (event.target === createLeagueModal) {
                closeCreateLeague();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !createLeagueModal.hidden) {
                closeCreateLeague();
            }
        });
    }

    // Notifications bell pop-down menu
    document.querySelectorAll('[data-notif-menu]').forEach((menu) => {
        const toggleBtn = menu.querySelector('[data-notif-toggle]');
        const dropdown = menu.querySelector('[data-notif-dropdown]');
        if (!toggleBtn || !dropdown) {
            return;
        }

        const setOpen = (isOpen) => {
            dropdown.hidden = !isOpen;
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            toggleBtn.classList.toggle('active', isOpen);
        };

        if (sessionStorage.getItem('reopen_notif_menu') === '1') {
            sessionStorage.removeItem('reopen_notif_menu');
            setOpen(true);
        }

        toggleBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            setOpen(dropdown.hidden);
        });

        menu.querySelectorAll('form[data-notif-reopen]').forEach((form) => {
            form.addEventListener('submit', () => {
                sessionStorage.setItem('reopen_notif_menu', '1');
            });
        });

        document.addEventListener('click', (event) => {
            if (!dropdown.hidden && !menu.contains(event.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !dropdown.hidden) {
                setOpen(false);
            }
        });
    });
});
