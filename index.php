<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring</title>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0f172a;
            --surface-color: rgba(30, 41, 59, 0.7);
            --surface-border: rgba(255, 255, 255, 0.1);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --accent-color: #3b82f6;
            --accent-hover: #2563eb;
            --status-up: #10b981;
            --status-down: #ef4444;
            --status-unknown: #64748b;
            --danger: #ef4444;
            --danger-hover: #dc2626;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            background-image:
                radial-gradient(circle at 15% 50%, rgba(59, 130, 246, 0.15), transparent 25%),
                radial-gradient(circle at 85% 30%, rgba(16, 185, 129, 0.15), transparent 25%);
            background-attachment: fixed;
            color: var(--text-primary);
            line-height: 1.5;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--surface-border);
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(to right, #60a5fa, #34d399);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .btn {
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn:hover {
            background: var(--accent-hover);
            transform: translateY(-1px);
        }

        .btn-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            padding: 0.5rem 1rem;
        }

        .btn-danger:hover {
            background: var(--danger);
            color: white;
        }

        .sites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .site-card {
            background: var(--surface-color);
            border: 1px solid var(--surface-border);
            border-radius: 1rem;
            padding: 1.5rem;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .site-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .site-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .site-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .site-favicon {
            width: 48px;
            height: 48px;
            border-radius: 4px;
            object-fit: contain;
            background: rgba(255, 255, 255, 0.1);
            padding: 2px;
        }

        .site-info h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0;
        }

        .site-info a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.875rem;
            transition: color 0.2s;
        }

        .site-info a:hover {
            color: var(--accent-color);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-up {
            background: rgba(16, 185, 129, 0.1);
            color: var(--status-up);
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.2);
        }

        .status-down {
            background: rgba(239, 68, 68, 0.1);
            color: var(--status-down);
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.2);
        }

        .status-unknown {
            background: rgba(100, 116, 139, 0.1);
            color: var(--status-unknown);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .status-up .status-dot {
            background: var(--status-up);
            box-shadow: 0 0 8px var(--status-up);
        }

        .status-down .status-dot {
            background: var(--status-down);
            box-shadow: 0 0 8px var(--status-down);
        }

        .status-unknown .status-dot {
            background: var(--status-unknown);
        }

        .site-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            background: rgba(0, 0, 0, 0.2);
            padding: 1rem;
            border-radius: 0.75rem;
            margin-top: auto;
        }

        .stat-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-value {
            font-size: 1.125rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }

        .site-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 50;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background: var(--surface-color);
            border: 1px solid var(--surface-border);
            border-radius: 1rem;
            padding: 2rem;
            width: 100%;
            max-width: 450px;
            transform: translateY(20px);
            transition: all 0.3s;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal h2 {
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .form-control {
            width: 100%;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid var(--surface-border);
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            background: rgba(0, 0, 0, 0.3);
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--surface-border);
            color: var(--text-primary);
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: none;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--surface-color);
            border-radius: 1rem;
            border: 1px dashed var(--surface-border);
            grid-column: 1 / -1;
        }

        .empty-state h3 {
            margin-bottom: 1rem;
            color: var(--text-secondary);
        }

        .loading {
            text-align: center;
            padding: 4rem;
            font-size: 1.2rem;
            color: var(--text-secondary);
        }
    </style>
</head>

<body>
    <div id="app" class="container">
        <div class="header">
            <h1>Monitoring</h1>
            <button class="btn" @click="showModal = true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Add Site
            </button>
        </div>

        <div v-if="loading" class="loading">
            Loading data...
        </div>

        <div v-else class="sites-grid">
            <div v-if="sites.length === 0" class="empty-state">
                <h3>No sites monitored yet</h3>
                <p>Click "Add Site" to start monitoring your websites.</p>
            </div>

            <div v-for="site in sites" :key="site.id" class="site-card">
                <div class="site-header">
                    <div class="site-info">
                        <img v-if="site.favicon" :src="site.favicon" class="site-favicon" alt="Favicon">
                        <div v-else class="site-favicon"
                            style="display:flex;align-items:center;justify-content:center;font-size:12px;color:rgba(255,255,255,0.5)">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="2" y1="12" x2="22" y2="12"></line>
                                <path
                                    d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z">
                                </path>
                            </svg>
                        </div>
                        <div>
                            <h3>{{ site.name }}</h3>
                            <a :href="site.url" target="_blank">{{ site.url }}</a>
                        </div>
                    </div>
                    <div class="status-badge" :class="'status-' + site.status">
                        <span class="status-dot"></span>
                        {{ site.status.toUpperCase() }}
                    </div>
                </div>

                <div class="site-stats">
                    <div class="stat-item">
                        <span class="stat-label">Response Time</span>
                        <span class="stat-value">{{ site.response_time ? site.response_time + ' ms' : '--' }}</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">HTTP Code</span>
                        <span class="stat-value">{{ site.last_code || '--' }}</span>
                    </div>
                </div>

                <div class="site-footer">
                    <span>Last checked: {{ site.last_check || 'Never' }}</span>
                    <button class="btn btn-danger" @click="deleteSite(site.id)" title="Delete Site">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2">
                            </path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Add Modal -->
        <div class="modal-overlay" :class="{ active: showModal }" @click.self="showModal = false">
            <div class="modal">
                <h2>Add New Site</h2>
                <form @submit.prevent="addSite">
                    <div class="form-group">
                        <label for="name">Site Name</label>
                        <input type="text" id="name" v-model="form.name" class="form-control"
                            placeholder="e.g. My Portfolio" required>
                    </div>
                    <div class="form-group">
                        <label for="url">URL</label>
                        <input type="text" id="url" v-model="form.url" class="form-control"
                            placeholder="e.g. https://example.com" required>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline" @click="showModal = false">Cancel</button>
                        <button type="submit" class="btn" :disabled="submitting">
                            {{ submitting ? 'Adding...' : 'Add Site' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const { createApp, ref, onMounted } = Vue;

        createApp({
            setup() {
                const sites = ref([]);
                const loading = ref(true);
                const showModal = ref(false);
                const submitting = ref(false);
                const form = ref({ name: '', url: '' });

                const fetchSites = async () => {
                    loading.value = true;
                    try {
                        const res = await fetch('api.php?action=list');
                        const data = await res.json();
                        sites.value = Array.isArray(data) ? data : [];
                    } catch (e) {
                        console.error('Failed to fetch sites', e);
                    } finally {
                        loading.value = false;
                    }
                };

                const addSite = async () => {
                    submitting.value = true;
                    try {
                        const res = await fetch('api.php?action=add', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(form.value)
                        });
                        const data = await res.json();
                        if (data.success) {
                            showModal.value = false;
                            form.value = { name: '', url: '' };
                            await fetchSites();
                        }
                    } catch (e) {
                        console.error('Failed to add site', e);
                    } finally {
                        submitting.value = false;
                    }
                };

                const deleteSite = async (id) => {
                    if (!confirm('Are you sure you want to stop monitoring this site?')) return;

                    try {
                        const res = await fetch('api.php?action=delete', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id })
                        });
                        const data = await res.json();
                        if (data.success) {
                            sites.value = sites.value.filter(s => s.id !== id);
                        }
                    } catch (e) {
                        console.error('Failed to delete site', e);
                    }
                };

                onMounted(() => {
                    fetchSites();
                    // Optional: refresh data every 30 seconds
                    setInterval(fetchSites, 30000);
                });

                return {
                    sites,
                    loading,
                    showModal,
                    submitting,
                    form,
                    addSite,
                    deleteSite
                };
            }
        }).mount('#app');
    </script>
</body>

</html>