<script>
(function () {
    function enhanceProductSelect(select) {
        if (!select || select.dataset.invEnhanced === '1') return;
        select.dataset.invEnhanced = '1';

        var wrapper = document.createElement('div');
        wrapper.className = 'inv-pselect';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        select.classList.add('inv-pselect-native');
        select.setAttribute('tabindex', '-1');

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'inv-pselect-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var triggerLabel = document.createElement('span');
        triggerLabel.className = 'inv-pselect-label';
        trigger.appendChild(triggerLabel);

        var caret = document.createElement('span');
        caret.className = 'inv-pselect-caret';
        caret.innerHTML = '&#9662;';
        trigger.appendChild(caret);

        var panel = document.createElement('div');
        panel.className = 'inv-pselect-panel';
        panel.setAttribute('role', 'listbox');

        var searchWrap = document.createElement('div');
        searchWrap.className = 'inv-pselect-search-wrap';
        var searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'inv-pselect-search';
        searchInput.placeholder = 'Search supplement...';
        searchInput.autocomplete = 'off';
        searchWrap.appendChild(searchInput);
        panel.appendChild(searchWrap);

        var list = document.createElement('div');
        list.className = 'inv-pselect-list';
        panel.appendChild(list);

        wrapper.appendChild(trigger);
        wrapper.appendChild(panel);

        var activeIndex = -1;

        function getOptions() {
            return Array.prototype.slice.call(select.options);
        }

        function syncLabel() {
            var opt = select.options[select.selectedIndex];
            if (opt && opt.value !== '') {
                triggerLabel.textContent = opt.textContent.trim();
                triggerLabel.classList.remove('is-placeholder');
            } else {
                var placeholder = (select.options[0] && select.options[0].textContent.trim()) || '-- Select Product --';
                triggerLabel.textContent = placeholder;
                triggerLabel.classList.add('is-placeholder');
            }
        }

        function renderOptions(query) {
            var q = (query || '').trim().toLowerCase();
            list.innerHTML = '';
            activeIndex = -1;
            var matched = 0;

            getOptions().forEach(function (opt) {
                if (opt.value === '') return;
                var text = opt.textContent.trim();
                if (q && text.toLowerCase().indexOf(q) === -1) return;

                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'inv-pselect-option';
                item.setAttribute('role', 'option');
                item.dataset.value = opt.value;
                item.textContent = text;
                if (opt.value === select.value) {
                    item.classList.add('is-selected');
                }

                item.addEventListener('click', function () {
                    select.value = opt.value;
                    syncLabel();
                    closePanel();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    trigger.focus();
                });

                list.appendChild(item);
                matched++;
            });

            if (matched === 0) {
                var empty = document.createElement('div');
                empty.className = 'inv-pselect-empty';
                empty.textContent = 'No matching supplements found.';
                list.appendChild(empty);
            }
        }

        function positionPanel() {
            var rect = trigger.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight;
            var spaceBelow = vh - rect.bottom - 14;
            var spaceAbove = rect.top - 14;
            var openUp = spaceBelow < 210 && spaceAbove > spaceBelow;

            panel.classList.toggle('is-dropup', openUp);
            var available = openUp ? spaceAbove : spaceBelow;
            var maxListH = Math.max(120, Math.min(230, available - 56));
            list.style.maxHeight = maxListH + 'px';
        }

        function openPanel() {
            document.querySelectorAll('.inv-pselect.is-open').forEach(function (other) {
                if (other !== wrapper) {
                    other.classList.remove('is-open');
                    var btn = other.querySelector('.inv-pselect-trigger');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            });
            searchInput.value = '';
            renderOptions('');
            positionPanel();
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            setTimeout(function () { searchInput.focus(); }, 10);
        }

        function closePanel() {
            wrapper.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', function () {
            if (wrapper.classList.contains('is-open')) {
                closePanel();
            } else {
                openPanel();
            }
        });

        searchInput.addEventListener('input', function () {
            renderOptions(searchInput.value);
        });

        searchInput.addEventListener('keydown', function (e) {
            var items = Array.prototype.slice.call(list.querySelectorAll('.inv-pselect-option'));
            if (e.key === 'Escape') {
                e.preventDefault();
                closePanel();
                trigger.focus();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (items.length === 0) return;
                activeIndex = (activeIndex + 1) % items.length;
                items.forEach(function (el, i) { el.classList.toggle('is-highlighted', i === activeIndex); });
                items[activeIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (items.length === 0) return;
                activeIndex = activeIndex <= 0 ? items.length - 1 : activeIndex - 1;
                items.forEach(function (el, i) { el.classList.toggle('is-highlighted', i === activeIndex); });
                items[activeIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                if (activeIndex >= 0 && items[activeIndex]) {
                    e.preventDefault();
                    items[activeIndex].click();
                } else if (items.length === 1) {
                    e.preventDefault();
                    items[0].click();
                }
            }
        });

        select.addEventListener('change', syncLabel);

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                closePanel();
            }
        });

        window.addEventListener('resize', function () {
            if (wrapper.classList.contains('is-open')) {
                positionPanel();
            }
        });

        syncLabel();
    }

    function initAllProductSelects() {
        document.querySelectorAll('select[name="product_id"]').forEach(enhanceProductSelect);
    }

    document.addEventListener('DOMContentLoaded', initAllProductSelects);
})();
</script>
