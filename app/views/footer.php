
</div>
<!-- Toast notification container -->
<div id="toast-container" class="fixed top-4 left-1/2 transform -translate-x-1/2 z-50 space-y-2"></div>
<script>
    // Toast notification system
    function showToast(message, type = 'info', duration = 3000) {
        var container = document.getElementById('toast-container');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'p-6 rounded-xl shadow-2xl text-white text-lg font-semibold transition-all duration-500 max-w-md backdrop-blur-sm bg-opacity-90 border border-white border-opacity-20';
        if (type === 'success') toast.classList.add('bg-green-500');
        else if (type === 'error') toast.classList.add('bg-red-500');
        else if (type === 'warning') toast.classList.add('bg-yellow-500');
        else toast.classList.add('bg-blue-500'); // info
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(function(){ toast.classList.add('opacity-0'); setTimeout(function(){ toast.remove(); }, 300); }, duration);
    }
    function toggleRightSidebar(event) {
        if (event) event.preventDefault();
        const sidebar = document.getElementById('add-product-sidebar');
        if (!sidebar) return;
        if (sidebar.classList.contains('translate-x-full')) {
            sidebar.classList.replace('translate-x-full', 'translate-x-0');
        } else {
            sidebar.classList.replace('translate-x-0', 'translate-x-full');
        }
    }

    function toggleImageInput() {
        const sidebar = document.getElementById('add-product-sidebar');
        if (!sidebar) return;
        const select = sidebar.querySelector('select[name="image_type"]');
        const urlDiv = sidebar.querySelector('#add_image_url_div');
        const uploadDiv = sidebar.querySelector('#add_image_upload_div');
        if (!select || !urlDiv || !uploadDiv) return;
        if (select.value === 'url') {
            urlDiv.style.display = 'block';
            uploadDiv.style.display = 'none';
        } else {
            urlDiv.style.display = 'none';
            uploadDiv.style.display = 'block';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('add-product-sidebar');
        const select = sidebar ? sidebar.querySelector('select[name="image_type"]') : null;
        if (select) {
            select.addEventListener('change', toggleImageInput);
        }
        toggleImageInput();
    });

    // Edit modal: fetch edit form partial and display in modal
    function openEditModal(id) {
        var modal = document.getElementById('edit-modal');
        var body = document.getElementById('edit-modal-body');
        if (!modal || !body) return;
        body.innerHTML = 'Loading...';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        fetch('?action=edit_product&partial=1&id=' + encodeURIComponent(id))
            .then(function(resp){ return resp.text(); })
            .then(function(html){
                body.innerHTML = html;
                // Initialize any interactive elements inside the loaded form (currency buttons, image toggles)
                try { initializeModalForm(body); } catch (e) { console.warn('init modal form failed', e); }
            }).catch(function(){
                body.innerHTML = '<p>Error loading form.</p>';
            });
    }

    // Initialize modal form behavior for forms injected via AJAX
    function initializeModalForm(container) {
        if (!container) return;
        var form = container.querySelector('#modal_edit_form');
        if (!form) return;

        // Image type toggle (same behavior as inline form script)
        var sel = form.querySelector('#modal_image_type_select');
        var urlDiv = form.querySelector('#modal_image_url_div');
        var uploadDiv = form.querySelector('#modal_image_upload_div');
        function toggleImage() {
            if (!sel) return;
            if (sel.value === 'upload') {
                if (urlDiv) urlDiv.style.display = 'none';
                if (uploadDiv) uploadDiv.style.display = '';
            } else {
                if (urlDiv) urlDiv.style.display = '';
                if (uploadDiv) uploadDiv.style.display = 'none';
            }
        }
        if (sel) { sel.addEventListener('change', toggleImage); toggleImage(); }

        // Currency buttons
        var currencyBtns = form.querySelectorAll('.currency-btn');
        var currencyInput = form.querySelector('input[name="currency"]');
        var currencySymbol = form.querySelector('#modal_currency_symbol');
        var priceInput = form.querySelector('input[name="price"]');
        var currentCurrency = (currencyInput && currencyInput.value) ? currencyInput.value : 'usd';

        currencyBtns.forEach(function(btn){
            // set active class based on currentCurrency
            if (btn.dataset.currency === currentCurrency) {
                btn.classList.remove('bg-gray-300','text-gray-700');
                btn.classList.add('bg-blue-500','text-white','active');
            } else {
                btn.classList.remove('bg-blue-500','text-white','active');
                btn.classList.add('bg-gray-300','text-gray-700');
            }
            btn.addEventListener('click', function() {
                var newCurrency = this.dataset.currency;
                if (newCurrency !== currentCurrency && priceInput) {
                    var currentPrice = parseFloat(priceInput.value) || 0;
                    if (currentCurrency === 'usd' && newCurrency === 'riel') {
                        priceInput.value = (currentPrice * window.EXCHANGE_RATE).toFixed(2);
                    } else if (currentCurrency === 'riel' && newCurrency === 'usd') {
                        priceInput.value = (currentPrice / window.EXCHANGE_RATE).toFixed(2);
                    }
                    currentCurrency = newCurrency;
                }
                currencyBtns.forEach(function(b){ b.classList.remove('bg-blue-500','text-white','active'); b.classList.add('bg-gray-300','text-gray-700'); });
                this.classList.remove('bg-gray-300','text-gray-700');
                this.classList.add('bg-blue-500','text-white','active');
                if (currencyInput) currencyInput.value = newCurrency;
                if (currencySymbol) currencySymbol.textContent = newCurrency === 'usd' ? '$' : '៛';
            });
        });
    }

    // Edit Table modal: fetch edit table partial and display in modal
    function openTableEditModal(id) {
        var modal = document.getElementById('edit-modal');
        var body = document.getElementById('edit-modal-body');
        if (!modal || !body) return;
        body.innerHTML = 'Loading...';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        fetch('?action=edit_table&partial=1&id=' + encodeURIComponent(id))
            .then(function(resp){ return resp.text(); })
            .then(function(html){
                body.innerHTML = html;
            }).catch(function(){
                body.innerHTML = '<p>Error loading form.</p>';
            });
    }

    function closeEditModal() {
        var modal = document.getElementById('edit-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        var body = document.getElementById('edit-modal-body');
        if (body) body.innerHTML = '';
    }

    // Delegate click on inventory Edit links
    document.addEventListener('click', function(e){
        var el = e.target;
        // allow clicking inner <i> or <span> inside link
        while (el && el !== document) {
            if (el.matches && el.matches('a.edit-link')) {
                e.preventDefault();
                var id = el.getAttribute('data-id');
                if (id) openEditModal(id);
                return;
            }
            if (el.matches && el.matches('.table-edit-link')) {
                e.preventDefault();
                var id2 = el.getAttribute('data-id');
                if (id2) openTableEditModal(id2);
                return;
            }
            el = el.parentNode;
        }
    });

    // Sidebar collapse toggle: hide labels and reduce width, persist in localStorage
    function toggleSidebarCollapse() {
        var sidebar = document.getElementById('main-sidebar');
        if (!sidebar) return;
        sidebar.classList.toggle('collapsed');
        var labels = sidebar.querySelectorAll('.sidebar-label');
        labels.forEach(function(l){ l.classList.toggle('hidden'); });
        if (sidebar.classList.contains('collapsed')) {
            sidebar.classList.remove('w-72');
            sidebar.classList.add('w-20');
        } else {
            sidebar.classList.remove('w-20');
            sidebar.classList.add('w-72');
        }
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
    }

    document.addEventListener('DOMContentLoaded', function(){
        var collapsed = localStorage.getItem('sidebarCollapsed') === '1';
        var sidebar = document.getElementById('main-sidebar');
        if (sidebar && collapsed) {
            sidebar.classList.add('collapsed');
            sidebar.classList.remove('w-72');
            sidebar.classList.add('w-20');
            var labels = sidebar.querySelectorAll('.sidebar-label');
            labels.forEach(function(l){ l.classList.add('hidden'); });
        }
        var btn = document.getElementById('sidebar-toggle');
        if (btn) btn.addEventListener('click', function(e){ e.preventDefault(); toggleSidebarCollapse(); });
    });

    // Table start/stop and countdown timers
    function formatTimeLeft(seconds) {
        if (seconds <= 0) return '00:00';
        var m = Math.floor(seconds / 60);
        var s = Math.floor(seconds % 60);
        return String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
    }

    function startCountdownForItem(item) {
        var timerEl = item.querySelector('.table-timer');
        if (!timerEl) return;
        var minutes = parseInt(item.getAttribute('data-minutes') || '0', 10);
        var start = item.getAttribute('data-start-time');
        if (!start) {
            timerEl.textContent = formatTimeLeft(minutes*60);
            return;
        }
        var startTs = new Date(start).getTime();
        var endTs = startTs + minutes*60*1000;
        function tick() {
            var now = Date.now();
            var left = Math.max(0, Math.ceil((endTs - now)/1000));
            timerEl.textContent = formatTimeLeft(left);
            if (left <= 0) {
                clearInterval(item._tableInterval);
                item._tableInterval = null;
                // toggle buttons
                var startBtn = item.querySelector('.btn-start-table');
                var stopBtn = item.querySelector('.btn-stop-table');
                if (startBtn) startBtn.classList.remove('hidden');
                if (stopBtn) stopBtn.classList.add('hidden');
            }
        }
        if (item._tableInterval) clearInterval(item._tableInterval);
        tick();
        item._tableInterval = setInterval(tick, 1000);
    }

    function startTableAjax(id, item, button) {
        fetch('?action=start_table', {
            method: 'POST',
            headers: {'X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},
            body: 'id=' + encodeURIComponent(id)
        }).then(function(r){ return r.json(); }).then(function(data){
            if (data && data.success) {
                // mark item as running and set start time
                var iso = data.started_at || new Date().toISOString();
                item.setAttribute('data-start-time', iso);
                item.setAttribute('data-running', '1');
                if (button) {
                    button.textContent = 'Stop';
                    button.setAttribute('data-running', '1');
                    button.classList.remove('bg-green-600');
                    button.classList.add('bg-yellow-500');
                }
                startCountdownForItem(item);
            }
        }).catch(function(){
            alert('Failed to start table');
        });
    }

    function stopTableAjax(id, item, button) {
        fetch('?action=stop_table', {
            method: 'POST',
            headers: {'X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},
            body: 'id=' + encodeURIComponent(id)
        }).then(function(r){ return r.json(); }).then(function(data){
            if (data && data.success) {
                // mark item as stopped
                item.setAttribute('data-running', '0');
                item.setAttribute('data-start-time', '');
                var timerEl = item.querySelector('.table-timer');
                var minutes = parseInt(item.getAttribute('data-minutes')||'0',10);
                if (item._tableInterval) { clearInterval(item._tableInterval); item._tableInterval = null; }
                if (timerEl) timerEl.textContent = formatTimeLeft(minutes*60);
                if (button) {
                    button.textContent = 'Start';
                    button.setAttribute('data-running', '0');
                    button.classList.remove('bg-yellow-500');
                    button.classList.add('bg-green-600');
                }
            }
        }).catch(function(){
            alert('Failed to stop table');
        });
    }

    // Delegate toggle click on the single toggle button
    document.addEventListener('click', function(e){
        var el = e.target;
        while (el && el !== document) {
            if (el.matches && el.matches('.btn-toggle-table')) {
                e.preventDefault();
                var id = el.getAttribute('data-id');
                var item = el.closest('.table-item');
                if (!id || !item) return;
                var running = item.getAttribute('data-running') === '1' || el.getAttribute('data-running') === '1' || el.getAttribute('data-running') === 'true';
                if (running) {
                    stopTableAjax(id, item, el);
                } else {
                    startTableAjax(id, item, el);
                }
                return;
            }
            if (el.matches && el.matches('.btn-start-booked')) {
                e.preventDefault();
                var id = el.getAttribute('data-id');
                var item = el.closest('.table-item');
                if (!id || !item) return;
                startBookedTableAjax(id, item, el);
                return;
            }
            el = el.parentNode;
        }
    });

    // Initialize timers on load
    document.addEventListener('DOMContentLoaded', function(){
        var items = document.querySelectorAll('.table-item');
        items.forEach(function(it){
                var running = it.getAttribute('data-running') === '1' || it.getAttribute('data-running') === 'true' || it.getAttribute('data-running') === '1';
                var startTime = it.getAttribute('data-start-time');
                var timerEl = it.querySelector('.table-timer');
                var startBtn = it.querySelector('.btn-start-table');
                var stopBtn = it.querySelector('.btn-stop-table');
                if (running) {
                    // Show stop button whenever the table is marked running
                    if (startBtn) startBtn.classList.add('hidden');
                    if (stopBtn) stopBtn.classList.remove('hidden');
                    // If we have a start time, start the countdown; otherwise show remaining minutes
                    if (startTime) {
                        startCountdownForItem(it);
                    } else {
                        var minutes = parseInt(it.getAttribute('data-minutes') || '0', 10);
                        if (timerEl) timerEl.textContent = formatTimeLeft(minutes*60);
                    }
                } else {
                    var minutes = parseInt(it.getAttribute('data-minutes') || '0', 10);
                    if (timerEl) timerEl.textContent = formatTimeLeft(minutes*60);
                    if (stopBtn) stopBtn.classList.add('hidden');
                    if (startBtn) startBtn.classList.remove('hidden');
                }
            // attach direct listeners to avoid click bubbling issues
            var s = it.querySelector('.btn-start-table');
            var p = it.querySelector('.btn-stop-table');
            if (s) {
                s.addEventListener('click', function(e){
                    e.preventDefault(); e.stopPropagation();
                    var id = this.getAttribute('data-id');
                    if (id) startTableAjax(id, it);
                });
            }
            if (p) {
                p.addEventListener('click', function(e){
                    e.preventDefault(); e.stopPropagation();
                    var id = this.getAttribute('data-id');
                    if (id) stopTableAjax(id, it);
                });
            }
        });
    });
</script>
<!-- PWA install prompt removed as requested -->
</body>
</html>